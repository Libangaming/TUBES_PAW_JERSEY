<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        $query = Order::with([
            'user',
            'checkout',
            'payment',
            'progress',
            'customDesign.template',
            'items.product',
        ]);

        $sortOptions = [
            'newest' => ['created_at', 'desc'],
            'oldest' => ['created_at', 'asc'],
            'code_asc' => ['order_code', 'asc'],
            'code_desc' => ['order_code', 'desc'],
            'total_desc' => ['grand_total', 'desc'],
            'total_asc' => ['grand_total', 'asc'],
        ];
        $sort = $request->query('sort', 'newest');
        [$sortColumn, $sortDirection] = $sortOptions[$sort] ?? $sortOptions['newest'];
        $query->orderBy($sortColumn, $sortDirection)->orderBy('id', 'desc');

        $stageStatuses = [
            'all' => [],
            'waiting' => ['waiting_payment'],
            'approval' => ['waiting_admin_approval', 'revision_requested'],
            'process' => ['in_production', 'waiting_final_payment', 'ready_to_ship', 'shipped'],
            'completed' => ['completed', 'rejected'],
        ];
        $statusStages = [
            'waiting_payment' => 'waiting',
            'waiting_admin_approval' => 'approval',
            'revision_requested' => 'approval',
            'in_production' => 'process',
            'waiting_final_payment' => 'process',
            'ready_to_ship' => 'process',
            'shipped' => 'process',
            'completed' => 'completed',
            'rejected' => 'completed',
        ];

        if (in_array($request->query('type'), ['regular', 'custom'], true)) {
            $query->where('order_type', $request->query('type'));
        }

        if ($request->filled('search')) {
            $keyword = trim((string) $request->query('search'));
            $query->where(function ($q) use ($keyword) {
                $q->where('order_code', 'like', "%{$keyword}%")
                    ->orWhere('status', 'like', "%{$keyword}%")
                    ->orWhereHas('checkout', function ($cq) use ($keyword) {
                        $cq->where('recipient_name', 'like', "%{$keyword}%")
                            ->orWhere('whatsapp_number', 'like', "%{$keyword}%")
                            ->orWhere('tracking_number', 'like', "%{$keyword}%");
                    })
                    ->orWhereHas('customDesign', function ($cdq) use ($keyword) {
                        $cdq->where('team_name', 'like', "%{$keyword}%");
                    })
                    ->orWhereHas('items.product', function ($pq) use ($keyword) {
                        $pq->where('name', 'like', "%{$keyword}%");
                    });
            });
        }

        $requestedStage = $request->query('stage');
        if (array_key_exists($requestedStage, $stageStatuses)) {
            $activeStage = $requestedStage;
            if ($stageStatuses[$activeStage]) {
                $query->whereIn('status', $stageStatuses[$activeStage]);
            }
        } elseif ($request->filled('status')) {
            $query->where('status', $request->status);
            $activeStage = $statusStages[$request->status] ?? 'all';
        } else {
            $activeStage = 'all';
        }

        $orders = $query->paginate(10)->withQueryString();

        return view('admin.orders', compact('orders', 'activeStage', 'sort'));
    }

    public function approve($id)
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        $order = Order::with('progress')->findOrFail($id);

        if ($order->order_type !== 'custom' || !in_array($order->status, ['waiting_admin_approval', 'revision_requested'], true)) {
            return back()->with('error', 'Pesanan ini tidak menunggu persetujuan desain.');
        }

        DB::transaction(function () use ($order) {
            $order->update(['status' => 'waiting_payment']);
            $order->progress?->update([
                'stage_code' => 'menunggu_pembayaran',
                'stage_label' => 'Menunggu Pembayaran Awal',
                'stage_step' => 0,
            ]);
        });

        AdminActivityLog::record(
            'order_approved',
            'orders',
            "Menyetujui desain pesanan custom {$order->order_code}.",
            Order::class,
            $order->id,
            $order->order_code
        );

        return back()->with('success', 'Pengajuan desain disetujui. Silakan konfirmasi pembayaran melalui WhatsApp.');
    }

    public function reject(Request $request, $id)
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        $order = Order::with('progress')->findOrFail($id);

        if ($order->order_type !== 'custom' || !in_array($order->status, ['waiting_admin_approval', 'revision_requested'], true)) {
            return back()->with('error', 'Pesanan ini tidak menunggu persetujuan desain.');
        }

        $validated = $request->validate([
            'rejection_notes' => 'required|string|min:5|max:1000',
        ], [
            'rejection_notes.required' => 'Catatan penolakan wajib diisi saat menolak pesanan.',
            'rejection_notes.min' => 'Catatan penolakan minimal 5 karakter agar jelas bagi customer.',
            'rejection_notes.max' => 'Catatan penolakan maksimal 1000 karakter.',
        ]);

        $notes = trim($validated['rejection_notes']);

        DB::transaction(function () use ($order, $notes) {
            $order->update([
                'status' => 'rejected',
                'rejection_notes' => $notes,
            ]);
            $order->progress?->update([
                'stage_code' => 'ditolak',
                'stage_label' => 'Pesanan Ditolak',
                'stage_step' => 0,
                'notes' => $notes,
            ]);
        });

        AdminActivityLog::record(
            'order_rejected',
            'orders',
            "Menolak pesanan {$order->order_code} dengan catatan: {$notes}",
            Order::class,
            $order->id,
            $order->order_code,
            ['rejection_notes' => $notes]
        );

        return back()->with('success', 'Pesanan berhasil ditolak beserta catatan penolakan.');
    }

    public function updateProgress(Request $request, $id)
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        $order = Order::with(['payment', 'progress'])->findOrFail($id);

        $validated = $request->validate([
            'stage_code' => ['required', 'string', Rule::in(array_keys(Order::PRODUCTION_STAGES))],
        ]);

        $stageCode = $validated['stage_code'];
        $stageMeta = Order::PRODUCTION_STAGES[$stageCode];

        if ($order->order_type === 'custom' && in_array($order->status, ['waiting_admin_approval', 'revision_requested', 'rejected'], true)) {
            return back()->with('error', 'Setujui desain terlebih dahulu sebelum mengatur progres.');
        }

        if (!in_array($order->status, ['in_production', 'waiting_final_payment'], true)) {
            return back()->with('error', 'Progres produksi tidak dapat diubah pada status pesanan saat ini.');
        }

        if (($order->payment?->payment_status ?? 'unpaid') === 'unpaid') {
            return back()->with('error', 'Customer belum melakukan pembayaran awal!');
        }

        if ($stageCode === 'pengiriman') {
            return back()->with('error', 'Silakan lengkapi kurir dan nomor resi melalui popup Pengiriman.');
        }

        if ($order->order_type === 'regular' && $stageCode !== 'finishing_packing') {
            return back()->with('error', 'Pesanan reguler hanya dapat diperbarui ke tahap Finishing & packing.');
        }

        $currentStep = (int) ($order->progress?->stage_step ?? 0);
        if ($stageMeta['step'] < $currentStep || $stageMeta['step'] > $currentStep + 1) {
            return back()->with('error', 'Tahap produksi harus dilanjutkan secara berurutan.');
        }

        if ($stageMeta['step'] >= 3 && !$order->isPaidInFull()) {
            return back()->with('error', 'Customer baru membayar DP 50%! Wajib melunasi sisa pembayaran terlebih dahulu sebelum masuk ke tahap Printing sublimasi.');
        }

        $newStatus = 'in_production';
        if ($stageCode === 'finalisasi_desain_ukuran' && $order->payment?->payment_status === 'dp_verified') {
            $newStatus = 'waiting_final_payment';
        } elseif ($stageCode === 'finishing_packing' && $order->isPaidInFull()) {
            $newStatus = 'ready_to_ship';
        }

        DB::transaction(function () use ($order, $stageCode, $stageMeta, $newStatus) {
            $progressData = [
                'stage_code' => $stageCode,
                'stage_label' => $stageMeta['label'],
                'stage_step' => $stageMeta['step'],
            ];

            if ($stageMeta['step'] >= 1 && !$order->progress?->sample_confirmed_at) {
                $progressData['sample_confirmed_at'] = now();
            }

            $order->progress?->update($progressData);
            $order->update(['status' => $newStatus]);
        });

        AdminActivityLog::record(
            'order_progress_updated',
            'orders',
            "Memperbarui progres pesanan {$order->order_code} ke tahap: {$stageMeta['label']}.",
            Order::class,
            $order->id,
            $order->order_code,
            ['stage_code' => $stageCode, 'status' => $newStatus]
        );

        if ($newStatus === 'waiting_final_payment') {
            return back()->with('success', 'Progres berada di tahap Finalisasi desain & ukuran. Klik tombol Reminder Pelunasan WA sebelum masuk tahap Printing!');
        }

        if (in_array($stageCode, ['qc', 'finishing_packing'], true)) {
            return back()->with('success', "Progres produksi diperbarui ke tahap: {$stageMeta['label']}. Klik tombol Notif WA untuk mengabari customer!");
        }

        return back()->with('success', "Progres produksi diperbarui ke tahap: {$stageMeta['label']}.");
    }

    public function ship(Request $request, $id)
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        $order = Order::with(['checkout', 'payment', 'progress'])->findOrFail($id);

        if ($order->status !== 'ready_to_ship') {
            return back()->with('error', 'Pesanan hanya dapat dikirim setelah siap dikirim.');
        }

        if (!$order->isPaidInFull()) {
            return back()->with('error', 'Pesanan belum lunas, tidak dapat dikirim!');
        }

        $validated = $request->validate([
            'courier_name' => 'required|string|max:50',
            'tracking_number' => 'required|string|max:100',
        ]);

        if ($order->checkout?->shipping_is_outer_island
            && in_array($validated['courier_name'], Order::OUTER_ISLAND_BLOCKED_COURIERS, true)) {
            return back()->with('error', 'Kurir instan / ambil di toko tidak tersedia untuk pengiriman luar pulau. Pilih ekspedisi antarpulau.');
        }

        DB::transaction(function () use ($order, $validated) {
            $order->checkout?->update([
                'courier_name' => strtoupper($validated['courier_name']),
                'tracking_number' => strtoupper($validated['tracking_number']),
                'shipped_at' => now(),
            ]);

            $order->progress?->update([
                'stage_code' => 'pengiriman',
                'stage_label' => Order::PRODUCTION_STAGES['pengiriman']['label'],
                'stage_step' => Order::PRODUCTION_STAGES['pengiriman']['step'],
            ]);

            $order->update(['status' => 'shipped']);
        });

        AdminActivityLog::record(
            'order_shipped',
            'orders',
            "Mengirim pesanan {$order->order_code} via " . strtoupper($validated['courier_name']) . ' (Resi: ' . strtoupper($validated['tracking_number']) . ').',
            Order::class,
            $order->id,
            $order->order_code,
            [
                'courier_name' => strtoupper($validated['courier_name']),
                'tracking_number' => strtoupper($validated['tracking_number']),
            ]
        );

        return back()->with('success', 'Data kurir & resi tersimpan, progres diubah menjadi 8. Pengiriman!');
    }

    public function complete($id)
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        $order = Order::with('progress')->findOrFail($id);

        if ($order->status !== 'shipped') {
            return back()->with('error', 'Pesanan hanya dapat diselesaikan setelah dikirim.');
        }

        DB::transaction(function () use ($order) {
            $order->update(['status' => 'completed']);
            $order->progress?->update([
                'stage_code' => 'pengiriman',
                'stage_label' => '8. Pengiriman (Selesai)',
                'stage_step' => 8,
            ]);
        });

        AdminActivityLog::record(
            'order_completed',
            'orders',
            "Menandai pesanan {$order->order_code} sebagai selesai.",
            Order::class,
            $order->id,
            $order->order_code
        );

        return back()->with('success', 'Pesanan berhasil ditandai selesai.');
    }

    public function destroy($id)
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        $order = Order::with(['payment', 'customDesign', 'items'])->findOrFail($id);

        if ($order->isPaidInFull()) {
            return back()->with('error', 'Pesanan yang telah lunas tidak dapat dihapus demi keamanan pencatatan laporan.');
        }

        $pathsToDelete = array_filter([
            $order->payment?->payment_proof_path,
            $order->payment?->final_proof_path,
            $order->customDesign?->uploaded_design_path,
            $order->customDesign?->player_list_path,
        ]);

        $orderCode = $order->order_code;
        $orderId = $order->id;

        DB::transaction(function () use ($order) {
            foreach ($order->items as $item) {
                Product::whereKey($item->product_id)->increment('stock', $item->quantity);
            }

            $order->delete();
        });

        foreach ($pathsToDelete as $path) {
            Storage::disk('public')->delete($path);
        }

        AdminActivityLog::record(
            'order_deleted',
            'orders',
            "Menghapus pesanan belum lunas {$orderCode}.",
            Order::class,
            $orderId,
            $orderCode
        );

        return back()->with('success', 'Pesanan berhasil dihapus.');
    }

    public function showReceipt($orderCode)
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        $order = Order::with([
            'user',
            'checkout',
            'payment',
            'progress',
            'customDesign.template',
            'items.product',
        ])->where('order_code', $orderCode)->firstOrFail();

        if (!$order->hasAvailableReceipt()) {
            return redirect()->route('shop.invoice', $orderCode)
                ->with('error', 'Kwitansi pembelian baru tersedia setelah pesanan masuk tahap 7. Finishing & packing.');
        }

        return view('admin.order_receipt', compact('order'));
    }
}
