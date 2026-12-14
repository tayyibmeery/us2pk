<?php

namespace App\Services;

use App\Models\Voucher;
use App\Models\VoucherDetail;
use App\Models\Account;
use App\Models\PaymentMethod;
use App\Models\ShipmentPayment;
use Illuminate\Support\Facades\DB;
use App\Models\AppSetting;

class VoucherService
{
    public function generateVoucherNumber(): string
    {
        $last = Voucher::withTrashed()
            ->where('voucher_no', 'like', 'VR-%')
            ->orderByRaw('CAST(SUBSTRING(voucher_no, 4) AS UNSIGNED) DESC')
            ->first();
        $nextId = $last ? intval(substr($last->voucher_no, 3)) + 1 : 1;
        return 'VR-' . $nextId;
    }

    public function generateVoucher($source, $referenceType, $referenceId, $date, $description, array $entries, $approved = true)
    {
        foreach ($entries as $i => $entry) {
            if (!isset($entry['account_id'])) {
                throw new \Exception("Entry at index {$i} is missing 'account_id'");
            }
            $entries[$i]['debit']  = $entry['debit']  ?? 0;
            $entries[$i]['credit'] = $entry['credit'] ?? 0;
        }

        $totalDebit  = array_sum(array_column($entries, 'debit'));
        $totalCredit = array_sum(array_column($entries, 'credit'));

        if (round($totalDebit, 2) !== round($totalCredit, 2)) {
            throw new \Exception("Voucher not balanced: Dr {$totalDebit} / Cr {$totalCredit}");
        }

        return DB::transaction(function () use ($source, $referenceType, $referenceId, $date, $description, $entries, $approved) {
            $voucher = Voucher::create([
                'voucher_no'     => $this->generateVoucherNumber(),
                'date'           => $date,
                'description'    => $description,
                'is_active'      => true,
                'approved'       => $approved,
                'is_deleted'     => false,
                'source'         => $source,
                'reference_type' => $referenceType,
                'reference_id'   => $referenceId,
                'created_by'     => auth()->id(),
                'approved_by'    => $approved ? auth()->id() : null,
            ]);

            foreach ($entries as $entry) {
                if (($entry['debit'] ?? 0) == 0 && ($entry['credit'] ?? 0) == 0) continue;
                VoucherDetail::create([
                    'voucher_id'  => $voucher->id,
                    'account_id'  => $entry['account_id'],
                    'debit'       => $entry['debit'] ?? 0,
                    'credit'      => $entry['credit'] ?? 0,
                    'description' => $entry['description'] ?? null,
                ]);
            }
            return $voucher;
        });
    }

    public function requireAccount(string $name): int
    {
        $id = Account::where('name', $name)->value('id');
        if (!$id) {
            throw new \RuntimeException(
                "Account '{$name}' not found. Create it under Admin → Accounts before posting vouchers."
            );
        }
        return (int) $id;
    }

    private function voucherExists(string $refType, $refId): bool
    {
        return Voucher::where('reference_type', $refType)
            ->where('reference_id', $refId)
            ->where('is_deleted', false)
            ->exists();
    }

    private function requireCourierReceivable($shipment): int
    {
        $courierName = $shipment->localCourier?->name
            ?? $shipment->local_courier?->name
            ?? null;

        if (!$courierName) {
            throw new \RuntimeException(
                'Shipment has no local courier set — assign one before recording COD.'
            );
        }

        $accountName = "COD Receivable - {$courierName}";
        $existing = Account::where('name', $accountName)->first();
        if ($existing) return (int) $existing->id;

        $account = Account::create([
            'name'          => $accountName,
            'acc_class'     => 'Assets',
            'nature'        => 'Debit',
            'ownership'     => 'US2PK',
            'pandlcategory' => 'None',
            'is_active'     => true,
        ]);
        $account->code = 'AC-' . str_pad($account->id, 4, '0', STR_PAD_LEFT);
        $account->save();

        return (int) $account->id;
    }

