@extends('layouts.app')
@section('title', 'Invoice #' . $order->order_code)
@section('content')
<div class="container py-5">
    <div class="row g-5">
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
                    <span class="badge bg-dark rounded-0 px-3 py-2">{{ strtoupper(str_replace('_', ' ', $order->status)) }}</span>
                </div>

                <!-- Progress Bar -->
                <div class="mb-3">
                    <div class="d-flex justify-content-between small fw-bold mb-1"><span>PROGRES PESANAN</span><span>{{ $order->production_progress }}%</span></div>
                    <div class="progress rounded-0" style="height:10px; background: var(--dark);"><div class="progress-bar" style="width: {{ $order->production_progress }}%; background: var(--primary);"></div></div>
                </div>

                @if($order->order_type === 'custom')
                    <div class="p-3 mb-3" style="background: var(--dark);">
                        <div class="fw-bold">{{ $order->team_name }} — {{ $order->jersey_type }}</div>
                        <div class="small">Jumlah: {{ $order->custom_qty }} pcs</div>
                        @if($order->player_list_path)
                            <a class="small d-block mt-2" href="{{ asset('storage/' . $order->player_list_path) }}" download>Lihat daftar nama, nomor & ukuran</a>
                        @endif
                        @if($order->custom_description)
                            <div class="small mt-2"><strong>Deskripsi tambahan:</strong> {{ $order->custom_description }}</div>
                        @endif
                    </div>
                @endif

                <div class="border-top pt-2 small">
                    <div class="d-flex justify-content-between py-1"><span>Total Tagihan</span><strong>Rp {{ number_format($order->grand_total, 0, ',', '.') }}</strong></div>
                    <div class="d-flex justify-content-between py-1"><span>Sudah Dibayar</span><strong class="text-success">Rp {{ number_format($order->paid_amount, 0, ',', '.') }}</strong></div>
                    <div class="d-flex justify-content-between py-1"><span>Sisa Tagihan</span><strong class="text-danger">Rp {{ number_format($order->remaining_amount, 0, ',', '.') }}</strong></div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <!-- Jika Custom Menunggu Approval Admin -->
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

            <!-- Jika Siap Dibayar (Awal atau Pelunasan 50%) -->
            @elseif($order->status === 'waiting_payment' || $order->status === 'waiting_final_payment')
                <div class="bg-white border p-4 ht-card ht-skeleton-wrap gs-reveal">
                <div class="ht-skeleton-overlay">
                    <div class="ht-skeleton ht-skeleton-line short"></div>
                    <div class="ht-skeleton ht-skeleton-line"></div>
                    <div class="ht-skeleton ht-skeleton-line medium"></div>
                </div>
                    <h5 class="font-display mb-2">
                        {{ $order->status === 'waiting_final_payment' ? 'PELUNASAN SISA 50% (PROGRES 50%)' : 'INSTRUKSI PEMBAYARAN' }}
                    </h5>
                    <p class="small mb-3">Nominal yang harus dibayar: <strong class="fs-5 text-danger">Rp {{ number_format($order->remaining_amount, 0, ',', '.') }}</strong></p>

                    @if($order->payment_method === 'qris')
                        <div class="p-3 text-center mb-3" style="background: var(--dark);">
                            <div class="small fw-bold mb-2">SCAN QRIS HOOPS & THREADS</div>
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=HOOPSTHREADS-{{ $order->order_code }}" alt="QRIS" class="border p-2 bg-white">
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
                    <p class="small">Kurir: <strong>{{ $order->courier_name }}</strong> | Resi: <strong>{{ $order->tracking_number }}</strong></p>
                    <form action="{{ route('shop.invoice.received', $order->order_code) }}" method="POST">@csrf<button class="btn btn-ht-primary w-100 py-3">KONFIRMASI PESANAN DITERIMA</button></form>
                </div>

            @elseif($order->status === 'completed')
                <div class="p-4 text-center" style="background:#D1E7DD; color:#0F5132;"><strong>PESANAN SELESAI!</strong></div>
            @else
                <div class="p-4" style="background: var(--dark);"><strong>Pesanan sedang diproses oleh tim produksi kami ({{ $order->production_progress }}%).</strong></div>
            @endif
        </div>
    </div>
</div>
@endsection