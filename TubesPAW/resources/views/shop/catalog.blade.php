@extends('layouts.app')
@section('title', 'Shop & Custom Jersey | Hoops & Threads')

@push('styles')
<style>
    #shopTab .shop-mode-tab {
        background: transparent;
        border: 1px solid var(--maroon);
        border-radius: 0;
        color: var(--maroon);
        font-family: 'Oswald', sans-serif;
        letter-spacing: 1px;
        padding: 11px 22px;
    }

    #shopTab .shop-mode-tab.active {
        background: var(--maroon);
        border-color: var(--maroon);
        color: #FFF9F2;
    }

    #shopTab .shop-mode-tab:not(.active):hover {
        background: var(--dark);
        color: var(--maroon);
    }
</style>
@endpush

@section('content')
<section class="py-4" style="background: var(--dark); border-bottom: 1px solid rgba(128,0,32,0.12);">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div class="gs-hero-stagger">
            <h1 class="display-5 fw-bold mb-0">COURTSIDE STORE & CUSTOM STUDIO</h1>
            <p class="small text-muted-ht mb-0">Pilih jersey siap pakai atau rancang identitas timmu sendiri.</p>
        </div>
        <!-- Switcher Mode: Katalog Ready Stock vs Custom Jersey -->
        <ul class="nav nav-pills gap-2" id="shopTab" role="tablist">
            <li class="nav-item">
                <button class="nav-link shop-mode-tab {{ request('tab') !== 'custom' ? 'active' : '' }}"
                        id="shopTabCatalog" data-bs-toggle="pill" data-bs-target="#tabCatalog"
                        type="button" role="tab" aria-controls="tabCatalog"
                        aria-selected="{{ request('tab') !== 'custom' ? 'true' : 'false' }}">
                    <i class="bi bi-grid me-1"></i> KATALOG TOKO
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link shop-mode-tab {{ request('tab') === 'custom' ? 'active' : '' }}"
                        id="shopTabCustom" data-bs-toggle="pill" data-bs-target="#tabCustom"
                        type="button" role="tab" aria-controls="tabCustom"
                        aria-selected="{{ request('tab') === 'custom' ? 'true' : 'false' }}">
                    <i class="bi bi-palette me-1"></i> CUSTOM JERSEY
                </button>
            </li>
        </ul>
    </div>
</section>

