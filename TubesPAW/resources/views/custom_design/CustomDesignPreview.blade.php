@extends('custom_design.CustomDesignLayout')
@section('title', 'Review Your Design | ' . $design->order_code)

@section('content')
<section class="hero-section py-4">
    <div class="container gs-hero-stagger">
        <div class="small text-muted-ht mb-2">
            Home / Custom Jersey / <strong>Order & Design Review</strong>
        </div>
        <div class="small fw-bold" style="color: var(--primary);">ORDER #{{ $design->order_code }}</div>
        <h1 class="display-5 fw-bold mb-1">REVIEW YOUR DESIGN</h1>
        <p class="text-muted-ht mb-0">Take a close look. Production begins after admin approval & payment confirmation.</p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row g-5">
            <!-- KOLOM KIRI: FRONT & BACK MOCKUP -->
            <div class="col-lg-6 gs-reveal">
                <div class="p-4 ht-card ht-skeleton-wrap" style="background-color: var(--dark); border: 1px solid rgba(128,0,32,0.15);">
                    <div class="ht-skeleton-overlay">
                        <div class="ht-skeleton ht-skeleton-line short"></div>
                        <div class="row g-3 my-2">
                            <div class="col-6"><div class="ht-skeleton ht-skeleton-box" style="height: 220px;"></div></div>
                            <div class="col-6"><div class="ht-skeleton ht-skeleton-box" style="height: 220px;"></div></div>
                        </div>
                        <div class="ht-skeleton ht-skeleton-line medium mx-auto"></div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <span class="small fw-bold text-muted-ht">DESIGN MOCKUP • V{{ $design->revision_count + 1 }}</span>

                        @if($design->status === 'waiting_admin_approval')
                            <span class="badge rounded-0 px-3 py-2" style="background-color: #FFF3CD; color: #856404; border: 1px solid #FFEEBA;">
                                ● WAITING ADMIN APPROVAL
                            </span>
                        @elseif($design->status === 'revision_requested')
                            <span class="badge rounded-0 px-3 py-2" style="background-color: #F8D7DA; color: #842029;">
                                ● REVISION REQUESTED
                            </span>
                        @elseif($design->status === 'approved_waiting_payment')
                            <span class="badge rounded-0 px-3 py-2" style="background-color: #CFE2FF; color: #084298;">
                                ✔ APPROVED — WAITING PAYMENT
                            </span>
                        @elseif($design->status === 'waiting_final_payment')
                            <span class="badge rounded-0 px-3 py-2" style="background-color: #F8D7DA; color: #842029;">
                                ! WAITING FINAL PAYMENT (50%)
                            </span>
                        @else
                            <span class="badge rounded-0 px-3 py-2" style="background-color: #D1E7DD; color: #0F5132;">
                                ✔ {{ strtoupper(str_replace('_', ' ', $design->status)) }}
                            </span>
                        @endif
                    </div>

                    <div class="row text-center g-3 my-2">
                        <div class="col-6">
                            <svg viewBox="0 0 260 320" class="w-100" style="max-width: 210px;">
                                <path d="M65,20 L95,20 Q130,50 165,20 L195,20 L215,95 L200,105 L200,300 L60,300 L60,105 L45,95 Z"
                                      fill="{{ $design->base_color }}" stroke="#4a0012" stroke-width="2"/>
                                <rect x="60" y="105" width="12" height="195" fill="#E45742" opacity="0.85"/>
                                <rect x="188" y="105" width="12" height="195" fill="#E45742" opacity="0.85"/>
                                <path d="M95,20 Q130,55 165,20" fill="none" stroke="#FFF9F2" stroke-width="4"/>
                                <text x="130" y="110" text-anchor="middle" fill="#FFF9F2" font-family="Oswald, sans-serif" font-size="18" font-weight="700">
                                    {{ Str::limit($design->team_name, 12, '') }}
                                </text>
                                <text x="130" y="175" text-anchor="middle" fill="#FFF9F2" font-family="Oswald, sans-serif" font-size="56" font-weight="700">
                                    {{ $design->player_number }}
                                </text>
                                <text x="130" y="285" text-anchor="middle" fill="#FFF9F2" font-size="10" letter-spacing="2">FRONT</text>
                            </svg>
                        </div>

                        <div class="col-6">
                            <svg viewBox="0 0 260 320" class="w-100" style="max-width: 210px;">
                                <path d="M65,20 L95,20 Q130,35 165,20 L195,20 L215,95 L200,105 L200,300 L60,300 L60,105 L45,95 Z"
                                      fill="{{ $design->base_color }}" stroke="#4a0012" stroke-width="2"/>
                                <rect x="60" y="105" width="12" height="195" fill="#E45742" opacity="0.85"/>
                                <rect x="188" y="105" width="12" height="195" fill="#E45742" opacity="0.85"/>
                                <text x="130" y="110" text-anchor="middle" fill="#FFF9F2" font-family="Oswald, sans-serif" font-size="18" font-weight="700">
                                    {{ $design->player_name }}
                                </text>
                                <text x="130" y="175" text-anchor="middle" fill="#FFF9F2" font-family="Oswald, sans-serif" font-size="56" font-weight="700">
                                    {{ $design->player_number }}
                                </text>
                                <text x="130" y="285" text-anchor="middle" fill="#FFF9F2" font-size="10" letter-spacing="2">BACK</text>
                            </svg>
                        </div>
                    </div>

                    @if($design->uploaded_design_path)
                        <div class="mt-4 pt-3 border-top" style="border-color: rgba(128,0,32,0.15) !important;">
                            <div class="small fw-bold mb-2"><i class="bi bi-paperclip me-1"></i>File Desain Referensi Pelanggan:</div>
                            <a href="{{ asset('storage/' . $design->uploaded_design_path) }}" target="_blank" class="btn btn-sm btn-ht-outline py-1 px-3">
                                Lihat File Upload Pelanggan
                            </a>
                        </div>
                    @endif

                    <div class="text-center small text-muted-ht mt-4">
                        Mockup uploaded {{ $design->updated_at->format('d M Y, H:i') }}
                    </div>
                </div>
            </div>

            <!-- KOLOM KANAN: DESIGN SPECIFICATION & ORDER STATUS -->
            <div class="col-lg-6 gs-reveal">
                <div class="small fw-bold text-uppercase" style="color: var(--primary); letter-spacing: 1px;">DESIGN SPECIFICATION & ORDER STATUS</div>
                <h2 class="display-6 fw-bold mb-3">{{ $design->team_name }} — {{ strtoupper($design->jersey_type) }}</h2>

                <div class="p-3 mb-4 bg-white border" style="border-color: rgba(128,0,32,0.15) !important;">
                    <div class="d-flex justify-content-between small fw-bold mb-1">
                        <span>PROGRES PENGERJAAN</span>
                        <span>{{ $design->production_progress }}%</span>
                    </div>
                    <div class="progress rounded-0" style="height: 12px; background-color: var(--dark);">
                        <div class="progress-bar" id="orderProgressBar" role="progressbar"
                             data-progress="{{ $design->production_progress }}"
                             style="width: {{ $design->production_progress }}%; background-color: var(--primary);"></div>
                    </div>
                </div>

                <div class="border-top mb-4" style="border-color: rgba(128,0,32,0.15) !important;">
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted-ht small">Sport / Template</span>
                        <span class="fw-semibold small">{{ $design->sport }} / {{ $design->template->name ?? 'Custom Upload' }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted-ht small">Name / Number</span>
                        <span class="fw-semibold small">{{ $design->player_name }} | #{{ $design->player_number }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted-ht small">Size / Qty / Fit</span>
                        <span class="fw-semibold small">{{ $design->size }} / {{ $design->quantity }} pcs ({{ $design->fit }})</span>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted-ht small">WhatsApp Terdaftar</span>
                        <span class="fw-semibold small">{{ $design->customer_whatsapp }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted-ht small">Total Harga</span>
                        <span class="fw-bold">Rp {{ number_format($design->estimated_total, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted-ht small">Nominal DP (50%)</span>
                        <span class="fw-semibold text-primary">Rp {{ number_format($design->dp_amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted-ht small">Sisa Tagihan</span>
                        <span class="fw-bold text-danger">Rp {{ number_format($design->remaining_amount, 0, ',', '.') }}</span>
                    </div>
                </div>

                @if($design->revision_notes)
                    <div class="p-3 mb-3" style="background-color: #FFF3CD; border-left: 4px solid var(--primary);">
                        <div class="small fw-bold">Catatan Revisi Terakhir (Revisi ke-{{ $design->revision_count }}):</div>
                        <div class="small mb-0">{{ $design->revision_notes }}</div>
                    </div>
                @endif

                @if($design->status === 'waiting_admin_approval' || $design->status === 'revision_requested')
                    <div class="p-3 mb-3" style="background-color: #FFF3CD; border-left: 4px solid var(--primary);">
                        <div class="small fw-bold">MENUNGGU PERSETUJUAN ADMIN</div>
                        <p class="small mb-0">Admin sedang mengecek kelayakan desainmu. Setelah disetujui, kamu akan mendapat konfirmasi WhatsApp dan dapat memilih pembayaran DP 50% atau Lunas.</p>
                    </div>
                    <button type="button" class="btn btn-ht-outline w-100 py-3" data-bs-toggle="modal" data-bs-target="#revisionModal">
                        AJUKAN REVISI DESAIN
                    </button>

                @elseif($design->status === 'approved_waiting_payment')
                    <div class="p-4 bg-white border mb-3" style="border-color: var(--primary) !important;">
                        <h5 class="font-display mb-2">DESAIN DISETUJUI! PILIH SKEMA PEMBAYARAN</h5>
                        <p class="small text-muted-ht">Transfer ke <strong>BCA 8820192831 a.n. Hoops & Threads Indonesia</strong></p>

                        <form action="{{ route('custom-design.pay-initial', $design->order_code) }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="mb-3">
                                <div class="form-check p-3 border mb-2" style="background-color: var(--bg-cream);">
                                    <input class="form-check-input" type="radio" name="payment_scheme" id="payDp" value="dp_50" checked>
                                    <label class="form-check-label w-100" for="payDp">
                                        <strong>Bayar DP 50% (Rp {{ number_format($design->dp_amount, 0, ',', '.') }})</strong>
                                        <div class="small text-muted-ht">Sisa 50% wajib dilunasi saat pengerjaan mencapai 50%.</div>
                                    </label>
                                </div>
                                <div class="form-check p-3 border" style="background-color: var(--bg-cream);">
                                    <input class="form-check-input" type="radio" name="payment_scheme" id="payFull" value="full_payment">
                                    <label class="form-check-label w-100" for="payFull">
                                        <strong>Bayar Lunas 100% (Rp {{ number_format($design->estimated_total, 0, ',', '.') }})</strong>
                                        <div class="small text-muted-ht">Langsung diproses tanpa jeda penagihan di tengah jalan.</div>
                                    </label>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-bold">Upload Bukti Transfer *</label>
                                <input type="file" name="payment_proof" class="form-control form-control-ht" accept="image/*" required>
                            </div>

                            <button type="submit" class="btn btn-ht-primary w-100 py-3">
                                KONFIRMASI PEMBAYARAN & MULAI PRODUKSI
                            </button>
                        </form>
                    </div>

                @elseif($design->status === 'waiting_final_payment')
                    <div class="p-4 bg-white border border-danger mb-3">
                        <span class="badge bg-danger rounded-0 mb-2">TAGIHAN PELUNASAN (PROGRES 50%)</span>
                        <h5 class="font-display">PENGERJAAN SUDAH 50% — SILAKAN LUNASI SISA TAGIHAN</h5>
                        <p class="small text-muted-ht">
                            Jersey tim <strong>{{ $design->team_name }}</strong> sudah setengah jadi! Lunasi sisa pembayaran sebesar
                            <strong class="text-danger">Rp {{ number_format($design->remaining_amount, 0, ',', '.') }}</strong> agar proses dilanjutkan ke 100% & pengiriman.
                        </p>

                        <form action="{{ route('custom-design.pay-final', $design->order_code) }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Upload Bukti Pelunasan *</label>
                                <input type="file" name="final_proof" class="form-control form-control-ht" accept="image/*" required>
                            </div>
                            <button type="submit" class="btn btn-ht-primary w-100 py-3">
                                KIRIM BUKTI PELUNASAN
                            </button>
                        </form>
                    </div>

                @elseif($design->status === 'in_production' || $design->status === 'ready_to_ship')
                    <div class="p-3" style="background-color: var(--dark);">
                        <div class="small fw-bold"><i class="bi bi-gear-wide-connected me-1"></i> PESANAN SEDANG DIPRODUKSI ({{ $design->production_progress }}%)</div>
                        <p class="small text-muted-ht mb-0">Status Pembayaran: <strong>{{ $design->payment_status === 'paid_in_full' ? 'LUNAS' : 'DP 50% TERVERIFIKASI' }}</strong></p>
                    </div>

                @elseif($design->status === 'shipped')
                    <div class="p-4 bg-white border mb-3">
                        <span class="badge bg-primary rounded-0 mb-2">PESANAN DALAM PENGIRIMAN</span>
                        <h5 class="font-display mb-2">PAKET TELAH DIKIRIM!</h5>
                        <p class="small mb-3">
                            Kurir: <strong>{{ $design->courier_name }}</strong><br>
                            Nomor Resi: <strong>{{ $design->tracking_number }}</strong>
                        </p>
                        <form action="{{ route('custom-design.received', $design->order_code) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-ht-primary w-100 py-3">
                                <i class="bi bi-check-circle me-2"></i> KONFIRMASI PESANAN DITERIMA
                            </button>
                        </form>
                    </div>

                @elseif($design->status === 'completed')
                    <div class="p-4 text-center" style="background-color: #D1E7DD; color: #0F5132;">
                        <i class="bi bi-trophy-fill fs-3 d-block mb-1"></i>
                        <strong>PESANAN SELESAI!</strong>
                        <div class="small">Terima kasih telah membuat custom jersey di Hoops & Threads.</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>

<!-- Modal Request Revision -->
<div class="modal fade" id="revisionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-0" style="background-color: var(--bg-cream); border: 2px solid var(--text-maroon);">
            <form action="{{ route('custom-design.revision', $design->order_code) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header border-bottom" style="border-color: rgba(128,0,32,0.15) !important;">
                    <h5 class="modal-title font-display">REQUEST DESIGN REVISION</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-uppercase">Detail Perubahan yang Diinginkan *</label>
                        <textarea name="revision_notes" rows="4" class="form-control form-control-ht"
                                  placeholder="Contoh: Tolong perbesar ukuran nomor punggung dan ganti warna strip samping menjadi putih..." required></textarea>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold text-uppercase">Upload Referensi Tambahan (Opsional)</label>
                        <input type="file" name="uploaded_design" class="form-control form-control-ht" accept=".png,.jpg,.jpeg,.svg,.pdf">
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-ht-outline py-2 px-3" data-bs-dismiss="modal">BATAL</button>
                    <button type="submit" class="btn btn-ht-primary py-2 px-4">KIRIM REVISI</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const bar = document.getElementById('orderProgressBar');
        if (bar && typeof gsap !== 'undefined' && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            const target = bar.dataset.progress || 0;
            gsap.fromTo(bar, { width: '0%' }, { width: target + '%', duration: 0.9, delay: 0.25, ease: 'power3.out' });
        }
    });
</script>
@endpush