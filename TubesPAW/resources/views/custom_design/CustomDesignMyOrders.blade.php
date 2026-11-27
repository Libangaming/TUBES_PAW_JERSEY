@extends('custom_design.CustomDesignLayout')
@section('title', 'Pesanan Saya | Hoops & Threads')

@section('content')
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4 gs-hero-stagger">
        <h2 class="font-display mb-0">PESANAN CUSTOM JERSEY SAYA</h2>
        <a href="{{ route('custom-design.create') }}" class="btn btn-ht-primary py-2 px-3">+ BUAT DESAIN BARU</a>
    </div>

    <div class="table-responsive bg-white border ht-card ht-skeleton-wrap">
        <div class="ht-skeleton-overlay">
            <div class="ht-skeleton ht-skeleton-line"></div>
            <div class="ht-skeleton ht-skeleton-line medium"></div>
            <div class="ht-skeleton ht-skeleton-line"></div>
        </div>
        <table class="table align-middle mb-0">
            <thead style="background-color: var(--dark);">
                <tr class="small text-uppercase">
                    <th>Kode Order</th>
                    <th>Tim & Jersey</th>
                    <th>Total</th>
                    <th>Pembayaran</th>
                    <th>Progres</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody class="gs-stagger-group">
                @forelse($orders as $order)
                <tr class="gs-stagger-item">
                    <td class="fw-bold">{{ $order->order_code }}</td>
                    <td>{{ $order->team_name }}<br><small class="text-muted-ht">{{ $order->jersey_type }} ({{ $order->quantity }} pcs)</small></td>
                    <td>Rp {{ number_format($order->estimated_total, 0, ',', '.') }}</td>
                    <td>
                        @if($order->payment_status === 'paid_in_full')
                            <span class="badge bg-success rounded-0">LUNAS</span>
                        @elseif($order->payment_status === 'dp_verified')
                            <span class="badge bg-warning text-dark rounded-0">DP 50%</span>
                        @else
                            <span class="badge bg-secondary rounded-0">BELUM BAYAR</span>
                        @endif
                    </td>
                    <td>{{ $order->production_progress }}%</td>
                    <td><span class="small fw-bold text-uppercase">{{ str_replace('_', ' ', $order->status) }}</span></td>
                    <td>
                        <a href="{{ route('custom-design.preview', $order->order_code) }}" class="btn btn-sm btn-ht-primary py-1 px-3">Detail / Bayar</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center py-4 text-muted-ht">Belum ada pengajuan custom jersey.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection