@extends('admin.CustomDesignAdminLayout')
@section('title', 'Kelola Pengajuan & Produksi | Hoops & Threads')
@section('page-title', 'Pengajuan & Produksi Custom Jersey')

@section('content')
<div class="bg-white border p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-between gs-admin-card">
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('custom-design.admin.orders') }}" class="btn btn-sm {{ !request('status') ? 'btn-ht-primary' : 'btn-outline-secondary rounded-0' }}">Semua</a>
        <a href="{{ route('custom-design.admin.orders', ['status' => 'waiting_admin_approval']) }}" class="btn btn-sm {{ request('status') == 'waiting_admin_approval' ? 'btn-ht-primary' : 'btn-outline-secondary rounded-0' }}">Menunggu Approval</a>
        <a href="{{ route('custom-design.admin.orders', ['status' => 'in_production']) }}" class="btn btn-sm {{ request('status') == 'in_production' ? 'btn-ht-primary' : 'btn-outline-secondary rounded-0' }}">Produksi</a>
        <a href="{{ route('custom-design.admin.orders', ['status' => 'waiting_final_payment']) }}" class="btn btn-sm {{ request('status') == 'waiting_final_payment' ? 'btn-ht-primary' : 'btn-outline-secondary rounded-0' }}">Tagih Pelunasan (50%)</a>
        <a href="{{ route('custom-design.admin.orders', ['status' => 'shipped']) }}" class="btn btn-sm {{ request('status') == 'shipped' ? 'btn-ht-primary' : 'btn-outline-secondary rounded-0' }}">Dikirim</a>
        <a href="{{ route('custom-design.admin.orders', ['status' => 'rejected']) }}" class="btn btn-sm {{ request('status') == 'rejected' ? 'btn-ht-primary' : 'btn-outline-secondary rounded-0' }}">Ditolak</a>
    </div>
</div>