    // ─── Shipment vouchers ─────────────────────────────────────────────

    public function syncShipmentVouchers($shipment): array
    {
        $created = [];
        if ($v = $this->generateShipmentPurchaseVoucher($shipment)) $created[] = $v;
        if ($shipment->date_delivered) {
            if ($v = $this->generateDeliveryRevenueVoucher($shipment)) $created[] = $v;
            if ($v = $this->generateDeliveryCOGSVoucher($shipment)) $created[] = $v;
        }
        return $created;
    }

    /**
     * Company purchase voucher.
     * ALWAYS uses the account configured in Business Settings — never the
     * customer-advance account on the shipment (that one is reserved for
     * where the customer's payment landed).
     */
    public function generateShipmentPurchaseVoucher($shipment): ?Voucher
    {
        if ($shipment->bought_by !== 'By Company' || (float) $shipment->item_value_pkr <= 0) return null;
        if ($this->voucherExists('shipment_purchase', $shipment->id)) return null;

        $inventory = $this->requireAccount('Inventory');

        $payoutAccount = AppSetting::get('item_purchase_account_id');
        if (!$payoutAccount) {
            throw new \RuntimeException(
                'No item purchase account set. Configure it in Admin → Business Settings.'
            );
        }

        $amount     = (float) $shipment->item_value_pkr;
        $payoutName = Account::whereKey($payoutAccount)->value('name') ?? 'Account';

        return $this->generateVoucher(
            'system',
            'shipment_purchase',
            $shipment->id,
            $shipment->created_at->toDateString(),
            "Company Purchased Items - Purchase for {$shipment->shipment_code} from {$payoutName}",
            [
                ['account_id' => $inventory,     'debit' => $amount, 'credit' => 0],
                ['account_id' => $payoutAccount, 'debit' => 0,       'credit' => $amount],
            ]
        );
    }

    public function generateDeliveryRevenueVoucher($shipment): ?Voucher
    {
        if (!$shipment->date_delivered) return null;

        $itemValue       = (float) $shipment->item_value_pkr;
        $shippingRevenue = (float) $shipment->company_charges;
        $total           = $itemValue + $shippingRevenue;

        // ✅ NULL-safe: NULL payment_method = regular payment (from the new flow)
        $advance = (float) $shipment->payments()
            ->where(function ($q) {
                $q->whereNull('payment_method')
                    ->orWhere('payment_method', '!=', 'Cash on Delivery');
            })
            ->where('amount', '>', 0)
            ->sum('amount');

        $codAmount = max(0, $total - $advance);

        $itemSales       = $this->requireAccount('Item Sales');
        $shippingRev     = $this->requireAccount('Revenue - Shipping');
        $customerAdvance = $this->requireAccount('Customer Advances');
        $codReceivable   = $this->requireCourierReceivable($shipment);

        $entries = [];
        if ($advance > 0) {
            $entries[] = ['account_id' => $customerAdvance, 'debit' => $advance,   'credit' => 0, 'description' => "Advance applied for {$shipment->shipment_code}"];
        }
        if ($codAmount > 0) {
            $entries[] = ['account_id' => $codReceivable,   'debit' => $codAmount, 'credit' => 0, 'description' => "COD to collect for {$shipment->shipment_code}"];
        }
        if ($itemValue > 0) {
            $entries[] = ['account_id' => $itemSales,       'debit' => 0,          'credit' => $itemValue,       'description' => "Item sales for {$shipment->shipment_code}"];
        }
        if ($shippingRevenue > 0) {
            $entries[] = ['account_id' => $shippingRev,     'debit' => 0,          'credit' => $shippingRevenue, 'description' => "Shipping revenue for {$shipment->shipment_code}"];
        }

        $existingVoucher = Voucher::where('reference_type', 'shipment_delivery_revenue')
            ->where('reference_id', $shipment->id)
            ->where('is_deleted', false)
            ->first();

        if ($existingVoucher) {
            $curAdv = (float) $existingVoucher->details()->where('account_id', $customerAdvance)->sum('debit');
            $curCod = (float) $existingVoucher->details()->where('account_id', $codReceivable)->sum('debit');
            if (round($curAdv, 2) === round($advance, 2) && round($curCod, 2) === round($codAmount, 2)) {
                return $existingVoucher;
            }
            $existingVoucher->details()->delete();
            foreach ($entries as $e) {
                VoucherDetail::create([
                    'voucher_id'  => $existingVoucher->id,
                    'account_id'  => $e['account_id'],
                    'debit'       => $e['debit'] ?? 0,
                    'credit'      => $e['credit'] ?? 0,
                    'description' => $e['description'] ?? null,
                ]);
            }
            return $existingVoucher;
        }

        return $this->generateVoucher(
            'system',
            'shipment_delivery_revenue',
            $shipment->id,
            $shipment->date_delivered->toDateString(),
            "Revenue Recognition on Delivery for {$shipment->shipment_code}",
            $entries
        );
    }

