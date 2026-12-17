<?php

namespace App\Services;

use App\Models\Owner;
use Illuminate\Support\Facades\DB;

class OwnerService
{
    public function __construct(private VoucherService $voucherService) {}

    /**
     * Distribute profit — equity-only. Records each owner's share as a
     * profit_distribution transaction (no cash moves).
     *
     * The owner's balance becomes positive (business owes them more) —
     * withdrawals later are handled separately.
     *
     * @param  float       $profit
     * @param  string|null $date
     * @param  string|null $notes
     * @return array<string, float>
     */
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
                "Owners' shares total %.2f%% — must equal 100%% before distribution.",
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
                    $amount = round($profit - $sum, 2);
                }
                if ($amount <= 0) continue;

                $txn = $owner->transactions()->create([
                    'type'   => 'profit_distribution',
                    'amount' => $amount,
                    'date'   => $date,
                    'notes'  => $notes,
                ]);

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

    /**
     * Distribute profit AND immediately pay each owner out of the given
     * cash/bank account.
     *
     * Per owner:
     *   1. Credit the profit share (Dr Retained Earnings / Cr Owner's Equity)
     *   2. Deduct any balance the owner already owes the business
     *   3. Pay the remaining share as cash out of the chosen account
     *      (Dr Owner's Equity / Cr <cash/bank account>)
     *      + a `drawing` transaction on the owner ledger
     *
     * @param  float  $profit
     * @param  int    $accountId       Asset account to pay from
     * @param  string|null $date
     * @param  string|null $notes
     * @return array{
     *   distributed: array<string, float>,
     *   paid_out:    array<string, float>,
     *   offset:      array<string, float>,
     *   total_distributed: float,
     *   total_paid_out:    float,
     *   total_offset:      float
     * }
     */
    public function distributeProfitWithPayout(
        float $profit,
        int $accountId,
        ?string $date = null,
        ?string $notes = null
    ): array {
        if ($profit <= 0) {
            throw new \RuntimeException('Profit must be greater than 0 to distribute.');
        }

        $account = \App\Models\Account::find($accountId);
        if (!$account) {
            throw new \RuntimeException("Account #{$accountId} not found.");
        }
        if (strtolower($account->acc_class) !== 'assets') {
            throw new \RuntimeException("Account '{$account->name}' is not an Assets account — pick a bank/cash account.");
        }
        if ($account->is_active === false) {
            throw new \RuntimeException("Account '{$account->name}' is inactive.");
        }

        $owners = Owner::where('is_active', true)->get();
        if ($owners->isEmpty()) {
            throw new \RuntimeException('No active owners found.');
        }

        $totalShare = (float) $owners->sum('share_percentage');
        if (abs($totalShare - 100) > 0.01) {
            throw new \RuntimeException(sprintf(
                "Owners' shares total %.2f%% — must equal 100%% before distribution.",
                $totalShare
            ));
        }

        $date  ??= now()->toDateString();
        $notes ??= 'Automatic profit distribution + payout';

        $retained = $this->voucherService->requireAccount('Retained Earnings');
        $equity   = $this->voucherService->requireAccount("Owner's Equity");

        $distributed   = [];
        $paidOut       = [];
        $offset        = [];
        $sumDistributed = 0.0;
        $sumPaidOut     = 0.0;
        $sumOffset      = 0.0;

        DB::transaction(function () use (
            $owners,
            $profit,
            $accountId,
            $date,
            $notes,
            $retained,
            $equity,
            &$distributed,
            &$paidOut,
            &$offset,
            &$sumDistributed,
            &$sumPaidOut,
            &$sumOffset
        ) {
            $count = $owners->count();
            $index = 0;

            foreach ($owners as $owner) {
                $index++;
                $share = round($profit * ((float) $owner->share_percentage / 100), 2);

                if ($index === $count) {
                    $share = round($profit - $sumDistributed, 2);
                }
                if ($share <= 0) continue;

                // ─── 1. Credit the profit share (equity) ───────────────
                $profitTxn = $owner->transactions()->create([
                    'type'   => 'profit_distribution',
                    'amount' => $share,
                    'date'   => $date,
                    'notes'  => $notes,
                ]);

                $this->voucherService->generateVoucher(
                    'system',
                    'profit_distribution',
                    $profitTxn->id,
                    $date,
                    "Profit Distribution - {$owner->name}",
                    [
                        ['account_id' => $retained, 'debit' => $share, 'credit' => 0],
                        ['account_id' => $equity,   'debit' => 0,      'credit' => $share],
                    ]
                );

                $distributed[$owner->name] = $share;
                $sumDistributed += $share;

                // ─── 2. Figure out how much cash to actually pay out ───
                // Reload balance after the profit_distribution above
                $owner->refresh();
                $balance = (float) $owner->balance;

                // If the owner OWES the business (negative balance), offset it
                $owesBusiness = $balance < 0 ? abs($balance) : 0.0;

                $offsetAmount = min($share, $owesBusiness);
                $cashOut      = round($share - $offsetAmount, 2);

                if ($offsetAmount > 0) {
                    // The profit share already increased the owner's balance
                    // (added +share), and paying out would reduce it.
                    // If we skip the payout entirely because they owe us,
                    // the balance naturally recovers by that amount.
                    $offset[$owner->name] = $offsetAmount;
                    $sumOffset += $offsetAmount;
                }

                if ($cashOut > 0) {
                    // Record the drawing (owner took cash out)
                    $drawingTxn = $owner->transactions()->create([
                        'type'   => 'drawing',
                        'amount' => $cashOut,
                        'date'   => $date,
                        'notes'  => "Cash payout — profit distribution ({$date})",
                    ]);

                    // Voucher: Dr Owner's Equity / Cr Cash-Account
                    $this->voucherService->generateVoucher(
                        'system',
                        'owner_profit_payout',
                        $drawingTxn->id,
                        $date,
                        "Profit Payout - {$owner->name}",
                        [
                            ['account_id' => $equity,    'debit' => $cashOut, 'credit' => 0],
                            ['account_id' => $accountId, 'debit' => 0,        'credit' => $cashOut],
                        ]
                    );

                    $paidOut[$owner->name] = $cashOut;
                    $sumPaidOut += $cashOut;
                } else {
                    $paidOut[$owner->name] = 0;
                }
            }
        });

        return [
            'distributed'       => $distributed,
            'paid_out'          => $paidOut,
            'offset'            => $offset,
            'total_distributed' => round($sumDistributed, 2),
            'total_paid_out'    => round($sumPaidOut, 2),
            'total_offset'      => round($sumOffset, 2),
        ];
    }

    public function canSetShare(?int $excludingOwnerId, float $newShare): bool
    {
        $others = (float) Owner::when($excludingOwnerId, fn($q) => $q->where('id', '!=', $excludingOwnerId))
            ->sum('share_percentage');
        return ($others + $newShare) <= 100.0001;
    }

    public function assertCanSetShare(?int $excludingOwnerId, float $newShare): void
    {
        if ($newShare < 0 || $newShare > 100) {
            throw new \RuntimeException('Share percentage must be between 0 and 100.');
        }

        $others = (float) Owner::when($excludingOwnerId, fn($q) => $q->where('id', '!=', $excludingOwnerId))
            ->sum('share_percentage');

        $newTotal = $others + $newShare;
        if ($newTotal > 100.0001) {
            throw new \RuntimeException(sprintf(
                'Other owners already hold %.2f%%. Adding %.2f%% would make %.2f%% — cannot exceed 100%%.',
                $others,
                $newShare,
                $newTotal
            ));
        }
    }
}
