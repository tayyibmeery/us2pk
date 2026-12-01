<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Debtor;
use App\Models\Shipment;
use App\Models\ShipmentPayment;
use App\Models\User;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Admin dashboard.
 *
 * Every number here is computed from real records. There is no sample/fallback data:
 * when something has no records yet, the API returns zeros / empty arrays and the
 * frontend shows an empty state.
 *
 *  - Revenue / expenses / net profit  -> approved vouchers, grouped by account P&L category
 *                                        (the same rule ProfitLossController uses)
 *  - Shipments                        -> shipments table (created_at / date_delivered / status)
 *  - Receivables                      -> debtors table (balance > 0)
 *  - Payments received                -> shipment_payments table
 *
 * GET /admin/dashboard?months=3|6|12   (default 6)
 */
class DashboardController extends Controller
{
    private const PL_CATEGORIES = ['Revenue', 'Cost of Sales', 'Operating Expenses', 'Other Project Expenses'];

    public function index(Request $request)
    {
        try {
            $months = (int) $request->query('months', 6);
            if (!in_array($months, [3, 6, 12], true)) {
                $months = 6;
            }

            $start   = now()->startOfMonth()->subMonths($months - 1);
            $buckets = $this->monthBuckets($start, $months);
            $keys    = array_keys($buckets);
            $labels  = array_values($buckets);

            // ------------------------------------------------------------
            // FINANCE (approved vouchers -> revenue / expenses / net profit)
            // ------------------------------------------------------------
            $financeRows = DB::table('voucher_details as vd')
                ->join('vouchers as v', 'v.id', '=', 'vd.voucher_id')
                ->join('accounts as a', 'a.id', '=', 'vd.account_id')
                ->where('v.approved', true)
                ->where('v.is_deleted', false)
                ->whereNull('v.deleted_at')
                ->where('a.is_active', true)
                ->whereIn('a.pandlcategory', self::PL_CATEGORIES)
                ->whereDate('v.date', '>=', $start->toDateString())
                ->selectRaw('v.date as d, a.pandlcategory as cat, a.nature as nature, SUM(vd.debit) as debit, SUM(vd.credit) as credit')
                ->groupBy('v.date', 'a.pandlcategory', 'a.nature')
                ->get();

            $revenueByMonth  = array_fill_keys($keys, 0.0);
            $expensesByMonth = array_fill_keys($keys, 0.0);

            foreach ($financeRows as $row) {
                $key = Carbon::parse($row->d)->format('Y-m');
                if (!array_key_exists($key, $revenueByMonth)) {
                    continue;
                }
                $debit  = (float) $row->debit;
                $credit = (float) $row->credit;
                $amount = $row->nature === 'Debit' ? $debit - $credit : $credit - $debit;

                if ($row->cat === 'Revenue') {
                    $revenueByMonth[$key] += $amount;
                } else {
                    $expensesByMonth[$key] += $amount;
                }
            }

            $revenueSeries  = $this->round(array_values($revenueByMonth));
            $expensesSeries = $this->round(array_values($expensesByMonth));
            $profitSeries   = [];
            foreach ($revenueSeries as $i => $rev) {
                $profitSeries[] = round($rev - $expensesSeries[$i], 2);
            }

            $revenueTotal  = round(array_sum($revenueSeries), 2);
            $expensesTotal = round(array_sum($expensesSeries), 2);
            $profitTotal   = round($revenueTotal - $expensesTotal, 2);

            // ------------------------------------------------------------
            // SHIPMENT VOLUME (created vs delivered, per month)
            // ------------------------------------------------------------
            $createdRows = Shipment::query()
                ->where('created_at', '>=', $start)
                ->selectRaw('DATE(created_at) as d, COUNT(*) as c')
                ->groupBy(DB::raw('DATE(created_at)'))
                ->get();
            $createdSeries = $this->sumByMonth($createdRows, 'd', 'c', $keys);

            $deliveredRows = Shipment::query()
                ->whereNotNull('date_delivered')
                ->where('date_delivered', '>=', $start->toDateString())
                ->selectRaw('date_delivered as d, COUNT(*) as c')
                ->groupBy('date_delivered')
                ->get();
            $deliveredSeries = $this->sumByMonth($deliveredRows, 'd', 'c', $keys);

            // ------------------------------------------------------------
            // STATUS DISTRIBUTION
            // ------------------------------------------------------------
            $statusRows = Shipment::query()
                ->leftJoin('shipment_statuses as ss', 'ss.id', '=', 'shipments.shipment_status_id')
                ->selectRaw("COALESCE(ss.name, 'No status') as name, COUNT(*) as total")
                ->groupBy(DB::raw("COALESCE(ss.name, 'No status')"))
                ->orderByDesc('total')
                ->get();

            $statusLabels = [];
            $statusSeries = [];
            $totalShipments = 0;
            $deliveredTotal = 0;
            $issuesTotal    = 0;

            foreach ($statusRows as $row) {
                $count = (int) $row->total;
                $statusLabels[] = $row->name;
                $statusSeries[] = $count;
                $totalShipments += $count;

                if (strcasecmp($row->name, 'Delivered') === 0) {
                    $deliveredTotal += $count;
                } elseif ($this->isIssueStatus($row->name)) {
                    $issuesTotal += $count;
                }
            }
            $activeShipments = max(0, $totalShipments - $deliveredTotal - $issuesTotal);

            // ------------------------------------------------------------
            // DELIVERY PERFORMANCE (delivered inside the selected period)
            // ------------------------------------------------------------
            $delivered = Shipment::query()
                ->whereNotNull('date_delivered')
                ->where('date_delivered', '>=', $start->toDateString())
                ->get(['id', 'created_at', 'date_delivered', 'expected_delivery_date']);

            $rated = 0;
            $onTime = 0;
            $days = [];
            foreach ($delivered as $s) {
                if ($s->created_at && $s->date_delivered) {
                    $diff = $s->created_at->copy()->startOfDay()->diffInDays($s->date_delivered->copy()->startOfDay());
                    $days[] = (int) abs($diff);
                }
                if ($s->expected_delivery_date && $s->date_delivered) {
                    $rated++;
                    if ($s->date_delivered->copy()->startOfDay()->lte($s->expected_delivery_date->copy()->startOfDay())) {
                        $onTime++;
                    }
                }
            }
            $delivery = [
                'delivered'    => $delivered->count(),
                'rated'        => $rated,
                'on_time'      => $onTime,
                'on_time_rate' => $rated > 0 ? (int) round(($onTime / $rated) * 100) : null,
                'avg_days'     => count($days) ? round(array_sum($days) / count($days), 1) : null,
            ];

            // ------------------------------------------------------------
            // BUSINESS BY CITY (item value + company charges, excl. damaged/returned/cancelled)
            // ------------------------------------------------------------
            $cityRows = Shipment::query()
                ->join('users as u', 'u.id', '=', 'shipments.user_id')
                ->leftJoin('cities as c', 'c.id', '=', 'u.city_id')
                ->leftJoin('shipment_statuses as ss', 'ss.id', '=', 'shipments.shipment_status_id')
                ->where('shipments.created_at', '>=', $start)
                ->whereRaw("LOWER(COALESCE(ss.name, '')) NOT LIKE ?", ['%damaged%'])
                ->whereRaw("LOWER(COALESCE(ss.name, '')) NOT LIKE ?", ['%returned%'])
                ->whereRaw("LOWER(COALESCE(ss.name, '')) NOT LIKE ?", ['%cancel%'])
                ->selectRaw("COALESCE(c.city_name, 'Unassigned') as city, SUM(shipments.item_value_pkr + shipments.company_charges) as business, COUNT(*) as shipments_count")
                ->groupBy(DB::raw("COALESCE(c.city_name, 'Unassigned')"))
                ->orderByDesc('business')
                ->limit(6)
                ->get();

            // ------------------------------------------------------------
            // RECEIVABLES (debtors with an open balance)
            // ------------------------------------------------------------
            $unpaid = Debtor::where('balance', '>', 0)->get(['id', 'balance', 'created_at']);
            $outstanding = 0.0;
            $aging = [0.0, 0.0, 0.0, 0.0]; // 0-30, 31-60, 61-90, 90+ days
            foreach ($unpaid as $d) {
                $balance = (float) $d->balance;
                $outstanding += $balance;
                $age = $d->created_at ? (int) abs($d->created_at->diffInDays(now())) : 0;
                $bucket = $age <= 30 ? 0 : ($age <= 60 ? 1 : ($age <= 90 ? 2 : 3));
                $aging[$bucket] += $balance;
            }

            $topDebtors = Debtor::with('user:id,name,pcode')
                ->where('balance', '>', 0)
                ->orderByDesc('balance')
                ->limit(5)
                ->get()
                ->map(fn($d) => [
                    'id'          => $d->id,
                    'invoice_no'  => $d->invoice_no,
                    'customer'    => $d->user?->name ?? 'Unknown customer',
                    'pcode'       => $d->user?->pcode,
                    'balance'     => (float) $d->balance,
                    'shipment_id' => $d->shipment_id,
                ])
                ->values();

            // ------------------------------------------------------------
            // PAYMENTS RECEIVED (per month)
            // ------------------------------------------------------------
            $paymentRows = ShipmentPayment::query()
                ->where('payment_date', '>=', $start->toDateString())
                ->selectRaw('payment_date as d, SUM(amount) as t')
                ->groupBy('payment_date')
                ->get();
            $paymentSeries = $this->sumByMonth($paymentRows, 'd', 't', $keys);

            // ------------------------------------------------------------
            // CUSTOMERS
            // ------------------------------------------------------------
            $customers = User::where('role', 'user')->count();
            $newCustomers = User::where('role', 'user')
                ->where('created_at', '>=', now()->startOfMonth())
                ->count();

            // ------------------------------------------------------------
            // RECENT ACTIVITY (vouchers, shipments, payments)
            // ------------------------------------------------------------
            $activities = collect();

            Voucher::with('creator:id,name')
                ->where('is_deleted', false)
                ->latest()
                ->limit(5)
                ->get()
                ->each(function ($v) use ($activities) {
                    $activities->push([
                        'key'        => 'voucher-' . $v->id,
                        'type'       => 'voucher',
                        'message'    => $v->description ?: "Voucher {$v->voucher_no} created",
                        'user'       => $v->creator?->name ?? 'System',
                        'created_at' => $v->created_at?->toIso8601String(),
                        'ts'         => $v->created_at?->timestamp ?? 0,
                    ]);
                });

            Shipment::with('user:id,name')
                ->latest()
                ->limit(5)
                ->get()
                ->each(function ($s) use ($activities) {
                    $activities->push([
                        'key'        => 'shipment-' . $s->id,
                        'type'       => 'shipment',
                        'message'    => "New shipment {$s->shipment_code} created",
                        'user'       => $s->user?->name ?? 'Unknown customer',
                        'created_at' => $s->created_at?->toIso8601String(),
                        'ts'         => $s->created_at?->timestamp ?? 0,
                    ]);
                });

            ShipmentPayment::with('shipment.user:id,name')
                ->latest()
                ->limit(5)
                ->get()
                ->each(function ($p) use ($activities) {
                    $code = $p->shipment?->shipment_code;
                    $amount = number_format((float) $p->amount, 0);
                    $activities->push([
                        'key'        => 'payment-' . $p->id,
                        'type'       => 'payment',
                        'message'    => 'Payment of Rs ' . $amount . ($code ? " recorded for {$code}" : ' recorded')
                            . ($p->payment_method ? " ({$p->payment_method})" : ''),
                        'user'       => $p->shipment?->user?->name ?? 'Unknown customer',
                        'created_at' => $p->created_at?->toIso8601String(),
                        'ts'         => $p->created_at?->timestamp ?? 0,
                    ]);
                });

            $recentActivities = $activities
                ->sortByDesc('ts')
                ->take(10)
                ->map(function ($a) {
                    unset($a['ts']);
                    return $a;
                })
                ->values();

            // ------------------------------------------------------------
            // RESPONSE
            // ------------------------------------------------------------
            return response()->json([
                'generated_at' => now()->toIso8601String(),
                'months'       => $months,
                'labels'       => $labels,

                'kpis' => [
                    'revenue' => array_merge(
                        ['value' => $revenueTotal, 'series' => $revenueSeries],
                        $this->trend($revenueSeries)
                    ),
                    'expenses' => [
                        'value'  => $expensesTotal,
                        'series' => $expensesSeries,
                    ],
                    'net_profit' => array_merge(
                        [
                            'value'  => $profitTotal,
                            'margin' => $revenueTotal != 0 ? round(($profitTotal / $revenueTotal) * 100, 1) : null,
                            'series' => $profitSeries,
                        ],
                        $this->trend($profitSeries)
                    ),
                    'shipments' => array_merge(
                        [
                            'total'          => $totalShipments,
                            'created_period' => array_sum($createdSeries),
                            'series'         => $createdSeries,
                        ],
                        $this->trend($createdSeries)
                    ),
                    'receivables' => [
                        'value' => round($outstanding, 2),
                        'count' => $unpaid->count(),
                    ],
                    'customers' => [
                        'total'         => $customers,
                        'new_this_month' => $newCustomers,
                    ],
                    'active_shipments' => $activeShipments,
                    'delivered_this_month' => $this->trend($deliveredSeries),
                    'collected_this_month' => array_merge(
                        ['series' => $paymentSeries],
                        $this->trend($paymentSeries)
                    ),
                ],

                'charts' => [
                    'finance' => [
                        'labels'     => $labels,
                        'revenue'    => $revenueSeries,
                        'expenses'   => $expensesSeries,
                        'net_profit' => $profitSeries,
                    ],
                    'shipment_volume' => [
                        'labels'    => $labels,
                        'created'   => $createdSeries,
                        'delivered' => $deliveredSeries,
                    ],
                    'status' => [
                        'labels' => $statusLabels,
                        'series' => $statusSeries,
                    ],
                    'cities' => [
                        'labels'    => $cityRows->pluck('city')->values(),
                        'series'    => $cityRows->map(fn($r) => round((float) $r->business, 2))->values(),
                        'shipments' => $cityRows->map(fn($r) => (int) $r->shipments_count)->values(),
                    ],
                    'aging' => [
                        'labels' => ['0-30 days', '31-60 days', '61-90 days', '90+ days'],
                        'series' => $this->round($aging),
                    ],
                ],

                'delivery'          => $delivery,
                'top_debtors'       => $topDebtors,
                'recent_activities' => $recentActivities,
            ]);
        } catch (\Throwable $e) {
            Log::error('Admin dashboard error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return response()->json([
                'message' => 'Failed to load dashboard data: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ================================================================
    // Helpers
    // ================================================================

    /** ['2026-07' => 'Jul 26', ...] oldest to newest. */
    private function monthBuckets(Carbon $start, int $months): array
    {
        $out = [];
        $cursor = $start->copy();
        for ($i = 0; $i < $months; $i++) {
            $out[$cursor->format('Y-m')] = $cursor->format('M y');
            $cursor->addMonthNoOverflow();
        }
        return $out;
    }

    /** Sum $valueKey of rows into month buckets (rows carry a date in $dateKey). */
    private function sumByMonth($rows, string $dateKey, string $valueKey, array $keys): array
    {
        $out = array_fill_keys($keys, 0.0);
        foreach ($rows as $row) {
            $key = Carbon::parse($row->{$dateKey})->format('Y-m');
            if (array_key_exists($key, $out)) {
                $out[$key] += (float) $row->{$valueKey};
            }
        }
        return $this->round(array_values($out));
    }

    private function round(array $values): array
    {
        return array_map(fn($v) => round((float) $v, 2), $values);
    }

    /** Current (latest) month, previous month and % change for a monthly series. */
    private function trend(array $series): array
    {
        $n = count($series);
        $current  = $n > 0 ? (float) $series[$n - 1] : 0.0;
        $previous = $n > 1 ? (float) $series[$n - 2] : 0.0;

        return [
            'current'  => $current,
            'previous' => $previous,
            'change'   => $previous != 0.0 ? round((($current - $previous) / abs($previous)) * 100, 1) : null,
        ];
    }

    private function isIssueStatus(string $name): bool
    {
        $n = strtolower($name);
        return str_contains($n, 'damaged') || str_contains($n, 'returned') || str_contains($n, 'cancel');
    }
}