    public function generateDeliveryCOGSVoucher($shipment): ?Voucher
    {
        if (!$shipment->date_delivered || $shipment->bought_by !== 'By Company' || (float) $shipment->item_value_pkr <= 0) return null;
        if ($this->voucherExists('shipment_delivery_cost', $shipment->id)) return null;

        $cogs      = $this->requireAccount('Cost of Sales - Items');
        $inventory = $this->requireAccount('Inventory');
        $amount    = (float) $shipment->item_value_pkr;

        return $this->generateVoucher(
            'system',
            'shipment_delivery_cost',
            $shipment->id,
            $shipment->date_delivered->toDateString(),
            "Company Purchased Items - Cost Recognition for {$shipment->shipment_code}",
            [
                ['account_id' => $cogs,      'debit' => $amount, 'credit' => 0],
                ['account_id' => $inventory, 'debit' => 0,       'credit' => $amount],
            ]
        );
    }

    public function generateDeliveryChargeVoucher($shipment): ?Voucher
    {
        $amount        = (float) $shipment->delivery_charges;
        $expense       = $this->requireAccount('Local Delivery Expense');
        $codReceivable = $this->requireCourierReceivable($shipment);

        $active = Voucher::where('reference_type', 'shipment_delivery_charge')
            ->where('reference_id', $shipment->id)
            ->where('is_deleted', false)
            ->get();

        if ($amount <= 0) {
            foreach ($active as $v) {
                $currentDebit = (float) $v->details()->where('account_id', $expense)->sum('debit');
                if ($currentDebit <= 0) {
                    $v->is_deleted = true;
                    $v->save();
                    continue;
                }

                $rev = $this->generateVoucher(
                    'system',
                    'reversal_shipment_delivery_charge',
                    $shipment->id,
                    now()->toDateString(),
                    "REVERSAL of {$v->voucher_no}",
                    [
                        ['account_id' => $expense,       'debit' => 0,             'credit' => $currentDebit],
                        ['account_id' => $codReceivable, 'debit' => $currentDebit, 'credit' => 0],
                    ]
                );
                $v->is_deleted = true;
                $v->save();
                if ($rev) {
                    $rev->is_deleted = true;
                    $rev->save();
                }
            }
            return null;
        }

        $courierName = $shipment->localCourier?->name ?? $shipment->local_courier?->name ?? 'Courier';

        foreach ($active as $v) {
            $currentDebit = (float) $v->details()->where('account_id', $expense)->sum('debit');
            if (round($currentDebit, 2) === round($amount, 2)) return $v;

            $rev = $this->generateVoucher(
                'system',
                'reversal_shipment_delivery_charge',
                $shipment->id,
                now()->toDateString(),
                "REVERSAL of {$v->voucher_no}",
                [
                    ['account_id' => $expense,       'debit' => 0,             'credit' => $currentDebit],
                    ['account_id' => $codReceivable, 'debit' => $currentDebit, 'credit' => 0],
                ]
            );
            $v->is_deleted = true;
            $v->save();
            if ($rev) {
                $rev->is_deleted = true;
                $rev->save();
            }
        }

        return $this->generateVoucher(
            'system',
            'shipment_delivery_charge',
            $shipment->id,
            now()->toDateString(),
            "Local Delivery Charge ({$courierName}) for {$shipment->shipment_code}",
            [
                ['account_id' => $expense,       'debit' => $amount, 'credit' => 0],
                ['account_id' => $codReceivable, 'debit' => 0,       'credit' => $amount],
            ]
        );
    }

