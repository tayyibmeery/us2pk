<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\ShipmentPayment;
use App\Models\PaymentMethod;
use App\Models\Debtor;
use App\ShipmentPaymentHelper;
use App\Services\VoucherService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ShipmentPaymentController extends Controller
{
    use ShipmentPaymentHelper;

    public function index(Shipment $shipment)
    {
        return response()->json($shipment->payments()->latest()->get());
    }

    public function store(Request $request, Shipment $shipment)
    {
        $validated = $request->validate([
            'amount'                 => 'required|numeric|min:0.01',
            'payment_date'           => 'required|date',
            'payment_method'         => 'nullable|string|max:100',
            'account_id'             => 'nullable|exists:accounts,id',
            'reference_number'       => 'nullable|string|max:100',
            'notes'                  => 'nullable|string',
            'actual_courier_charges' => 'nullable|numeric|min:0',
        ]);

        $isCOD = ($validated['payment_method'] ?? '') === 'Cash on Delivery';

        if ($isCOD && !$shipment->date_delivered) {
            return response()->json([
                'message' => 'COD can only be recorded after the shipment is Delivered.',
            ], 422);
        }

        // Non-COD payments MUST have an account
        if (!$isCOD) {
            if (empty($validated['account_id'])) {
                return response()->json([
                    'message' => 'account_id is required — select the account the customer paid into.',
                ], 422);
            }
            $acc = \App\Models\Account::find($validated['account_id']);
            if (!$acc || $acc->acc_class !== 'Assets') {
                return response()->json([
                    'message' => 'The selected account must be an Assets-class account.',
                ], 422);
            }
        }

        DB::beginTransaction();
        try {
            $voucherService = new VoucherService();

            if (
                $request->filled('actual_courier_charges')
                && $isCOD
                && !$shipment->hasActiveDeliveryChargeVoucher()
            ) {
                $shipment->update(['delivery_charges' => $validated['actual_courier_charges']]);
                $shipment->recalculateReceivable();
                $voucherService->generateDeliveryChargeVoucher($shipment->fresh(['localCourier', 'local_courier']));
            }

            $payment = $shipment->payments()->create([
                'amount'           => $validated['amount'],
                'payment_date'     => $validated['payment_date'],
                'payment_method'   => $isCOD ? 'Cash on Delivery' : null,
                'account_id'       => $validated['account_id'] ?? null,
                'reference_number' => $validated['reference_number'] ?? null,
                'notes'            => $validated['notes'] ?? null,
            ]);

            $this->updateShipmentReceivedAmount($shipment);
            $voucherService->generatePaymentVoucher($shipment, $payment);

            if ($shipment->date_delivered) {
                $voucherService->generateDeliveryRevenueVoucher($shipment);
            }

            DB::commit();
            return response()->json($payment, 201);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Payment store error: ' . $e->getMessage());
            return response()->json(['message' => 'Failed: ' . $e->getMessage()], 500);
        }
    }
    public function show(ShipmentPayment $payment)
    {
        return response()->json($payment);
    }

    public function update(Request $request, ShipmentPayment $payment)
    {
        $validated = $request->validate([
            'amount'                 => 'required|numeric|min:0.01',
            'payment_date'           => 'required|date',
            'payment_method'         => 'nullable|string|max:100',
            'account_id' => 'nullable|exists:accounts,id',
            'reference_number'       => 'nullable|string|max:100',
            'notes'                  => 'nullable|string',
            'actual_courier_charges' => 'nullable|numeric|min:0',
        ]);

        $shipment = $payment->shipment;
        $isCOD    = ($validated['payment_method'] ?? '') === 'Cash on Delivery';

        if ($isCOD && !$shipment->date_delivered) {
            return response()->json(['message' => 'COD payment can only be recorded after the shipment is Delivered.'], 422);
        }

        if (!$isCOD && !empty($validated['payment_method'])) {
            $check = $this->assertPaymentMethodIsValid($validated['payment_method']);
            if ($check !== true) return $check;
        }

        DB::beginTransaction();
        try {
            $voucherService = new VoucherService();
            $voucherService->reversePaymentVoucher($payment);

            if (
                $request->filled('actual_courier_charges')
                && $isCOD
                && !$shipment->hasActiveDeliveryChargeVoucher()
            ) {
                $shipment->update(['delivery_charges' => $validated['actual_courier_charges']]);
                $shipment->recalculateReceivable();
                $voucherService->generateDeliveryChargeVoucher($shipment->fresh(['localCourier', 'local_courier']));
            }

            $payment->update($validated);
            $this->updateShipmentReceivedAmount($shipment);

            $voucherService->generatePaymentVoucher($shipment, $payment);

            if ($shipment->date_delivered) {
                $voucherService->generateDeliveryRevenueVoucher($shipment);
            }

            DB::commit();
            return response()->json($payment);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Payment update error: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to update payment: ' . $e->getMessage()], 500);
        }
    }

    public function destroy(ShipmentPayment $payment)
    {
        DB::beginTransaction();
        try {
            $shipment = $payment->shipment;
            $voucherService = new VoucherService();

            $voucherService->reversePaymentVoucher($payment);
            $payment->delete();
            $this->updateShipmentReceivedAmount($shipment);

            if ($shipment && $shipment->date_delivered) {
                $voucherService->generateDeliveryRevenueVoucher($shipment);
            }

            DB::commit();
            return response()->json(['message' => 'Payment reversed successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Payment delete error: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to delete payment: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Ensures the payment method exists AND has a linked asset account.
     * Returns `true` on success, or a JsonResponse on failure.
     */
    private function assertPaymentMethodIsValid(string $name)
    {
        $pm = PaymentMethod::where('name', $name)->first();
        if (!$pm) {
            return response()->json([
                'message' => "Payment method '{$name}' does not exist. Create it under Admin → Payment Methods.",
            ], 422);
        }
        if (!$pm->account_id) {
            return response()->json([
                'message' => "Payment method '{$name}' has no linked asset account. Fix it under Admin → Payment Methods.",
            ], 422);
        }
        return true;
    }
}
