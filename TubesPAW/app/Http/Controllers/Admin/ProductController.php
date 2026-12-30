<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\AdminActivityLog;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index(Request $request)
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
        $query = Product::query()
            ->withCount('orderItems')
            ->orderBy($sortColumn, $sortDirection)
            ->orderBy('id', 'desc');

        if (in_array($request->query('category'), ['Jerseys', 'Streetwear', 'Accessories'], true)) {
            $query->where('category', $request->query('category'));
        }

        if ($request->query('status') === 'active') {
            $query->where('is_active', true);
        } elseif ($request->query('status') === 'disabled') {
            $query->where('is_active', false);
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

        $products = $query->paginate(10)->withQueryString();

        return view('admin.products', compact('products', 'sort'));
    }

    public function store(StoreProductRequest $request)
    {
        $validated = $request->validated();

        if ($request->hasFile('image')) {
            $validated['image_path'] = $request->file('image')->store('products', 'public');
        }
        unset($validated['image']);

        $product = Product::create($validated);

        AdminActivityLog::record(
            'product_created',
            'products',
            "Menambahkan produk baru {$product->name} ({$product->sku}).",
            Product::class,
            $product->id,
            $product->sku
        );

        return back()->with('success', 'Produk toko baru berhasil ditambahkan!');
    }

    public function update(UpdateProductRequest $request, $id)
    {
        $product = Product::findOrFail($id);
        $validated = $request->validated();

        if ($request->hasFile('image')) {
            if ($product->image_path && Storage::disk('public')->exists($product->image_path)) {
                Storage::disk('public')->delete($product->image_path);
            }
            $validated['image_path'] = $request->file('image')->store('products', 'public');
        }
        unset($validated['image']);

        $product->update($validated);

        AdminActivityLog::record(
            'product_updated',
            'products',
            "Memperbarui data produk {$product->name} ({$product->sku}).",
            Product::class,
            $product->id,
            $product->sku
        );

        return back()->with('success', 'Data produk berhasil diperbarui!');
    }

    public function toggleStatus($id)
    {
        abort_unless(Auth::user()->isOwner(), 403);

        $product = Product::findOrFail($id);
        $product->is_active = !$product->is_active;
        $product->save();

        $action = $product->is_active ? 'product_enabled' : 'product_disabled';
        $statusText = $product->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';

        AdminActivityLog::record(
            $action,
            'products',
            "Produk {$product->name} ({$product->sku}) {$statusText}.",
            Product::class,
            $product->id,
            $product->sku,
            ['is_active' => $product->is_active]
        );

        $message = $product->is_active
            ? "Produk {$product->name} berhasil diaktifkan kembali dan tampil di katalog."
            : "Produk {$product->name} berhasil dinonaktifkan. Riwayat pesanan sebelumnya tetap tersimpan aman.";

        return back()->with('success', $message);
    }

    public function destroy($id)
    {
        abort_unless(Auth::user()->isOwner(), 403);

        $product = Product::findOrFail($id);
        if (OrderItem::where('product_id', $product->id)->exists()) {
            return back()->with('error', 'Produk sudah memiliki riwayat transaksi dan tidak dapat dihapus.');
        }

        $productName = $product->name;
        $productSku = $product->sku;
        $productId = $product->id;

        if ($product->image_path && Storage::disk('public')->exists($product->image_path)) {
            Storage::disk('public')->delete($product->image_path);
        }
        $product->delete();

        AdminActivityLog::record(
            'product_deleted',
            'products',
            "Menghapus produk {$productName} ({$productSku}).",
            Product::class,
            $productId,
            $productSku
        );

        return back()->with('success', 'Produk berhasil dihapus.');
    }

    public function updateStock(Request $request, $id)
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        $validated = $request->validate([
            'stock' => 'required|integer|min:0',
        ]);

        $product = Product::findOrFail($id);
        $oldStock = $product->stock;
        $product->update($validated);

        AdminActivityLog::record(
            'product_stock_updated',
            'products',
            "Memperbarui stok {$product->name} ({$product->sku}) dari {$oldStock} menjadi {$validated['stock']}.",
            Product::class,
            $product->id,
            $product->sku,
            ['old_stock' => $oldStock, 'new_stock' => (int) $validated['stock']]
        );

        return back()->with('success', 'Stok produk berhasil diperbarui.');
    }
}
