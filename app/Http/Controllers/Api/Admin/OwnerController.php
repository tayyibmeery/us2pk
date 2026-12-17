<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Owner;
use App\Models\OwnerTransaction;
use App\Services\OwnerService;
use App\Services\VoucherService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OwnerController extends Controller
{
    public function __construct(private OwnerService $ownerService) {}

    /**
     * List all owners with their computed totals.
     *
     * Balance semantics:
     *   balance = capital_in + profit_distribution − drawing
     *   positive  → business owes owner
     *   negative  → owner owes business
     */
    public function index()
    {
        $owners = Owner::query()
            ->withSum(['transactions as total_capital' => fn($q) => $q->where('type', 'capital_in')], 'amount')
            ->withSum(['transactions as total_profit_distributed' => fn($q) => $q->where('type', 'profit_distribution')], 'amount')
            ->withSum(['transactions as total_drawings' => fn($q) => $q->where('type', 'drawing')], 'amount')
            ->orderBy('name')
            ->get()
            ->map(function ($owner) {
                $capital   = (float) ($owner->total_capital ?? 0);
                $profit    = (float) ($owner->total_profit_distributed ?? 0);
                $withdrawn = (float) ($owner->total_drawings ?? 0);

                $owner->total_capital            = $capital;
                $owner->total_profit_distributed = $profit;
                $owner->total_drawings           = $withdrawn;
                $owner->balance                  = round($capital + $profit - $withdrawn, 2);

                return $owner;
            });

        $totalShare = (float) $owners->sum('share_percentage');

        return response()->json([
            'data'                   => $owners,
            'total_share_percentage' => $totalShare,
            'shares_complete'        => abs($totalShare - 100) < 0.01,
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

    /**
     * Owner ledger — full transaction history.
     */
    public function transactions(Owner $owner)
    {
        return response()->json(
            $owner->transactions()
                ->with('account')
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get()
        );
    }

    /**
     * Add a single transaction from the owner ledger modal.
     *
     * - capital_in  → Dr selected account / Cr Shareholders Capital
     * - drawing     → Dr Owner's Equity / Cr selected account
     * - profit_distribution → Dr Retained Earnings / Cr Owner's Equity
     *                         (equity-only; use distribute-profit for batch)
     */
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

        // capital_in and drawing MUST reference a real asset account
        if (in_array($validated['type'], ['capital_in', 'drawing'], true) && empty($validated['account_id'])) {
            return response()->json([
                'message' => "account_id is required for {$validated['type']} transactions.",
                'errors'  => ['account_id' => ['Required']],
            ], 422);
        }

        // If an account was given, it must be an active Assets-class account
        $account = null;
        if (!empty($validated['account_id'])) {
            $account = Account::find($validated['account_id']);
            if (!$account) {
                return response()->json(['message' => 'Account not found.'], 422);
            }
            if (strtolower($account->acc_class) !== 'assets') {
                return response()->json([
                    'message' => "Account '{$account->name}' is not an asset account — pick a bank/cash account.",
                ], 422);
            }
            if ($account->is_active === false) {
                return response()->json([
                    'message' => "Account '{$account->name}' is inactive.",
                ], 422);
            }
        }

        DB::beginTransaction();
        try {
            $voucherService = new VoucherService();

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
                    'system',
                    'owner_capital',
                    $txn->id,
                    $validated['date'],
                    "Owner Capital - {$owner->name}",
                    [
                        ['account_id' => (int) $validated['account_id'], 'debit' => $validated['amount'], 'credit' => 0],
                        ['account_id' => $capitalAcc,                    'debit' => 0,                    'credit' => $validated['amount']],
                    ]
                );
            } elseif ($validated['type'] === 'drawing') {
                $equityAcc = $voucherService->requireAccount("Owner's Equity");
                $voucherService->generateVoucher(
                    'system',
                    'owner_drawing',
                    $txn->id,
                    $validated['date'],
                    "Owner Drawing - {$owner->name}",
                    [
                        ['account_id' => $equityAcc,                     'debit' => $validated['amount'], 'credit' => 0],
                        ['account_id' => (int) $validated['account_id'], 'debit' => 0,                    'credit' => $validated['amount']],
                    ]
                );
            } elseif ($validated['type'] === 'profit_distribution') {
                // Equity-only credit to the owner
                $retained = $voucherService->requireAccount('Retained Earnings');
                $equity   = $voucherService->requireAccount("Owner's Equity");

                $voucherService->generateVoucher(
                    'system',
                    'profit_distribution',
                    $txn->id,
                    $validated['date'],
                    "Profit Distribution - {$owner->name}",
                    [
                        ['account_id' => $retained, 'debit' => $validated['amount'], 'credit' => 0],
                        ['account_id' => $equity,   'debit' => 0,                    'credit' => $validated['amount']],
                    ]
                );
            }

            DB::commit();
            return response()->json($txn->load('account'), 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    /**
     * Distribute profit to all active owners by share percentage.
     *
     * POST /admin/owners/distribute-profit
     * Body:
     *   profit     : float   (required)
     *   account_id : int     (optional — if set, cash is paid out from this account
     *                         after offsetting any owner debt)
     *   date       : string  (optional)
     *   notes      : string  (optional)
     *
     * Without `account_id` → equity-only (Dr Retained Earnings / Cr Owner's Equity)
     * With    `account_id` → equity split + per-owner cash payout, debt-offset first
     */
    public function distributeProfit(Request $request)
    {
        $validated = $request->validate([
            'profit'     => 'required|numeric|min:0.01',
            'account_id' => 'nullable|exists:accounts,id',
            'date'       => 'nullable|date',
            'notes'      => 'nullable|string|max:255',
        ]);

        try {
            if (!empty($validated['account_id'])) {
                $result = $this->ownerService->distributeProfitWithPayout(
                    (float) $validated['profit'],
                    (int) $validated['account_id'],
                    $validated['date'] ?? null,
                    $validated['notes'] ?? null,
                );

                return response()->json([
                    'message'           => 'Profit distributed and cash paid out.',
                    'distributed'       => $result['distributed'],
                    'paid_out'          => $result['paid_out'],
                    'offset'            => $result['offset'],
                    'total'             => $result['total_distributed'],
                    'total_paid_out'    => $result['total_paid_out'],
                    'total_offset'      => $result['total_offset'],
                ]);
            }

            $distributed = $this->ownerService->distributeProfit(
                (float) $validated['profit'],
                $validated['date'] ?? null,
                $validated['notes'] ?? null,
            );

            return response()->json([
                'message'     => 'Profit distributed (equity only — no cash moved).',
                'distributed' => $distributed,
                'total'       => array_sum($distributed),
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
