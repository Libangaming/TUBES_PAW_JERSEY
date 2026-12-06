@extends('layouts.app')
@section('title', 'Pesanan Saya | Hoops & Threads')
@section('content')
<div class="container py-5">
    <h1 class="display-6 fw-bold mb-4">RIWAYAT PESANAN SAYA</h1>
    <div class="bg-white border table-responsive ht-card ht-skeleton-wrap gs-reveal">
        <div class="ht-skeleton-overlay">
            <div class="ht-skeleton ht-skeleton-line"></div>
            <div class="ht-skeleton ht-skeleton-line medium"></div>
            <div class="ht-skeleton ht-skeleton-line"></div>
        </div>
        <table class="table align-middle mb-0">
            <thead style="background: var(--dark);"><tr class="small"><th>KODE</th><th>TIPE</th><th>TOTAL</th><th>BAYAR</th><th>TAHAP PROGRES</th><th>AKSI</th></tr></thead>
            <tbody>
                @forelse($orders as $o)
                <tr>
                    <td class="fw-bold">{{ $o->order_code }}</td>
                    <td><span class="badge bg-secondary rounded-0">{{ strtoupper($o->order_type) }}</span></td>
                    <td>Rp {{ number_format($o->grand_total, 0, ',', '.') }}</td>
                    <td>{{ strtoupper(str_replace('_', ' ', $o->payment?->payment_status ?? 'unpaid')) }}</td>
                    <td>
                        <div class="small fw-bold">{{ strtoupper(str_replace('_', ' ', $o->status)) }}</div>
                        <small class="text-muted">{{ $o->progress?->stage_label ?? '-' }}</small>
                    </td>
                    <td><a href="{{ route('shop.invoice', $o->order_code) }}" class="btn btn-sm btn-ht-primary py-1 px-3">Invoice / Bayar</a></td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada riwayat pesanan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="d-flex justify-content-center mt-4">
        {{ $orders->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
