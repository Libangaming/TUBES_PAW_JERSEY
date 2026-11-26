@extends('admin.CustomDesignAdminLayout')
@section('title', 'Kelola Pengajuan & Produksi | Hoops & Threads')
@section('page-title', 'Pengajuan & Produksi Custom Jersey')

@section('content')
<div class="bg-white border p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-between">
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('custom-design.admin.orders') }}" class="btn btn-sm {{ !request('status') ? 'btn-ht-primary' : 'btn-outline-secondary rounded-0' }}">Semua</a>
        <a href="{{ route('custom-design.admin.orders', ['status' => 'waiting_admin_approval']) }}" class="btn btn-sm {{ request('status') == 'waiting_admin_approval' ? 'btn-ht-primary' : 'btn-outline-secondary rounded-0' }}">Menunggu Approval</a>
        <a href="{{ route('custom-design.admin.orders', ['status' => 'in_production']) }}" class="btn btn-sm {{ request('status') == 'in_production' ? 'btn-ht-primary' : 'btn-outline-secondary rounded-0' }}">Produksi</a>
        <a href="{{ route('custom-design.admin.orders', ['status' => 'waiting_final_payment']) }}" class="btn btn-sm {{ request('status') == 'waiting_final_payment' ? 'btn-ht-primary' : 'btn-outline-secondary rounded-0' }}">Tagih Pelunasan (50%)</a>
        <a href="{{ route('custom-design.admin.orders', ['status' => 'shipped']) }}" class="btn btn-sm {{ request('status') == 'shipped' ? 'btn-ht-primary' : 'btn-outline-secondary rounded-0' }}">Dikirim</a>
    </div>
</div>