    // ─── Payments ──────────────────────────────────────────────────────

    public function generatePaymentVoucher($shipment, $payment): ?Voucher
    {
        if ($this->voucherExists('shipment_payment', $payment->id)) return null;

        if (($payment->payment_method ?? '') === 'Cash on Delivery') {
            return $this->generateCODRemittanceVoucher($shipment, $payment);
        }

        $debitAccount = $payment->account_id
            ? (int) $payment->account_id
            : throw new \RuntimeException(
                'Payment has no account_id — pick the account the customer paid into.'
            );

        if ($shipment->date_delivered) {
            $creditAccount = $this->requireCourierReceivable($shipment);
            $desc = "Post-delivery payment of {$payment->amount} for {$shipment->shipment_code}";
        } else {
            $creditAccount = $this->requireAccount('Customer Advances');
            $desc = "Advance of {$payment->amount} received for {$shipment->shipment_code}";
        }

        $name = Account::whereKey($debitAccount)->value('name') ?? 'Account';

        return $this->generateVoucher(
            'system',
            'shipment_payment',
            $payment->id,
            $payment->payment_date,
            "{$desc} via {$name}",
            [
                ['account_id' => $debitAccount,  'debit' => $payment->amount, 'credit' => 0],
                ['account_id' => $creditAccount, 'debit' => 0,                 'credit' => $payment->amount],
            ]
        );
    }

    public function generateCODRemittanceVoucher($shipment, $payment): ?Voucher
    {
        if ($this->voucherExists('shipment_cod_remittance', $payment->id)) return null;

        $receiveInto = $payment->account_id
            ? (int) $payment->account_id
            : ($shipment->payment_account_id
                ? (int) $shipment->payment_account_id
                : throw new \RuntimeException(
                    'Pick the account the courier deposited COD into before recording the remittance.'
                ));

        $codReceivable = $this->requireCourierReceivable($shipment);

        $alreadyApplied = Voucher::where('reference_type', 'shipment_cod_remittance')
            ->whereIn('reference_id', function ($q) use ($shipment) {
                $q->select('id')->from('shipment_payments')->where('shipment_id', $shipment->id);
            })
            ->where('reference_id', '!=', $payment->id)
            ->where('is_deleted', false)
            ->exists();

        $fee  = $alreadyApplied ? 0 : (float) $shipment->delivery_charges;
        $net  = max(0, (float) $payment->amount - $fee);
        $name = Account::whereKey($receiveInto)->value('name') ?? 'Account';

        return $this->generateVoucher(
            'system',
            'shipment_cod_remittance',
            $payment->id,
            $payment->payment_date,
            "COD Remittance of {$net} for {$shipment->shipment_code} → {$name}",
            [
                ['account_id' => $receiveInto,   'debit' => $net, 'credit' => 0,   'description' => "COD deposit into {$name}"],
                ['account_id' => $codReceivable, 'debit' => 0,   'credit' => $net, 'description' => "COD settled"],
            ]
        );
    }

