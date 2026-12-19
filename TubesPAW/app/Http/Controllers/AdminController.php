<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\CustomDesignTemplate;
use App\Models\OrderCustomDesign;
use App\Models\OrderPayment;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function dashboard()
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

    public function orders(Request $request)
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

        if ($request->filled('type')) {
            $query->where('order_type', $request->type);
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

    public function approveOrder($id)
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

        return back()->with('success', 'Pengajuan desain disetujui. Silakan konfirmasi pembayaran melalui WhatsApp.');
    }

    public function rejectOrder($id)
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        $order = Order::with('progress')->findOrFail($id);

        if ($order->order_type !== 'custom' || !in_array($order->status, ['waiting_admin_approval', 'revision_requested'], true)) {
            return back()->with('error', 'Pesanan ini tidak menunggu persetujuan desain.');
        }

        DB::transaction(function () use ($order) {
            $order->update(['status' => 'rejected']);
            $order->progress?->update([
                'stage_code' => 'ditolak',
                'stage_label' => 'Pesanan Ditolak',
                'stage_step' => 0,
            ]);
        });

        return back()->with('success', 'Pesanan berhasil ditolak.');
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

        // Aturan Pelunasan DP: sebelum masuk ke proses Printing Sublimasi (step >= 3) wajib lunas 100%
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

        if ($newStatus === 'waiting_final_payment') {
            return back()->with('success', 'Progres berada di tahap Finalisasi desain & ukuran. Klik tombol Reminder Pelunasan WA sebelum masuk tahap Printing!');
        }

        if (in_array($stageCode, ['qc', 'finishing_packing'], true)) {
            return back()->with('success', "Progres produksi diperbarui ke tahap: {$stageMeta['label']}. Klik tombol Notif WA untuk mengabari customer!");
        }

        return back()->with('success', "Progres produksi diperbarui ke tahap: {$stageMeta['label']}.");
    }

    public function shipOrder(Request $request, $id)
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

        return back()->with('success', 'Data kurir & resi tersimpan, progres diubah menjadi 8. Pengiriman!');
    }

    public function completeOrder($id)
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

        return back()->with('success', 'Pesanan berhasil ditandai selesai.');
    }

    public function destroyOrder($id)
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

        DB::transaction(function () use ($order) {
            foreach ($order->items as $item) {
                Product::whereKey($item->product_id)->increment('stock', $item->quantity);
            }

            $order->delete();
        });

        foreach ($pathsToDelete as $path) {
            Storage::disk('public')->delete($path);
        }

        return back()->with('success', 'Pesanan berhasil dihapus.');
    }

    public function showOrderReceipt($orderCode)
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

    public function products(Request $request)
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        $sortOptions = [
            'newest' => ['created_at', 'desc'],
            'name_asc' => ['name', 'asc'],
            'name_desc' => ['name', 'desc'],
            'price_asc' => ['price', 'asc'],
            'price_desc' => ['price', 'desc'],
            'stock_asc' => ['stock', 'asc'],
            'stock_desc' => ['stock', 'desc'],
        ];
        $sort = $request->query('sort', 'newest');
        [$sortColumn, $sortDirection] = $sortOptions[$sort] ?? $sortOptions['newest'];
        $query = Product::query()->orderBy($sortColumn, $sortDirection)->orderBy('id', 'desc');
        if ($request->filled('search')) {
            $keyword = trim((string) $request->query('search'));
            $query->where(function ($q) use ($keyword) {
                $q->where('sku', 'like', "%{$keyword}%")
                    ->orWhere('name', 'like', "%{$keyword}%")
                    ->orWhere('category', 'like', "%{$keyword}%")
                    ->orWhere('badge', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%");
            });
        }

        $products = $query->paginate(10)->withQueryString();

        return view('admin.products', compact('products', 'sort'));
    }

    public function storeProduct(Request $request)
    {
        abort_unless(Auth::user()->isOwner(), 403);

        $validated = $request->validate([
            'sku' => 'required|string|max:30|unique:products,sku',
            'name' => 'required|string|max:120',
            'category' => 'required|in:Jerseys,Streetwear,Accessories',
            'price' => 'required|numeric|min:10000',
            'stock' => 'required|integer|min:0',
            'badge' => 'nullable|string|max:30',
            'color_hex' => 'required|string|max:20',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'description' => 'nullable|string|max:500',
        ]);

        if ($request->hasFile('image')) {
            $validated['image_path'] = $request->file('image')->store('products', 'public');
        }
        unset($validated['image']);

        Product::create($validated);

        return back()->with('success', 'Produk toko baru berhasil ditambahkan!');
    }

    public function updateProduct(Request $request, $id)
    {
        abort_unless(Auth::user()->isOwner(), 403);

        $product = Product::findOrFail($id);
        $validated = $request->validate([
            'sku' => ['required', 'string', 'max:30', Rule::unique('products', 'sku')->ignore($product->id)],
            'name' => 'required|string|max:120',
            'category' => 'required|in:Jerseys,Streetwear,Accessories',
            'price' => 'required|numeric|min:10000',
            'stock' => 'required|integer|min:0',
            'badge' => 'nullable|string|max:30',
            'color_hex' => 'required|string|max:20',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'description' => 'nullable|string|max:500',
        ]);

        if ($request->hasFile('image')) {
            if ($product->image_path && Storage::disk('public')->exists($product->image_path)) {
                Storage::disk('public')->delete($product->image_path);
            }
            $validated['image_path'] = $request->file('image')->store('products', 'public');
        }
        unset($validated['image']);

        $product->update($validated);

        return back()->with('success', 'Data produk berhasil diperbarui!');
    }

    public function destroyProduct($id)
    {
        abort_unless(Auth::user()->isOwner(), 403);

        $product = Product::findOrFail($id);
        if ($product->image_path && Storage::disk('public')->exists($product->image_path)) {
            Storage::disk('public')->delete($product->image_path);
        }
        $product->delete();

        return back()->with('success', 'Produk berhasil dihapus.');
    }

    public function updateProductStock(Request $request, $id)
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        $validated = $request->validate([
            'stock' => 'required|integer|min:0',
        ]);

        Product::findOrFail($id)->update($validated);

        return back()->with('success', 'Stok produk berhasil diperbarui.');
    }

    public function templates(Request $request)
    {
        abort_unless(Auth::user()->isOwner(), 403);

        $sortOptions = [
            'newest' => ['created_at', 'desc'],
            'name_asc' => ['name', 'asc'],
            'name_desc' => ['name', 'desc'],
            'price_asc' => ['base_price', 'asc'],
            'price_desc' => ['base_price', 'desc'],
        ];
        $sort = $request->query('sort', 'newest');
        [$sortColumn, $sortDirection] = $sortOptions[$sort] ?? $sortOptions['newest'];
        $query = CustomDesignTemplate::query()->orderBy($sortColumn, $sortDirection)->orderBy('id', 'desc');

        if ($request->filled('search')) {
            $keyword = trim((string) $request->query('search'));
            $query->where(function ($builder) use ($keyword) {
                $builder->where('code', 'like', "%{$keyword}%")
                    ->orWhere('name', 'like', "%{$keyword}%")
                    ->orWhere('sleeve_type', 'like', "%{$keyword}%")
                    ->orWhere('fit_type', 'like', "%{$keyword}%");
            });
        }

        $templates = $query->paginate(10)->withQueryString();

        return view('admin.templates', compact('templates', 'sort'));
    }

    public function storeTemplate(Request $request)
    {
        abort_unless(Auth::user()->isOwner(), 403);

        $validated = $request->validate([
            'code' => 'required|string|max:30|unique:custom_design_templates,code',
            'name' => 'required|string|max:120',
            'sleeve_type' => 'required|in:Short Sleeve,Long Sleeve,Sleeveless',
            'fit_type' => 'required|in:Regular Fit,Loose Fit / Oversize',
            'default_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'base_price' => 'required|numeric|min:10000',
            'description' => 'nullable|string|max:500',
        ]);

        CustomDesignTemplate::create($validated);

        return back()->with('success', 'Template custom jersey berhasil ditambahkan.');
    }

    public function updateTemplate(Request $request, $id)
    {
        abort_unless(Auth::user()->isOwner(), 403);

        $template = CustomDesignTemplate::findOrFail($id);
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('custom_design_templates', 'code')->ignore($template->id)],
            'name' => 'required|string|max:120',
            'sleeve_type' => 'required|in:Short Sleeve,Long Sleeve,Sleeveless',
            'fit_type' => 'required|in:Regular Fit,Loose Fit / Oversize',
            'default_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'base_price' => 'required|numeric|min:10000',
            'description' => 'nullable|string|max:500',
        ]);

        $template->update($validated);

        return back()->with('success', 'Template custom jersey berhasil diperbarui.');
    }

    public function destroyTemplate($id)
    {
        abort_unless(Auth::user()->isOwner(), 403);

        $template = CustomDesignTemplate::findOrFail($id);
        if (OrderCustomDesign::where('custom_design_template_id', $template->id)->exists()) {
            return back()->with('error', 'Template sudah digunakan pada pesanan dan tidak dapat dihapus.');
        }

        $template->delete();

        return back()->with('success', 'Template custom jersey berhasil dihapus.');
    }

    public function users(Request $request)
    {
        abort_unless(Auth::user()->isOwner(), 403);

        $sortOptions = [
            'newest' => ['created_at', 'desc'],
            'oldest' => ['created_at', 'asc'],
            'name_asc' => ['name', 'asc'],
            'name_desc' => ['name', 'desc'],
        ];
        $sort = $request->query('sort', 'newest');
        [$sortColumn, $sortDirection] = $sortOptions[$sort] ?? $sortOptions['newest'];
        $query = User::query()->orderBy($sortColumn, $sortDirection)->orderBy('id', 'desc');

        if ($request->filled('search')) {
            $keyword = trim((string) $request->query('search'));
            $query->where(function ($builder) use ($keyword) {
                $builder->where('name', 'like', "%{$keyword}%")
                    ->orWhere('email', 'like', "%{$keyword}%")
                    ->orWhere('whatsapp_number', 'like', "%{$keyword}%");
            });
        }

        if (in_array($request->query('role'), ['owner', 'admin', 'customer'], true)) {
            $query->where('role', $request->query('role'));
        }

        $users = $query->paginate(10)->withQueryString();

        return view('admin.users', compact('users', 'sort'));
    }

    public function storeUser(Request $request)
    {
        abort_unless(Auth::user()->isOwner(), 403);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'role' => 'required|in:admin,customer',
            'whatsapp_number' => ['nullable', 'regex:/^[0-9]+$/', 'min:9', 'max:15'],
            'address' => 'nullable|string|max:255',
            'password' => 'required|string|min:8|confirmed',
        ]);

        User::create($validated);

        return back()->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function updateUser(Request $request, $id)
    {
        abort_unless(Auth::user()->isOwner(), 403);

        $user = User::findOrFail($id);
        if ($user->isOwner()) {
            return back()->with('error', 'Akun pemilik tidak dapat diubah dari menu ini.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => 'required|in:admin,customer',
            'whatsapp_number' => ['nullable', 'regex:/^[0-9]+$/', 'min:9', 'max:15'],
            'address' => 'nullable|string|max:255',
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        unset($validated['password_confirmation']);
        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $user->update($validated);

        return back()->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroyUser($id)
    {
        abort_unless(Auth::user()->isOwner(), 403);

        $user = User::findOrFail($id);
        if ($user->isOwner()) {
            return back()->with('error', 'Akun pemilik tidak dapat dihapus dari menu ini.');
        }
        if ((int) $user->id === (int) Auth::id()) {
            return back()->with('error', 'Akun yang sedang digunakan tidak dapat dihapus.');
        }
        if (Order::where('user_id', $user->id)->exists()) {
            return back()->with('error', 'Pengguna memiliki riwayat pesanan. Akun tidak dapat dihapus agar data transaksi tetap tersimpan.');
        }

        $user->delete();

        return back()->with('success', 'Pengguna berhasil dihapus.');
    }

    public function salesReport(Request $request)
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        $query = Order::with(['user', 'checkout', 'payment', 'progress'])
            ->whereHas('payment', fn ($q) => $q->where('payment_status', '!=', 'unpaid'))
            ->latest();

        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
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
                'startDate' => $request->query('start_date'),
                'endDate' => $request->query('end_date'),
                'printedBy' => Auth::user()->name,
            ]);
        }

        $orders = $query->paginate(10)->withQueryString();

        return view('admin.sales_report', compact('orders', 'totalOmzet', 'totalPiutang'));
    }

    public function profile()
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        return view('admin.profile', ['admin' => Auth::user()]);
    }

    public function updateProfile(Request $request)
    {
        /** @var \App\Models\User $admin */
        $admin = Auth::user();
        abort_unless($admin->isAdmin(), 403);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($admin->id)],
            'whatsapp_number' => ['nullable', 'regex:/^[0-9]+$/', 'min:9', 'max:15'],
            'address' => 'nullable|string|max:255',
            'profile_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'password' => 'nullable|string|min:8|confirmed',
        ], [
            'whatsapp_number.regex' => 'Nomor HP/WhatsApp hanya boleh diisi angka.',
        ]);

        unset($validated['profile_photo'], $validated['password_confirmation']);
        $newPhotoPath = null;
        if ($request->hasFile('profile_photo')) {
            $newPhotoPath = $request->file('profile_photo')->store('profile-photos', 'public');
            $validated['profile_photo_path'] = $newPhotoPath;
        }
        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $oldPhotoPath = $admin->profile_photo_path;
        $admin->update($validated);

        if ($newPhotoPath && $oldPhotoPath && $oldPhotoPath !== $newPhotoPath) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        return redirect()->route('admin.profile')->with('success', 'Profil admin berhasil diperbarui.');
    }
}
