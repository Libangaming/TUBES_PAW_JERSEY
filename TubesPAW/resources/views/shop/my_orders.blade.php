@extends('layouts.app')
@section('title', 'Pesanan Saya | Hoops & Threads')
@section('content')
@php
    $stageFilters = [
        'all' => 'Semua',
        'waiting' => 'Menunggu',
        'process' => 'Diproses',
        'shipped' => 'Dikirim',
        'completed' => 'Selesai',
        'rejected' => 'Ditolak',
    ];
    $currentStage = $activeStage ?? 'all';
@endphp
<div class="container py-5">
    <h1 class="display-6 fw-bold mb-3">RIWAYAT PESANAN SAYA</h1>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex flex-wrap gap-1" role="group" aria-label="Filter status pesanan saya">
            @foreach($stageFilters as $key => $label)
                <a href="{{ route('shop.my-orders', array_filter(['stage' => $key, 'search' => request('search')], fn ($v) => filled($v))) }}"
                   class="btn btn-sm {{ $currentStage === $key ? 'btn-ht-primary py-1 px-3' : 'btn-ht-outline py-1 px-3' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
        <form method="GET" action="{{ route('shop.my-orders') }}" class="d-flex gap-1">
            @if($currentStage !== 'all')<input type="hidden" name="stage" value="{{ $currentStage }}">@endif
            <input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm form-control-ht" style="min-width: 190px;" placeholder="Cari kode / nama tim...">
            <button type="submit" class="btn btn-sm btn-ht-primary py-1 px-3"><i class="bi bi-search"></i></button>
            @if(request('search'))
                <a href="{{ route('shop.my-orders', $currentStage !== 'all' ? ['stage' => $currentStage] : []) }}" class="btn btn-sm btn-ht-outline py-1 px-2" title="Reset"><i class="bi bi-x-lg"></i></a>
            @endif
        </form>
    </div>

    <div class="bg-white border table-responsive ht-card ht-skeleton-wrap gs-reveal">
        <div class="ht-skeleton-overlay">
            <div class="ht-skeleton ht-skeleton-line"></div>
            <div class="ht-skeleton ht-skeleton-line medium"></div>
            <div class="ht-skeleton ht-skeleton-line"></div>
        </div>
        <table class="table align-middle mb-0">
            <thead style="background: var(--dark);"><tr class="small"><th>TANGGAL</th><th>KODE</th><th>TIPE</th><th>TOTAL</th><th>BAYAR</th><th>STATUS &amp; PROGRES</th><th>AKSI</th></tr></thead>
            <tbody>
                @forelse($orders as $o)
                <tr>
                    <td class="small text-muted">{{ $o->created_at?->format('d/m/Y H:i') }}</td>
                    <td class="fw-bold">{{ $o->order_code }}</td>
                    <td><span class="badge bg-dark rounded-0">{{ strtoupper($o->order_type) }}</span></td>
                    <td class="fw-semibold">Rp {{ number_format($o->grand_total, 0, ',', '.') }}</td>
                    <td>
                        <span class="badge {{ $o->paymentStatusBadgeClass() }}">{{ $o->paymentStatusLabel() }}</span>
                    </td>
                    <td>
                        <span class="badge {{ $o->statusBadgeClass() }}">{{ $o->statusLabel() }}</span>
                        <small class="text-muted d-block mt-1">{{ $o->progress?->stage_label ?? '-' }}</small>
                        @if($o->status === 'rejected' && ($o->rejection_notes ?? $o->progress?->notes))
                            <div class="small text-danger mt-1">
                                <strong>Alasan:</strong> {{ \Illuminate\Support\Str::limit($o->rejection_notes ?? $o->progress?->notes, 70) }}
                            </div>
                        @endif
                    </td>
                    <td><a href="{{ route('shop.invoice', $o->order_code) }}" class="btn btn-sm btn-ht-primary py-1 px-3 text-nowrap">Detail / Bayar</a></td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-4 text-muted">Belum ada riwayat pesanan yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="d-flex justify-content-center mt-4">
        {{ $orders->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