    public function reversePaymentVoucher($payment): void
    {
        $vouchers = Voucher::whereIn('reference_type', ['shipment_payment', 'shipment_cod_remittance'])
            ->where('reference_id', $payment->id)
            ->where('is_deleted', false)
            ->get();

        if (($payment->payment_method ?? '') === 'Cash on Delivery') {
            $otherCod = ShipmentPayment::where('shipment_id', $payment->shipment_id)
                ->where('id', '!=', $payment->id)
                ->where('payment_method', 'Cash on Delivery')
                ->exists();

            if (!$otherCod) {
                foreach (
                    Voucher::where('reference_type', 'shipment_delivery_charge')
                        ->where('reference_id', $payment->shipment_id)
                        ->where('is_deleted', false)
                        ->get() as $cv
                ) {
                    $already = Voucher::where('reference_type', 'reversal_shipment_delivery_charge')
                        ->where('reference_id', $payment->shipment_id)
                        ->where('description', 'LIKE', "%REVERSAL of {$cv->voucher_no}%")
                        ->exists();
                    if (!$already) $vouchers->push($cv);
                }
            }
        }

        foreach ($vouchers as $v) {
            $already = Voucher::where('reference_type', 'reversal_' . $v->reference_type)
                ->where('reference_id', $v->reference_id)
                ->where('description', 'LIKE', "%REVERSAL of {$v->voucher_no}%")
                ->exists();

            if ($already) {
                $v->is_deleted = true;
                $v->save();
                continue;
            }

            $entries = [];
            foreach ($v->details as $d) {
                if ($d->debit > 0)  $entries[] = ['account_id' => $d->account_id, 'debit' => 0, 'credit' => $d->debit];
                if ($d->credit > 0) $entries[] = ['account_id' => $d->account_id, 'debit' => $d->credit, 'credit' => 0];
            }
            if (empty($entries)) continue;

            $rev = $this->generateVoucher('system', 'reversal_' . $v->reference_type, $v->reference_id, now()->toDateString(), "REVERSAL of {$v->voucher_no}", $entries);
            $v->is_deleted = true;
            $v->save();
            if ($rev) {
                $rev->is_deleted = true;
                $rev->save();
            }
        }
    }

    // ─── Consolidation ─────────────────────────────────────────────────

