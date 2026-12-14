<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\Account;
use App\Services\VoucherService;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function index(Request $request)
    {
        $query = Account::query();
        if ($request->name) $query->where('name', 'like', "%{$request->name}%");
        if ($request->class) $query->where('acc_class', $request->class);
        if ($request->nature) $query->where('nature', $request->nature);
        if ($request->ownership) $query->where('ownership', $request->ownership);
        if ($request->pandlcategory) $query->where('pandlcategory', $request->pandlcategory);
        if ($request->status !== null) $query->where('is_active', $request->status);
        return response()->json($query->orderBy('name')->paginate(100));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:accounts',
            'acc_class' => ['required', Rule::in(['Assets', 'Liabilities', 'Equity', 'Income', 'Expense'])],
            'nature' => ['required', Rule::in(['Debit', 'Credit'])],
            'ownership' => ['required', Rule::in(['US2PK', 'Others'])],
            'pandlcategory' => ['required', Rule::in(['Revenue', 'Cost of Sales', 'Operating Expenses', 'Other Project Expenses', 'None'])],
            'is_active' => 'boolean',
        ]);

        $account = Account::create($validated);
        $account->code = 'AC-' . str_pad($account->id, 4, '0', STR_PAD_LEFT);
        $account->save();

        return response()->json($account, 201);
    }

    public function show(Account $account)
    {
        return response()->json($account->load('voucherDetails'));
    }

    public function update(Request $request, Account $account)
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255', Rule::unique('accounts')->ignore($account->id)],
            'acc_class' => ['sometimes', Rule::in(['Assets', 'Liabilities', 'Equity', 'Income', 'Expense'])],
            'nature' => ['sometimes', Rule::in(['Debit', 'Credit'])],
            'ownership' => ['sometimes', Rule::in(['US2PK', 'Others'])],
            'pandlcategory' => ['sometimes', Rule::in(['Revenue', 'Cost of Sales', 'Operating Expenses', 'Other Project Expenses', 'None'])],
            'is_active' => 'sometimes|boolean',
        ]);

        $account->update($validated);
        return response()->json($account);
    }

    public function destroy(Account $account)
    {
        if ($account->voucherDetails()->exists()) {
            return response()->json(['message' => 'Cannot delete account with voucher details'], 422);
        }
        $account->delete();
        return response()->json(['message' => 'Account deleted']);
    }

    /**
     * Move money between two real Asset accounts.
     * Creates one balanced, auto-approved voucher:
     *   Dr To-account    (money in)
     *   Cr From-account  (money out)
     */
    public function transfer(Request $request)
    {
        $validated = $request->validate([
            'from_account_id' => 'required|exists:accounts,id',
            'to_account_id'   => 'required|exists:accounts,id|different:from_account_id',
            'amount'          => 'required|numeric|min:0.01',
            'date'            => 'required|date',
            'reference'       => 'nullable|string|max:100',
            'notes'           => 'nullable|string',
        ]);

        $from = Account::find($validated['from_account_id']);
        $to   = Account::find($validated['to_account_id']);

        if (!$from || !$to) {
            return response()->json(['message' => 'One or both accounts not found.'], 404);
        }

        if (strtolower($from->acc_class) !== 'assets' || strtolower($to->acc_class) !== 'assets') {
            return response()->json([
                'message' => 'Both accounts must be Assets-class (bank, cash, wallet, …).',
            ], 422);
        }

        if (!$from->is_active || !$to->is_active) {
            return response()->json(['message' => 'Both accounts must be active.'], 422);
        }

        try {
            $description = "Transfer from {$from->name} to {$to->name}";
            if (!empty($validated['reference'])) {
                $description .= " — {$validated['reference']}";
            }
            if (!empty($validated['notes'])) {
                $description .= " ({$validated['notes']})";
            }

            $voucher = (new VoucherService())->generateVoucher(
                'manual',
                'account_transfer',
                null,
                $validated['date'],
                $description,
                [
                    [
                        'account_id'  => $to->id,
                        'debit'       => $validated['amount'],
                        'credit'      => 0,
                        'description' => "Transfer in from {$from->name}",
                    ],
                    [
                        'account_id'  => $from->id,
                        'debit'       => 0,
                        'credit'      => $validated['amount'],
                        'description' => "Transfer out to {$to->name}",
                    ],
                ]
            );

            return response()->json([
                'message' => "Transfer recorded. Voucher {$voucher->voucher_no} created.",
                'voucher' => [
                    'id'         => $voucher->id,
                    'voucher_no' => $voucher->voucher_no,
                    'date'       => $voucher->date,
                    'amount'     => $validated['amount'],
                    'from'       => $from->name,
                    'to'         => $to->name,
                ],
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to record transfer: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function toggleStatus(Account $account)
    {
        $account->is_active = !$account->is_active;
        $account->save();
        return response()->json(['message' => 'Status toggled']);
    }
}
