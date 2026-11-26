@extends('admin.CustomDesignAdminLayout')
@section('title', 'Dashboard Admin | Hoops & Threads')
@section('page-title', 'Dashboard Ringkasan')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="small text-muted fw-bold text-uppercase">Total Pengajuan</div>
            <div class="fs-2 fw-bold font-display mt-1">{{ $stats['total_orders'] }}</div>
            <div class="small text-muted">Semua pesanan custom</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card" style="border-left-color: #E45742;">
            <div class="small text-muted fw-bold text-uppercase">Perlu Approval</div>
            <div class="fs-2 fw-bold font-display mt-1 text-danger">{{ $stats['waiting_approval'] }}</div>
            <div class="small text-muted">Menunggu review desain</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card" style="border-left-color: #AD3A05;">
            <div class="small text-muted fw-bold text-uppercase">Sedang Produksi</div>
            <div class="fs-2 fw-bold font-display mt-1" style="color: var(--primary);">{{ $stats['in_production'] }}</div>
            <div class="small text-muted">Proses jahit / tunggu pelunasan</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card" style="border-left-color: #198754;">
            <div class="small text-muted fw-bold text-uppercase">Dana Masuk (DP + Lunas)</div>
            <div class="fs-3 fw-bold font-display mt-1 text-success">Rp {{ number_format($stats['total_revenue'], 0, ',', '.') }}</div>
            <div class="small text-muted">{{ $stats['completed'] }} pesanan selesai</div>
        </div>
    </div>
</div>

<div class="bg-white border p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="font-display mb-0">5 PENGAJUAN TERBARU</h5>
        <a href="{{ route('custom-design.admin.orders') }}" class="btn btn-sm btn-ht-primary px-3">Kelola Semua Pesanan →</a>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light small text-uppercase">
                <tr>
                    <th>Kode</th>
                    <th>Customer</th>
                    <th>Tim & Jersey</th>
                    <th>Status Pembayaran</th>
                    <th>Progres</th>
                    <th>Status Order</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentDesigns as $item)
                <tr>
                    <td class="fw-bold">{{ $item->order_code }}</td>
                    <td>{{ $item->user->name ?? '-' }}<br><small class="text-muted">{{ $item->customer_whatsapp }}</small></td>
                    <td>{{ $item->team_name }} ({{ $item->quantity }} pcs)</td>
                    <td>
                        @if($item->payment_status === 'paid_in_full')
                            <span class="badge bg-success rounded-0">LUNAS</span>
                        @elseif($item->payment_status === 'dp_verified')
                            <span class="badge bg-warning text-dark rounded-0">DP 50%</span>
                        @else
                            <span class="badge bg-secondary rounded-0">UNPAID</span>
                        @endif
                    </td>
                    <td>{{ $item->production_progress }}%</td>
                    <td><span class="small fw-bold text-uppercase">{{ str_replace('_', ' ', $item->status) }}</span></td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada data pengajuan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection