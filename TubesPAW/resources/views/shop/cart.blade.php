@extends('layouts.app')
@section('title', 'Shopping Cart | Hoops & Threads')
@section('content')
<div class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="display-6 fw-bold mb-0">SHOPPING CART</h1>
        <a href="{{ route('shop.catalog') }}" class="btn btn-sm btn-ht-outline">← Lanjut Belanja</a>
    </div>
    @if($cartItems->isEmpty())
        <div class="bg-white border p-5 text-center">
            <i class="bi bi-bag-x fs-1 d-block mb-2 text-muted"></i>
            <p class="text-muted-ht mb-3">Keranjang belanjamu masih kosong.</p>
            <a href="{{ route('shop.catalog') }}" class="btn btn-ht-primary">MULAI BELANJA</a>
        </div>
    @else
        @if(!empty($hasUnavailableItems))
            <div class="alert alert-danger small mb-3">
                <i class="bi bi-exclamation-triangle me-1"></i>
                Ada produk di keranjang yang stoknya tidak mencukupi atau sedang dinonaktifkan. Sesuaikan jumlah atau hapus item tersebut sebelum melanjutkan checkout.
            </div>
        @endif
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="bg-white border table-responsive ht-card gs-reveal">
                    <table class="table align-middle mb-0">
                        <thead style="background: var(--dark);"><tr class="small"><th>PRODUK</th><th>SIZE</th><th>HARGA</th><th style="min-width: 145px;">QTY</th><th>SUBTOTAL</th><th></th></tr></thead>
                        <tbody>
                            @foreach($cartItems as $key => $item)
                            @php $sub = (float) $item['price'] * (int) $item['quantity']; @endphp
                            <tr class="{{ !empty($item['unavailable_reason']) ? 'table-warning' : '' }}">
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        @if(!empty($item['image_path']))
                                            <img src="{{ asset('storage/' . $item['image_path']) }}" alt="{{ $item['name'] }}" class="border" style="width: 44px; height: 44px; object-fit: cover;">
                                        @else
                                            <div class="border d-flex align-items-center justify-content-center text-white font-display" style="width: 44px; height: 44px; background: {{ $item['color_hex'] ?? '#800020' }}; font-size: 0.7rem;">H&amp;T</div>
                                        @endif
                                        <div>
                                            <a href="{{ route('shop.product', $item['product_id']) }}" class="fw-bold text-decoration-none" style="color: var(--maroon);">{{ $item['name'] }}</a>
                                            @if(!empty($item['unavailable_reason']))
                                                <div class="small text-danger mt-1">{{ $item['unavailable_reason'] }}</div>
                                            @else
                                                <div class="small text-muted">Stok tersedia: {{ $item['stock'] }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge bg-light text-dark border">{{ $item['size'] }}</span></td>
                                <td class="small">Rp {{ number_format((float) $item['price'], 0, ',', '.') }}</td>
                                <td>
                                    @if(!empty($item['is_active']) && ($item['stock'] ?? 0) > 0)
                                        <form action="{{ route('shop.cart.update', $key) }}" method="POST" class="d-flex align-items-center gap-1">
                                            @csrf
                                            @method('PATCH')
                                            <input type="number" name="quantity" value="{{ $item['quantity'] }}" min="1" max="{{ $item['stock'] }}" class="form-control form-control-sm form-control-ht text-center" style="width: 68px;" aria-label="Jumlah {{ $item['name'] }}" required>
                                            <button type="submit" class="btn btn-sm btn-ht-outline px-2" title="Perbarui jumlah"><i class="bi bi-arrow-clockwise"></i></button>
                                        </form>
                                    @else
                                        <span class="small text-muted">{{ $item['quantity'] }}</span>
                                    @endif
                                </td>
                                <td class="fw-semibold">Rp {{ number_format($sub, 0, ',', '.') }}</td>
                                <td>
                                    <form action="{{ route('shop.cart.remove', $key) }}" method="POST" onsubmit="return confirm('Hapus item ini dari keranjang?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-0" title="Hapus item"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-center mt-4">
                    {{ $cartItems->links('pagination::bootstrap-5') }}
                </div>
            </div>
            <div class="col-lg-4">
                <div class="bg-white border p-4">
                    <h5 class="font-display mb-3">RINGKASAN KERANJANG</h5>
                    <div class="d-flex justify-content-between small text-muted mb-2">
                        <span>Total Item</span>
                        <span>{{ collect(session('cart', []))->sum('quantity') }} pcs</span>
                    </div>
                    <div class="d-flex justify-content-between mb-3 pt-2 border-top">
                        <span>Subtotal</span>
                        <strong class="fs-5">Rp {{ number_format($total, 0, ',', '.') }}</strong>
                    </div>
                    <div class="small text-muted-ht mb-3">
                        <i class="bi bi-truck me-1"></i> Gratis ongkir dasar (&ge; Rp 750.000) khusus Pulau Jawa.
                    </div>
                    @if(!empty($hasUnavailableItems))
                        <button type="button" class="btn btn-secondary w-100 py-3" disabled>PERBAIKI KERANJANG DAHULU</button>
                    @else
                        <a href="{{ route('shop.checkout', ['type' => 'regular']) }}" class="btn btn-ht-primary w-100 py-3">LANJUT KE CHECKOUT</a>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
@endsection