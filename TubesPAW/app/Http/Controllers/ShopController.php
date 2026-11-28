<?php

namespace App\Http\Controllers;

use App\Models\CustomDesignTemplate;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

class ShopController extends Controller
{
    // Halaman Gabungan: Katalog Produk & Builder Custom Jersey
    public function catalog(Request $request)
    {
        $query = Product::query();
        if ($request->filled('category') && $request->category !== 'All') {
            $query->where('category', $request->category);
        }
        $products = $query->latest()->paginate(9)->withQueryString();
        $templates = CustomDesignTemplate::all();

        return view('shop.catalog', compact('products', 'templates'));
    }

    public function productDetail($id)
    {
        $product = Product::findOrFail($id);
        return view('shop.product_detail', compact('product'));
    }

    // Keranjang Belanja (Session Cart untuk Produk Reguler)
    public function cart(Request $request)
    {
        $cart = session()->get('cart', []);
        $cartItems = $this->paginateCart($cart, $request);
        $total = collect($cart)->sum(fn ($item) => $item['price'] * $item['quantity']);

        return view('shop.cart', compact('cartItems', 'total'));
    }

    public function addToCart(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        $size = $request->input('size', 'L');
        $qty = max(1, (int) $request->input('quantity', 1));
        $key = $id . '_' . $size;

        $cart = session()->get('cart', []);
        if (isset($cart[$key])) {
            $cart[$key]['quantity'] += $qty;
        } else {
            $cart[$key] = [
                'product_id' => $product->id,
                'name'       => $product->name,
                'price'      => $product->price,
                'size'       => $size,
                'quantity'   => $qty,
                'color_hex'  => $product->color_hex,
            ];
        }
        session()->put('cart', $cart);

        return redirect()->route('shop.cart')->with('success', 'Produk ditambahkan ke keranjang!');
    }

    public function removeFromCart($key)
    {
        $cart = session()->get('cart', []);
        unset($cart[$key]);
        session()->put('cart', $cart);
        return back()->with('success', 'Item dihapus dari keranjang.');
    }

    // Halaman Checkout Terpadu (Bisa dari Cart Reguler atau langsung dari Form Custom Jersey)
    public function checkout(Request $request)
    {
        $type = $request->query('type', 'regular');
        $customDraft = session()->get('custom_draft');
        $cart = session()->get('cart', []);

        if ($type === 'regular' && empty($cart)) {
            return redirect()->route('shop.catalog')->with('error', 'Keranjang belanjamu masih kosong.');
        }
        if ($type === 'custom' && empty($customDraft)) {
            return redirect()->route('shop.catalog', ['tab' => 'custom'])->with('error', 'Silakan isi form custom jersey terlebih dahulu.');
        }

        $cartItems = $type === 'regular' ? $this->paginateCart($cart, $request) : collect();

        return view('shop.checkout', compact('type', 'cart', 'cartItems', 'customDraft'));
    }

    // Simpan Draft Custom Jersey ke Session lalu arahkan ke Checkout
    public function prepareCustomCheckout(Request $request)
    {
        $validated = $request->validate([
            'sport'                     => 'required|string',
            'jersey_type'               => 'required|string',
            'team_name'                 => 'required|string|max:50',
            'base_color'                => 'required|string',
            'custom_design_template_id' => 'nullable|exists:custom_design_templates,id',
            'uploaded_design'           => 'nullable|file|mimes:jpg,jpeg,png,pdf,svg|max:5120',
            'player_list'               => 'required|file|mimes:pdf,xlsx,xls,csv,jpg,jpeg,png|max:5120',
            'custom_qty'                => 'required|integer|min:1|max:500',
        ]);

        $filePath = null;
        if ($request->hasFile('uploaded_design')) {
            $filePath = $request->file('uploaded_design')->store('custom_designs', 'public');
        }

        $playerListPath = null;
        if ($request->hasFile('player_list')) {
            $playerListPath = $request->file('player_list')->store('custom_rosters', 'public');
        }

        $unitPrice = 425000;
        if (!empty($validated['custom_design_template_id'])) {
            $tpl = CustomDesignTemplate::find($validated['custom_design_template_id']);
            if ($tpl) $unitPrice = $tpl->base_price;
        }

        $validated['uploaded_design_path'] = $filePath;
        $validated['player_list_path'] = $playerListPath;
        $validated['unit_price'] = $unitPrice;
        $validated['subtotal'] = $unitPrice * $validated['custom_qty'];
        unset($validated['uploaded_design'], $validated['player_list']);

        session()->put('custom_draft', $validated);

        return redirect()->route('shop.checkout', ['type' => 'custom']);
    }

