@extends('custom_design.CustomDesignLayout')
@section('title', 'Design Your Own Jersey | Hoops & Threads')

@push('styles')
<style>
    .step-badge {
        width: 30px; height: 30px; border-radius: 50%;
        display: inline-flex; align-items: center; justify-content: center;
        font-size: 0.8rem; font-weight: 700;
        background-color: var(--dark); color: var(--text-maroon); border: 1px solid var(--text-maroon);
    }
    .step-badge.active { background-color: var(--text-maroon); color: #FFF9F2; }
    .option-card {
        border: 1px solid rgba(128, 0, 32, 0.25); background-color: #FFFFFF;
        cursor: pointer; transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.3s cubic-bezier(0.22, 1, 0.36, 1), border-color 0.2s ease, background-color 0.2s ease;
    }
    .option-card:hover {
        border-color: var(--primary);
        transform: translateY(-4px);
        box-shadow: 0 12px 24px -10px rgba(128, 0, 32, 0.18);
    }
    .option-card.selected { background-color: var(--dark); border: 2px solid var(--text-maroon); }
    .color-swatch {
        width: 28px; height: 28px; border-radius: 50%; cursor: pointer;
        border: 2px solid transparent; transition: transform 0.15s;
    }
    .color-swatch.active { transform: scale(1.15); outline: 2px solid var(--text-maroon); outline-offset: 2px; }
    .upload-zone {
        background-color: var(--dark); border: 1px dashed var(--text-maroon);
        padding: 24px; text-align: center; cursor: pointer;
    }
    .preview-box { background-color: var(--dark); border: 1px solid rgba(128, 0, 32, 0.15); padding: 24px; }
</style>
@endpush

@section('content')
<section class="hero-section py-5 text-center">
    <div class="container gs-hero-stagger">
        <p class="small fw-bold text-uppercase mb-1" style="color: var(--primary); letter-spacing: 1.5px;">BUILT BY YOU</p>
        <h1 class="display-4 fw-bold mb-2">DESIGN YOUR OWN JERSEY.</h1>
        <p class="text-muted-ht mb-0">Bring your team's identity to life. Your custom mockup will be reviewed by our admin team.</p>
    </div>
</section>

<div class="border-bottom py-3" style="border-color: rgba(128,0,32,0.12) !important;">
    <div class="container">
        <div class="d-flex justify-content-center align-items-center gap-4 gap-md-5 text-center">
            <div>
                <div class="step-badge active mb-1">1</div>
                <div class="small fw-bold" style="font-size: 0.7rem;">CHOOSE STYLE</div>
            </div>
            <div style="width: 40px; height: 1px; background: rgba(128,0,32,0.3);"></div>
            <div>
                <div class="step-badge active mb-1">2</div>
                <div class="small fw-bold" style="font-size: 0.7rem;">PERSONALIZE</div>
            </div>
            <div style="width: 40px; height: 1px; background: rgba(128,0,32,0.3);"></div>
            <div>
                <div class="step-badge mb-1">3</div>
                <div class="small text-muted-ht fw-bold" style="font-size: 0.7rem;">APPROVAL & PAY</div>
            </div>
        </div>
    </div>
</div>

<section class="py-5">
    <div class="container">
        <form action="{{ route('custom-design.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="row g-5">
                <!-- KOLOM KIRI: FORM 5 LANGKAH -->
                <div class="col-lg-7">
                    <!-- 01. CHOOSE YOUR SPORT -->
                    <div class="mb-5">
                        <h5 class="font-display mb-3"><span class="section-number">01</span> CHOOSE YOUR SPORT</h5>
                        <input type="hidden" name="sport" id="inputSport" value="{{ old('sport', 'Basketball') }}">
                        <div class="row g-3">
                            @foreach([
                                ['name' => 'Football', 'icon' => 'bi-dribbble'],
                                ['name' => 'Basketball', 'icon' => 'bi-record-circle'],
                                ['name' => 'Other', 'icon' => 'bi-pentagon']
                            ] as $sport)
                            <div class="col-4">
                                <div class="option-card p-3 text-center sport-option {{ old('sport', 'Basketball') === $sport['name'] ? 'selected' : '' }}"
                                     data-sport="{{ $sport['name'] }}">
                                    <i class="bi {{ $sport['icon'] }} fs-4 d-block mb-2"></i>
                                    <span class="small fw-semibold">{{ $sport['name'] }}</span>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- 02. JERSEY FOUNDATION -->
                    <div class="mb-5">
                        <h5 class="font-display mb-3"><span class="section-number">02</span> JERSEY FOUNDATION</h5>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-uppercase text-muted-ht">Jersey Type</label>
                                <select name="jersey_type" class="form-select form-select-ht" required>
                                    <option value="Pro game jersey">Pro game jersey</option>
                                    <option value="Replica jersey">Replica jersey</option>
                                    <option value="Training jersey">Training jersey</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-uppercase text-muted-ht">Team Name</label>
                                <input type="text" name="team_name" id="inputTeamName" class="form-control form-control-ht"
                                       placeholder="e.g. Southside Ballers" value="{{ old('team_name') }}" maxlength="25" required>
                            </div>
                        </div>

                        <label class="form-label small fw-bold text-uppercase text-muted-ht d-block">Base Color</label>
                        <input type="hidden" name="base_color" id="inputBaseColor" value="{{ old('base_color', '#800020') }}">
                        <div class="d-flex gap-3 align-items-center mt-2">
                            @foreach(['#800020', '#AD3A05', '#1B4332', '#E45742', '#141B41', '#212529'] as $hex)
                                <div class="color-swatch {{ old('base_color', '#800020') === $hex ? 'active' : '' }}"
                                     style="background-color: {{ $hex }};"
                                     data-color="{{ $hex }}"></div>
                            @endforeach
                        </div>
                    </div>

                    <!-- 03. PERSONALIZATION -->
                    <div class="mb-5">
                        <h5 class="font-display mb-3"><span class="section-number">03</span> PERSONALIZATION</h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-uppercase text-muted-ht">Player Name</label>
                                <input type="text" name="player_name" id="inputPlayerName" class="form-control form-control-ht"
                                       placeholder="e.g. NABIL" value="{{ old('player_name') }}" maxlength="16" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-uppercase text-muted-ht">Player Number</label>
                                <input type="text" name="player_number" id="inputPlayerNumber" class="form-control form-control-ht"
                                       placeholder="10" value="{{ old('player_number', '10') }}" maxlength="3" required>
                            </div>
                        </div>
                    </div>

                    <!-- 04. CHOOSE A TEMPLATE & UPLOAD DESIGN -->
                    <div class="mb-5">
                        <h5 class="font-display mb-3"><span class="section-number">04</span> CHOOSE A TEMPLATE</h5>
                        <input type="hidden" name="custom_design_template_id" id="inputTemplateId"
                               value="{{ old('custom_design_template_id', $templates->first()->id ?? '') }}">

                        <div class="row g-3 mb-3">
                            @foreach($templates as $index => $tpl)
                            <div class="col-4">
                                <div class="option-card p-2 text-center template-option {{ $index === 0 ? 'selected' : '' }}"
                                     data-id="{{ $tpl->id }}"
                                     data-color="{{ $tpl->default_color }}"
                                     data-price="{{ $tpl->base_price }}">
                                    <div class="py-4 mb-2 text-white font-display" style="background-color: {{ $tpl->default_color }};">
                                        <div style="font-size: 0.7rem;">H&T</div>
                                        <div class="fs-3 fw-bold">1{{ $index }}</div>
                                    </div>
                                    <div class="small fw-semibold">{{ $tpl->name }}</div>
                                    <div class="text-muted-ht" style="font-size: 0.7rem;">Rp {{ number_format($tpl->base_price, 0, ',', '.') }}</div>
                                </div>
                            </div>
                            @endforeach
                        </div>

                        <label class="upload-zone w-100 d-block" for="uploaded_design">
                            <i class="bi bi-upload fs-4 d-block mb-1"></i>
                            <div class="small fw-bold">Upload your own design</div>
                            <div class="text-muted-ht small" id="fileNameLabel">PNG, JPG, SVG or PDF • Max 5MB</div>
                            <span class="d-inline-block mt-2 small text-decoration-underline fw-semibold">Choose File</span>
                            <input type="file" name="uploaded_design" id="uploaded_design" class="d-none" accept=".png,.jpg,.jpeg,.svg,.pdf">
                        </label>
                    </div>

                    <!-- 05. ORDER DETAILS -->
                    <div class="mb-4">
                        <h5 class="font-display mb-3"><span class="section-number">05</span> ORDER DETAILS</h5>
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-uppercase text-muted-ht">Size</label>
                                <select name="size" class="form-select form-select-ht" required>
                                    <option value="S">S</option>
                                    <option value="M">M</option>
                                    <option value="L" selected>L</option>
                                    <option value="XL">XL</option>
                                    <option value="XXL">XXL</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-uppercase text-muted-ht">Quantity</label>
                                <input type="number" name="quantity" id="inputQuantity" class="form-control form-control-ht"
                                       value="{{ old('quantity', 1) }}" min="1" max="500" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-uppercase text-muted-ht">Fit</label>
                                <select name="fit" class="form-select form-select-ht" required>
                                    <option value="Unisex">Unisex</option>
                                    <option value="Athletic Slim">Athletic Slim</option>
                                    <option value="Oversized Street">Oversized Street</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold text-uppercase text-muted-ht">Nomor WhatsApp Aktif (Untuk Konfirmasi & Progres)</label>
                            <input type="text" name="customer_whatsapp" class="form-control form-control-ht"
                                   placeholder="Contoh: 081234567890"
                                   value="{{ old('customer_whatsapp', Auth::user()->whatsapp_number ?? '') }}" required>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-bold text-uppercase text-muted-ht">Additional Notes</label>
                            <textarea name="additional_notes" rows="3" class="form-control form-control-ht"
                                      placeholder="Tell us about special details, placement, or references...">{{ old('additional_notes') }}</textarea>
                        </div>

                        @auth
                            <button type="submit" class="btn btn-ht-primary w-100 py-3">
                                SUBMIT CUSTOM DESIGN <i class="bi bi-arrow-right ms-2"></i>
                            </button>
                        @else
                            <button type="button" id="btnGuestPrompt" class="btn btn-ht-primary w-100 py-3">
                                <i class="bi bi-lock-fill me-2"></i> LOGIN UNTUK MENGAJUKAN DESAIN
                            </button>
                        @endauth
                    </div>
                </div>

                <!-- KOLOM KANAN: LIVE PREVIEW STICKY -->
                <div class="col-lg-5">
                    <div class="sticky-top" style="top: 90px;">
                        <div class="preview-box ht-card ht-skeleton-wrap text-center mb-3" id="livePreviewBox">
                            <div class="ht-skeleton-overlay">
                                <div class="ht-skeleton ht-skeleton-line short mx-auto"></div>
                                <div class="ht-skeleton ht-skeleton-box mx-auto" style="max-width: 220px; height: 260px;"></div>
                                <div class="ht-skeleton ht-skeleton-line medium mx-auto"></div>
                            </div>
                            <div class="small fw-bold text-muted-ht mb-3" style="letter-spacing: 1px;">LIVE PREVIEW</div>

                            <svg id="jerseySvg" viewBox="0 0 260 320" width="240" height="300" class="mx-auto d-block">
                                <path id="jerseyBody" d="M65,20 L95,20 Q130,50 165,20 L195,20 L215,95 L200,105 L200,300 L60,300 L60,105 L45,95 Z"
                                      fill="#800020" stroke="#4a0012" stroke-width="2"/>
                                <rect x="60" y="105" width="12" height="195" fill="#E45742" opacity="0.85"/>
                                <rect x="188" y="105" width="12" height="195" fill="#E45742" opacity="0.85"/>
                                <path d="M95,20 Q130,55 165,20" fill="none" stroke="#FFF9F2" stroke-width="4"/>
                                <text id="previewTeamText" x="130" y="95" text-anchor="middle" fill="#FFF9F2"
                                      font-family="Oswald, sans-serif" font-size="14" font-weight="700" letter-spacing="1.5">
                                    H&T
                                </text>
                                <text id="previewNumberText" x="130" y="165" text-anchor="middle" fill="#FFF9F2"
                                      font-family="Oswald, sans-serif" font-size="64" font-weight="700">
                                    10
                                </text>
                                <text id="previewPlayerText" x="130" y="255" text-anchor="middle" fill="#FFF9F2"
                                      font-family="Oswald, sans-serif" font-size="11" letter-spacing="2" opacity="0.9">
                                    YOUR NAME
                                </text>
                            </svg>
                        </div>

                        <div class="bg-white p-4 border ht-card gs-reveal" style="border-color: rgba(128,0,32,0.15) !important;">
                            <div class="small text-muted-ht mb-1">Estimated price</div>
                            <div class="d-flex align-items-baseline gap-2">
                                <h3 class="font-display fw-bold mb-0" id="previewTotalPrice">Rp 425.000</h3>
                                <span class="small text-muted-ht" id="previewQtyLabel">/ 1 piece</span>
                            </div>
                            <div class="small text-muted-ht mt-1" style="font-size: 0.75rem;">Tersedia opsi pembayaran DP 50% atau Lunas setelah disetujui Admin.</div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>
@endsection

@push('scripts')
<script>
    let currentUnitPrice = {{ $templates->first()->base_price ?? 425000 }};

    document.querySelectorAll('.sport-option').forEach(card => {
        card.addEventListener('click', function() {
            document.querySelectorAll('.sport-option').forEach(c => c.classList.remove('selected'));
            this.classList.add('selected');
            document.getElementById('inputSport').value = this.dataset.sport;
            if (typeof gsap !== 'undefined') {
                gsap.fromTo(this, { scale: 0.96 }, { scale: 1, duration: 0.35, ease: 'back.out(2)' });
            }
        });
    });

    document.querySelectorAll('.color-swatch').forEach(swatch => {
        swatch.addEventListener('click', function() {
            document.querySelectorAll('.color-swatch').forEach(s => s.classList.remove('active'));
            this.classList.add('active');
            const color = this.dataset.color;
            document.getElementById('inputBaseColor').value = color;
            document.getElementById('jerseyBody').setAttribute('fill', color);
            if (typeof gsap !== 'undefined') {
                gsap.fromTo('#jerseySvg', { scale: 0.97 }, { scale: 1, duration: 0.35, ease: 'back.out(1.7)' });
            }
        });
    });

    document.querySelectorAll('.template-option').forEach(tpl => {
        tpl.addEventListener('click', function() {
            document.querySelectorAll('.template-option').forEach(t => t.classList.remove('selected'));
            this.classList.add('selected');
            document.getElementById('inputTemplateId').value = this.dataset.id;

            const color = this.dataset.color;
            currentUnitPrice = parseFloat(this.dataset.price);
            document.getElementById('inputBaseColor').value = color;
            document.getElementById('jerseyBody').setAttribute('fill', color);
            updateTotalPrice();

            if (window.htFlashShimmer) {
                window.htFlashShimmer(document.getElementById('livePreviewBox'), 180);
            }
            if (typeof gsap !== 'undefined') {
                gsap.fromTo(this, { scale: 0.96 }, { scale: 1, duration: 0.35, ease: 'back.out(2)' });
                gsap.fromTo('#jerseySvg', { y: 6, opacity: 0.7 }, { y: 0, opacity: 1, duration: 0.35, ease: 'power2.out' });
            }
        });
    });

    document.getElementById('inputTeamName').addEventListener('input', function() {
        document.getElementById('previewTeamText').textContent = this.value.trim().toUpperCase() || 'H&T';
    });

    document.getElementById('inputPlayerName').addEventListener('input', function() {
        document.getElementById('previewPlayerText').textContent = this.value.trim().toUpperCase() || 'YOUR NAME';
    });

    document.getElementById('inputPlayerNumber').addEventListener('input', function() {
        document.getElementById('previewNumberText').textContent = this.value.trim() || '10';
    });

    const qtyInput = document.getElementById('inputQuantity');
    function updateTotalPrice() {
        const qty = Math.max(1, parseInt(qtyInput.value) || 1);
        const total = currentUnitPrice * qty;
        document.getElementById('previewTotalPrice').textContent = 'Rp ' + total.toLocaleString('id-ID');
        document.getElementById('previewQtyLabel').textContent = `/ ${qty} ${qty > 1 ? 'pieces' : 'piece'}`;
    }
    qtyInput.addEventListener('input', updateTotalPrice);

    document.getElementById('uploaded_design').addEventListener('change', function() {
        if (this.files && this.files[0]) {
            document.getElementById('fileNameLabel').innerHTML = `<strong class="text-success">File dipilih: ${this.files[0].name}</strong>`;
        }
    });

    const btnGuest = document.getElementById('btnGuestPrompt');
    if (btnGuest) {
        btnGuest.addEventListener('click', function () {
            swalWithBootstrapButtons.fire({
                title: "Login Diperlukan",
                text: "Sebagai Guest kamu bebas mencoba desain, tapi kamu harus login dulu untuk mengirim pengajuan pesanan!",
                icon: "info",
                showCancelButton: true,
                confirmButtonText: "Login Sekarang",
                cancelButtonText: "Nanti Dulu",
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = "{{ route('login') }}";
                }
            });
        });
    }
</script>
@endpush