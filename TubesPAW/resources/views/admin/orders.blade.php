@extends('layouts.admin')
@section('title', 'Kelola Pesanan')
@section('page-title', 'Kelola Pesanan Reguler & Custom')
@push('styles')
<style>
    .col-desc {
        max-width: 500px;
        width: 500px;
    }
    .order-description {
        white-space: normal;
        overflow-wrap: break-word;
        word-break: break-word;
    }
    .order-actions { min-width: 155px; }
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
<div class="d-flex flex-wrap gap-2 mb-3" role="group" aria-label="Filter status pesanan">
    @foreach($stageFilters as $stage => $label)
        <a href="{{ route('admin.orders', array_merge(request()->except(['page', 'status', 'stage']), ['stage' => $stage])) }}"
           class="btn btn-sm rounded-0 {{ $activeStage === $stage ? 'btn-dark' : 'btn-outline-dark' }}"
           @if($activeStage === $stage) aria-current="page" @endif>
            {{ $label }}
        </a>
    @endforeach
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
                $needsApproval = $o->order_type === 'custom' && in_array($o->status, ['waiting_admin_approval', 'revision_requested'], true);
                $canSetProgress = in_array($o->status, ['waiting_payment', 'in_production', 'waiting_final_payment', 'ready_to_ship'], true)
                    && !in_array($o->status, ['waiting_admin_approval', 'revision_requested', 'rejected'], true);
                $waApprove = urlencode("Halo {$o->recipient_name}! Pesanan Custom Jersey #{$o->order_code} telah *DISETUJUI*. Silakan lakukan pembayaran via QRIS/Transfer di: " . route('shop.invoice', $o->order_code));
                $waRemind = urlencode("Halo {$o->recipient_name}! Progres Custom Jersey #{$o->order_code} sudah *50%*. Mohon lunasi sisa tagihan Rp " . number_format($o->remaining_amount, 0, ',', '.') . " di: " . route('shop.invoice', $o->order_code));
                $waPaidInFull = urlencode("Halo {$o->recipient_name}! Pembayaran pelunasan pesanan #{$o->order_code} sudah kami terima. Pesanan akan dilanjutkan ke tahap produksi. Terima kasih!");
                $waShipping = urlencode("Halo {$o->recipient_name}! Pesanan #{$o->order_code} sudah dikirim melalui {$o->courier_name}. Nomor resi: {$o->tracking_number}. Detail pesanan: " . route('shop.invoice', $o->order_code));
            @endphp
            <tr class="gs-admin-row">
                <td>
                    <strong>{{ $o->order_code }}</strong><br>
                    <small>{{ $o->recipient_name }} ({{ $o->whatsapp_number }})</small><br>
                    <span class="badge bg-secondary rounded-0 mt-1">{{ strtoupper(str_replace('_', ' ', $o->status)) }}</span>
                </td>
                <td class="col-desc">
                    <span class="badge bg-dark rounded-0">{{ strtoupper($o->order_type) }}</span>
                    @if($o->order_type === 'custom')
                        <div class="small fw-bold mt-1">{{ $o->team_name }} ({{ $o->custom_qty }} pcs)</div>
                        @if($o->player_list_path)
                            <div class="small text-muted mt-1">Daftar pemain terlampir</div>
                        @endif
                        @if($o->custom_description)
                            <div class="small text-muted mt-1 order-description">
                                {{ \Illuminate\Support\Str::limit($o->custom_description, 80) }}
                            </div>
                        @endif
                    @else
                        @foreach($o->items as $item)
                            <div class="small mt-1">{{ $item->product->name ?? 'Produk dihapus' }} x{{ $item->quantity }}</div>
                        @endforeach
                    @endif
                </td>
                <td>
                    <strong>{{ strtoupper($o->payment_method) }}</strong><br>
                    <span class="badge {{ $o->payment_status === 'paid_in_full' ? 'bg-success' : 'bg-warning text-dark' }} rounded-0">
                        {{ strtoupper(str_replace('_', ' ', $o->payment_status)) }}
                    </span>
                </td>
                <td>
                    @if($canSetProgress)
                        <form action="{{ route('admin.orders.progress', $o->id) }}" method="POST" class="d-flex gap-1">
                            @csrf
                            <select name="production_progress" class="form-select form-select-sm rounded-0" aria-label="Progres pesanan {{ $o->order_code }}">
                                <option value="10" @selected($o->production_progress == 10)>10%</option>
                                <option value="50" @selected($o->production_progress == 50)>50%</option>
                                <option value="100" @selected($o->production_progress == 100)>100%</option>
                            </select>
                            <button type="submit" class="btn btn-sm btn-dark rounded-0">Set</button>
                        </form>
                        <small class="text-muted">{{ $o->production_progress }}% saat ini</small>
                    @elseif($needsApproval)
                        <span class="small text-muted">Menunggu persetujuan</span>
                    @elseif($o->status === 'rejected')
                        <span class="small text-danger">Ditolak</span>
                    @else
                        <span class="small">{{ $o->production_progress }}%</span>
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
                            <form action="{{ route('admin.orders.reject', $o->id) }}" method="POST" onsubmit="return confirm('Tolak pesanan ini?');">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-0 w-100">Tolak</button>
                            </form>
                        @elseif($o->status === 'waiting_payment' && $o->order_type === 'custom')
                            <a href="https://wa.me/{{ $o->formatted_whatsapp }}?text={{ $waApprove }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success rounded-0">
                                <i class="bi bi-whatsapp me-1"></i> Konfirmasi WA
                            </a>
                        @elseif($o->payment_scheme === 'dp_50' && $o->payment_status === 'paid_in_full' && $o->production_progress == 50 && $o->status === 'in_production')
                            <a href="https://wa.me/{{ $o->formatted_whatsapp }}?text={{ $waPaidInFull }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success rounded-0">
                                <i class="bi bi-whatsapp me-1"></i> Konfirmasi Pelunasan WA
                            </a>
                        @elseif($o->status === 'waiting_final_payment')
                            <a href="https://wa.me/{{ $o->formatted_whatsapp }}?text={{ $waRemind }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-warning rounded-0">
                                <i class="bi bi-whatsapp me-1"></i> Reminder Lunas WA
                            </a>
                        @elseif($o->status === 'shipped')
                            <a href="https://wa.me/{{ $o->formatted_whatsapp }}?text={{ $waShipping }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success rounded-0">
                                <i class="bi bi-whatsapp me-1"></i> Kirim Update WA
                            </a>
                            <form action="{{ route('admin.orders.complete', $o->id) }}" method="POST" onsubmit="return confirm('Tandai pesanan {{ $o->order_code }} selesai?');">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-primary rounded-0 w-100">Selesaikan Pesanan</button>
                            </form>
                        @endif

                        @if($o->status === 'ready_to_ship')
                            <form action="{{ route('admin.orders.ship', $o->id) }}" method="POST" class="d-flex flex-column gap-1">
                                @csrf
                                <input type="text" name="courier_name" placeholder="Kurir" class="form-control form-control-sm rounded-0" required>
                                <input type="text" name="tracking_number" placeholder="Resi" class="form-control form-control-sm rounded-0" required>
                                <button type="submit" class="btn btn-sm btn-primary rounded-0">Kirim</button>
                            </form>
                        @endif

                        <form action="{{ route('admin.orders.destroy', $o->id) }}" method="POST" onsubmit="return confirm('Hapus pesanan {{ $o->order_code }}? Tindakan ini tidak dapat dibatalkan.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-0 w-100">
                                <i class="bi bi-trash me-1"></i> Hapus
                            </button>
                        </form>
                    </div>

                </td>
            </tr>
            @empty
            <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada pesanan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@foreach($orders as $o)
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
                        <div>{{ $o->recipient_name }}</div>
                        <div>{{ $o->whatsapp_number }}</div>
                        <div>{{ $o->shipping_address }}, {{ $o->city }}</div>
                    </div>
                    <div class="col-md-6">
                        <h6 class="fw-bold">Pembayaran</h6>
                        <div>Status: {{ strtoupper(str_replace('_', ' ', $o->payment_status)) }}</div>
                        <div>Metode: {{ strtoupper($o->payment_method) }}</div>
                        <div>Total: Rp {{ number_format($o->grand_total, 0, ',', '.') }}</div>
                        <div>Dibayar: Rp {{ number_format($o->paid_amount, 0, ',', '.') }}</div>
                        <div>Sisa: Rp {{ number_format($o->remaining_amount, 0, ',', '.') }}</div>
                    </div>
                    <div class="col-12">
                        <h6 class="fw-bold">Detail Produk</h6>
                        @if($o->order_type === 'custom')
                            <div>{{ $o->sport }} — {{ $o->jersey_type }}</div>
                            <div>Tim: {{ $o->team_name }} | Jumlah: {{ $o->custom_qty }} pcs</div>
                            @if($o->player_list_path)
                                <a class="d-block mt-2" href="{{ asset('storage/' . $o->player_list_path) }}" download>Lihat daftar nama, nomor & ukuran</a>
                            @endif
                            @if($o->custom_description)
                                <div class="mt-2"><strong>Deskripsi tambahan:</strong><div class="order-description">{{ $o->custom_description }}</div></div>
                            @endif
                            @if($o->uploaded_design_path)
                                <a class="d-block mt-2" href="{{ asset('storage/' . $o->uploaded_design_path) }}" target="_blank" rel="noopener noreferrer">Lihat desain yang diunggah</a>
                            @endif
                        @else
                            @foreach($o->items as $item)
                                <div>{{ $item->product->name ?? 'Produk dihapus' }} — {{ $item->size }} × {{ $item->quantity }} — Rp {{ number_format($item->price, 0, ',', '.') }}</div>
                            @endforeach
                        @endif
                    </div>
                    @if($o->payment_proof_path)
                        <div class="col-12">
                            <strong class="d-block small">{{ $o->payment_scheme === 'dp_50' ? 'BUKTI PEMBAYARAN DP' : 'BUKTI PEMBAYARAN LUNAS' }}</strong>
                            <a href="{{ asset('storage/' . $o->payment_proof_path) }}" target="_blank" rel="noopener noreferrer">Lihat bukti pembayaran awal</a>
                        </div>
                    @endif
                    @if($o->final_proof_path)
                        <div class="col-12">
                            <strong class="d-block small">BUKTI PELUNASAN</strong>
                            <a href="{{ asset('storage/' . $o->final_proof_path) }}" target="_blank" rel="noopener noreferrer">Lihat bukti pelunasan</a>
                        </div>
                    @endif
                </div>
            </div>
            <div class="modal-footer">
                <a href="{{ route('shop.invoice', $o->order_code) }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary rounded-0">Buka Invoice</a>
                <button type="button" class="btn btn-dark rounded-0" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endforeach
<div class="d-flex justify-content-center mt-4">
    {{ $orders->links('pagination::bootstrap-5') }}
</div>
@endsection