    // Proses Finalisasi Order -> Buat Invoice (QRIS / Transfer)
    public function processOrder(Request $request)
    {
        $validated = $request->validate([
            'order_type'       => 'required|in:regular,custom',
            'recipient_name'   => 'required|string|max:100',
            'whatsapp_number'  => 'required|string|max:20',
            'shipping_address' => 'required|string|max:300',
            'city'             => 'required|string|max:100',
            'payment_method'   => 'required|in:qris,transfer',
            'payment_scheme'   => 'required|in:full_payment,dp_50',
        ]);

        $orderCode = 'HTC-' . rand(100000, 999999);

        if ($validated['order_type'] === 'regular') {
            $cart = session()->get('cart', []);
            $subtotal = collect($cart)->sum(fn($i) => $i['price'] * $i['quantity']);
            $shipping = $subtotal >= 750000 ? 0 : 25000;
            $grandTotal = $subtotal + $shipping;

            $order = Order::create([
                'order_code'       => $orderCode,
                'user_id'          => Auth::id(),
                'order_type'       => 'regular',
                'recipient_name'   => $validated['recipient_name'],
                'whatsapp_number'  => $validated['whatsapp_number'],
                'shipping_address' => $validated['shipping_address'],
                'city'             => $validated['city'],
                'shipping_cost'    => $shipping,
                'subtotal'         => $subtotal,
                'grand_total'      => $grandTotal,
                'payment_method'   => $validated['payment_method'],
                'payment_scheme'   => 'full_payment',
                'remaining_amount' => $grandTotal,
                'status'           => 'waiting_payment',
            ]);

            foreach ($cart as $item) {
                OrderItem::create([
                    'order_id'   => $order->id,
                    'product_id' => $item['product_id'],
                    'size'       => $item['size'],
                    'quantity'   => $item['quantity'],
                    'price'      => $item['price'],
                ]);
                Product::where('id', $item['product_id'])->decrement('stock', $item['quantity']);
            }
            session()->forget('cart');
        } else {
            $draft = session()->get('custom_draft');
            $subtotal = $draft['subtotal'];
            $shipping = $subtotal >= 750000 ? 0 : 25000;
            $grandTotal = $subtotal + $shipping;
            $isDp = $validated['payment_scheme'] === 'dp_50';

            $order = Order::create([
                'order_code'                => $orderCode,
                'user_id'                   => Auth::id(),
                'order_type'                => 'custom',
                'recipient_name'            => $validated['recipient_name'],
                'whatsapp_number'           => $validated['whatsapp_number'],
                'shipping_address'          => $validated['shipping_address'],
                'city'                      => $validated['city'],
                'shipping_cost'             => $shipping,
                'custom_design_template_id' => $draft['custom_design_template_id'] ?? null,
                'sport'                     => $draft['sport'],
                'jersey_type'               => $draft['jersey_type'],
                'team_name'                 => strtoupper($draft['team_name']),
                'base_color'                => $draft['base_color'],
                'custom_qty'                => $draft['custom_qty'],
                'uploaded_design_path'      => $draft['uploaded_design_path'] ?? null,
                'player_list_path'          => $draft['player_list_path'] ?? null,
                'subtotal'                  => $subtotal,
                'grand_total'               => $grandTotal,
                'payment_method'            => $validated['payment_method'],
                'payment_scheme'            => $validated['payment_scheme'],
                'remaining_amount'          => $isDp ? ($grandTotal * 0.5) : $grandTotal,
                'status'                    => 'waiting_admin_approval',
            ]);
            session()->forget('custom_draft');
        }

        return redirect()->route('shop.invoice', $order->order_code)
            ->with('success', 'Pesanan berhasil dibuat! Silakan cek detail invoice.');
    }

    // Halaman Invoice (QRIS / Transfer), Upload Bukti, Revisi & Tracking Order
    public function invoice($orderCode)
    {
        $order = Order::with(['items.product', 'template'])->where('order_code', $orderCode)->firstOrFail();
        if (Auth::user()->role !== 'admin' && $order->user_id !== Auth::id()) abort(403);
        return view('shop.invoice', compact('order'));
    }

    public function uploadPayment(Request $request, $orderCode)
    {
        $order = Order::where('order_code', $orderCode)->firstOrFail();
        $request->validate(['payment_proof' => 'required|image|mimes:jpg,jpeg,png|max:4096']);

        $path = $request->file('payment_proof')->store('payment_proofs', 'public');
        $isDp = $order->payment_scheme === 'dp_50' && $order->payment_status === 'unpaid';

        if ($order->payment_status === 'unpaid') {
            $paidNow = $isDp ? ($order->grand_total * 0.5) : $order->grand_total;
            $order->update([
                'payment_proof_path'  => $path,
                'payment_status'      => $isDp ? 'dp_verified' : 'paid_in_full',
                'paid_amount'         => $paidNow,
                'remaining_amount'    => $order->grand_total - $paidNow,
                'status'              => 'in_production',
                'production_progress' => $order->order_type === 'custom' ? 10 : 50,
            ]);
        } else {
            // Pelunasan sisa 50%
            $order->update([
                'final_proof_path' => $path,
                'payment_status'   => 'paid_in_full',
                'paid_amount'      => $order->grand_total,
                'remaining_amount' => 0,
                'status'           => 'in_production',
            ]);
        }

        return back()->with('success', 'Bukti pembayaran berhasil dikirim!');
    }

    public function requestRevision(Request $request, $orderCode)
    {
        $order = Order::where('order_code', $orderCode)->firstOrFail();
        $request->validate(['revision_notes' => 'required|string|max:1000']);

        $order->update([
            'status'         => 'revision_requested',
            'revision_notes' => $request->revision_notes,
            'revision_count' => $order->revision_count + 1,
        ]);

        return back()->with('success', 'Permintaan revisi desain terkirim ke Admin.');
    }

    public function confirmReceived($orderCode)
    {
        $order = Order::where('order_code', $orderCode)->firstOrFail();
        $order->update(['status' => 'completed']);
        return back()->with('success', 'Pesanan selesai! Terima kasih telah berbelanja.');
    }

    public function myOrders()
    {
        $orders = Order::where('user_id', Auth::id())->latest()->paginate(10)->withQueryString();
        return view('shop.my_orders', compact('orders'));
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
}