<div class="bg-white border table-responsive">
    <table class="table align-middle mb-0">
        <thead class="table-light small text-uppercase">
            <tr>
                <th>Order & Customer</th>
                <th>Detail Desain & Bukti</th>
                <th>Pembayaran</th>
                <th>Progres Produksi</th>
                <th>Aksi & WhatsApp</th>
            </tr>
        </thead>
        <tbody>
            @forelse($designs as $item)
            @php
                $waApprovalText = urlencode(
                    "Halo {$item->user->name}! Pengajuan Custom Jersey *{$item->team_name}* (#{$item->order_code}) telah *DISETUJUI* oleh Admin Hoops & Threads.\n\n" .
                    "Total: Rp " . number_format($item->estimated_total, 0, ',', '.') . "\n" .
                    "Silakan login & pilih pembayaran DP 50% (Rp " . number_format($item->dp_amount, 0, ',', '.') . ") atau Lunas di link berikut:\n" .
                    route('custom-design.preview', $item->order_code)
                );

                $waReminderText = urlencode(
                    "Halo {$item->user->name}! Pengerjaan Custom Jersey *{$item->team_name}* (#{$item->order_code}) sudah mencapai *50%*.\n\n" .
                    "Karena kamu memilih skema DP, mohon segera lunasi sisa tagihan sebesar *Rp " . number_format($item->remaining_amount, 0, ',', '.') . "* agar produksi dapat dilanjutkan hingga 100% & dikirim:\n" .
                    route('custom-design.preview', $item->order_code)
                );

                $waShippedText = urlencode(
                    "Halo {$item->user->name}! Pesanan Custom Jersey *{$item->team_name}* (#{$item->order_code}) sudah selesai diproduksi dan *DIKIRIM*!\n\n" .
                    "Kurir: {$item->courier_name}\n" .
                    "No. Resi: *{$item->tracking_number}*\n" .
                    "Silakan konfirmasi penerimaan paket di web jika sudah sampai."
                );
            @endphp
            <tr>
                <td>
                    <strong>{{ $item->order_code }}</strong><br>
                    <span class="small">{{ $item->user->name ?? 'Customer' }}</span><br>
                    <span class="small text-muted"><i class="bi bi-whatsapp text-success"></i> {{ $item->customer_whatsapp }}</span>
                </td>
                <td>
                    <div class="fw-bold">{{ $item->team_name }} ({{ $item->sport }})</div>
                    <div class="small text-muted">{{ $item->jersey_type }} | {{ $item->player_name }} #{{ $item->player_number }} | {{ $item->quantity }} pcs</div>
                    <div class="mt-1">
                        <a href="{{ route('custom-design.preview', $item->order_code) }}" target="_blank" class="badge bg-dark text-decoration-none rounded-0">Mockup</a>
                        @if($item->dp_proof_path)
                            <a href="{{ asset('storage/' . $item->dp_proof_path) }}" target="_blank" class="badge bg-success text-decoration-none rounded-0">Bukti Bayar Awal</a>
                        @endif
                        @if($item->final_proof_path)
                            <a href="{{ asset('storage/' . $item->final_proof_path) }}" target="_blank" class="badge bg-primary text-decoration-none rounded-0">Bukti Pelunasan</a>
                        @endif
                    </div>
                </td>
                <td>
                    @if($item->payment_status === 'paid_in_full')
                        <span class="badge bg-success rounded-0">LUNAS 100%</span>
                    @elseif($item->payment_status === 'dp_verified')
                        <span class="badge bg-warning text-dark rounded-0">BARU DP 50%</span>
                        <div class="small text-danger mt-1">Sisa: Rp {{ number_format($item->remaining_amount, 0, ',', '.') }}</div>
                    @else
                        <span class="badge bg-secondary rounded-0">BELUM BAYAR</span>
                    @endif
                </td>
                <td style="min-width: 200px;">
                    <div class="small fw-bold mb-1">{{ strtoupper(str_replace('_', ' ', $item->status)) }}</div>
                    @if(in_array($item->status, ['in_production', 'waiting_final_payment', 'ready_to_ship']))
                        <form action="{{ route('custom-design.admin.progress', $item->id) }}" method="POST" class="d-flex gap-1">
                            @csrf
                            <select name="production_progress" class="form-select form-select-sm rounded-0">
                                <option value="10" {{ $item->production_progress == 10 ? 'selected' : '' }}>10% (Potong Bahan)</option>
                                <option value="50" {{ $item->production_progress == 50 ? 'selected' : '' }}>50% (Printing & Jahit)</option>
                                <option value="100" {{ $item->production_progress == 100 ? 'selected' : '' }}>100% (QC Selesai)</option>
                            </select>
                            <button type="submit" class="btn btn-sm btn-dark rounded-0">Set</button>
                        </form>
                    @else
                        <span class="small text-muted">Progres: {{ $item->production_progress }}%</span>
                    @endif
                </td>
                <td>
                    <div class="d-flex flex-column gap-1">
                        @if($item->status === 'waiting_admin_approval' || $item->status === 'revision_requested')
                            <form action="{{ route('custom-design.admin.approve', $item->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-ht-primary w-100 py-1">
                                    <i class="bi bi-check-lg"></i> Approve Desain
                                </button>
                            </form>
                        @endif

                        @if($item->status === 'approved_waiting_payment')
                            <a href="https://wa.me/{{ $item->formatted_whatsapp }}?text={{ $waApprovalText }}" target="_blank"
                               class="btn btn-sm btn-success rounded-0 w-100">
                                <i class="bi bi-whatsapp"></i> Konfirmasi ke WA
                            </a>
                        @endif

                        @if($item->status === 'waiting_final_payment' && $item->payment_status !== 'paid_in_full')
                            <a href="https://wa.me/{{ $item->formatted_whatsapp }}?text={{ $waReminderText }}" target="_blank"
                               class="btn btn-sm btn-danger rounded-0 w-100">
                                <i class="bi bi-whatsapp"></i> Reminder Pelunasan WA
                            </a>
                        @endif

                        @if($item->status === 'ready_to_ship')
                            <button type="button" class="btn btn-sm btn-primary rounded-0 w-100"
                                    data-bs-toggle="modal" data-bs-target="#shipModal{{ $item->id }}">
                                <i class="bi bi-truck"></i> Input Resi & Kirim
                            </button>
                        @endif

                        @if($item->status === 'shipped')
                            <a href="https://wa.me/{{ $item->formatted_whatsapp }}?text={{ $waShippedText }}" target="_blank"
                               class="btn btn-sm btn-success rounded-0 w-100">
                                <i class="bi bi-whatsapp"></i> Kirim Resi ke WA
                            </a>
                        @endif
                    </div>

                    <div class="modal fade" id="shipModal{{ $item->id }}" tabindex="-1">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content rounded-0">
                                <form action="{{ route('custom-design.admin.ship', $item->id) }}" method="POST">
                                    @csrf
                                    <div class="modal-header">
                                        <h5 class="modal-title font-display">KIRIM PESANAN {{ $item->order_code }}</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label small fw-bold">Nama Ekspedisi / Kurir</label>
                                            <input type="text" name="courier_name" class="form-control rounded-0" placeholder="JNE / J&T / SiCepat" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label small fw-bold">Nomor Resi</label>
                                            <input type="text" name="tracking_number" class="form-control rounded-0" required>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="submit" class="btn btn-ht-primary py-2 px-4">SIMPAN & KIRIM</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="5" class="text-center py-4 text-muted">Tidak ada data pesanan ditemukan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