    public function generateConsolidationCostVoucher($consolidation, $existingVoucher = null): ?Voucher
    {
        $creditor = $this->requireAccount('Consolidation Creditors');
        $fallbackCredit = $creditor;

        $entries = [];
        $total   = 0;

        $customs = (float) ($consolidation->customs_duty ?? 0);
        if ($customs > 0) {
            $expense   = $this->requireAccount('Customs Duty');
            $creditId  = $consolidation->customs_duty_account_id
                ? (int) $consolidation->customs_duty_account_id
                : $fallbackCredit;
            $creditAcc = Account::find($creditId);
            if (!$creditAcc) {
                throw new \RuntimeException("Consolidation customs_duty_account_id={$creditId} not found.");
            }
            if ($creditId !== $fallbackCredit && $creditAcc->acc_class !== 'Assets') {
                throw new \RuntimeException(
                    "Consolidation customs duty must be credited to an Assets account (got '{$creditAcc->name}')."
                );
            }

            $entries[] = ['account_id' => $expense,  'debit' => $customs, 'credit' => 0,       'description' => "Customs Duty for {$consolidation->consol_id}"];
            $entries[] = ['account_id' => $creditId, 'debit' => 0,       'credit' => $customs, 'description' => "Customs Duty paid from {$creditAcc->name}"];
            $total += $customs;
        }

        $other = (float) ($consolidation->ware_house_charges ?? 0)
            + (float) ($consolidation->sales_tax ?? 0)
            + (float) ($consolidation->income_tax ?? 0)
            + (float) ($consolidation->caa_charges ?? 0);

        if ($other > 0) {
            $expense   = $this->requireAccount('Warehouse Charges');
            $creditId  = $consolidation->other_charges_account_id
                ? (int) $consolidation->other_charges_account_id
                : $fallbackCredit;
            $creditAcc = Account::find($creditId);
            if (!$creditAcc) {
                throw new \RuntimeException("Consolidation other_charges_account_id={$creditId} not found.");
            }
            if ($creditId !== $fallbackCredit && $creditAcc->acc_class !== 'Assets') {
                throw new \RuntimeException(
                    "Consolidation other charges must be credited to an Assets account (got '{$creditAcc->name}')."
                );
            }

            $entries[] = ['account_id' => $expense,  'debit' => $other, 'credit' => 0,     'description' => "Other Charges for {$consolidation->consol_id}"];
            $entries[] = ['account_id' => $creditId, 'debit' => 0,     'credit' => $other, 'description' => "Other Charges paid from {$creditAcc->name}"];
            $total += $other;
        }

        if ($total <= 0) {
            if ($existingVoucher) {
                $existingVoucher->details()->delete();
                $existingVoucher->is_deleted = true;
                $existingVoucher->save();
            }
            return null;
        }

        if ($existingVoucher) {
            if (method_exists($existingVoucher, 'trashed') && $existingVoucher->trashed()) $existingVoucher->restore();
            $existingVoucher->details()->delete();
            foreach ($entries as $e) {
                VoucherDetail::create([
                    'voucher_id'  => $existingVoucher->id,
                    'account_id'  => $e['account_id'],
                    'debit'       => $e['debit']  ?? 0,
                    'credit'      => $e['credit'] ?? 0,
                    'description' => $e['description'] ?? null,
                ]);
            }
            $existingVoucher->date       = $consolidation->date_reached ?? now()->toDateString();
            $existingVoucher->is_deleted = false;
            $existingVoucher->save();
            return $existingVoucher;
        }

        return $this->generateVoucher(
            'system',
            'consolidation',
            $consolidation->id,
            $consolidation->date_reached ?? now()->toDateString(),
            "Costs for consolidation {$consolidation->consol_id}",
            $entries
        );
    }

    public function recordConsolidationPayment($consolidation, int $accountId, float $amount, ?string $date = null): ?Voucher
    {
        if ($amount <= 0) return null;

        $creditor = $this->requireAccount('Consolidation Creditors');
        $account  = Account::find($accountId);
        if (!$account) throw new \RuntimeException("Account ID {$accountId} not found.");
        if ($account->acc_class !== 'Assets') {
            throw new \RuntimeException("Account '{$account->name}' is not an asset account.");
        }

        return $this->generateVoucher(
            'system',
            'consolidation_payment',
            $consolidation->id,
            $date ?? now()->toDateString(),
            "Payment for consolidation {$consolidation->consol_id} from {$account->name}",
            [
                ['account_id' => $creditor,  'debit' => $amount, 'credit' => 0],
                ['account_id' => $accountId, 'debit' => 0,       'credit' => $amount],
            ]
        );
    }

    // ─── Damaged ────────────────────────────────────────────────────────