<div class="bg-white border table-responsive ht-card gs-admin-card ht-skeleton-wrap">
    <div class="ht-skeleton-overlay">
        <div class="ht-skeleton ht-skeleton-line"></div>
        <div class="ht-skeleton ht-skeleton-line medium"></div>
        <div class="ht-skeleton ht-skeleton-line"></div>
    </div>
    <table class="table align-middle mb-0">
        <thead class="table-light small text-uppercase">
            <tr class="gs-admin-row">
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
            <tr class="gs-admin-row">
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
                        <button type="button" class="btn btn-sm btn-outline-dark rounded-0 w-100 py-1"
                                data-bs-toggle="modal" data-bs-target="#detailModal{{ $item->id }}">
                            <i class="bi bi-eye"></i> Detail Pesanan
                        </button>

                        @if($item->status === 'waiting_admin_approval' || $item->status === 'revision_requested')
                            <form action="{{ route('custom-design.admin.approve', $item->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-ht-primary w-100 py-1">
                                    <i class="bi bi-check-lg"></i> Setujui Pesanan
                                </button>
                            </form>

                            <button type="button" class="btn btn-sm btn-outline-warning text-dark rounded-0 w-100 py-1"
                                    data-bs-toggle="modal" data-bs-target="#rejectModal{{ $item->id }}">
                                <i class="bi bi-x-circle"></i> Tolak
                            </button>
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

                        <form action="{{ route('custom-design.admin.destroy', $item->id) }}" method="POST"
                              onsubmit="return confirm('Yakin ingin menghapus pesanan {{ $item->order_code }}?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-0 w-100 py-1">
                                <i class="bi bi-trash"></i> Hapus
                            </button>
                        </form>
                    </div>

                    <!-- Modal Detail Pesanan -->
                    <div class="modal fade" id="detailModal{{ $item->id }}" tabindex="-1">
                        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                            <div class="modal-content rounded-0">
                                <div class="modal-header border-bottom">
                                    <div>
                                        <div class="small fw-bold" style="color: var(--primary);">DETAIL PESANAN</div>
                                        <h5 class="modal-title font-display mb-0">{{ $item->order_code }} — {{ $item->team_name }}</h5>
                                    </div>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <div class="p-3 border bg-light h-100">
                                                <div class="small fw-bold text-uppercase mb-2" style="color: var(--text-maroon);">Data Customer</div>
                                                <div class="small mb-1"><strong>Nama:</strong> {{ $item->user->name ?? 'Customer' }}</div>
                                                <div class="small mb-1"><strong>Email:</strong> {{ $item->user->email ?? '-' }}</div>
                                                <div class="small mb-1"><strong>WhatsApp:</strong> {{ $item->customer_whatsapp }}</div>
                                                <div class="small mb-0"><strong>Tanggal Order:</strong> {{ $item->created_at->format('d M Y, H:i') }}</div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="p-3 border bg-light h-100">
                                                <div class="small fw-bold text-uppercase mb-2" style="color: var(--text-maroon);">Spesifikasi Jersey</div>
                                                <div class="small mb-1"><strong>Sport / Tipe:</strong> {{ $item->sport }} / {{ $item->jersey_type }}</div>
                                                <div class="small mb-1"><strong>Template:</strong> {{ $item->template->name ?? 'Custom Upload' }}</div>
                                                <div class="small mb-1"><strong>Pemain & Nomor:</strong> {{ $item->player_name }} (#{{ $item->player_number }})</div>
                                                <div class="small mb-1"><strong>Ukuran / Qty / Fit:</strong> {{ $item->size }} / {{ $item->quantity }} pcs / {{ $item->fit }}</div>
                                                <div class="small mb-0 d-flex align-items-center gap-2">
                                                    <strong>Warna Dasar:</strong>
                                                    <span class="d-inline-block border" style="width: 16px; height: 16px; background-color: {{ $item->base_color }};"></span>
                                                    <code>{{ $item->base_color }}</code>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="p-3 border h-100">
                                                <div class="small fw-bold text-uppercase mb-2" style="color: var(--text-maroon);">Rincian Pembayaran</div>
                                                <div class="small mb-1"><strong>Harga Satuan:</strong> Rp {{ number_format($item->unit_price, 0, ',', '.') }}</div>
                                                <div class="small mb-1"><strong>Total Harga:</strong> Rp {{ number_format($item->estimated_total, 0, ',', '.') }}</div>
                                                <div class="small mb-1"><strong>Skema:</strong> {{ $item->payment_scheme ? strtoupper(str_replace('_', ' ', $item->payment_scheme)) : '-' }}</div>
                                                <div class="small mb-1"><strong>DP (50%):</strong> Rp {{ number_format($item->dp_amount, 0, ',', '.') }}</div>
                                                <div class="small mb-0"><strong>Sisa Tagihan:</strong> Rp {{ number_format($item->remaining_amount, 0, ',', '.') }}</div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="p-3 border h-100">
                                                <div class="small fw-bold text-uppercase mb-2" style="color: var(--text-maroon);">Status, Catatan & Pengiriman</div>
                                                <div class="small mb-1"><strong>Status:</strong> {{ strtoupper(str_replace('_', ' ', $item->status)) }} ({{ $item->production_progress }}%)</div>
                                                <div class="small mb-1"><strong>Kurir / Resi:</strong> {{ $item->courier_name ?? '-' }} / {{ $item->tracking_number ?? '-' }}</div>
                                                <div class="small mb-1"><strong>Catatan Customer:</strong> {{ $item->additional_notes ?: '-' }}</div>
                                                <div class="small mb-1"><strong>Catatan Revisi ({{ $item->revision_count }}x):</strong> {{ $item->revision_notes ?: '-' }}</div>
                                                <div class="small mb-0"><strong>Catatan Admin:</strong> {{ $item->admin_notes ?: '-' }}</div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mt-3 d-flex flex-wrap gap-2">
                                        <a href="{{ route('custom-design.preview', $item->order_code) }}" target="_blank" class="btn btn-sm btn-ht-primary">
                                            <i class="bi bi-box-arrow-up-right"></i> Buka Halaman Mockup
                                        </a>
                                        @if($item->uploaded_design_path)
                                            <a href="{{ asset('storage/' . $item->uploaded_design_path) }}" target="_blank" class="btn btn-sm btn-outline-dark rounded-0">
                                                <i class="bi bi-paperclip"></i> File Desain Upload
                                            </a>
                                        @endif
                                        @if($item->dp_proof_path)
                                            <a href="{{ asset('storage/' . $item->dp_proof_path) }}" target="_blank" class="btn btn-sm btn-outline-success rounded-0">
                                                <i class="bi bi-receipt"></i> Bukti Bayar Awal
                                            </a>
                                        @endif
                                        @if($item->final_proof_path)
                                            <a href="{{ asset('storage/' . $item->final_proof_path) }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-0">
                                                <i class="bi bi-receipt-cutoff"></i> Bukti Pelunasan
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Tolak Pesanan -->
                    <div class="modal fade" id="rejectModal{{ $item->id }}" tabindex="-1">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content rounded-0">
                                <form action="{{ route('custom-design.admin.reject', $item->id) }}" method="POST">
                                    @csrf
                                    <div class="modal-header">
                                        <h5 class="modal-title font-display">TOLAK PESANAN {{ $item->order_code }}</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <label class="form-label small fw-bold">Alasan Penolakan (Opsional)</label>
                                        <textarea name="admin_notes" rows="3" class="form-control rounded-0"
                                                  placeholder="Contoh: Desain mengandung logo berhak cipta atau stok bahan kosong..."></textarea>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-0" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" class="btn btn-sm btn-danger rounded-0 px-4">Tolak Pesanan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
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
            <tr class="gs-admin-row"><td colspan="5" class="text-center py-4 text-muted">Tidak ada data pesanan ditemukan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
