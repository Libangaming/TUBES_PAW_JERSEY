<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderPayment;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $isOwner = Auth::user()->isOwner();
        abort_unless(Auth::user()->isAdmin(), 403);

        $stats = [
            'total_orders' => Order::count(),
            'waiting_approval' => Order::whereIn('status', ['waiting_admin_approval', 'revision_requested'])->count(),
            'in_production' => Order::whereIn('status', ['in_production', 'waiting_final_payment', 'ready_to_ship'])->count(),
            'completed' => Order::where('status', 'completed')->count(),
        ];
        if ($isOwner) {
            $stats['total_revenue'] = OrderPayment::sum('paid_amount');
        }

        $recentOrders = Order::with(['user', 'checkout', 'payment', 'progress', 'customDesign'])
            ->latest()
            ->take(5)
            ->get();

        if (!$isOwner) {
            return view('admin.dashboard', compact('stats', 'recentOrders'));
        }

        $startMonth = Carbon::now()->subMonths(5)->startOfMonth();
        $ordersForCharts = Order::with('payment')->where('created_at', '>=', $startMonth)->get();
        $allOrders = Order::with(['payment', 'progress', 'customDesign'])->get();

        $monthLabels = [];
        $buyersSeries = [];
        $revenueSeries = [];

        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $key = $month->format('Y-m');
            $monthLabels[] = $month->format('M Y');

            $monthItems = $ordersForCharts->filter(
                fn ($order) => $order->created_at && $order->created_at->format('Y-m') === $key
            );
            $buyersSeries[] = $monthItems->pluck('user_id')->filter()->unique()->count();
            $revenueSeries[] = (int) $monthItems->sum(fn ($order) => (float) ($order->payment?->paid_amount ?? 0));
        }

        $sumCustomQty = fn ($filtered) => (int) $filtered->sum(fn ($o) => (int) ($o->customDesign?->custom_qty ?? 0));

        $chartData = [
            'months' => $monthLabels,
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
        ];

        return view('admin.dashboard', compact('stats', 'recentOrders', 'chartData'));
    }
}
