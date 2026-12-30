@extends('layouts.app')
@section('title', 'Shop & Custom Jersey | Hoops & Threads')

@push('styles')
<style>
    #shopTab .shop-mode-tab {
        background: transparent;
        border: 1px solid var(--maroon);
        border-radius: 3px;
        color: var(--maroon);
        font-family: 'Oswald', sans-serif;
        letter-spacing: 1px;
        padding: 10px 20px;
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

    .tpl-package-card {
        cursor: pointer;
        border-radius: 3px;
        transition: border-color 0.2s ease, background-color 0.2s ease, transform 0.2s ease;
    }

    .tpl-package-card:has(input:checked) {
        border-color: var(--maroon) !important;
        background-color: #FFF5EE !important;
        box-shadow: inset 0 0 0 1px var(--maroon);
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
            <div class="d-flex gap-2 mb-3 flex-wrap">
                @foreach(['All', 'Jerseys', 'Streetwear', 'Accessories'] as $cat)
                    <a href="{{ route('shop.catalog', array_filter(['category' => $cat, 'sort' => $sort, 'search' => request('search')], fn ($v) => filled($v))) }}"
                       class="btn btn-sm {{ request('category', 'All') === $cat ? 'btn-ht-primary' : 'btn-ht-outline' }} py-1 px-3">{{ $cat }}</a>
                @endforeach
            </div>
            <form method="GET" action="{{ route('shop.catalog') }}" class="d-flex flex-wrap align-items-center gap-2 mb-4">
                <input type="hidden" name="category" value="{{ request('category', 'All') }}">
                <input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm form-control-ht" style="max-width: 260px;" placeholder="Cari produk, SKU, deskripsi..." aria-label="Cari produk">
                <label for="catalogSort" class="small fw-bold ms-sm-2">URUTKAN:</label>
                <select id="catalogSort" name="sort" class="form-select form-select-sm form-select-ht" style="max-width: 190px;">
                    <option value="newest" @selected($sort === 'newest')>Terbaru</option>
                    <option value="name_asc" @selected($sort === 'name_asc')>Nama A-Z</option>
                    <option value="price_asc" @selected($sort === 'price_asc')>Harga terendah</option>
                    <option value="price_desc" @selected($sort === 'price_desc')>Harga tertinggi</option>
                </select>
                <button class="btn btn-sm btn-ht-primary py-1 px-3" type="submit"><i class="bi bi-search me-1"></i> Cari / Terapkan</button>
                @if(request('search'))
                    <a href="{{ route('shop.catalog', ['category' => request('category', 'All'), 'sort' => $sort]) }}" class="btn btn-sm btn-ht-outline py-1 px-3" title="Reset Pencarian">Reset</a>
                @endif
            </form>

            <div class="row g-4 gs-stagger-group">
                @forelse($products as $product)
                <div class="col-md-6 col-lg-4 gs-stagger-item">
                    <div class="card bg-white border h-100 d-flex flex-column ht-card ht-product-card ht-skeleton-wrap overflow-hidden">
                        <div class="ht-skeleton-overlay">
                            <div class="ht-skeleton ht-skeleton-box" style="height: 110px;"></div>
                            <div class="ht-skeleton ht-skeleton-line short"></div>
                            <div class="ht-skeleton ht-skeleton-line medium"></div>
                        </div>
                        <div class="card-img-top position-relative overflow-hidden ht-product-thumb-lg" style="background: {{ $product->color_hex }};">
                            @if($product->stock <= 0)
                                <span class="badge bg-danger position-absolute top-0 end-0 m-3" style="z-index: 2;">STOK HABIS</span>
                            @endif
                            @if($product->badge)<span class="badge bg-warning text-dark position-absolute top-0 start-0 m-3" style="z-index: 2;">{{ $product->badge }}</span>@endif
                            @if($product->image_path)
                                <img src="{{ asset('storage/' . $product->image_path) }}" alt="{{ $product->name }}" class="w-100 h-100" style="object-fit: cover;">
                                <span class="badge bg-dark bg-opacity-75 position-absolute bottom-0 end-0 m-2">Stok: {{ $product->stock }}</span>
                            @else
                                <div class="w-100 h-100 d-flex flex-column justify-content-center align-items-center text-center text-white p-4">
                                    <div class="font-display fs-1 fw-bold">H&T</div>
                                    <div class="small opacity-75">Stok: {{ $product->stock }}</div>
                                </div>
                            @endif
                        </div>
                        <div class="card-body p-4 flex-grow-1 d-flex flex-column justify-content-between">
                            <div>
                                <div class="small fw-bold" style="color: var(--primary);">{{ $product->category }}</div>
                                <h5 class="card-title font-display">{{ $product->name }}</h5>
                                <p class="card-text small text-muted-ht">{{ $product->description }}</p>
                            </div>
                            <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                                <span class="fw-bold">Rp {{ number_format($product->price, 0, ',', '.') }}</span>
                                <a href="{{ route('shop.product', $product->id) }}" class="btn btn-sm btn-ht-primary py-1 px-3">Beli / Detail</a>
                            </div>
                        </div>
                    </div>
                </div>
                @empty
                <div class="col-12">
                    <div class="bg-white border p-5 text-center text-muted">
                        <i class="bi bi-search fs-2 d-block mb-2"></i>
                        Produk tidak ditemukan. Coba ubah kata kunci atau kategori pencarian.
                    </div>
                </div>
                @endforelse
            </div>
            <div class="d-flex justify-content-center mt-4">
                {{ $products->links('pagination::bootstrap-5') }}
            </div>
        </div>

        <!-- TAB 2: CUSTOM JERSEY BUILDER -->
        <div class="tab-pane fade {{ request('tab') === 'custom' ? 'show active' : '' }}" id="tabCustom" role="tabpanel" aria-labelledby="shopTabCustom">
            <form action="{{ route('shop.custom.checkout') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="row g-5">
                    <div class="col-lg-7">
                        <h4 class="font-display mb-3">01. SPORT & JERSEY FOUNDATION</h4>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="small fw-bold">CABANG OLAHRAGA</label>
                                <select name="sport" class="form-select form-select-ht">
                                    <option value="Basketball" @selected(old('sport', 'Basketball') === 'Basketball')>Basketball</option>
                                    <option value="Football" @selected(old('sport') === 'Football')>Football / Futsal</option>
                                    <option value="Other" @selected(old('sport') === 'Other')>Lainnya</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="small fw-bold">TIPE JERSEY</label>
                                <select name="jersey_type" class="form-select form-select-ht">
                                    <option value="Pro Game Jersey" @selected(old('jersey_type', 'Pro Game Jersey') === 'Pro Game Jersey')>Pro Game Jersey</option>
                                    <option value="Replica Jersey" @selected(old('jersey_type') === 'Replica Jersey')>Replica Jersey</option>
                                    <option value="Training Jersey" @selected(old('jersey_type') === 'Training Jersey')>Training Jersey</option>
                                </select>
                            </div>
                        </div>

                        <h4 class="font-display mb-3">02. PERSONALISASI TIM</h4>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="cTeam" class="small fw-bold">NAMA TIM</label>
                                <input type="text" name="team_name" id="cTeam" value="{{ old('team_name') }}" class="form-control form-control-ht" placeholder="SOUTHSIDE" required>
                            </div>
                            <div class="col-md-6">
                                <label for="cQty" class="small fw-bold">JUMLAH (PCS)</label>
                                <input type="number" name="custom_qty" id="cQty" value="{{ old('custom_qty', 1) }}" class="form-control form-control-ht" min="1" required>
                            </div>
                        </div>

                        <h4 class="font-display mb-2">03. PAKET TEMPLATE JERSEY (SLEEVE & FIT)</h4>
                        <p class="small text-muted-ht mb-3">Pilih paket model lengan (Short Sleeve, Long Sleeve, Sleeveless) dan cutting (Regular Fit / Loose Fit / Oversize).</p>
                        <div class="row g-2 mb-3">
                            @foreach($templates as $tpl)
                            <div class="col-md-4 col-sm-6">
                                <label class="border bg-white p-3 d-block h-100 tpl-package-card">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <input type="radio"
                                               name="custom_design_template_id"
                                               value="{{ $tpl->id }}"
                                               data-price="{{ $tpl->base_price }}"
                                               data-color="{{ $tpl->default_color }}"
                                               data-accent="{{ $tpl->accent_color }}"
                                               data-sleeve="{{ $tpl->sleeve_type }}"
                                               data-fit="{{ $tpl->fit_type }}"
                                               class="tpl-radio"
                                               @checked(old('custom_design_template_id') ? (string) old('custom_design_template_id') === (string) $tpl->id : $loop->first)>
                                        <span class="d-inline-block border" style="width: 18px; height: 18px; background: {{ $tpl->default_color }};"></span>
                                    </div>
                                    <div class="fw-bold small">{{ $tpl->name }}</div>
                                    <div class="d-flex flex-wrap gap-1 my-1">
                                        <span class="badge bg-dark rounded-0">{{ $tpl->sleeve_type }}</span>
                                        <span class="badge bg-secondary rounded-0">{{ $tpl->fit_type }}</span>
                                    </div>
                                    <div class="small fw-bold mt-1" style="color: var(--primary);">Rp {{ number_format($tpl->base_price, 0, ',', '.') }}</div>
                                </label>
                            </div>
                            @endforeach
                        </div>
                        <div class="mb-4">
                            <label class="small fw-bold">UPLOAD GAMBAR DESAIN SENDIRI (OPSIONAL)</label>
                            <input type="file" name="uploaded_design" class="form-control form-control-ht" accept=".png,.jpg,.jpeg,.pdf,.svg">
                        </div>

                        <h4 class="font-display mb-3">04. DATA PEMAIN (FORMAT EXCEL) & CATATAN</h4>
                        <div class="p-3 mb-3 border" style="background: var(--dark);">
                            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                                <div>
                                    <div class="small fw-bold">TEMPLATE DATA PEMAIN (.XLSX)</div>
                                    <div class="small text-muted-ht">Urutan kolom wajib: <strong>[NO] [Nama Punggung] [No-Punggung] [Ukuran Baju]</strong></div>
                                </div>
                                <a href="{{ route('shop.custom.player-template') }}" class="btn btn-sm btn-ht-outline text-nowrap">
                                    <i class="bi bi-file-earmark-excel me-1"></i> Download Template Excel
                                </a>
                            </div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-12">
                                <label for="playerList" class="small fw-bold">UPLOAD FILE DATA PEMAIN *</label>
                                <div class="small text-muted-ht mb-2">Gunakan template Excel di atas atau unggah Excel/CSV/PDF/gambar (maks. 5 MB).</div>
                                <input type="file" name="player_list" id="playerList" class="form-control form-control-ht" accept=".pdf,.xlsx,.xls,.csv,.jpg,.jpeg,.png" required>
                                @error('player_list')
                                    <div class="small text-danger mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12">
                                <label for="customDescription" class="small fw-bold">CATATAN DESAIN TAMBAHAN (OPSIONAL)</label>
                                <textarea name="custom_description" id="customDescription" rows="2" class="form-control form-control-ht" placeholder="Contoh: Kerah V-neck putih, nomor punggung warna emas...">{{ old('custom_description') }}</textarea>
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
                            <div class="small fw-bold text-muted-ht mb-1">LIVE MOCKUP PREVIEW</div>
                            <div class="small fw-bold mb-2" id="svgSpecLabel" style="color: var(--primary);">
                                {{ $templates->first()?->sleeve_type ?? 'Short Sleeve' }} • {{ $templates->first()?->fit_type ?? 'Regular Fit' }}
                            </div>
                            <svg viewBox="0 0 260 320" width="190" height="235" class="mx-auto">
                                <!-- Sleeves (Short / Long / Sleeveless) -->
                                <path id="svgSleeves" d="M65,20 L40,85 L65,98 L65,45 M195,20 L220,85 L195,98 L195,45" fill="{{ $templates->first()?->default_color ?? '#800020' }}"/>
                                <!-- Jersey Body -->
                                <path id="svgBody" d="M65,20 L95,20 Q130,50 165,20 L195,20 L198,295 L62,295 Z" fill="{{ $templates->first()?->default_color ?? '#800020' }}"/>
                                <rect id="svgStripeL" x="62" y="95" width="11" height="200" fill="{{ $templates->first()?->accent_color ?? '#E45742' }}"/>
                                <rect id="svgStripeR" x="187" y="95" width="11" height="200" fill="{{ $templates->first()?->accent_color ?? '#E45742' }}"/>
                                <text id="svgTeam" x="130" y="95" text-anchor="middle" fill="#FFF" font-family="Oswald" font-size="15">H&T</text>
                                <text id="svgNum" x="130" y="170" text-anchor="middle" fill="#FFF" font-family="Oswald" font-size="64">00</text>
                                <text id="svgPlayer" x="130" y="255" text-anchor="middle" fill="#FFF" font-family="Oswald" font-size="12">PLAYER</text>
                            </svg>
                            <div class="small text-muted-ht">Potongan dan nama pemain mengikuti paket template & file Excel yang diunggah.</div>
                            <div class="bg-white p-3 mt-3 border">
                                <div class="small text-muted-ht">Estimasi Subtotal</div>
                                <h3 class="font-display mb-0" id="cTotal">Rp {{ number_format($templates->first()?->base_price ?? 425000, 0, ',', '.') }}</h3>
                            </div>
                        </div>

                        <div class="bg-white border p-4 mt-3">
                            <h6 class="font-display mb-2" style="color: var(--maroon);">
                                <i class="bi bi-clock-history me-1"></i> ESTIMASI WAKTU PENGERJAAN
                            </h6>
                            <div class="small text-muted-ht mb-2">
                                Estimasi pengerjaan dihitung dalam hari kerja sejak pembayaran awal dikonfirmasi:
                            </div>
                            <ul class="list-unstyled small mb-3">
                                @foreach(\App\Models\Order::ESTIMATION_SUMMARY['custom']['items'] as $est)
                                    <li class="d-flex justify-content-between py-1 border-bottom">
                                        <span>{{ $est['label'] }}</span>
                                        <strong style="color: var(--primary);">{{ $est['duration'] }}</strong>
                                    </li>
                                @endforeach
                            </ul>
                            <div class="p-2 border small" style="background: #FFF5EE;">
                                <div class="text-muted-ht">Estimasi Total Produksi (<span id="estQtyLabel">1</span> pcs):</div>
                                <strong class="fs-6" style="color: var(--maroon);" id="estDurationLabel">10-14 Hari Kerja</strong>
                                <div class="text-muted-ht mt-1">Belum termasuk estimasi pengiriman: Pulau Jawa 1-3 hari, Luar Pulau 3-10 hari kerja.</div>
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

    const selectedRadio = () => document.querySelector('.tpl-radio:checked');
    const quantityInput = document.getElementById('cQty');

    const updatePreview = () => {
        const radio = selectedRadio();
        const unitPrice = radio ? parseFloat(radio.dataset.price) : 425000;
        const bodyColor = radio?.dataset.color || '#800020';
        const accentColor = radio?.dataset.accent || '#E45742';
        const sleeve = radio?.dataset.sleeve || 'Short Sleeve';
        const fit = radio?.dataset.fit || 'Regular Fit';

        const svgBody = document.getElementById('svgBody');
        const svgSleeves = document.getElementById('svgSleeves');
        const svgStripeL = document.getElementById('svgStripeL');
        const svgStripeR = document.getElementById('svgStripeR');

        svgBody.setAttribute('fill', bodyColor);
        svgSleeves.setAttribute('fill', bodyColor);
        svgStripeL.setAttribute('fill', accentColor);
        svgStripeR.setAttribute('fill', accentColor);

        const isLoose = fit.toLowerCase().includes('loose');
        const bodyPath = isLoose
            ? 'M60,20 L95,20 Q130,50 165,20 L200,20 L208,298 L52,298 Z'
            : 'M65,20 L95,20 Q130,50 165,20 L195,20 L198,295 L62,295 Z';
        svgBody.setAttribute('d', bodyPath);

        if (sleeve === 'Long Sleeve') {
            svgSleeves.setAttribute('d', isLoose
                ? 'M60,20 L12,175 L38,185 L65,80 M200,20 L248,175 L222,185 L195,80'
                : 'M65,20 L18,170 L40,180 L67,78 M195,20 L242,170 L220,180 L193,78');
        } else if (sleeve === 'Short Sleeve') {
            svgSleeves.setAttribute('d', isLoose
                ? 'M60,20 L28,92 L58,108 L64,55 M200,20 L232,92 L202,108 L196,55'
                : 'M65,20 L38,88 L64,102 L67,50 M195,20 L222,88 L196,102 L193,50');
        } else {
            svgSleeves.setAttribute('d', '');
        }

        svgStripeL.setAttribute('x', isLoose ? '54' : '62');
        svgStripeR.setAttribute('x', isLoose ? '195' : '187');
        document.getElementById('svgSpecLabel').textContent = `${sleeve} • ${fit}`;
        document.getElementById('svgTeam').textContent = document.getElementById('cTeam').value.toUpperCase() || 'H&T';

        const qty = Math.max(1, parseInt(quantityInput.value, 10) || 1);
        document.getElementById('cTotal').textContent = 'Rp ' + (unitPrice * qty).toLocaleString('id-ID');

        const estQtyEl = document.getElementById('estQtyLabel');
        const estDurationEl = document.getElementById('estDurationLabel');
        if (estQtyEl && estDurationEl) {
            estQtyEl.textContent = qty;
            if (qty > 100) {
                estDurationEl.textContent = '15-21 Hari Kerja';
            } else if (qty > 30) {
                estDurationEl.textContent = '12-17 Hari Kerja';
            } else {
                estDurationEl.textContent = '10-14 Hari Kerja';
            }
        }
    };

    ['cTeam', 'cQty'].forEach(id => document.getElementById(id)?.addEventListener('input', updatePreview));
    document.querySelectorAll('.tpl-radio').forEach(r => r.addEventListener('change', updatePreview));
    updatePreview();
</script>
@endpush
