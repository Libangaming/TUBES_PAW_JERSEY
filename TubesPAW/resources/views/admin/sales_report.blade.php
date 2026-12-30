@extends('layouts.admin')
@section('title', 'Laporan Penjualan')
@section('page-title', 'Laporan Penjualan & Keuangan')
@section('content')
<div class="bg-white border p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
        <input type="date" name="start_date" value="{{ request('start_date') }}" class="form-control form-control-sm rounded-0">
        <span>s/d</span>
        <input type="date" name="end_date" value="{{ request('end_date') }}" class="form-control form-control-sm rounded-0">
        <button class="btn btn-sm btn-dark rounded-0">Filter</button>
        @if(request('start_date') || request('end_date'))
            <a href="{{ route('admin.reports') }}" class="btn btn-sm btn-outline-secondary rounded-0">Reset</a>
        @endif
    </form>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.reports', array_merge(request()->query(), ['export' => 'excel'])) }}" class="btn btn-sm btn-success rounded-0">
            <i class="bi bi-file-earmark-excel me-1"></i> Export Excel (CSV)
        </a>
        <a href="{{ route('admin.reports', array_merge(request()->query(), ['export' => 'pdf'])) }}" target="_blank" class="btn btn-sm btn-danger rounded-0">
            <i class="bi bi-file-earmark-pdf me-1"></i> Export / Cetak PDF
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6 gs-admin-stat"><div class="bg-white border p-3 ht-card"><small class="text-muted fw-bold">TOTAL OMZET DITERIMA</small><h3 class="font-display text-success mb-0">Rp {{ number_format($totalOmzet, 0, ',', '.') }}</h3></div></div>
    <div class="col-md-6 gs-admin-stat"><div class="bg-white border p-3 ht-card"><small class="text-muted fw-bold">SISA PIUTANG DP (BELUM LUNAS)</small><h3 class="font-display text-danger mb-0">Rp {{ number_format($totalPiutang, 0, ',', '.') }}</h3></div></div>
</div>

<div class="bg-white border table-responsive ht-card gs-admin-card ht-skeleton-wrap">
    <div class="ht-skeleton-overlay">
        <div class="ht-skeleton ht-skeleton-line"></div>
        <div class="ht-skeleton ht-skeleton-line medium"></div>
        <div class="ht-skeleton ht-skeleton-line"></div>
    </div>
    <table class="table align-middle mb-0">
        <thead class="table-light small"><tr><th>TANGGAL</th><th>KODE ORDER</th><th>CUSTOMER</th><th>TIPE</th><th>METODE</th><th>DIBAYAR</th><th>SISA</th></tr></thead>
        <tbody>
            @forelse($orders as $o)
            <tr>
                <td>{{ $o->created_at->format('d/m/Y') }}</td>
                <td class="fw-bold">{{ $o->order_code }}</td>
                <td>{{ $o->checkout?->recipient_name ?? '-' }}</td>
                <td>{{ strtoupper($o->order_type) }}</td>
                <td>{{ strtoupper($o->payment?->payment_method ?? '-') }}</td>
                <td class="text-success fw-bold">Rp {{ number_format($o->payment?->paid_amount ?? 0, 0, ',', '.') }}</td>
                <td class="text-danger">Rp {{ number_format($o->payment?->remaining_amount ?? 0, 0, ',', '.') }}</td>
            </tr>
            @empty
            <tr><td colspan="7" class="text-center py-4 text-muted">Belum ada transaksi yang masuk pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="d-flex justify-content-center mt-4">
    {{ $orders->links('pagination::bootstrap-5') }}
</div>
@endsection
