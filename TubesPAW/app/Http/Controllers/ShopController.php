<?php

namespace App\Http\Controllers;

use App\Models\CustomDesignTemplate;
use App\Models\Order;
use App\Models\OrderCheckout;
use App\Models\OrderCustomDesign;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\OrderProgress;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class ShopController extends Controller
{
    public function catalog(Request $request)
    {
        $query = Product::active();
        if ($request->filled('category') && $request->category !== 'All') {
            $query->where('category', $request->category);
        }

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

        $sortOptions = [
            'newest' => ['created_at', 'desc'],
            'name_asc' => ['name', 'asc'],
            'price_asc' => ['price', 'asc'],
            'price_desc' => ['price', 'desc'],
        ];
        $sort = $request->query('sort', 'newest');
        [$sortColumn, $sortDirection] = $sortOptions[$sort] ?? $sortOptions['newest'];
        $products = $query->orderBy($sortColumn, $sortDirection)
            ->orderBy('id', 'desc')
            ->paginate(9)
            ->withQueryString();
        $templates = CustomDesignTemplate::orderBy('id')->get();

        return view('shop.catalog', compact('products', 'templates', 'sort'));
    }

    public function productDetail($id)
    {
        $product = Product::findOrFail($id);

        return view('shop.product_detail', compact('product'));
    }

    public function cart(Request $request)
    {
        $cart = $this->hydrateCart(session()->get('cart', []));
        $hasUnavailableItems = collect($cart)->contains(fn ($item) => !empty($item['unavailable_reason']));
        $cartItems = $this->paginateCart($cart, $request);
        $total = collect($cart)->sum(fn ($item) => (float) $item['price'] * (int) $item['quantity']);

        return view('shop.cart', compact('cartItems', 'total', 'hasUnavailableItems'));
    }

    public function addToCart(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        if (!$product->is_active) {
            return back()->with('error', 'Produk ini sedang dinonaktifkan dan tidak dapat dibeli.');
        }
        if ($product->stock <= 0) {
            return back()->with('error', 'Maaf, stok produk ini sedang habis.');
        }
        $validated = $request->validate([
            'size' => 'required|in:S,M,L,XL',
            'quantity' => 'required|integer|min:1',
        ]);
        $size = $validated['size'];
        $qty = (int) $validated['quantity'];
        $key = $id . '_' . $size;

        $cart = session()->get('cart', []);
        $productCartQuantity = collect($cart)
            ->filter(fn ($item) => (int) ($item['product_id'] ?? 0) === (int) $product->id)
            ->sum(fn ($item) => (int) ($item['quantity'] ?? 0));
        if ($productCartQuantity + $qty > $product->stock) {
            return back()->withInput()->with('error', 'Jumlah produk melebihi stok yang tersedia.');
        }

        if (isset($cart[$key])) {
            $cart[$key]['quantity'] += $qty;
            $cart[$key]['price'] = $product->price;
            $cart[$key]['name'] = $product->name;
        } else {
            $cart[$key] = [
                'product_id' => $product->id,
                'name' => $product->name,
                'price' => $product->price,
                'size' => $size,
                'quantity' => $qty,
                'color_hex' => $product->color_hex,
            ];
        }
        session()->put('cart', $cart);

        return redirect()->route('shop.cart')->with('success', 'Produk ditambahkan ke keranjang!');
    }

    public function updateCart(Request $request, string $key)
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1|max:500',
        ], [
            'quantity.min' => 'Jumlah produk minimal 1.',
        ]);

        $cart = session()->get('cart', []);
        if (!isset($cart[$key])) {
            return back()->with('error', 'Item tidak ditemukan di keranjang.');
        }

        $product = Product::find($cart[$key]['product_id'] ?? 0);
        if (!$product || !$product->is_active) {
            return back()->with('error', 'Produk ini sudah tidak tersedia atau dinonaktifkan. Silakan hapus dari keranjang.');
        }

        $newQty = (int) $validated['quantity'];
        $otherSizesQty = collect($cart)
            ->filter(fn ($item, $k) => $k !== $key && (int) ($item['product_id'] ?? 0) === (int) $product->id)
            ->sum(fn ($item) => (int) ($item['quantity'] ?? 0));

        if ($otherSizesQty + $newQty > $product->stock) {
            return back()->with('error', "Jumlah melebihi stok tersedia ({$product->stock} pcs untuk seluruh ukuran).");
        }

        $cart[$key]['quantity'] = $newQty;
        $cart[$key]['price'] = $product->price;
        $cart[$key]['name'] = $product->name;
        session()->put('cart', $cart);

        return back()->with('success', 'Jumlah produk di keranjang diperbarui.');
    }

    public function removeFromCart($key)
    {
        $cart = session()->get('cart', []);
        unset($cart[$key]);
        session()->put('cart', $cart);

        return back()->with('success', 'Item dihapus dari keranjang.');
    }

    public function downloadPlayerTemplate()
    {
        $xlsxBinary = $this->generatePlayerExcelTemplate();

        return response($xlsxBinary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Template_Data_Pemain_HoopsThreads.xlsx"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function prepareCustomCheckout(Request $request)
    {
        $validated = $request->validate([
            'sport' => 'required|string|max:30',
            'jersey_type' => 'required|string|max:100',
            'team_name' => 'required|string|max:50',
            'custom_design_template_id' => 'required|exists:custom_design_templates,id',
            'uploaded_design' => 'nullable|file|mimes:jpg,jpeg,png,pdf,svg|max:5120',
            'player_list' => 'required|file|mimes:pdf,xlsx,xls,csv,jpg,jpeg,png|max:5120',
            'custom_qty' => 'required|integer|min:1|max:500',
            'custom_description' => 'nullable|string|max:500',
        ]);

        $filePath = null;
        if ($request->hasFile('uploaded_design')) {
            $filePath = $request->file('uploaded_design')->store('custom_designs', 'public');
        }

        $playerListPath = null;
        if ($request->hasFile('player_list')) {
            $playerListPath = $request->file('player_list')->store('custom_rosters', 'public');
        }

        $template = CustomDesignTemplate::findOrFail($validated['custom_design_template_id']);
        $unitPrice = (float) $template->base_price;

        $draft = [
            'sport' => $validated['sport'],
            'jersey_type' => $validated['jersey_type'],
            'team_name' => $validated['team_name'],
            'custom_design_template_id' => $template->id,
            'template_name' => $template->name,
            'sleeve_type' => $template->sleeve_type,
            'fit_type' => $template->fit_type,
            'uploaded_design_path' => $filePath,
            'player_list_path' => $playerListPath,
            'custom_qty' => (int) $validated['custom_qty'],
            'custom_description' => $validated['custom_description'] ?? null,
            'unit_price' => $unitPrice,
            'subtotal' => $unitPrice * (int) $validated['custom_qty'],
        ];

        session()->put('custom_draft', $draft);

        return redirect()->route('shop.checkout', ['type' => 'custom']);
    }

    public function checkout(Request $request)
    {
        $type = $request->query('type', 'regular');
        $customDraft = session()->get('custom_draft');
        $rawCart = session()->get('cart', []);

        if ($type === 'regular' && empty($rawCart)) {
            return redirect()->route('shop.catalog')->with('error', 'Keranjang belanjamu masih kosong.');
        }
        if ($type === 'custom' && empty($customDraft)) {
            return redirect()->route('shop.catalog', ['tab' => 'custom'])->with('error', 'Silakan isi form custom jersey terlebih dahulu.');
        }

        $cart = [];
        if ($type === 'regular') {
            $cart = $this->hydrateCart($rawCart);
            $firstIssue = collect($cart)->first(fn ($item) => !empty($item['unavailable_reason']));
            if ($firstIssue) {
                return redirect()->route('shop.cart')->with('error', $firstIssue['unavailable_reason']);
            }
        }

        $cartItems = $type === 'regular' ? $this->paginateCart($cart, $request) : collect();

        return view('shop.checkout', compact('type', 'cart', 'cartItems', 'customDraft'));
    }

    public function processOrder(Request $request)
    {
        $validated = $request->validate([
            'order_type' => 'required|in:regular,custom',
            'recipient_name' => 'required|string|max:100',
            'whatsapp_number' => ['required', 'regex:/^[0-9]+$/', 'min:9', 'max:15'],
            'shipping_address' => 'required|string|max:300',
            'shipping_region' => ['required', 'string', \Illuminate\Validation\Rule::in(array_keys(Order::SHIPPING_ZONES))],
            'payment_method' => 'required|in:qris,transfer',
            'payment_scheme' => 'required|in:full_payment,dp_50',
        ], [
            'whatsapp_number.regex' => 'Nomor WhatsApp hanya boleh diisi angka.',
            'shipping_region.required' => 'Wilayah pengiriman wajib dipilih.',
            'shipping_region.in' => 'Wilayah pengiriman tidak valid.',
        ]);

        $zone = Order::SHIPPING_ZONES[$validated['shipping_region']];
        if (!$zone['supported']) {
            throw ValidationException::withMessages([
                'shipping_region' => 'Maaf, pengiriman saat ini dibatasi hanya untuk wilayah Indonesia (tidak melayani luar negeri).',
            ]);
        }

        if ($validated['order_type'] === 'regular') {
            $cart = session()->get('cart', []);
            if (empty($cart)) {
                return redirect()->route('shop.catalog')->with('error', 'Keranjang belanjamu masih kosong.');
            }
        } else {
            $draft = session()->get('custom_draft');
            if (empty($draft)) {
                return redirect()->route('shop.catalog', ['tab' => 'custom'])->with('error', 'Draft custom jersey tidak ditemukan.');
            }
        }

        $orderCode = $this->generateUniqueOrderCode();

        $order = DB::transaction(function () use ($validated, $orderCode) {
            if ($validated['order_type'] === 'regular') {
                $cart = session()->get('cart', []);
                $items = [];
                $products = [];
                $reservedQuantities = [];
                foreach ($cart as $item) {
                    if (!is_array($item)
                        || !isset($item['product_id'], $item['size'], $item['quantity'])
                        || !in_array($item['size'], ['S', 'M', 'L', 'XL'], true)
                        || !is_numeric($item['quantity'])
                        || (int) $item['quantity'] < 1) {
                        throw ValidationException::withMessages([
                            'cart' => 'Keranjang tidak valid. Silakan periksa kembali produk yang dipilih.',
                        ]);
                    }

                    $productId = (int) $item['product_id'];
                    $product = $products[$productId] ?? Product::query()->lockForUpdate()->find($productId);
                    if (!$product || !$product->is_active) {
                        throw ValidationException::withMessages([
                            'cart' => 'Salah satu produk di keranjang sedang dinonaktifkan. Silakan hapus dari keranjang.',
                        ]);
                    }
                    $quantity = (int) $item['quantity'];
                    $reservedQuantities[$productId] = ($reservedQuantities[$productId] ?? 0) + $quantity;
                    if ($reservedQuantities[$productId] > $product->stock) {
                        throw ValidationException::withMessages([
                            'cart' => 'Stok produk berubah. Silakan perbarui keranjang sebelum checkout.',
                        ]);
                    }
                    $products[$productId] = $product;

                    $items[] = [
                        'product' => $product,
                        'size' => $item['size'],
                        'quantity' => $quantity,
                    ];
                }

                $totalQty = collect($items)->sum(fn ($item) => $item['quantity']);
                $subtotal = collect($items)->sum(fn ($item) => $item['product']->price * $item['quantity']);
                $shippingCalc = Order::calculateShipping($validated['shipping_region'], (float) $subtotal, (int) $totalQty);
                if ($totalQty > $shippingCalc['max_qty']) {
                    throw ValidationException::withMessages([
                        'shipping_region' => "Maksimal {$shippingCalc['max_qty']} pcs per transaksi untuk wilayah {$shippingCalc['label']}. Silakan kurangi jumlah atau hubungi admin untuk kargo khusus.",
                    ]);
                }
                $shipping = $shippingCalc['total_shipping'];
                $grandTotal = $subtotal + $shipping;

                $order = Order::create([
                    'order_code' => $orderCode,
                    'user_id' => Auth::id(),
                    'order_type' => 'regular',
                    'subtotal' => $subtotal,
                    'shipping_cost' => $shipping,
                    'grand_total' => $grandTotal,
                    'status' => 'waiting_payment',
                ]);

                OrderCheckout::create([
                    'order_id' => $order->id,
                    'recipient_name' => $validated['recipient_name'],
                    'whatsapp_number' => $validated['whatsapp_number'],
                    'shipping_address' => $validated['shipping_address'],
                    'shipping_region' => $shippingCalc['region'],
                    'shipping_is_outer_island' => $shippingCalc['is_outer_island'],
                    'shipping_surcharge' => $shippingCalc['surcharge'],
                    'shipping_estimate' => $shippingCalc['estimate'],
                ]);

                OrderPayment::create([
                    'order_id' => $order->id,
                    'payment_method' => $validated['payment_method'],
                    'payment_scheme' => 'full_payment',
                    'payment_status' => 'unpaid',
                    'paid_amount' => 0,
                    'remaining_amount' => $grandTotal,
                ]);

                OrderProgress::create([
                    'order_id' => $order->id,
                    'stage_code' => 'menunggu_pembayaran',
                    'stage_label' => 'Menunggu Pembayaran',
                    'stage_step' => 0,
                ]);

                foreach ($items as $item) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $item['product']->id,
                        'size' => $item['size'],
                        'quantity' => $item['quantity'],
                        'price' => $item['product']->price,
                    ]);
                    $item['product']->decrement('stock', $item['quantity']);
                }

                session()->forget('cart');

                return $order;
            }

            $draft = session()->get('custom_draft');
            $totalQty = (int) $draft['custom_qty'];
            $subtotal = $draft['subtotal'];
            $shippingCalc = Order::calculateShipping($validated['shipping_region'], (float) $subtotal, $totalQty);
            if ($totalQty > $shippingCalc['max_qty']) {
                throw ValidationException::withMessages([
                    'shipping_region' => "Maksimal {$shippingCalc['max_qty']} pcs per transaksi untuk wilayah {$shippingCalc['label']}. Silakan kurangi jumlah atau hubungi admin untuk kargo khusus.",
                ]);
            }
            $shipping = $shippingCalc['total_shipping'];
            $grandTotal = $subtotal + $shipping;
            $isDp = $validated['payment_scheme'] === 'dp_50';

            $order = Order::create([
                'order_code' => $orderCode,
                'user_id' => Auth::id(),
                'order_type' => 'custom',
                'subtotal' => $subtotal,
                'shipping_cost' => $shipping,
                'grand_total' => $grandTotal,
                'status' => 'waiting_admin_approval',
            ]);

            OrderCheckout::create([
                'order_id' => $order->id,
                'recipient_name' => $validated['recipient_name'],
                'whatsapp_number' => $validated['whatsapp_number'],
                'shipping_address' => $validated['shipping_address'],
                'shipping_region' => $shippingCalc['region'],
                'shipping_is_outer_island' => $shippingCalc['is_outer_island'],
                'shipping_surcharge' => $shippingCalc['surcharge'],
                'shipping_estimate' => $shippingCalc['estimate'],
            ]);

            OrderPayment::create([
                'order_id' => $order->id,
                'payment_method' => $validated['payment_method'],
                'payment_scheme' => $validated['payment_scheme'],
                'payment_status' => 'unpaid',
                'paid_amount' => 0,
                'remaining_amount' => $isDp ? ($grandTotal * 0.5) : $grandTotal,
            ]);

            OrderProgress::create([
                'order_id' => $order->id,
                'stage_code' => 'menunggu_approval',
                'stage_label' => 'Menunggu Approval Desain',
                'stage_step' => 0,
            ]);

            OrderCustomDesign::create([
                'order_id' => $order->id,
                'custom_design_template_id' => $draft['custom_design_template_id'] ?? null,
                'sport' => $draft['sport'],
                'jersey_type' => $draft['jersey_type'],
                'sleeve_type' => $draft['sleeve_type'] ?? null,
                'fit_type' => $draft['fit_type'] ?? null,
                'team_name' => strtoupper($draft['team_name']),
                'custom_qty' => $draft['custom_qty'],
                'custom_description' => $draft['custom_description'] ?? null,
                'uploaded_design_path' => $draft['uploaded_design_path'] ?? null,
                'player_list_path' => $draft['player_list_path'] ?? null,
            ]);

            session()->forget('custom_draft');

            return $order;
        });

        return redirect()->route('shop.invoice', $order->order_code)
            ->with('success', 'Pesanan berhasil dibuat! Silakan cek detail invoice.');
    }

    public function invoice($orderCode)
    {
        $order = Order::with([
            'user',
            'checkout',
            'payment',
            'progress',
            'customDesign.template',
            'items.product',
        ])->where('order_code', $orderCode)->firstOrFail();

        if (!Auth::user()?->isAdmin() && $order->user_id !== Auth::id()) {
            abort(403);
        }

        return view('shop.invoice', compact('order'));
    }

    public function uploadPayment(Request $request, $orderCode)
    {
        $request->validate(['payment_proof' => 'required|image|mimes:jpg,jpeg,png|max:4096']);

        $paymentAccepted = DB::transaction(function () use ($request, $orderCode) {
            $order = Order::query()
                ->where('order_code', $orderCode)
                ->lockForUpdate()
                ->firstOrFail();
            if (!Auth::user()?->isAdmin() && $order->user_id !== Auth::id()) {
                abort(403);
            }

            $payment = OrderPayment::query()
                ->where('order_id', $order->id)
                ->lockForUpdate()
                ->first();
            $progress = OrderProgress::query()
                ->where('order_id', $order->id)
                ->lockForUpdate()
                ->first();
            $isInitialPayment = $order->status === 'waiting_payment'
                && $payment?->payment_status === 'unpaid';
            $isFinalPayment = $order->status === 'waiting_final_payment'
                && $payment?->payment_scheme === 'dp_50'
                && $payment?->payment_status === 'dp_verified';
            if (!$payment || !$progress || (!$isInitialPayment && !$isFinalPayment)) {
                return false;
            }

            $path = $request->file('payment_proof')->store('payment_proofs', 'public');
            if (!is_string($path) || $path === '') {
                throw new \RuntimeException('Bukti pembayaran gagal disimpan.');
            }

            if ($isInitialPayment) {
                $isDp = $payment->payment_scheme === 'dp_50';
                $paidNow = $isDp ? ($order->grand_total * 0.5) : $order->grand_total;
                $payment->update([
                    'payment_proof_path' => $path,
                    'payment_status' => $isDp ? 'dp_verified' : 'paid_in_full',
                    'paid_amount' => $paidNow,
                    'remaining_amount' => $order->grand_total - $paidNow,
                    'paid_at' => $isDp ? null : now(),
                ]);

                $order->update(['status' => 'in_production']);

                if ($order->order_type === 'custom') {
                    // Step pertama setelah customer bayar: Pembuatan Sampel
                    $progress->update([
                        'stage_code' => 'buat_sampel',
                        'stage_label' => Order::PRODUCTION_STAGES['buat_sampel']['label'],
                        'stage_step' => 0,
                    ]);
                } else {
                    $progress->update([
                        'stage_code' => 'finishing_packing',
                        'stage_label' => Order::PRODUCTION_STAGES['finishing_packing']['label'],
                        'stage_step' => 7,
                    ]);
                }
            } else {
                // Pelunasan sisa 50% sebelum proses Printing
                $payment->update([
                    'final_proof_path' => $path,
                    'payment_status' => 'paid_in_full',
                    'paid_amount' => $order->grand_total,
                    'remaining_amount' => 0,
                    'paid_at' => now(),
                ]);

                $order->update(['status' => 'in_production']);
            }

            return true;
        });

        if (!$paymentAccepted) {
            return back()->with('error', 'Pembayaran tidak dapat dikirim pada status pesanan saat ini.');
        }

        return back()->with('success', 'Bukti pembayaran berhasil dikirim!');
    }

    public function requestRevision(Request $request, $orderCode)
    {
        $order = Order::with(['customDesign', 'progress'])->where('order_code', $orderCode)->firstOrFail();
        if (!Auth::user()?->isAdmin() && $order->user_id !== Auth::id()) {
            abort(403);
        }

        if ($order->order_type !== 'custom' || !in_array($order->status, ['waiting_admin_approval', 'revision_requested'], true)) {
            return back()->with('error', 'Revisi hanya dapat diajukan untuk desain custom yang menunggu persetujuan.');
        }

        $request->validate(['revision_notes' => 'required|string|max:1000']);

        DB::transaction(function () use ($order, $request) {
            $order->update(['status' => 'revision_requested']);
            if ($order->customDesign) {
                $order->customDesign->update([
                    'revision_notes' => $request->revision_notes,
                    'revision_count' => $order->customDesign->revision_count + 1,
                ]);
            }
            if ($order->progress) {
                $order->progress->update([
                    'stage_code' => 'menunggu_approval',
                    'stage_label' => 'Revisi Desain Diajukan',
                    'stage_step' => 0,
                ]);
            }
        });

        return back()->with('success', 'Permintaan revisi desain terkirim ke Admin.');
    }

    public function confirmReceived($orderCode)
    {
        $order = Order::with('progress')->where('order_code', $orderCode)->firstOrFail();
        if (!Auth::user()?->isAdmin() && $order->user_id !== Auth::id()) {
            abort(403);
        }

        if ($order->status !== 'shipped') {
            return back()->with('error', 'Pesanan hanya dapat dikonfirmasi setelah dikirim.');
        }

        $order->update(['status' => 'completed']);
        if ($order->progress) {
            $order->progress->update([
                'stage_code' => 'pengiriman',
                'stage_label' => '8. Pengiriman (Diterima)',
                'stage_step' => 8,
            ]);
        }

        return back()->with('success', 'Pesanan selesai! Terima kasih telah berbelanja.');
    }

    public function myOrders(Request $request)
    {
        $stageStatuses = [
            'all' => [],
            'waiting' => ['waiting_admin_approval', 'revision_requested', 'waiting_payment'],
            'process' => ['in_production', 'waiting_final_payment', 'ready_to_ship'],
            'shipped' => ['shipped'],
            'completed' => ['completed'],
            'rejected' => ['rejected'],
        ];

        $activeStage = array_key_exists((string) $request->query('stage'), $stageStatuses)
            ? (string) $request->query('stage')
            : 'all';

        $query = Order::with(['payment', 'progress', 'customDesign'])
            ->where('user_id', Auth::id())
            ->latest();

        if (!empty($stageStatuses[$activeStage])) {
            $query->whereIn('status', $stageStatuses[$activeStage]);
        }

        if ($request->filled('search')) {
            $keyword = trim((string) $request->query('search'));
            $query->where(function ($q) use ($keyword) {
                $q->where('order_code', 'like', "%{$keyword}%")
                    ->orWhereHas('customDesign', function ($cdq) use ($keyword) {
                        $cdq->where('team_name', 'like', "%{$keyword}%");
                    });
            });
        }

        $orders = $query->paginate(10)->withQueryString();

        return view('shop.my_orders', compact('orders', 'activeStage'));
    }

    private function hydrateCart(array $cart): array
    {
        if (empty($cart)) {
            return [];
        }

        $productIds = collect($cart)
            ->pluck('product_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $products = Product::whereIn('id', $productIds)->get()->keyBy('id');
        $qtyByProduct = collect($cart)->groupBy(fn ($item) => (int) ($item['product_id'] ?? 0))
            ->map(fn ($group) => $group->sum(fn ($item) => (int) ($item['quantity'] ?? 0)));

        $hydrated = [];
        foreach ($cart as $key => $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $product = $products->get($productId);
            $totalRequested = (int) ($qtyByProduct->get($productId) ?? 0);

            $unavailableReason = null;
            if (!$product) {
                $unavailableReason = 'Produk sudah tidak tersedia di katalog. Hapus dari keranjang untuk melanjutkan.';
            } elseif (!$product->is_active) {
                $unavailableReason = "Produk {$product->name} sedang dinonaktifkan. Hapus dari keranjang untuk melanjutkan.";
            } elseif ($product->stock <= 0) {
                $unavailableReason = "Stok {$product->name} saat ini habis. Hapus dari keranjang untuk melanjutkan.";
            } elseif ($totalRequested > $product->stock) {
                $unavailableReason = "Jumlah {$product->name} di keranjang ({$totalRequested}) melebihi stok tersisa ({$product->stock}).";
            }

            $hydrated[$key] = array_merge($item, [
                'name' => $product?->name ?? ($item['name'] ?? 'Produk'),
                'price' => $product ? (float) $product->price : (float) ($item['price'] ?? 0),
                'color_hex' => $product?->color_hex ?? ($item['color_hex'] ?? '#800020'),
                'image_path' => $product?->image_path,
                'stock' => $product?->stock ?? 0,
                'is_active' => (bool) ($product?->is_active ?? false),
                'unavailable_reason' => $unavailableReason,
            ]);
        }

        return $hydrated;
    }

    private function generateUniqueOrderCode(): string
    {
        do {
            $code = 'HTC-' . random_int(100000, 999999);
        } while (Order::where('order_code', $code)->exists());

        return $code;
    }

    private function paginateCart(array $cart, Request $request): LengthAwarePaginator
    {
        $perPage = 10;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();

        return new LengthAwarePaginator(
            array_slice($cart, ($currentPage - 1) * $perPage, $perPage, true),
            count($cart),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );
    }

    private function generatePlayerExcelTemplate(): string
    {
        $rows = [
            ['NO', 'Nama Punggung', 'No-Punggung', 'Ukuran Baju'],
            [1, 'ADITYA', 23, 'L'],
            [2, 'PRATAMA', '07', 'XL'],
            [3, 'RAFA', 11, 'M'],
        ];

        $tmpFile = tempnam(sys_get_temp_dir(), 'ht_tpl_');
        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
            throw new \RuntimeException('Gagal membuat template Excel.');
        }

        $cellXml = '';
        $colLetters = ['A', 'B', 'C', 'D'];
        foreach ($rows as $rowIndex => $rowValues) {
            $excelRow = $rowIndex + 1;
            $styleId = $rowIndex === 0 ? ' s="1"' : ' s="2"';
            $cellXml .= "<row r=\"{$excelRow}\">";
            foreach ($rowValues as $colIndex => $value) {
                $ref = $colLetters[$colIndex] . $excelRow;
                if (is_int($value)) {
                    $cellXml .= "<c r=\"{$ref}\"{$styleId}><v>{$value}</v></c>";
                } else {
                    $escaped = htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $cellXml .= "<c r=\"{$ref}\" t=\"inlineStr\"{$styleId}><is><t>{$escaped}</t></is></c>";
                }
            }
            $cellXml .= '</row>';
        }

        $sheetXml = <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <cols>
    <col min="1" max="1" width="8" customWidth="1"/>
    <col min="2" max="2" width="26" customWidth="1"/>
    <col min="3" max="3" width="16" customWidth="1"/>
    <col min="4" max="4" width="16" customWidth="1"/>
  </cols>
  <sheetData>{$cellXml}</sheetData>
</worksheet>
XML;

        $stylesXml = <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="2">
    <font><sz val="11"/><name val="Calibri"/></font>
    <font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font>
  </fonts>
  <fills count="3">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF800020"/><bgColor indexed="64"/></patternFill></fill>
  </fills>
  <borders count="2">
    <border><left/><right/><top/><bottom/><diagonal/></border>
    <border>
      <left style="thin"><color rgb="FFD0D7DE"/></left>
      <right style="thin"><color rgb="FFD0D7DE"/></right>
      <top style="thin"><color rgb="FFD0D7DE"/></top>
      <bottom style="thin"><color rgb="FFD0D7DE"/></bottom>
    </border>
  </borders>
  <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
  <cellXfs count="3">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>
  </cellXfs>
</styleSheet>
XML;

        $contentTypes = <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>
XML;

        $rootRels = <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML;

        $workbookXml = <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="Data Pemain" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>
XML;

        $workbookRels = <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>
XML;

        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rootRels);
        $zip->addFromString('xl/workbook.xml', $workbookXml);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
        $zip->addFromString('xl/styles.xml', $stylesXml);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        $binary = file_get_contents($tmpFile);
        @unlink($tmpFile);

        return $binary === false ? '' : $binary;
    }
}