<div class="container py-5">
    <div class="tab-content">
        <!-- TAB 1: KATALOG PRODUK TOKO -->
        <div class="tab-pane fade {{ request('tab') !== 'custom' ? 'show active' : '' }}" id="tabCatalog" role="tabpanel" aria-labelledby="shopTabCatalog">
            <div class="d-flex gap-2 mb-4 flex-wrap">
                @foreach(['All', 'Jerseys', 'Streetwear', 'Accessories'] as $cat)
                    <a href="{{ route('shop.catalog', ['category' => $cat]) }}"
                       class="btn btn-sm {{ request('category', 'All') === $cat ? 'btn-ht-primary' : 'btn-ht-outline' }} py-1 px-3">{{ $cat }}</a>
                @endforeach
            </div>

            <div class="row g-4 gs-stagger-group">
                @foreach($products as $product)
                <div class="col-md-6 col-lg-4 gs-stagger-item">
                    <div class="bg-white border h-100 d-flex flex-column ht-card ht-skeleton-wrap">
                        <div class="ht-skeleton-overlay">
                            <div class="ht-skeleton ht-skeleton-box" style="height: 110px;"></div>
                            <div class="ht-skeleton ht-skeleton-line short"></div>
                            <div class="ht-skeleton ht-skeleton-line medium"></div>
                        </div>
                        <div class="position-relative overflow-hidden" style="height: 240px; background: {{ $product->color_hex }};">
                            @if($product->badge)<span class="badge bg-warning text-dark rounded-0 position-absolute top-0 start-0 m-3" style="z-index: 2;">{{ $product->badge }}</span>@endif
                            @if($product->image_path)
                                <img src="{{ asset('storage/' . $product->image_path) }}" alt="{{ $product->name }}" class="w-100 h-100" style="object-fit: cover;">
                                <span class="badge bg-dark bg-opacity-75 rounded-0 position-absolute bottom-0 end-0 m-2">Stok: {{ $product->stock }}</span>
                            @else
                                <div class="w-100 h-100 d-flex flex-column justify-content-center align-items-center text-center text-white p-4">
                                    <div class="font-display fs-1 fw-bold">H&T</div>
                                    <div class="small opacity-75">Stok: {{ $product->stock }}</div>
                                </div>
                            @endif
                        </div>
                        <div class="p-4 flex-grow-1 d-flex flex-column justify-content-between">
                            <div>
                                <div class="small fw-bold" style="color: var(--primary);">{{ $product->category }}</div>
                                <h5 class="font-display">{{ $product->name }}</h5>
                                <p class="small text-muted-ht">{{ $product->description }}</p>
                            </div>
                            <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                                <span class="fw-bold">Rp {{ number_format($product->price, 0, ',', '.') }}</span>
                                <a href="{{ route('shop.product', $product->id) }}" class="btn btn-sm btn-ht-primary py-1 px-3">Beli / Detail</a>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
            <div class="d-flex justify-content-center mt-4">
                {{ $products->links('pagination::bootstrap-5') }}
            </div>
        </div>

        <!-- TAB 2: CUSTOM JERSEY BUILDER (NYAMBUNG KE CHECKOUT) -->
        <div class="tab-pane fade {{ request('tab') === 'custom' ? 'show active' : '' }}" id="tabCustom" role="tabpanel" aria-labelledby="shopTabCustom">
            <form action="{{ route('shop.custom.checkout') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="row g-5">
                    <div class="col-lg-7">
                        <h4 class="font-display mb-3">01. SPORT & JERSEY FOUNDATION</h4>
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <label class="small fw-bold">CABANG OLAHRAGA</label>
                                <select name="sport" class="form-select form-select-ht">
                                    <option value="Basketball">Basketball</option>
                                    <option value="Football">Football</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="small fw-bold">TIPE JERSEY</label>
                                <select name="jersey_type" class="form-select form-select-ht">
                                    <option value="Pro Game Jersey">Pro Game Jersey</option>
                                    <option value="Replica Jersey">Replica Jersey</option>
                                    <option value="Training Jersey">Training Jersey</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="small fw-bold">WARNA DASAR</label>
                                <input type="color" name="base_color" id="customColor" class="form-control form-control-color w-100 rounded-0" value="#800020">
                            </div>
                        </div>

                        <h4 class="font-display mb-3">02. PERSONALISASI TIM</h4>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6"><label class="small fw-bold">NAMA TIM</label><input type="text" name="team_name" id="cTeam" class="form-control form-control-ht" placeholder="SOUTHSIDE" required></div>
                        </div>

                        <h4 class="font-display mb-3">03. TEMPLATE TOKO & UPLOAD REFERENSI</h4>
                        <div class="row g-2 mb-3">
                            @foreach($templates as $tpl)
                            <div class="col-4">
                                <label class="border bg-white p-2 d-block text-center" style="cursor:pointer;">
                                    <input type="radio" name="custom_design_template_id" value="{{ $tpl->id }}" data-price="{{ $tpl->base_price }}" data-color="{{ $tpl->default_color }}" class="tpl-radio" {{ $loop->first ? 'checked' : '' }}>
                                    <div class="fw-bold small mt-1">{{ $tpl->name }}</div>
                                    <div class="small text-muted-ht">Rp {{ number_format($tpl->base_price, 0, ',', '.') }}</div>
                                </label>
                            </div>
                            @endforeach
                        </div>
                        <div class="mb-4">
                            <label class="small fw-bold">UPLOAD GAMBAR DESAIN SENDIRI (OPSIONAL)</label>
                            <input type="file" name="uploaded_design" class="form-control form-control-ht" accept=".png,.jpg,.jpeg,.pdf,.svg">
                        </div>

                        <h4 class="font-display mb-3">04. JUMLAH & DATA PEMAIN</h4>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="small fw-bold">JUMLAH (PCS)</label>
                                <input type="number" name="custom_qty" id="cQty" class="form-control form-control-ht" value="1" min="1" required>
                            </div>
                            <div class="col-12">
                                <label for="playerList" class="small fw-bold">UPLOAD DAFTAR NAMA, NOMOR PUNGGUNG & UKURAN</label>
                                <div class="small text-muted-ht mb-2">Wajib untuk semua pesanan custom. Isi satu baris per jersey dan samakan jumlah baris dengan jumlah pesanan. Unggah PDF, Excel, CSV, JPG, atau PNG (maks. 5 MB).</div>
                                <input type="file" name="player_list" id="playerList" class="form-control form-control-ht" accept=".pdf,.xlsx,.xls,.csv,.jpg,.jpeg,.png" required>
                                @error('player_list')
                                    <div class="small text-danger mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        @auth
                            <button type="submit" class="btn btn-ht-primary w-100 py-3">LANJUT KE CHECKOUT <i class="bi bi-arrow-right ms-1"></i></button>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-ht-primary w-100 py-3">LOGIN UNTUK CHECKOUT CUSTOM JERSEY</a>
                        @endauth
                    </div>

                    <!-- LIVE PREVIEW -->
                    <div class="col-lg-5">
                        <div class="p-4 text-center" style="background: var(--dark); border: 1px solid rgba(128,0,32,0.15);">
                            <div class="small fw-bold text-muted-ht mb-2">LIVE MOCKUP PREVIEW</div>
                            <svg viewBox="0 0 260 320" width="230" height="290" class="mx-auto">
                                <path id="svgBody" d="M65,20 L95,20 Q130,50 165,20 L195,20 L215,95 L200,105 L200,300 L60,300 L60,105 L45,95 Z" fill="#800020"/>
                                <rect x="60" y="105" width="12" height="195" fill="#E45742"/><rect x="188" y="105" width="12" height="195" fill="#E45742"/>
                                <text id="svgTeam" x="130" y="95" text-anchor="middle" fill="#FFF" font-family="Oswald" font-size="15">H&T</text>
                                <text id="svgNum" x="130" y="170" text-anchor="middle" fill="#FFF" font-family="Oswald" font-size="64">00</text>
                                <text id="svgPlayer" x="130" y="255" text-anchor="middle" fill="#FFF" font-family="Oswald" font-size="12">PLAYER</text>
                            </svg>
                            <div class="small text-muted-ht">Nama, nomor, dan ukuran pemain mengikuti daftar yang kamu unggah.</div>
                            <div class="bg-white p-3 mt-3 border">
                                <div class="small text-muted-ht">Estimasi Subtotal</div>
                                <h3 class="font-display mb-0" id="cTotal">Rp 425.000</h3>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('#shopTab [data-bs-toggle="pill"]').forEach((tab) => {
        tab.addEventListener('shown.bs.tab', (event) => {
            const url = new URL(window.location.href);
            if (event.target.id === 'shopTabCustom') {
                url.searchParams.set('tab', 'custom');
            } else {
                url.searchParams.delete('tab');
            }
            url.searchParams.delete('page');
            window.history.replaceState({}, '', url);
        });
    });

    let unitPrice = {{ $templates->first()->base_price ?? 425000 }};
    const quantityInput = document.getElementById('cQty');
    const updatePreview = () => {
        document.getElementById('svgBody').setAttribute('fill', document.getElementById('customColor').value);
        document.getElementById('svgTeam').textContent = document.getElementById('cTeam').value.toUpperCase() || 'H&T';
        const qty = Math.max(1, parseInt(quantityInput.value) || 1);
        document.getElementById('cTotal').textContent = 'Rp ' + (unitPrice * qty).toLocaleString('id-ID');
    };
    ['customColor', 'cTeam', 'cQty'].forEach(id => document.getElementById(id)?.addEventListener('input', updatePreview));
    document.querySelectorAll('.tpl-radio').forEach(r => r.addEventListener('change', function() {
        unitPrice = parseFloat(this.dataset.price);
        document.getElementById('customColor').value = this.dataset.color;
        updatePreview();
    }));
</script>
@endpush