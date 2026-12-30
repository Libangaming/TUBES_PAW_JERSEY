<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{
    public function salesReport(Request $request)
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        $query = Order::with(['user', 'checkout', 'payment', 'progress'])
            ->whereHas('payment', fn ($q) => $q->where('payment_status', '!=', 'unpaid'))
            ->latest();

        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        if ($startDate && $endDate && $startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        if (!empty($startDate)) {
            $query->whereDate('created_at', '>=', $startDate);
        }
        if (!empty($endDate)) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        $matchingOrders = (clone $query)->get();
        $totalOmzet = $matchingOrders->sum(fn ($o) => (float) ($o->payment?->paid_amount ?? 0));
        $totalPiutang = $matchingOrders->sum(fn ($o) => (float) ($o->payment?->remaining_amount ?? 0));

        if ($request->query('export') === 'excel') {
            return response()->streamDownload(function () use ($matchingOrders, $totalOmzet, $totalPiutang): void {
                $output = fopen('php://output', 'w');
                if ($output === false) {
                    throw new \RuntimeException('Tidak dapat membuat file laporan.');
                }

                if (fwrite($output, "\xEF\xBB\xBF") === false) {
                    throw new \RuntimeException('Tidak dapat menulis file laporan.');
                }

                $writeRow = static function (array $row) use ($output): void {
                    if (fputcsv($output, $row, ';', '"', '', "\r\n") === false) {
                        throw new \RuntimeException('Tidak dapat menulis baris laporan.');
                    }
                };
                $escapeText = static function (?string $value): string {
                    $value ??= '';

                    return preg_match('/^[\t\r\n ]*[=+\-@]/', $value) === 1 ? "'" . $value : $value;
                };

                $writeRow(['LAPORAN PENJUALAN HOOPS & THREADS']);
                $writeRow(['Tanggal', 'Kode Order', 'Customer', 'Tipe Order', 'Metode Bayar', 'Nominal Masuk', 'Sisa Tagihan']);

                foreach ($matchingOrders as $order) {
                    $writeRow([
                        $order->created_at->format('d-m-Y'),
                        $escapeText($order->order_code),
                        $escapeText($order->checkout?->recipient_name ?? '-'),
                        $escapeText(strtoupper($order->order_type)),
                        $escapeText(strtoupper($order->payment?->payment_method ?? '-')),
                        number_format((float) ($order->payment?->paid_amount ?? 0), 2, ',', ''),
                        number_format((float) ($order->payment?->remaining_amount ?? 0), 2, ',', ''),
                    ]);
                }

                $writeRow(['', '', '', '', 'TOTAL', number_format((float) $totalOmzet, 2, ',', ''), number_format((float) $totalPiutang, 2, ',', '')]);
                fclose($output);
            }, 'Laporan_Penjualan_HoopsThreads_' . date('Ymd') . '.csv', [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        if ($request->query('export') === 'pdf') {
            return view('admin.sales_report_pdf', [
                'orders' => $matchingOrders,
                'totalOmzet' => $totalOmzet,
                'totalPiutang' => $totalPiutang,
                'startDate' => $startDate,
                'endDate' => $endDate,
                'printedBy' => Auth::user()->name,
            ]);
        }

        $orders = $query->paginate(10)->withQueryString();

        return view('admin.sales_report', compact('orders', 'totalOmzet', 'totalPiutang'));
    }
}
