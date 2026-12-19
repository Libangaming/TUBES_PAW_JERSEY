<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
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
        $query = Product::query()->orderBy($sortColumn, $sortDirection)->orderBy('id', 'desc');

        if (in_array($request->query('category'), ['Jerseys', 'Streetwear', 'Accessories'], true)) {
            $query->where('category', $request->query('category'));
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

        Product::create($validated);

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

        return back()->with('success', 'Data produk berhasil diperbarui!');
    }

    public function destroy($id)
    {
        abort_unless(Auth::user()->isOwner(), 403);

        $product = Product::findOrFail($id);
        if (OrderItem::where('product_id', $product->id)->exists()) {
            return back()->with('error', 'Produk sudah memiliki riwayat transaksi dan tidak dapat dihapus.');
        }

        if ($product->image_path && Storage::disk('public')->exists($product->image_path)) {
            Storage::disk('public')->delete($product->image_path);
        }
        $product->delete();

        return back()->with('success', 'Produk berhasil dihapus.');
    }

    public function updateStock(Request $request, $id)
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        $validated = $request->validate([
            'stock' => 'required|integer|min:0',
        ]);

        Product::findOrFail($id)->update($validated);

        return back()->with('success', 'Stok produk berhasil diperbarui.');
    }
}
