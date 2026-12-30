@extends('layouts.admin')
@section('title', 'Kelola Pesanan')
@section('page-title', 'Kelola Pesanan Reguler & Custom')
@push('styles')
<style>
    .col-desc {
        max-width: 420px;
    }
    .order-description {
        white-space: normal;
        overflow-wrap: break-word;
        word-break: break-word;
    }
    .order-actions { min-width: 170px; }
</style>
@endpush
@section('content')
@php
    $stageFilters = [
        'all' => 'Semua',
        'waiting' => 'Menunggu',
        'approval' => 'Approval',
        'process' => 'Proses',
        'completed' => 'Selesai',
    ];
@endphp
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex flex-wrap gap-2" role="group" aria-label="Filter status pesanan">
        @foreach($stageFilters as $stage => $label)
            <a href="{{ route('admin.orders', array_merge(request()->except(['page', 'status', 'stage']), ['stage' => $stage])) }}"
               class="btn btn-sm rounded-0 {{ $activeStage === $stage ? 'btn-dark' : 'btn-outline-dark' }}"
               @if($activeStage === $stage) aria-current="page" @endif>
                {{ $label }}
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('admin.orders') }}" class="d-flex flex-wrap gap-1">
        @if(request('stage'))<input type="hidden" name="stage" value="{{ request('stage') }}">@endif
        <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm rounded-0" style="min-width: 200px;" placeholder="Cari kode, nama, tim, resi...">
        <select name="type" class="form-select form-select-sm rounded-0" aria-label="Filter tipe pesanan" style="width: auto;">
            <option value="">Semua Tipe</option>
            <option value="regular" @selected(request('type') === 'regular')>Reguler</option>
            <option value="custom" @selected(request('type') === 'custom')>Custom</option>
        </select>
        <select name="sort" class="form-select form-select-sm" aria-label="Urutkan pesanan" style="width: auto; min-width: 145px;">
            <option value="newest" @selected($sort === 'newest')>Terbaru</option>
            <option value="oldest" @selected($sort === 'oldest')>Terlama</option>
            <option value="code_asc" @selected($sort === 'code_asc')>Kode A-Z</option>
            <option value="code_desc" @selected($sort === 'code_desc')>Kode Z-A</option>
            <option value="total_desc" @selected($sort === 'total_desc')>Total tertinggi</option>
            <option value="total_asc" @selected($sort === 'total_asc')>Total terendah</option>
        </select>
        <button type="submit" class="btn btn-sm btn-dark rounded-0"><i class="bi bi-search"></i></button>
        @if(request('search') || request('type'))
            <a href="{{ route('admin.orders', request()->except(['search', 'type', 'page'])) }}" class="btn btn-sm btn-outline-secondary rounded-0" title="Reset Pencarian & Filter"><i class="bi bi-x-lg"></i></a>
        @endif
    </form>
</div>

