@extends('layouts.app')
@section('title', 'Invoice #' . $order->order_code)
@section('content')
@php
    $payment = $order->payment;
    $progress = $order->progress;
    $checkout = $order->checkout;
    $customDesign = $order->customDesign;
    $stageLabel = $progress?->stage_label ?? 'Menunggu Pembayaran';
    $stageStep = (int) ($progress?->stage_step ?? 0);
    $percent = $order->progress_percent;
@endphp
<div class="container py-5">
    <div class="mb-3">
        <a href="{{ Auth::user()->isAdmin() ? route('admin.orders') : route('shop.my-orders') }}" class="btn btn-sm btn-ht-outline py-1 px-3">
            ← Kembali ke {{ Auth::user()->isAdmin() ? 'Kelola Pesanan' : 'Pesanan Saya' }}
        </a>
    </div>
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="bg-white border p-4 ht-card ht-skeleton-wrap gs-reveal">
                <div class="ht-skeleton-overlay">
                    <div class="ht-skeleton ht-skeleton-line short"></div>
                    <div class="ht-skeleton ht-skeleton-line"></div>
                    <div class="ht-skeleton ht-skeleton-line medium"></div>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <div class="small fw-bold" style="color: var(--primary);">INVOICE #{{ $order->order_code }}</div>
                        <h3 class="font-display mb-0">{{ strtoupper($order->order_type) }} ORDER</h3>
                    </div>
                    <span class="badge {{ $order->statusBadgeClass() }} rounded-0 px-3 py-2">{{ $order->statusLabel() }}</span>
                </div>

                <!-- Tahap Progres Bernama (Bukan Persenan) -->
                <div class="mb-3">
                    <div class="d-flex justify-content-between small fw-bold mb-1">
                        <span>TAHAP PROGRES SAAT INI</span>
                        <span style="color: var(--primary);">{{ $stageLabel }}</span>
                    </div>
                    <div class="progress rounded-0 mb-2" style="height:8px; background: var(--dark);">
                        <div class="progress-bar" style="width: {{ $percent }}%; background: {{ $order->status === 'completed' ? '#198754' : 'var(--primary)' }};"></div>
                    </div>
                    @if($order->order_type === 'custom')
                        <div class="row g-1 small">
                            @foreach(\App\Models\Order::PRODUCTION_STAGES as $code => $stage)
                                @php
                                    $isCompletedOrder = $order->status === 'completed';
                                    $isCurrent = !$isCompletedOrder && $progress?->stage_code === $code;
                                    $isPassed = $isCompletedOrder
                                        || ($code === 'buat_sampel' && $stageStep >= 1)
                                        || ($stageStep > 0 && $stage['step'] > 0 && $stage['step'] < $stageStep);
                                @endphp
                                <div class="col-6">
                                    <span class="badge w-100 text-start rounded-0 {{ $isCurrent ? 'bg-danger' : ($isPassed ? 'bg-success' : 'bg-light text-dark border') }}">
                                        {{ $stage['label'] }}
                                        <small class="d-block fw-normal opacity-75">Est: {{ $stage['duration'] ?? '-' }}</small>
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if($order->order_type === 'custom' && $customDesign)
                    <div class="p-3 mb-3" style="background: var(--dark);">
                        <div class="fw-bold">{{ $customDesign->team_name }} — {{ $customDesign->jersey_type }}</div>
                        <div class="small">{{ $customDesign->template?->name ?? 'Custom Package' }} ({{ $customDesign->sleeve_type ?? '-' }} • {{ $customDesign->fit_type ?? '-' }})</div>
                        <div class="small">Jumlah: {{ $customDesign->custom_qty }} pcs</div>
                        @if($customDesign->player_list_path)
                            <a class="small d-block mt-2" href="{{ asset('storage/' . $customDesign->player_list_path) }}" download>Lihat daftar nama, nomor & ukuran</a>
                        @endif
                        @if($customDesign->custom_description)
                            <div class="small mt-2"><strong>Deskripsi tambahan:</strong> {{ $customDesign->custom_description }}</div>
                        @endif
                    </div>
                @else
                    <div class="p-3 mb-3" style="background: var(--dark);">
                        <div class="small fw-bold mb-1">ITEM PESANAN</div>
                        @foreach($order->items as $item)
                            <div class="small d-flex justify-content-between">
                                <span>{{ $item->product->name ?? 'Produk' }} ({{ $item->size }}) x{{ $item->quantity }}</span>
                                <span>Rp {{ number_format($item->price * $item->quantity, 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                @php
                    $zoneLabel = \App\Models\Order::SHIPPING_ZONES[$checkout?->shipping_region ?? 'jawa_lainnya']['label'] ?? 'Pulau Jawa';
                @endphp
                <div class="small text-muted-ht mb-3">
                    <strong>Penerima:</strong> {{ $checkout?->recipient_name }} ({{ $checkout?->whatsapp_number }})<br>
                    <strong>Alamat:</strong> {{ $checkout?->shipping_address }}<br>
                    <strong>Wilayah Pengiriman:</strong> {{ $zoneLabel }}
                    @if($checkout?->shipping_is_outer_island)
                        <span class="badge bg-warning text-dark ms-1">Luar Pulau</span>
                    @endif
                    @if($checkout?->shipping_estimate)
                        <br><strong>Estimasi Pengiriman:</strong> {{ $checkout->shipping_estimate }}
                    @endif
                    <br><strong>Estimasi Proses:</strong> {{ $order->order_type === 'custom' ? 'Produksi 10-14 Hari Kerja (Sampel 2-3 Hari Kerja)' : 'Packing 1 Hari Kerja' }}
                </div>

                <div class="border-top pt-2 small">
                    <div class="d-flex justify-content-between py-1"><span>Subtotal</span><span>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span>Ongkos Kirim</span><span>Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</span></div>
                    @if((float) ($checkout?->shipping_surcharge ?? 0) > 0)
                        <div class="d-flex justify-content-between py-1 text-danger">
                            <span>&nbsp;&nbsp;(Termasuk Tambahan Luar Pulau / Kargo)</span>
                            <span>Rp {{ number_format((float) $checkout->shipping_surcharge, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="d-flex justify-content-between py-1 border-top"><span>Total Tagihan</span><strong>Rp {{ number_format($order->grand_total, 0, ',', '.') }}</strong></div>
                    <div class="d-flex justify-content-between py-1"><span>Sudah Dibayar</span><strong class="text-success">Rp {{ number_format($payment?->paid_amount ?? 0, 0, ',', '.') }}</strong></div>
                    <div class="d-flex justify-content-between py-1"><span>Sisa Tagihan</span><strong class="text-danger">Rp {{ number_format($payment?->remaining_amount ?? 0, 0, ',', '.') }}</strong></div>
                </div>

                @if($payment?->payment_proof_path || $payment?->final_proof_path)
                    <div class="border-top mt-3 pt-2 small">
                        <div class="fw-bold mb-1">Bukti Pembayaran Terunggah</div>
                        @if($payment?->payment_proof_path)
                            <div><a href="{{ asset('storage/' . $payment->payment_proof_path) }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-file-earmark-image me-1"></i>Lihat Bukti Pembayaran Awal</a></div>
                        @endif
                        @if($payment?->final_proof_path)
                            <div><a href="{{ asset('storage/' . $payment->final_proof_path) }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-file-earmark-image me-1"></i>Lihat Bukti Pelunasan</a></div>
                        @endif
                    </div>
                @endif

                @if(Auth::user()->isAdmin())
                    <div class="border-top mt-3 pt-3">
                        @if($order->hasAvailableReceipt())
                            <a href="{{ route('admin.orders.receipt', $order->order_code) }}" target="_blank" rel="noopener noreferrer" class="btn btn-ht-primary w-100">
                                <i class="bi bi-file-earmark-arrow-down me-1"></i> DOWNLOAD KWITANSI PEMBELIAN (KHUSUS ADMIN)
                            </a>
                        @else
                            <div class="small text-muted text-center">
                                <i class="bi bi-info-circle me-1"></i>Kwitansi pembelian tersedia setelah pesanan masuk tahap 7. Finishing &amp; packing.
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        <div class="col-lg-6">
            @if($order->status === 'waiting_admin_approval' || $order->status === 'revision_requested')
                <div class="p-4 mb-3" style="background: #FFF3CD; border-left: 4px solid var(--primary);">
                    <h5 class="font-display">MENUNGGU PERSETUJUAN DESAIN ADMIN</h5>
                    <p class="small mb-3">Admin sedang mengecek desain custom-mu sebelum kamu melakukan pembayaran QRIS / Transfer.</p>
                    <form action="{{ route('shop.invoice.revision', $order->order_code) }}" method="POST">
                        @csrf
                        <textarea name="revision_notes" rows="2" class="form-control form-control-ht mb-2" placeholder="Catatan revisi jika ingin mengubah detail..."></textarea>
                        <button class="btn btn-sm btn-ht-outline">Kirim Catatan Revisi</button>
                    </form>
                </div>

            @elseif($order->status === 'waiting_payment' || $order->status === 'waiting_final_payment')
                <div class="bg-white border p-4 ht-card ht-skeleton-wrap gs-reveal">
                    <div class="ht-skeleton-overlay">
                        <div class="ht-skeleton ht-skeleton-line short"></div>
                        <div class="ht-skeleton ht-skeleton-line"></div>
                        <div class="ht-skeleton ht-skeleton-line medium"></div>
                    </div>
                    <h5 class="font-display mb-2">
                        {{ $order->status === 'waiting_final_payment' ? 'PELUNASAN SISA 50% (SEBELUM PROSES PRINTING SUBLIMASI)' : 'INSTRUKSI PEMBAYARAN' }}
                    </h5>
                    <p class="small mb-3">Nominal yang harus dibayar: <strong class="fs-5 text-danger">Rp {{ number_format($payment?->remaining_amount ?? 0, 0, ',', '.') }}</strong></p>

                    @if($payment?->payment_method === 'qris')
                        <div class="p-3 text-center mb-3" style="background: var(--dark);">
                            <div class="small fw-bold mb-2">SCAN QRIS HOOPS & THREADS</div>
                            <img src="{{ asset('images/qris-hoopsthreads.svg') }}" alt="QRIS Hoops &amp; Threads" width="170" height="200" class="border p-2 bg-white">
                            <div class="small text-muted-ht mt-2">NMID: ID1020260088192 • Hoops & Threads Indonesia</div>
                        </div>
                    @else
                        <div class="p-3 mb-3" style="background: var(--dark);">
                            <div class="small fw-bold">TRANSFER BANK BCA</div>
                            <div class="fs-5 fw-bold">8820 1928 31</div>
                            <div class="small">a.n. PT Hoops & Threads Indonesia</div>
                        </div>
                    @endif

                    <form action="{{ route('shop.invoice.pay', $order->order_code) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <label class="small fw-bold mb-1">Upload Bukti Pembayaran *</label>
                        <input type="file" name="payment_proof" class="form-control form-control-ht mb-3" accept="image/*" required>
                        <button class="btn btn-ht-primary w-100 py-3">KONFIRMASI BUKTI PEMBAYARAN</button>
                    </form>
                </div>

            @elseif($order->status === 'shipped')
                <div class="bg-white border p-4 ht-card ht-skeleton-wrap gs-reveal">
                    <div class="ht-skeleton-overlay">
                        <div class="ht-skeleton ht-skeleton-line short"></div>
                        <div class="ht-skeleton ht-skeleton-line"></div>
                        <div class="ht-skeleton ht-skeleton-line medium"></div>
                    </div>
                    <h5 class="font-display">PESANAN SEDANG DIKIRIM</h5>
                    <p class="small">Kurir: <strong>{{ $checkout?->courier_name }}</strong> | Resi: <strong>{{ $checkout?->tracking_number }}</strong></p>
                    <form action="{{ route('shop.invoice.received', $order->order_code) }}" method="POST">
                        @csrf
                        <button class="btn btn-ht-primary w-100 py-3">KONFIRMASI PESANAN DITERIMA</button>
                    </form>
                </div>

            @elseif($order->status === 'completed')
                <div class="p-4 border" style="background:#D1E7DD; color:#0F5132;">
                    <h5 class="font-display mb-1"><i class="bi bi-check-circle me-1"></i> PESANAN SELESAI!</h5>
                    <p class="small mb-0">Terima kasih telah berbelanja di Hoops &amp; Threads.</p>
                    @if($checkout?->tracking_number)
                        <div class="small mt-2 pt-2 border-top border-success-subtle">
                            <strong>Kurir:</strong> {{ $checkout->courier_name ?? '-' }} • <strong>No. Resi:</strong> {{ $checkout->tracking_number }}
                        </div>
                    @endif
                </div>
            @elseif($order->status === 'rejected')
                <div class="p-4 bg-danger-subtle text-danger border border-danger-subtle">
                    <h5 class="font-display mb-2"><i class="bi bi-x-octagon me-1"></i> PESANAN DITOLAK ADMIN</h5>
                    <div class="small fw-bold mb-1">Catatan Penolakan:</div>
                    <p class="small mb-3">{{ $order->rejection_notes ?? $progress?->notes ?? 'Tidak ada catatan tambahan.' }}</p>
                    <a href="{{ route('shop.catalog', ['tab' => 'custom']) }}" class="btn btn-sm btn-danger">Ajukan Ulang Desain Custom</a>
                </div>
            @else
                <div class="p-4" style="background: var(--dark);">
                    <strong>Pesanan sedang diproses oleh tim produksi kami:</strong>
                    <div class="mt-1 fw-bold" style="color: var(--primary);">{{ $stageLabel }}</div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
