@extends('layouts.app')
@section('title', 'Hoops & Threads | Wear Your Game. Live Your Passion.')

@section('content')
<section class="py-5" style="background-color: var(--dark); border-bottom: 1px solid rgba(128,0,32,0.12);">
    <div class="container py-lg-4">
        <div class="row align-items-center g-5">
            <div class="col-lg-6 gs-hero-stagger">
                <div class="small fw-bold text-uppercase mb-2" style="color: var(--primary); letter-spacing: 1.5px;">NEW SEASON • 2026</div>
                <h1 class="display-2 fw-bold lh-1 mb-3">WEAR YOUR GAME.<br>LIVE YOUR PASSION.</h1>
                <p class="text-muted-ht mb-4">Sportswear that moves beyond the court. Designed for the game, built for everyday culture.</p>
                <div class="d-flex flex-wrap gap-3 mb-5">
                    <a href="{{ route('shop.catalog') }}" class="btn btn-ht-primary px-4 py-3">SHOP THE DROP</a>
                    <a href="{{ route('shop.catalog', ['tab' => 'custom']) }}" class="btn btn-ht-outline px-4 py-3">CUSTOMIZE YOURS</a>
                </div>
                <div class="row border-top pt-4" style="border-color: rgba(128,0,32,0.15) !important;">
                    <div class="col-4"><h3 class="fw-bold mb-0">48H</h3><small class="text-muted-ht">CUSTOM MOCKUP</small></div>
                    <div class="col-4"><h3 class="fw-bold mb-0">100%</h3><small class="text-muted-ht">PRO-GRADE MESH</small></div>
                    <div class="col-4"><h3 class="fw-bold mb-0">4.9★</h3><small class="text-muted-ht">COMMUNITY RATING</small></div>
                </div>
            </div>
            <div class="col-lg-6 gs-hero-stagger">
                <div class="p-5 text-center text-white ht-hero-card" style="background: linear-gradient(135deg, #24070D 0%, #800020 100%); display:flex; flex-direction:column; justify-content:center;">
                    <div class="border border-light d-inline-block mx-auto px-3 py-1 mb-3 small">EST. 2021 • COURTSIDE ATELIER</div>
                    <h2 class="display-4 fw-bold">GAME DAY ESSENTIALS</h2>
                    <p class="opacity-75 mb-4">Ready-to-wear Jerseys & Full Custom Team Kits</p>
                    <a href="{{ route('shop.catalog') }}" class="btn btn-light rounded-0 mx-auto px-4 fw-bold" style="color: var(--maroon);">EXPLORE COLLECTION</a>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="py-2 text-white small fw-bold" style="background: var(--secondary); letter-spacing: 1.5px;">
    <div class="container d-flex justify-content-around text-center">
        <span>• GAME DAY ESSENTIALS</span>
        <span>• OWN YOUR COLORS</span>
        <span class="d-none d-md-inline">• BUILT FOR THE CULTURE</span>
    </div>
</div>

