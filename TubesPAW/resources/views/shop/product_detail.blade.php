@extends('layouts.app')
@section('title', $product->name . ' | Hoops & Threads')
@section('content')
<div class="container py-5">
    <nav aria-label="breadcrumb" class="mb-4 small">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none" style="color: var(--maroon);">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('shop.catalog') }}" class="text-decoration-none" style="color: var(--maroon);">Shop</a></li>
            <li class="breadcrumb-item"><a href="{{ route('shop.catalog', ['category' => $product->category]) }}" class="text-decoration-none" style="color: var(--maroon);">{{ $product->category }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $product->name }}</li>
        </ol>
    </nav>
    <div class="row g-5 align-items-center">
        <div class="col-md-6">
            <div class="border position-relative overflow-hidden ht-card" style="background: {{ $product->color_hex }}; min-height: 320px;">
                @if($product->stock <= 0)
                    <span class="badge bg-danger rounded-0 position-absolute top-0 end-0 m-3" style="z-index: 2;">STOK HABIS</span>
                @endif
                @if($product->badge)<span class="badge bg-warning text-dark rounded-0 position-absolute top-0 start-0 m-3" style="z-index: 2;">{{ $product->badge }}</span>@endif
                @if($product->image_path)
                    <img src="{{ asset('storage/' . $product->image_path) }}" alt="{{ $product->name }}" class="w-100" style="height: 330px; object-fit: cover;">
                @else
                    <div class="p-5 text-center text-white d-flex flex-column justify-content-center" style="min-height: 320px;">
                        <div class="font-display display-1 fw-bold">H&T</div>
                        <div class="small">{{ $product->sku }} • {{ $product->category }}</div>
                    </div>
                @endif
            </div>
        </div>
        <div class="col-md-6">
            <div class="small fw-bold" style="color: var(--primary);">{{ $product->category }}</div>
            <h1 class="display-5 fw-bold mb-2">{{ $product->name }}</h1>
            <h3 class="fw-bold mb-3">Rp {{ number_format($product->price, 0, ',', '.') }}</h3>
            <p class="text-muted-ht mb-3">{{ $product->description }}</p>

            <div class="p-3 border mb-4 small" style="background: var(--dark);">
                <div class="fw-bold mb-1" style="color: var(--maroon);"><i class="bi bi-clock-history me-1"></i> Estimasi Proses &amp; Pengiriman</div>
                <div>Verifikasi &amp; packing ready stock: <strong>1 Hari Kerja</strong></div>
                <div>Pengiriman Pulau Jawa: <strong>1-3 Hari Kerja</strong> • Luar Pulau: <strong>3-10 Hari Kerja</strong></div>
            </div>

            @if(!$product->is_active)
                <div class="alert alert-warning border mb-0">
                    <i class="bi bi-slash-circle me-1"></i>
                    <strong>Produk ini sedang dinonaktifkan</strong> dan tidak tersedia untuk pembelian. Riwayat transaksi sebelumnya tetap tersimpan.
                </div>
            @elseif($product->stock <= 0)
                <div class="alert alert-danger border mb-3">
                    <i class="bi bi-exclamation-circle me-1"></i>
                    <strong>Stok Habis.</strong> Maaf, produk ini sementara tidak dapat dipesan.
                </div>
                <button type="button" class="btn btn-secondary w-100 py-3" disabled>STOK HABIS</button>
            @else
                <form action="{{ route('shop.cart.add', $product->id) }}" method="POST">
                    @csrf
                    <div class="row g-3 mb-4">
                        <div class="col-6">
                            <label class="small fw-bold">SIZE</label>
                            <select name="size" class="form-select form-select-ht">
                                <option value="S">S</option><option value="M">M</option><option value="L" selected>L</option><option value="XL">XL</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="small fw-bold">QUANTITY (Stok: {{ $product->stock }})</label>
                            <input type="number" name="quantity" class="form-control form-control-ht" value="1" min="1" max="{{ $product->stock }}">
                        </div>
                    </div>
                    @auth
                        <button class="btn btn-ht-primary w-100 py-3"><i class="bi bi-bag-plus me-2"></i> TAMBAH KE KERANJANG</button>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-ht-primary w-100 py-3">LOGIN UNTUK MEMBELI</a>
                    @endauth
                </form>
            @endif
        </div>
    </div>
</div>
@endsection