    public function generateDamagedShipmentVouchers($shipment, $wasDelivered = false): array
    {
        $created = [];

        if ($wasDelivered) {
            if (!$this->voucherExists('shipment_damage_revenue_reversal', $shipment->id)) {
                $itemSales   = $this->requireAccount('Item Sales');
                $shippingRev = $this->requireAccount('Revenue - Shipping');
                // Refund goes back to whatever account received the advance
                $refundFrom  = $shipment->payment_account_id
                    ? (int) $shipment->payment_account_id
                    : $this->requireAccount('Bank Account');
                $itemValue       = (float) $shipment->item_value_pkr;
                $shippingRevenue = (float) $shipment->company_charges;

                $v = $this->generateVoucher('system', 'shipment_damage_revenue_reversal', $shipment->id, now()->toDateString(), "Sales Return & Refund for {$shipment->shipment_code}", [
                    ['account_id' => $itemSales,   'debit' => $itemValue,       'credit' => 0],
                    ['account_id' => $shippingRev, 'debit' => $shippingRevenue, 'credit' => 0],
                    ['account_id' => $refundFrom,  'debit' => 0,                'credit' => $itemValue + $shippingRevenue],
                ]);
                if ($v) $created[] = $v;
            }

            if (!$this->voucherExists('shipment_damage_cogs_reversal', $shipment->id)) {
                $expense   = $this->requireAccount('Damaged Goods Expense');
                $cogs      = $this->requireAccount('Cost of Sales - Items');
                $itemValue = (float) $shipment->item_value_pkr;

                $v = $this->generateVoucher('system', 'shipment_damage_cogs_reversal', $shipment->id, now()->toDateString(), "COGS Reversal & Damage Loss for {$shipment->shipment_code}", [
                    ['account_id' => $expense, 'debit' => $itemValue, 'credit' => 0],
                    ['account_id' => $cogs,    'debit' => 0,          'credit' => $itemValue],
                ]);
                if ($v) $created[] = $v;
            }
        } else {
            $itemValue = (float) ($shipment->item_value_pkr ?? 0);
            if ($shipment->bought_by === 'By Company' && $itemValue > 0 && !$this->voucherExists('shipment_damage_writeoff', $shipment->id)) {
                $inventory = $this->requireAccount('Inventory');
                $expense   = $this->requireAccount('Damaged Goods Expense');
                $v = $this->generateVoucher('system', 'shipment_damage_writeoff', $shipment->id, now()->toDateString(), "Damaged inventory write-off for {$shipment->shipment_code}", [
                    ['account_id' => $expense,   'debit' => $itemValue, 'credit' => 0],
                    ['account_id' => $inventory, 'debit' => 0,          'credit' => $itemValue],
                ]);
                if ($v) $created[] = $v;
            }

            $advance = (float) ($shipment->received_amount ?? 0);
            if ($advance > 0 && !$this->voucherExists('shipment_refund', $shipment->id)) {
                $custAdvance = $this->requireAccount('Customer Advances');
                $refundFrom  = $shipment->payment_account_id
                    ? (int) $shipment->payment_account_id
                    : $this->requireAccount('Bank Account');
                $v = $this->generateVoucher('system', 'shipment_refund', $shipment->id, now()->toDateString(), "Advance refund for damaged shipment {$shipment->shipment_code}", [
                    ['account_id' => $custAdvance, 'debit' => $advance, 'credit' => 0],
                    ['account_id' => $refundFrom,  'debit' => 0,        'credit' => $advance],
                ]);
                if ($v) $created[] = $v;
            }
        }

        if (!$shipment->payments()->where('notes', 'Refund - Damaged shipment')->exists()) {
            $amount = $wasDelivered ? $shipment->total : $shipment->received_amount;
            if ($amount > 0) {
                $shipment->payments()->create([
                    'amount'           => -$amount,
                    'payment_date'     => now()->toDateString(),
                    'payment_method'   => null,
                    'account_id'       => $shipment->payment_account_id,
                    'reference_number' => null,
                    'notes'            => 'Refund - Damaged shipment',
                ]);
            }
        }

        $shipment->refresh();
        $shipment->recalcReceivedAmount();
        return $created;
    }

    public function reverseDamagedShipmentVouchers($shipment): void
    {
        $shipment->payments()->where('notes', 'Refund - Damaged shipment')->forceDelete();

        Voucher::where('reference_id', $shipment->id)
            ->whereIn('reference_type', ['shipment_damage_writeoff', 'shipment_refund', 'shipment_damage_revenue_reversal', 'shipment_damage_cogs_reversal'])
            ->get()
            ->each(function ($v) {
                $v->details()->delete();
                $v->forceDelete();
            });

        $shipment->refresh();
        $shipment->recalcReceivedAmount();
    }

    // ─── Soft delete / restore ─────────────────────────────────────────

