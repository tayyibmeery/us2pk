<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Owner;
use App\Models\OwnerTransaction;
use App\Services\OwnerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OwnerController extends Controller
{
    public function __construct(private OwnerService $ownerService) {}

    public function index()
    {
        $owners = Owner::withSum(['transactions as total_capital' => fn($q) => $q->where('type', 'capital_in')], 'amount')
            ->withSum(['transactions as total_drawings' => fn($q) => $q->whereIn('type', ['drawing', 'profit_distribution'])], 'amount')
            ->get()
            ->map(function ($owner) {
                $owner->balance = ($owner->total_capital ?? 0) - ($owner->total_drawings ?? 0);
                return $owner;
            });

        $totalShare = (float) $owners->sum('share_percentage');

        return response()->json([
            'data'                    => $owners,
            'total_share_percentage'  => $totalShare,
            'shares_complete'         => abs($totalShare - 100) < 0.01,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'             => 'required|string|max:255',
            'email'            => 'nullable|email|max:255',
            'phone'            => 'nullable|string|max:20',
            'share_percentage' => 'required|numeric|min:0|max:100',
        ]);

        try {
            $this->ownerService->assertCanSetShare(null, (float) $validated['share_percentage']);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $owner = Owner::create($validated);
        return response()->json($owner, 201);
    }

    public function update(Request $request, Owner $owner)
    {
        $validated = $request->validate([
            'name'             => 'required|string|max:255',
            'email'            => 'nullable|email|max:255',
            'phone'            => 'nullable|string|max:20',
            'share_percentage' => 'required|numeric|min:0|max:100',
            'is_active'        => 'boolean',
        ]);

        try {
            $this->ownerService->assertCanSetShare($owner->id, (float) $validated['share_percentage']);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $owner->update($validated);
        return response()->json($owner);
    }

    public function destroy(Owner $owner)
    {
        $owner->delete();
        return response()->json(['message' => 'Owner deleted successfully']);
    }

    public function transactions(Owner $owner)
    {
        return response()->json($owner->transactions()->orderByDesc('date')->get());
    }

      public function storeTransaction(Request $request, Owner $owner)
    {
        $validated = $request->validate([
            'type'         => 'required|in:capital_in,drawing,profit_distribution',
            'amount'       => 'required|numeric|min:0.01',
            'date'         => 'required|date',
            'account_id'   => 'nullable|exists:accounts,id',
            'reference_no' => 'nullable|string|max:100',
            'notes'        => 'nullable|string',
        ]);

        // Capital in and drawing MUST come from / go to a real account
        if (in_array($validated['type'], ['capital_in', 'drawing']) && empty($validated['account_id'])) {
            return response()->json([
                'message' => "account_id is required for {$validated['type']} transactions.",
            ], 422);
        }

        DB::beginTransaction();
        try {
            $voucherService = new \App\Services\VoucherService();

            $txn = $owner->transactions()->create([
                'type'         => $validated['type'],
                'amount'       => $validated['amount'],
                'date'         => $validated['date'],
                'account_id'   => $validated['account_id'] ?? null,
                'reference_no' => $validated['reference_no'] ?? null,
                'notes'        => $validated['notes'] ?? null,
            ]);

            if ($validated['type'] === 'capital_in') {
                $capitalAcc = $voucherService->requireAccount('Shareholders Capital');
                $voucherService->generateVoucher(
                    'system', 'owner_capital', $txn->id, $validated['date'],
                    "Owner Capital - {$owner->name}",
                    [
                        ['account_id' => (int) $validated['account_id'], 'debit' => $validated['amount'], 'credit' => 0],
                        ['account_id' => $capitalAcc,                    'debit' => 0,                    'credit' => $validated['amount']],
                    ]
                );
            } elseif ($validated['type'] === 'drawing') {
                $equityAcc = $voucherService->requireAccount("Owner's Equity");
                $voucherService->generateVoucher(
                    'system', 'owner_drawing', $txn->id, $validated['date'],
                    "Owner Drawing - {$owner->name}",
                    [
                        ['account_id' => $equityAcc,                     'debit' => $validated['amount'], 'credit' => 0],
                        ['account_id' => (int) $validated['account_id'], 'debit' => 0,                    'credit' => $validated['amount']],
                    ]
                );
            }
            // profit_distribution via this endpoint = memo only; use distributeProfit for vouchers.

            DB::commit();
            return response()->json($txn, 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
    /**
     * Distribute a given profit across all active owners by share_percentage.
     *
     * POST /admin/owners/distribute-profit
     * Body: { profit: 100000, date?: '2026-12-09', notes?: '...' }
     */
    public function distributeProfit(Request $request)
    {
        $validated = $request->validate([
            'profit' => 'required|numeric|min:0.01',
            'date'   => 'nullable|date',
            'notes'  => 'nullable|string|max:255',
        ]);

        try {
            $distributed = $this->ownerService->distributeProfit(
                (float) $validated['profit'],
                $validated['date'] ?? null,
                $validated['notes'] ?? null,
            );

            $total = array_sum($distributed);

            return response()->json([
                'message'     => 'Profit distributed successfully.',
                'distributed' => $distributed,
                'total'       => $total,
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