<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <div class="small fw-bold" style="color: var(--primary);">FEATURED DROPS</div>
                <h2 class="display-6 fw-bold mb-0">COURT-READY LINEUP</h2>
            </div>
            <a href="{{ route('shop.catalog') }}" class="btn btn-ht-outline py-2 px-3">VIEW ALL →</a>
        </div>
        <div class="row g-4 gs-stagger-group">
            @foreach($featuredProducts as $prod)
            <div class="col-md-4 gs-stagger-item">
                <div class="card bg-white border h-100 d-flex flex-column ht-card ht-product-card overflow-hidden">
                    <div class="card-img-top position-relative overflow-hidden ht-product-thumb" style="background-color: {{ $prod->color_hex }};">
                        @if($prod->stock <= 0)
                            <span class="badge bg-danger position-absolute top-0 end-0 m-3" style="z-index: 2;">STOK HABIS</span>
                        @endif
                        @if($prod->badge)<span class="badge bg-warning text-dark position-absolute top-0 start-0 m-3" style="z-index: 2;">{{ $prod->badge }}</span>@endif
                        @if($prod->image_path)
                            <img src="{{ asset('storage/' . $prod->image_path) }}" alt="{{ $prod->name }}" class="w-100 h-100" style="object-fit: cover;">
                        @else
                            <div class="w-100 h-100 d-flex flex-column justify-content-center align-items-center text-center text-white p-4">
                                <div class="font-display fs-1 fw-bold">H&T</div>
                                <small class="opacity-75">{{ $prod->category }}</small>
                            </div>
                        @endif
                    </div>
                    <div class="card-body p-4 flex-grow-1 d-flex flex-column justify-content-between">
                        <div>
                            <h5 class="card-title font-display mb-1">{{ $prod->name }}</h5>
                            <p class="card-text small text-muted-ht">{{ Str::limit($prod->description, 75) }}</p>
                        </div>
                        <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                            <span class="fw-bold">Rp {{ number_format($prod->price, 0, ',', '.') }}</span>
                            <a href="{{ route('shop.product', $prod->id) }}" class="btn btn-sm btn-ht-primary py-1 px-3">Detail</a>
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

<section class="py-5" style="background-color: var(--dark); border-top: 1px solid rgba(128,0,32,0.12);">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-2 mb-4">
            <div>
                <div class="small fw-bold" style="color: var(--primary);">TRANSPARANSI WAKTU &amp; PENGIRIMAN</div>
                <h2 class="display-6 fw-bold mb-0">ESTIMASI PENGERJAAN &amp; PENGIRIMAN</h2>
            </div>
            <a href="{{ route('shop.catalog', ['tab' => 'custom']) }}" class="btn btn-ht-outline py-2 px-3">MULAI CUSTOM JERSEY →</a>
        </div>
        <div class="row g-4">
            <div class="col-md-5">
                <div class="bg-white border p-4 h-100 ht-card">
                    <span class="badge bg-dark mb-2">READY STOCK</span>
                    <h4 class="font-display mb-3">{{ \App\Models\Order::ESTIMATION_SUMMARY['regular']['title'] }}</h4>
                    <ul class="list-unstyled small mb-3">
                        @foreach(\App\Models\Order::ESTIMATION_SUMMARY['regular']['items'] as $item)
                            <li class="d-flex justify-content-between py-2 border-bottom">
                                <span>{{ $item['label'] }}</span>
                                <strong style="color: var(--primary);">{{ $item['duration'] }}</strong>
                            </li>
                        @endforeach
                    </ul>
                    <div class="p-2 small" style="background: var(--dark);">
                        <strong>Total Estimasi:</strong> {{ \App\Models\Order::ESTIMATION_SUMMARY['regular']['total'] }}
                    </div>
                </div>
            </div>
            <div class="col-md-7">
                <div class="bg-white border p-4 h-100 ht-card">
                    <span class="badge bg-danger mb-2">MADE TO ORDER</span>
                    <h4 class="font-display mb-3">{{ \App\Models\Order::ESTIMATION_SUMMARY['custom']['title'] }}</h4>
                    <div class="row g-2 small mb-3">
                        @foreach(\App\Models\Order::ESTIMATION_SUMMARY['custom']['items'] as $item)
                            <div class="col-sm-6">
                                <div class="border p-2 d-flex justify-content-between align-items-center">
                                    <span>{{ $item['label'] }}</span>
                                    <strong style="color: var(--primary);">{{ $item['duration'] }}</strong>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="p-2 small mb-1" style="background: var(--dark);">
                        <strong>Total Estimasi Produksi:</strong> {{ \App\Models\Order::ESTIMATION_SUMMARY['custom']['total'] }}
                    </div>
                    <small class="text-muted-ht d-block">{{ \App\Models\Order::ESTIMATION_SUMMARY['custom']['note'] }}</small>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection