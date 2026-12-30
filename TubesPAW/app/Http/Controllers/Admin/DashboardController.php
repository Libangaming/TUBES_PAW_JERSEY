<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Order;
use App\Models\OrderPayment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $isOwner = Auth::user()->isOwner();
        abort_unless(Auth::user()->isAdmin(), 403);

        [$period, $dateStart, $dateEnd, $periodLabel] = $this->resolvePeriod($request);

        $applyDateFilter = function ($query, string $column = 'orders.created_at') use ($dateStart, $dateEnd) {
            if ($dateStart) {
                $query->where($column, '>=', $dateStart->copy()->startOfDay());
            }
            if ($dateEnd) {
                $query->where($column, '<=', $dateEnd->copy()->endOfDay());
            }

            return $query;
        };

        $filteredOrdersBase = fn () => $applyDateFilter(Order::query(), 'created_at');

        $stats = [
            'total_orders' => $filteredOrdersBase()->count(),
            'waiting_approval' => $filteredOrdersBase()->whereIn('status', ['waiting_admin_approval', 'revision_requested'])->count(),
            'in_production' => $filteredOrdersBase()->whereIn('status', ['in_production', 'waiting_final_payment', 'ready_to_ship'])->count(),
            'completed' => $filteredOrdersBase()->where('status', 'completed')->count(),
            'last_7_days_orders' => Order::where('created_at', '>=', Carbon::now()->subDays(6)->startOfDay())->count(),
        ];

        if ($isOwner) {
            $revenueQuery = OrderPayment::query()->whereHas('order', function ($q) use ($applyDateFilter) {
                $applyDateFilter($q, 'orders.created_at');
            });
            $stats['total_revenue'] = (float) $revenueQuery->sum('paid_amount');
        }

        $categoryStats = $this->buildCategoryStats($applyDateFilter);
        $topCategory = collect($categoryStats)->first(fn ($item) => $item['total_qty'] > 0);

        $recentOrders = Order::with(['user', 'checkout', 'payment', 'progress', 'customDesign'])
            ->whereDate('created_at', Carbon::today())
            ->latest()
            ->get();

        $filterState = [
            'period' => $period,
            'start_date' => $dateStart?->format('Y-m-d') ?? '',
            'end_date' => $dateEnd?->format('Y-m-d') ?? '',
            'label' => $periodLabel,
        ];

        if (!$isOwner) {
            return view('admin.dashboard', compact('stats', 'recentOrders', 'categoryStats', 'topCategory', 'filterState'));
        }

        $chartData = $this->buildChartData($dateStart, $dateEnd, $applyDateFilter, $categoryStats);
        $recentAdminLogs = AdminActivityLog::latest()->take(5)->get();

        return view('admin.dashboard', compact('stats', 'recentOrders', 'chartData', 'categoryStats', 'topCategory', 'filterState', 'recentAdminLogs'));
    }

    private function resolvePeriod(Request $request): array
    {
        $requestedPeriod = (string) $request->query('period', '');
        $startInput = trim((string) $request->query('start_date', ''));
        $endInput = trim((string) $request->query('end_date', ''));

        $parseDate = function (string $value): ?Carbon {
            if ($value === '') {
                return null;
            }
            try {
                return Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
            } catch (\Throwable) {
                return null;
            }
        };

        $validPresets = ['all', 'today', '7d', '30d', 'this_month', 'custom'];
        $period = in_array($requestedPeriod, $validPresets, true) ? $requestedPeriod : 'all';

        if (($startInput !== '' || $endInput !== '') && ($requestedPeriod === '' || $requestedPeriod === 'custom')) {
            $period = 'custom';
        }

        return match ($period) {
            'today' => [
                'today',
                Carbon::today(),
                Carbon::today()->endOfDay(),
                'Hari Ini (' . Carbon::today()->format('d/m/Y') . ')',
            ],
            '7d' => [
                '7d',
                Carbon::now()->subDays(6)->startOfDay(),
                Carbon::now()->endOfDay(),
                '7 Hari Terakhir',
            ],
            '30d' => [
                '30d',
                Carbon::now()->subDays(29)->startOfDay(),
                Carbon::now()->endOfDay(),
                '30 Hari Terakhir',
            ],
            'this_month' => [
                'this_month',
                Carbon::now()->startOfMonth(),
                Carbon::now()->endOfDay(),
                'Bulan Ini (' . Carbon::now()->format('M Y') . ')',
            ],
            'custom' => (function () use ($parseDate, $startInput, $endInput) {
                $start = $parseDate($startInput);
                $end = $parseDate($endInput)?->endOfDay();

                if ($start && $end && $start->gt($end)) {
                    [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
                }

                if (!$start && !$end) {
                    return ['all', null, null, 'Semua Waktu'];
                }

                $label = trim(
                    ($start ? $start->format('d/m/Y') : 'Awal')
                    . ' s/d '
                    . ($end ? $end->format('d/m/Y') : 'Sekarang')
                );

                return ['custom', $start, $end, 'Rentang: ' . $label];
            })(),
            default => ['all', null, null, 'Semua Waktu'],
        };
    }

    private function buildCategoryStats(callable $applyDateFilter): array
    {
        $regularQuery = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.status', '!=', 'rejected');
        $applyDateFilter($regularQuery, 'orders.created_at');

        $regularRows = $regularQuery
            ->select(
                'products.category as category',
                DB::raw('SUM(order_items.quantity) as total_qty'),
                DB::raw('COUNT(DISTINCT order_items.order_id) as total_orders'),
                DB::raw('SUM(order_items.quantity * order_items.price) as total_value')
            )
            ->groupBy('products.category')
            ->get()
            ->keyBy('category');

        $customQuery = DB::table('orders')
            ->join('order_custom_designs', 'order_custom_designs.order_id', '=', 'orders.id')
            ->where('orders.order_type', 'custom')
            ->where('orders.status', '!=', 'rejected');
        $applyDateFilter($customQuery, 'orders.created_at');

        $customRow = $customQuery
            ->select(
                DB::raw('COALESCE(SUM(order_custom_designs.custom_qty), 0) as total_qty'),
                DB::raw('COUNT(DISTINCT orders.id) as total_orders'),
                DB::raw('COALESCE(SUM(orders.subtotal), 0) as total_value')
            )
            ->first();

        $categories = [
            'Custom Jersey' => [
                'category' => 'Custom Jersey',
                'total_qty' => (int) ($customRow->total_qty ?? 0),
                'total_orders' => (int) ($customRow->total_orders ?? 0),
                'total_value' => (float) ($customRow->total_value ?? 0),
            ],
        ];

        foreach (['Jerseys', 'Streetwear', 'Accessories'] as $cat) {
            $row = $regularRows->get($cat);
            $categories[$cat] = [
                'category' => $cat,
                'total_qty' => (int) ($row->total_qty ?? 0),
                'total_orders' => (int) ($row->total_orders ?? 0),
                'total_value' => (float) ($row->total_value ?? 0),
            ];
        }

        $totalQtyAll = array_sum(array_column($categories, 'total_qty'));

        $result = array_values(array_map(function (array $item) use ($totalQtyAll) {
            $item['percentage'] = $totalQtyAll > 0
                ? (int) round(($item['total_qty'] / $totalQtyAll) * 100)
                : 0;

            return $item;
        }, $categories));

        usort($result, function (array $a, array $b) {
            if ($b['total_qty'] !== $a['total_qty']) {
                return $b['total_qty'] <=> $a['total_qty'];
            }

            return $b['total_orders'] <=> $a['total_orders'];
        });

        return $result;
    }

    private function buildChartData(?Carbon $dateStart, ?Carbon $dateEnd, callable $applyDateFilter, array $categoryStats): array
    {
        $allOrders = $applyDateFilter(
            Order::with(['payment', 'progress', 'customDesign']),
            'created_at'
        )->get();

        $useDaily = false;
        if ($dateStart && $dateEnd) {
            $useDaily = $dateStart->copy()->startOfDay()->diffInDays($dateEnd->copy()->startOfDay()) <= 31;
        }

        $labels = [];
        $buyersSeries = [];
        $revenueSeries = [];

        if ($useDaily && $dateStart && $dateEnd) {
            $cursor = $dateStart->copy()->startOfDay();
            $endDay = $dateEnd->copy()->startOfDay();
            while ($cursor->lte($endDay)) {
                $key = $cursor->format('Y-m-d');
                $labels[] = $cursor->format('d M');

                $bucketOrders = $allOrders->filter(
                    fn ($order) => $order->created_at && $order->created_at->format('Y-m-d') === $key
                );
                $buyersSeries[] = $bucketOrders->pluck('user_id')->filter()->unique()->count();
                $revenueSeries[] = (int) $bucketOrders->sum(fn ($order) => (float) ($order->payment?->paid_amount ?? 0));
                $cursor->addDay();
            }
        } else {
            $rangeStart = $dateStart?->copy()->startOfMonth() ?? Carbon::now()->subMonths(5)->startOfMonth();
            $rangeEnd = $dateEnd?->copy()->endOfMonth() ?? Carbon::now()->endOfMonth();

            $cursor = $rangeStart->copy();
            $maxMonths = 12;
            $count = 0;
            while ($cursor->lte($rangeEnd) && $count < $maxMonths) {
                $key = $cursor->format('Y-m');
                $labels[] = $cursor->format('M Y');

                $bucketOrders = $allOrders->filter(
                    fn ($order) => $order->created_at && $order->created_at->format('Y-m') === $key
                );
                $buyersSeries[] = $bucketOrders->pluck('user_id')->filter()->unique()->count();
                $revenueSeries[] = (int) $bucketOrders->sum(fn ($order) => (float) ($order->payment?->paid_amount ?? 0));
                $cursor->addMonth();
                $count++;
            }
        }

        $sumCustomQty = fn ($filtered) => (int) $filtered->sum(fn ($o) => (int) ($o->customDesign?->custom_qty ?? 0));

        return [
            'months' => $labels,
            'buyers' => $buyersSeries,
            'revenue' => $revenueSeries,
            'production' => [
                'labels' => ['Approval/Bayar', 'Sampel & Finalisasi', 'Pelunasan DP', 'Printing - Finishing', 'Dikirim', 'Selesai'],
                'values' => [
                    $sumCustomQty($allOrders->whereIn('status', ['waiting_admin_approval', 'revision_requested', 'waiting_payment'])),
                    $sumCustomQty($allOrders->filter(fn ($o) => $o->status === 'in_production' && ($o->progress?->stage_step ?? 0) < 3)),
                    $sumCustomQty($allOrders->where('status', 'waiting_final_payment')),
                    $sumCustomQty($allOrders->filter(fn ($o) => in_array($o->status, ['in_production', 'ready_to_ship'], true) && ($o->progress?->stage_step ?? 0) >= 3)),
                    $sumCustomQty($allOrders->where('status', 'shipped')),
                    $sumCustomQty($allOrders->where('status', 'completed')),
                ],
            ],
            'payment_status' => [
                'labels' => ['Belum Bayar', 'DP 50%', 'Lunas 100%'],
                'values' => [
                    $allOrders->filter(fn ($o) => ($o->payment?->payment_status ?? 'unpaid') === 'unpaid')->count(),
                    $allOrders->filter(fn ($o) => $o->payment?->payment_status === 'dp_verified')->count(),
                    $allOrders->filter(fn ($o) => $o->payment?->payment_status === 'paid_in_full')->count(),
                ],
            ],
            'categories' => [
                'labels' => array_column($categoryStats, 'category'),
                'values' => array_column($categoryStats, 'total_qty'),
            ],
        ];
    }
}
