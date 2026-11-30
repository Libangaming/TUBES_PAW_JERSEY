<?php

namespace App\Http\Controllers;

use App\Models\CustomDesignTemplate;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function dashboard()
    {
        return $this->index();
    }

    public function index()
    {
        $stats = [
            'total_orders' => Order::count(),
            'waiting_approval' => Order::whereIn('status', ['waiting_admin_approval', 'revision_requested'])->count(),
            'in_production' => Order::whereIn('status', ['in_production', 'waiting_final_payment', 'ready_to_ship'])->count(),
            'completed' => Order::where('status', 'completed')->count(),
            'total_revenue' => Order::sum('paid_amount'),
        ];

        $recentOrders = Order::with(['user', 'template'])->latest()->take(5)->get();
        $startMonth = Carbon::now()->subMonths(5)->startOfMonth();
        $ordersForCharts = Order::where('created_at', '>=', $startMonth)->get();
        $allOrders = Order::all();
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
            $revenueSeries[] = (int) $monthItems->sum('paid_amount');
        }

        $chartData = [
            'months' => $monthLabels,
            'buyers' => $buyersSeries,
            'revenue' => $revenueSeries,
            'production' => [
                'labels' => ['Approval/Bayar', 'Produksi', 'Pelunasan', 'Siap Kirim', 'Dikirim', 'Selesai'],
                'values' => [
                    (int) $allOrders->whereIn('status', ['waiting_admin_approval', 'revision_requested', 'waiting_payment'])->sum('custom_qty'),
                    (int) $allOrders->where('status', 'in_production')->sum('custom_qty'),
                    (int) $allOrders->where('status', 'waiting_final_payment')->sum('custom_qty'),
                    (int) $allOrders->where('status', 'ready_to_ship')->sum('custom_qty'),
                    (int) $allOrders->where('status', 'shipped')->sum('custom_qty'),
                    (int) $allOrders->where('status', 'completed')->sum('custom_qty'),
                ],
            ],
            'payment_status' => [
                'labels' => ['Belum Bayar', 'DP 50%', 'Lunas 100%'],
                'values' => [
                    $allOrders->where('payment_status', 'unpaid')->count(),
                    $allOrders->where('payment_status', 'dp_verified')->count(),
                    $allOrders->where('payment_status', 'paid_in_full')->count(),
                ],
            ],
        ];

        return view('admin.dashboard', compact('stats', 'recentOrders', 'chartData'));
    }

    public function orders(Request $request)
    {
        $query = Order::with(['user', 'template', 'items.product'])->latest();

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

        return view('admin.orders', compact('orders', 'activeStage'));
    }

    public function approveOrder($id)
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        $order = Order::findOrFail($id);
        if ($order->order_type !== 'custom' || !in_array($order->status, ['waiting_admin_approval', 'revision_requested'], true)) {
            return back()->with('error', 'Pesanan ini tidak menunggu persetujuan desain.');
        }

        $order->update(['status' => 'waiting_payment']);

        return back()->with('success', 'Pengajuan desain disetujui. Silakan konfirmasi pembayaran melalui WhatsApp.');
    }

    public function rejectOrder($id)
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        $order = Order::findOrFail($id);
        if ($order->order_type !== 'custom' || !in_array($order->status, ['waiting_admin_approval', 'revision_requested'], true)) {
            return back()->with('error', 'Pesanan ini tidak menunggu persetujuan desain.');
        }

        $order->update(['status' => 'rejected']);

        return back()->with('success', 'Pesanan berhasil ditolak.');
    }

    public function updateProgress(Request $request, $id)
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        $order = Order::findOrFail($id);
        $validated = $request->validate([
            'production_progress' => 'required|integer|in:10,50,100',
        ]);
        $targetProgress = (int) $validated['production_progress'];

        if ($order->order_type === 'custom' && in_array($order->status, ['waiting_admin_approval', 'revision_requested', 'rejected'], true)) {
            return back()->with('error', 'Setujui desain terlebih dahulu sebelum mengatur progres.');
        }

        if ($targetProgress > 50 && $order->payment_status !== 'paid_in_full') {
            return back()->with('error', 'Customer baru membayar DP 50%! Wajib lunasi sisa pembayaran sebelum progres dilanjutkan ke 100%.');
        }

        $newStatus = $order->status;
        if ($targetProgress === 50 && $order->payment_status === 'dp_verified') {
            $newStatus = 'waiting_final_payment';
        } elseif ($targetProgress === 100) {
            $newStatus = 'ready_to_ship';
        }

        $order->update([
            'production_progress' => $targetProgress,
            'status' => $newStatus,
        ]);

        if ($newStatus === 'waiting_final_payment') {
            return back()->with('success', 'Progres diset ke 50%. Silakan klik tombol Reminder Lunas WA untuk menagih sisa 50%!');
        }

        return back()->with('success', "Progres produksi diperbarui menjadi {$targetProgress}%.");
    }

    public function shipOrder(Request $request, $id)
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        $order = Order::findOrFail($id);

        if ($order->payment_status !== 'paid_in_full') {
            return back()->with('error', 'Pesanan belum lunas, tidak dapat dikirim!');
        }

        $validated = $request->validate([
            'courier_name' => 'required|string|max:50',
            'tracking_number' => 'required|string|max:100',
        ]);

        $order->update([
            'courier_name' => strtoupper($validated['courier_name']),
            'tracking_number' => strtoupper($validated['tracking_number']),
            'production_progress' => 100,
            'status' => 'shipped',
        ]);

        return back()->with('success', 'Resi tersimpan dan status diubah menjadi Dikirim!');
    }

    public function completeOrder($id)
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        $order = Order::findOrFail($id);

        if ($order->status !== 'shipped') {
            return back()->with('error', 'Pesanan hanya dapat diselesaikan setelah dikirim.');
        }

        $order->update(['status' => 'completed']);

        return back()->with('success', 'Pesanan berhasil ditandai selesai.');
    }

    public function destroyOrder($id)
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        $order = Order::findOrFail($id);

        if ($order->payment_proof_path) {
            Storage::disk('public')->delete($order->payment_proof_path);
        }
        if ($order->final_proof_path) {
            Storage::disk('public')->delete($order->final_proof_path);
        }
        if ($order->uploaded_design_path) {
            Storage::disk('public')->delete($order->uploaded_design_path);
        }
        if ($order->player_list_path) {
            Storage::disk('public')->delete($order->player_list_path);
        }

        $order->delete();

        return back()->with('success', 'Pesanan berhasil dihapus.');
    }

    public function products()
    {
        $products = Product::latest()->paginate(10)->withQueryString();

        return view('admin.products', compact('products'));
    }

    public function storeProduct(Request $request)
    {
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
        $product = Product::findOrFail($id);
        if ($product->image_path && Storage::disk('public')->exists($product->image_path)) {
            Storage::disk('public')->delete($product->image_path);
        }
        $product->delete();

        return back()->with('success', 'Produk berhasil dihapus.');
    }

    public function templates()
    {
        $templates = CustomDesignTemplate::latest()->get();

        return view('admin.templates', compact('templates'));
    }

    public function storeTemplate(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:20|unique:custom_design_templates,code',
            'name' => 'required|string|max:100',
            'default_color' => 'required|string|max:20',
            'accent_color' => 'required|string|max:20',
            'base_price' => 'required|numeric|min:50000',
            'description' => 'nullable|string|max:255',
        ]);

        CustomDesignTemplate::create($validated);

        return back()->with('success', 'Template jersey baru berhasil ditambahkan!');
    }

    public function destroyTemplate($id)
    {
        CustomDesignTemplate::findOrFail($id)->delete();

        return back()->with('success', 'Template berhasil dihapus.');
    }

    public function customers()
    {
        $customers = User::where('role', 'customer')->latest()->get();

        return view('admin.customers', compact('customers'));
    }

    public function salesReport(Request $request)
    {
        $query = Order::with('user')->where('payment_status', '!=', 'unpaid')->latest();

        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        $totalOmzet = (clone $query)->sum('paid_amount');
        $totalPiutang = (clone $query)->sum('remaining_amount');

        if ($request->query('export') === 'excel') {
            $orders = (clone $query)->get();

            return response()->streamDownload(function () use ($orders, $totalOmzet, $totalPiutang): void {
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

                foreach ($orders as $order) {
                    $writeRow([
                        $order->created_at->format('d-m-Y'),
                        $escapeText($order->order_code),
                        $escapeText($order->recipient_name),
                        $escapeText(strtoupper($order->order_type)),
                        $escapeText(strtoupper($order->payment_method)),
                        number_format((float) $order->paid_amount, 2, ',', ''),
                        number_format((float) $order->remaining_amount, 2, ',', ''),
                    ]);
                }

                $writeRow(['', '', '', '', 'TOTAL', number_format((float) $totalOmzet, 2, ',', ''), number_format((float) $totalPiutang, 2, ',', '')]);
                fclose($output);
            }, 'Laporan_Penjualan_HoopsThreads_' . date('Ymd') . '.csv', [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        if ($request->query('export') === 'pdf') {
            $orders = (clone $query)->get();

            return view('admin.report_export_pdf', compact('orders', 'totalOmzet', 'totalPiutang'));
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
            'whatsapp_number' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'profile_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'password' => 'nullable|string|min:8|confirmed',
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
