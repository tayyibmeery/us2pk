<?php

namespace App\Services;

use App\Models\Owner;
use Illuminate\Support\Facades\DB;

class OwnerService
{
    public function __construct(private VoucherService $voucherService) {}

    public function distributeProfit(float $profit, ?string $date = null, ?string $notes = null): array
    {
        if ($profit <= 0) {
            throw new \RuntimeException('Profit must be greater than 0 to distribute.');
        }

        $owners = Owner::where('is_active', true)->get();
        if ($owners->isEmpty()) {
            throw new \RuntimeException('No active owners found.');
        }

        $totalShare = (float) $owners->sum('share_percentage');
        if (abs($totalShare - 100) > 0.01) {
            throw new \RuntimeException(sprintf(
                "Owners' shares total %.2f%% — must equal 100%% before distribution. Fix shares first.",
                $totalShare
            ));
        }

        $date  ??= now()->toDateString();
        $notes ??= 'Automatic profit distribution';

        $retained = $this->voucherService->requireAccount('Retained Earnings');
        $equity   = $this->voucherService->requireAccount("Owner's Equity");

        $distributed = [];
        $sum = 0.0;

        DB::transaction(function () use ($owners, $profit, $date, $notes, $retained, $equity, &$distributed, &$sum) {
            $count = $owners->count();
            $index = 0;

            foreach ($owners as $owner) {
                $index++;
                $amount = round($profit * ((float) $owner->share_percentage / 100), 2);

                if ($index === $count) {
                    $amount = round($profit - $sum, 2);   // absorb rounding
                }
                if ($amount <= 0) continue;

                $txn = $owner->transactions()->create([
                    'type'   => 'profit_distribution',
                    'amount' => $amount,
                    'date'   => $date,
                    'notes'  => $notes,
                ]);

                // ✅ Real voucher — Retained Earnings → Owner's Equity
                $this->voucherService->generateVoucher(
                    'system',
                    'profit_distribution',
                    $txn->id,
                    $date,
                    "Profit Distribution - {$owner->name}",
                    [
                        ['account_id' => $retained, 'debit' => $amount, 'credit' => 0],
                        ['account_id' => $equity,   'debit' => 0,       'credit' => $amount],
                    ]
                );

                $distributed[$owner->name] = $amount;
                $sum += $amount;
            }
        });

        return $distributed;
    }

    public function canSetShare(?int $excludingOwnerId, float $newShare): bool
    {
        $others = (float) Owner::when($excludingOwnerId, fn ($q) => $q->where('id', '!=', $excludingOwnerId))
            ->sum('share_percentage');
        return ($others + $newShare) <= 100.0001;
    }

    public function assertCanSetShare(?int $excludingOwnerId, float $newShare): void
    {
        if ($newShare < 0 || $newShare > 100) {
            throw new \RuntimeException('Share percentage must be between 0 and 100.');
        }

        $others = (float) Owner::when($excludingOwnerId, fn ($q) => $q->where('id', '!=', $excludingOwnerId))
            ->sum('share_percentage');

        $newTotal = $others + $newShare;
        if ($newTotal > 100.0001) {
            throw new \RuntimeException(sprintf(
                'Other owners already hold %.2f%%. Adding %.2f%% would make %.2f%% — cannot exceed 100%%.',
                $others, $newShare, $newTotal
            ));
        }
    }
}