    public function softDeleteShipmentVouchers($shipment): void
    {
        $ids = $shipment->payments()->withTrashed()->pluck('id')->toArray();
        Voucher::where(function ($q) use ($shipment) {
            $q->where('reference_type', 'like', 'shipment%')->where('reference_id', $shipment->id);
        })->orWhere(function ($q) use ($ids) {
            $q->whereIn('reference_type', ['shipment_payment', 'shipment_cod_remittance'])->whereIn('reference_id', $ids);
        })->delete();
    }

    public function restoreShipmentVouchers($shipment): void
    {
        $ids = $shipment->payments()->withTrashed()->pluck('id')->toArray();
        Voucher::onlyTrashed()->where(function ($q) use ($shipment) {
            $q->where('reference_type', 'like', 'shipment%')->where('reference_id', $shipment->id);
        })->orWhere(function ($q) use ($ids) {
            $q->whereIn('reference_type', ['shipment_payment', 'shipment_cod_remittance'])->whereIn('reference_id', $ids);
        })->restore();
    }

    // ─── Refresh helpers ───────────────────────────────────────────────

    public function refreshShipmentPurchaseVoucher($shipment): ?Voucher
    {
        $existing = Voucher::where('reference_type', 'shipment_purchase')
            ->where('reference_id', $shipment->id)
            ->where('is_deleted', false)
            ->first();

        if ($shipment->bought_by !== 'By Company' || (float) $shipment->item_value_pkr <= 0) {
            if ($existing) {
                $existing->details()->delete();
                $existing->is_deleted = true;
                $existing->save();
            }
            return null;
        }

        $inventory = $this->requireAccount('Inventory');
        $payout    = AppSetting::get('item_purchase_account_id');

        if (!$payout) {
            throw new \RuntimeException('No purchase account set — configure Business Settings.');
        }

        $amount = (float) $shipment->item_value_pkr;
        $name   = Account::whereKey($payout)->value('name') ?? 'Account';

        if ($existing) {
            $cur = (float) $existing->details()->where('account_id', $inventory)->sum('debit');
            if (round($cur, 2) === round($amount, 2)) return $existing;

            $existing->details()->delete();
            VoucherDetail::create(['voucher_id' => $existing->id, 'account_id' => $inventory, 'debit' => $amount, 'credit' => 0]);
            VoucherDetail::create(['voucher_id' => $existing->id, 'account_id' => $payout,    'debit' => 0,       'credit' => $amount]);
            $existing->description = "Company Purchased Items - Purchase for {$shipment->shipment_code} from {$name}";
            $existing->save();
            return $existing;
        }

        return $this->generateShipmentPurchaseVoucher($shipment);
    }

    public function refreshDeliveryCOGSVoucher($shipment): ?Voucher
    {
        if (!$shipment->date_delivered || $shipment->bought_by !== 'By Company' || (float) $shipment->item_value_pkr <= 0) return null;

        $cogs      = $this->requireAccount('Cost of Sales - Items');
        $inventory = $this->requireAccount('Inventory');
        $amount    = (float) $shipment->item_value_pkr;

        $existing = Voucher::where('reference_type', 'shipment_delivery_cost')
            ->where('reference_id', $shipment->id)
            ->where('is_deleted', false)
            ->first();

        if ($existing) {
            $cur = (float) $existing->details()->where('account_id', $cogs)->sum('debit');
            if (round($cur, 2) === round($amount, 2)) return $existing;

            $existing->details()->delete();
            VoucherDetail::create(['voucher_id' => $existing->id, 'account_id' => $cogs,      'debit' => $amount, 'credit' => 0]);
            VoucherDetail::create(['voucher_id' => $existing->id, 'account_id' => $inventory, 'debit' => 0,       'credit' => $amount]);
            $existing->save();
            return $existing;
        }

        return $this->generateDeliveryCOGSVoucher($shipment);
    }
}
