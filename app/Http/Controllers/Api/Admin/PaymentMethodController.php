<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use App\Models\Shipment;
use Illuminate\Http\Request;

class PaymentMethodController extends Controller
{
    public function index()
    {
        $methods = PaymentMethod::with('account')->orderBy('name')->paginate(20);
        return response()->json($methods);
    }

    public function store(Request $request)
    {
        $isCOD = $this->isCOD($request->input('name', ''));

        $validated = $request->validate([
            'name'       => 'required|string|unique:payment_methods',
            'account_id' => $isCOD
                ? 'nullable|exists:accounts,id'
                : 'required|exists:accounts,id',
            'status'     => 'boolean',
        ]);

        // Non-COD methods MUST point to an Assets-class account
        if (!$isCOD && !empty($validated['account_id'])) {
            $this->assertAssetAccount((int) $validated['account_id']);
        }

        $paymentMethod = PaymentMethod::create($validated);
        return response()->json($paymentMethod->load('account'), 201);
    }

    public function show(PaymentMethod $paymentMethod)
    {
        return response()->json($paymentMethod->load('account'));
    }

    public function update(Request $request, PaymentMethod $paymentMethod)
    {
        $name   = $request->input('name', $paymentMethod->name);
        $isCOD  = $this->isCOD($name);

        $validated = $request->validate([
            'name'       => 'sometimes|string|unique:payment_methods,name,' . $paymentMethod->id,
            'account_id' => $isCOD
                ? 'nullable|exists:accounts,id'
                : 'required|exists:accounts,id',
            'status'     => 'boolean',
        ]);

        if (!$isCOD && !empty($validated['account_id'])) {
            $this->assertAssetAccount((int) $validated['account_id']);
        }

        $paymentMethod->update($validated);
        return response()->json($paymentMethod->load('account'));
    }

    public function destroy(PaymentMethod $paymentMethod)
    {
        $used = Shipment::where('payment_method_id', $paymentMethod->id)->exists();
        if ($used) {
            return response()->json(['message' => 'Cannot delete because it is used in shipments.'], 422);
        }
        $paymentMethod->delete();
        return response()->json(['message' => 'Deleted successfully']);
    }

    private function isCOD(string $name): bool
    {
        $n = strtolower($name);
        return str_contains($n, 'cash on delivery') || str_contains($n, 'cod');
    }

    private function assertAssetAccount(int $accountId): void
    {
        $isAsset = \App\Models\Account::whereKey($accountId)->where('acc_class', 'Assets')->exists();
        if (!$isAsset) {
            abort(response()->json([
                'message' => 'Only Accounts with acc_class = "Assets" can be linked to a payment method.',
            ], 422));
        }
    }
}