<div class="bg-white border table-responsive ht-card gs-admin-card ht-skeleton-wrap">
    <div class="ht-skeleton-overlay">
        <div class="ht-skeleton ht-skeleton-line"></div>
        <div class="ht-skeleton ht-skeleton-line medium"></div>
        <div class="ht-skeleton ht-skeleton-line"></div>
    </div>
    <table class="table align-middle mb-0">
        <thead class="table-light small">
            <tr>
                <th>KODE ORDER</th>
                <th>TIPE & DESKRIPSI</th>
                <th>PEMBAYARAN</th>
                <th>PROGRES</th>
                <th>AKSI</th>
            </tr>
        </thead>
        <tbody>
            @forelse($orders as $o)
            @php
                $checkout = $o->checkout;
                $payment = $o->payment;
                $progress = $o->progress;
                $customDesign = $o->customDesign;
                $isPaidInFull = $o->isPaidInFull();
                $paymentStatus = $payment?->payment_status ?? 'unpaid';
                $currentStageCode = $progress?->stage_code ?? 'menunggu_pembayaran';
                $currentStageLabel = $progress?->stage_label ?? 'Menunggu Pembayaran';

                $needsApproval = $o->order_type === 'custom' && in_array($o->status, ['waiting_admin_approval', 'revision_requested'], true);
                $canSetProgress = $paymentStatus !== 'unpaid'
                    && in_array($o->status, ['in_production', 'waiting_final_payment'], true);

                $stageOptions = $o->order_type === 'custom'
                    ? \App\Models\Order::PRODUCTION_STAGES
                    : array_intersect_key(\App\Models\Order::PRODUCTION_STAGES, array_flip(['finishing_packing', 'pengiriman']));

                $waApprove = urlencode($o->buildWhatsappMessage('approval'));
                $waSampleConfirm = urlencode($o->buildWhatsappMessage('sample_confirm'));
                $waRemind = urlencode($o->buildWhatsappMessage('final_payment_reminder'));
                $waPaidInFull = urlencode($o->buildWhatsappMessage('paid_confirmed'));
                $waQc = urlencode($o->buildWhatsappMessage('qc'));
                $waPacking = urlencode($o->buildWhatsappMessage('finishing_packing'));
                $waShipping = urlencode($o->buildWhatsappMessage('shipping'));
                $waRejected = urlencode($o->buildWhatsappMessage('rejected'));
                $rejectionNote = $o->rejection_notes ?? $progress?->notes;
                $shippingZoneLabel = \App\Models\Order::SHIPPING_ZONES[$checkout?->shipping_region ?? 'jawa_lainnya']['label'] ?? 'Pulau Jawa';
            @endphp
            <tr class="gs-admin-row">
                <td>
                    <strong>{{ $o->order_code }}</strong><br>
                    <small>{{ $checkout?->recipient_name ?? '-' }} ({{ $checkout?->whatsapp_number ?? '-' }})</small><br>
                    <span class="badge {{ $o->statusBadgeClass() }} rounded-0 mt-1">{{ $o->statusLabel() }}</span>
                </td>
                <td class="col-desc">
                    <span class="badge bg-dark rounded-0">{{ strtoupper($o->order_type) }}</span>
                    @if($o->order_type === 'custom' && $customDesign)
                        <div class="small fw-bold mt-1">{{ $customDesign->team_name }} ({{ $customDesign->custom_qty }} pcs)</div>
                        <div class="small text-muted">{{ $customDesign->template?->name ?? $customDesign->jersey_type }}</div>
                        @if($customDesign->player_list_path)
                            <div class="small text-muted">Daftar pemain terlampir</div>
                        @endif
                        @if($customDesign->custom_description)
                            <div class="small text-muted mt-1 order-description">
                                {{ \Illuminate\Support\Str::limit($customDesign->custom_description, 80) }}
                            </div>
                        @endif
                    @else
                        @foreach($o->items as $item)
                            <div class="small mt-1">{{ $item->product->name ?? 'Produk dihapus' }} ({{ $item->size }}) x{{ $item->quantity }}</div>
                        @endforeach
                    @endif
                </td>
                <td>
                    <strong>{{ strtoupper($payment?->payment_method ?? '-') }}</strong><br>
                    <span class="badge {{ $o->paymentStatusBadgeClass() }} rounded-0">
                        {{ $o->paymentStatusLabel() }}
                    </span>
                    <div class="small text-muted mt-1">
                        Total: Rp {{ number_format($o->grand_total, 0, ',', '.') }}
                    </div>
                </td>
                <td style="min-width: 225px;">
                    @if($canSetProgress)
                        <form action="{{ route('admin.orders.progress', $o->id) }}"
                              method="POST"
                              class="d-flex gap-1 progress-stage-form"
                              data-order-id="{{ $o->id }}"
                              data-paid="{{ $isPaidInFull ? '1' : '0' }}">
                            @csrf
                            <select name="stage_code" class="form-select form-select-sm rounded-0 stage-select" aria-label="Progres pesanan {{ $o->order_code }}">
                                @foreach($stageOptions as $code => $meta)
                                    <option value="{{ $code }}" @selected($currentStageCode === $code)>{{ $meta['label'] }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-sm btn-dark rounded-0">Set</button>
                        </form>
                        <small class="text-muted d-block mt-1">Saat ini: <strong>{{ $currentStageLabel }}</strong></small>
                    @elseif($needsApproval)
                        <span class="small text-muted">Menunggu persetujuan desain</span>
                    @elseif($o->status === 'rejected')
                        <span class="small fw-bold text-danger d-block">Ditolak</span>
                        @if($rejectionNote)
                            <small class="text-danger order-description d-block">{{ \Illuminate\Support\Str::limit($rejectionNote, 90) }}</small>
                        @endif
                    @else
                        <span class="small fw-semibold">{{ $currentStageLabel }}</span>
                    @endif
                </td>
                <td class="order-actions">
                    <div class="d-flex flex-column gap-1">
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-0" data-bs-toggle="modal" data-bs-target="#orderDetail{{ $o->id }}">
                            <i class="bi bi-eye me-1"></i> Lihat Detail
                        </button>

                        @if($needsApproval)
                            <form action="{{ route('admin.orders.approve', $o->id) }}" method="POST" onsubmit="return confirm('Setujui desain pesanan ini?');">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-success rounded-0 w-100">Setujui</button>
                            </form>
                            <button type="button" class="btn btn-sm btn-outline-danger rounded-0 w-100" data-bs-toggle="modal" data-bs-target="#rejectModal{{ $o->id }}">
                                Tolak
                            </button>
                        @elseif($o->status === 'rejected')
                            <a href="https://wa.me/{{ $o->formatted_whatsapp }}?text={{ $waRejected }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-danger rounded-0">
                                <i class="bi bi-whatsapp me-1"></i> Kirim Info Penolakan WA
                            </a>
                        @elseif($o->status === 'waiting_payment' && $o->order_type === 'custom')
                            <a href="https://wa.me/{{ $o->formatted_whatsapp }}?text={{ $waApprove }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success rounded-0">
                                <i class="bi bi-whatsapp me-1"></i> Konfirmasi Approval WA
                            </a>
                        @elseif($currentStageCode === 'buat_sampel' && $o->status === 'in_production')
                            <a href="https://wa.me/{{ $o->formatted_whatsapp }}?text={{ $waSampleConfirm }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success rounded-0">
                                <i class="bi bi-whatsapp me-1"></i> Konfirmasi Sampel WA
                            </a>
                        @elseif($o->status === 'waiting_final_payment')
                            <a href="https://wa.me/{{ $o->formatted_whatsapp }}?text={{ $waRemind }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-warning rounded-0">
                                <i class="bi bi-whatsapp me-1"></i> Reminder Pelunasan WA
                            </a>
                        @elseif($payment?->payment_scheme === 'dp_50' && $isPaidInFull && ($progress?->stage_step ?? 0) == 2 && $o->status === 'in_production')
                            <a href="https://wa.me/{{ $o->formatted_whatsapp }}?text={{ $waPaidInFull }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success rounded-0">
                                <i class="bi bi-whatsapp me-1"></i> Info Lunas WA
                            </a>
                        @elseif($currentStageCode === 'qc')
                            <a href="https://wa.me/{{ $o->formatted_whatsapp }}?text={{ $waQc }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success rounded-0">
                                <i class="bi bi-whatsapp me-1"></i> Notif WA: Tahap QC
                            </a>
                        @elseif($currentStageCode === 'finishing_packing')
                            <a href="https://wa.me/{{ $o->formatted_whatsapp }}?text={{ $waPacking }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success rounded-0">
                                <i class="bi bi-whatsapp me-1"></i> Notif WA: Tahap Packing
                            </a>
                        @elseif($o->status === 'shipped')
                            <a href="https://wa.me/{{ $o->formatted_whatsapp }}?text={{ $waShipping }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success rounded-0">
                                <i class="bi bi-whatsapp me-1"></i> Kirim Update Resi WA
                            </a>
                            <form action="{{ route('admin.orders.complete', $o->id) }}" method="POST" onsubmit="return confirm('Tandai pesanan {{ $o->order_code }} selesai?');">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-primary rounded-0 w-100">Selesaikan Pesanan</button>
                            </form>
                        @endif

                        @if($o->status === 'ready_to_ship')
                            <button type="button" class="btn btn-sm btn-primary rounded-0 w-100" data-bs-toggle="modal" data-bs-target="#shippingModal{{ $o->id }}">
                                <i class="bi bi-truck me-1"></i> Input Pengiriman
                            </button>
                        @endif

                        @unless($isPaidInFull)
                            <form action="{{ route('admin.orders.destroy', $o->id) }}" method="POST" onsubmit="return confirm('Hapus pesanan {{ $o->order_code }}? Tindakan ini tidak dapat dibatalkan.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-0 w-100">
                                    <i class="bi bi-trash me-1"></i> Hapus
                                </button>
                            </form>
                        @endunless
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada pesanan yang cocok.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@foreach($orders as $o)
@php
    $checkout = $o->checkout;
    $payment = $o->payment;
    $progress = $o->progress;
    $customDesign = $o->customDesign;
@endphp
<!-- Modal Detail Pesanan -->
<div class="modal fade" id="orderDetail{{ $o->id }}" tabindex="-1" aria-labelledby="orderDetailTitle{{ $o->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content rounded-0">
            <div class="modal-header">
                <h5 class="modal-title font-display" id="orderDetailTitle{{ $o->id }}">DETAIL PESANAN {{ $o->order_code }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body text-start">
                <div class="row g-3">
                    <div class="col-md-6">
                        <h6 class="fw-bold">Customer & Pengiriman</h6>
                        <div>{{ $checkout?->recipient_name ?? '-' }}</div>
                        <div>{{ $checkout?->whatsapp_number ?? '-' }}</div>
                        <div>{{ $checkout?->shipping_address ?? '-' }}</div>
                        @php
                            $modalZoneLabel = \App\Models\Order::SHIPPING_ZONES[$checkout?->shipping_region ?? 'jawa_lainnya']['label'] ?? 'Pulau Jawa';
                        @endphp
                        <div class="mt-2 small">
                            <span class="badge {{ $checkout?->shipping_is_outer_island ? 'bg-warning text-dark' : 'bg-light text-dark border' }}">
                                {{ $modalZoneLabel }}
                            </span>
                            @if($checkout?->shipping_estimate)
                                <div class="text-muted mt-1">Estimasi Kirim: <strong>{{ $checkout->shipping_estimate }}</strong></div>
                            @endif
                            @if((float) ($checkout?->shipping_surcharge ?? 0) > 0)
                                <div class="text-danger">Tambahan Luar Pulau/Kargo: <strong>Rp {{ number_format((float) $checkout->shipping_surcharge, 0, ',', '.') }}</strong></div>
                            @endif
                        </div>
                        @if($checkout?->courier_name)
                            <div class="mt-2 small text-primary fw-bold">Kurir: {{ $checkout->courier_name }} • Resi: {{ $checkout->tracking_number }}</div>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <h6 class="fw-bold">Pembayaran & Progres</h6>
                        <div>Status Bayar: {{ strtoupper(str_replace('_', ' ', $payment?->payment_status ?? 'unpaid')) }}</div>
                        <div>Metode: {{ strtoupper($payment?->payment_method ?? '-') }}</div>
                        <div>Tahap: <strong>{{ $progress?->stage_label ?? '-' }}</strong></div>
                        <div>Ongkir Total: Rp {{ number_format($o->shipping_cost, 0, ',', '.') }}</div>
                        <div>Total: Rp {{ number_format($o->grand_total, 0, ',', '.') }}</div>
                        <div>Dibayar: Rp {{ number_format($payment?->paid_amount ?? 0, 0, ',', '.') }}</div>
                        <div>Sisa: Rp {{ number_format($payment?->remaining_amount ?? 0, 0, ',', '.') }}</div>
                    </div>
                    @if($o->status === 'rejected')
                        <div class="col-12">
                            <div class="alert alert-danger mb-0 small">
                                <strong><i class="bi bi-x-octagon me-1"></i>Catatan Penolakan Admin:</strong>
                                <div class="mt-1 order-description">{{ $o->rejection_notes ?? $progress?->notes ?? '-' }}</div>
                            </div>
                        </div>
                    @endif
                    <div class="col-12">
                        <h6 class="fw-bold">Detail Produk</h6>
                        @if($o->order_type === 'custom' && $customDesign)
                            <div>{{ $customDesign->sport }} — {{ $customDesign->jersey_type }}</div>
                            <div>Paket: {{ $customDesign->template?->name ?? '-' }} ({{ $customDesign->sleeve_type ?? '-' }} / {{ $customDesign->fit_type ?? '-' }})</div>
                            <div>Tim: {{ $customDesign->team_name }} | Jumlah: {{ $customDesign->custom_qty }} pcs</div>
                            @if($customDesign->player_list_path)
                                <a class="d-block mt-2" href="{{ asset('storage/' . $customDesign->player_list_path) }}" download>Download daftar nama, nomor & ukuran</a>
                            @endif
                            @if($customDesign->custom_description)
                                <div class="mt-2"><strong>Deskripsi tambahan:</strong><div class="order-description">{{ $customDesign->custom_description }}</div></div>
                            @endif
                            @if($customDesign->uploaded_design_path)
                                <a class="d-block mt-2" href="{{ asset('storage/' . $customDesign->uploaded_design_path) }}" target="_blank" rel="noopener noreferrer">Lihat desain yang diunggah</a>
                            @endif
                        @else
                            @foreach($o->items as $item)
                                <div>{{ $item->product->name ?? 'Produk dihapus' }} — {{ $item->size }} × {{ $item->quantity }} — Rp {{ number_format($item->price, 0, ',', '.') }}</div>
                            @endforeach
                        @endif
                    </div>
                    @if($payment?->payment_proof_path)
                        <div class="col-md-6">
                            <strong class="d-block small">{{ $payment->payment_scheme === 'dp_50' ? 'BUKTI PEMBAYARAN DP' : 'BUKTI PEMBAYARAN LUNAS' }}</strong>
                            <a href="{{ asset('storage/' . $payment->payment_proof_path) }}" target="_blank" rel="noopener noreferrer">Lihat bukti pembayaran awal</a>
                        </div>
                    @endif
                    @if($payment?->final_proof_path)
                        <div class="col-md-6">
                            <strong class="d-block small">BUKTI PELUNASAN</strong>
                            <a href="{{ asset('storage/' . $payment->final_proof_path) }}" target="_blank" rel="noopener noreferrer">Lihat bukti pelunasan</a>
                        </div>
                    @endif
                </div>
            </div>
            <div class="modal-footer">
                @if($o->hasAvailableReceipt())
                    <a href="{{ route('admin.orders.receipt', $o->order_code) }}" target="_blank" rel="noopener noreferrer" class="btn btn-ht-primary rounded-0">
                        <i class="bi bi-file-earmark-arrow-down me-1"></i> Download Kwitansi
                    </a>
                @endif
                <a href="{{ route('shop.invoice', $o->order_code) }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary rounded-0">Buka Invoice</a>
                <button type="button" class="btn btn-dark rounded-0" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Penolakan Pesanan (Wajib Catatan) -->
<div class="modal fade" id="rejectModal{{ $o->id }}" tabindex="-1" aria-labelledby="rejectModalTitle{{ $o->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-0">
            <form action="{{ route('admin.orders.reject', $o->id) }}" method="POST">
                @csrf
                <div class="modal-header bg-danger-subtle">
                    <h5 class="modal-title font-display text-danger" id="rejectModalTitle{{ $o->id }}">TOLAK PESANAN • {{ $o->order_code }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body text-start">
                    <p class="small text-muted mb-3">
                        Tuliskan alasan penolakan yang jelas agar customer (<strong>{{ $checkout?->recipient_name ?? '-' }}</strong>) memahami bagian yang perlu diperbaiki.
                    </p>
                    <label for="rejectionNotes{{ $o->id }}" class="small fw-bold mb-1">CATATAN PENOLAKAN *</label>
                    <textarea name="rejection_notes" id="rejectionNotes{{ $o->id }}" rows="4" minlength="5" maxlength="1000" class="form-control" placeholder="Contoh: Resolusi logo tim terlalu kecil, atau format file daftar pemain belum sesuai template." required></textarea>
                    <small class="text-muted">Minimal 5 karakter, maksimal 1000 karakter. Catatan ini akan terlihat oleh customer di halaman Invoice.</small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Konfirmasi Tolak Pesanan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Popup Input Data Pengiriman saat Progress = Pengiriman -->
<div class="modal fade" id="shippingModal{{ $o->id }}" tabindex="-1" aria-labelledby="shippingModalTitle{{ $o->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-0">
            <form action="{{ route('admin.orders.ship', $o->id) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-display" id="shippingModalTitle{{ $o->id }}">DATA PENGIRIMAN • {{ $o->order_code }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="p-3 mb-3 border" style="background: #F8F5F1;">
                        <div class="small fw-bold text-muted mb-1">INFORMASI PENERIMA</div>
                        <div class="fw-bold">{{ $checkout?->recipient_name ?? '-' }}</div>
                        <div class="small"><i class="bi bi-whatsapp me-1"></i>{{ $checkout?->whatsapp_number ?? '-' }}</div>
                        <div class="small text-muted mt-1"><i class="bi bi-geo-alt me-1"></i>{{ $checkout?->shipping_address ?? '-' }}</div>
                        @if($checkout?->shipping_is_outer_island)
                            <div class="alert alert-warning small py-1 px-2 mt-2 mb-0">
                                <i class="bi bi-exclamation-triangle me-1"></i>Pengiriman <strong>Luar Pulau</strong> ({{ $checkout->shipping_estimate ?? '-' }}). Kurir instan / ambil di toko dinonaktifkan.
                            </div>
                        @endif
                    </div>
                    <div class="mb-3">
                        <label class="small fw-bold mb-1">PILIH KURIR PENGIRIMAN *</label>
                        <select name="courier_name" class="form-select rounded-0" required>
                            <option value="">-- Pilih Kurir --</option>
                            @foreach(\App\Models\Order::COURIERS as $courier)
                                @php
                                    $isBlocked = $checkout?->shipping_is_outer_island && in_array($courier, \App\Models\Order::OUTER_ISLAND_BLOCKED_COURIERS, true);
                                @endphp
                                <option value="{{ $courier }}" @selected(($checkout?->courier_name ?? '') === strtoupper($courier)) @disabled($isBlocked)>
                                    {{ $courier }}{{ $isBlocked ? ' (Tidak tersedia luar pulau)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="small fw-bold mb-1">NOMOR RESI *</label>
                        <input type="text" name="tracking_number" value="{{ $checkout?->tracking_number }}" class="form-control rounded-0" placeholder="Contoh: JNE0091827364" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary rounded-0" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-ht-primary rounded-0">Simpan Resi & Kirim</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

<div class="d-flex justify-content-center mt-4">
    {{ $orders->links('pagination::bootstrap-5') }}
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.progress-stage-form').forEach((form) => {
        form.addEventListener('submit', function (event) {
            const selectedStage = this.querySelector('.stage-select')?.value;
            const isPaid = this.dataset.paid === '1';

            if (selectedStage === 'pengiriman') {
                event.preventDefault();
                if (!isPaid) {
                    Swal.fire({
                        title: 'Pembayaran Belum Lunas',
                        text: 'Customer harus melunasi pembayaran sebelum masuk ke tahap Pengiriman.',
                        icon: 'warning'
                    });
                    return;
                }
                const modalEl = document.getElementById('shippingModal' + this.dataset.orderId);
                if (modalEl && typeof bootstrap !== 'undefined') {
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                }
            }
        });
    });
</script>
@endpush
