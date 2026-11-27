@extends('admin.CustomDesignAdminLayout')
@section('title', 'Dashboard Admin | Hoops & Threads')
@section('page-title', 'Dashboard Ringkasan')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3 gs-admin-stat">
        <a href="{{ route('custom-design.admin.orders') }}" class="text-decoration-none text-reset d-block h-100">
            <div class="stat-card h-100">
                <div class="small text-muted fw-bold text-uppercase">Total Pengajuan</div>
                <div class="fs-2 fw-bold font-display mt-1">{{ $stats['total_orders'] }}</div>
                <div class="small text-muted">Semua pesanan custom →</div>
            </div>
        </a>
    </div>
    <div class="col-sm-6 col-xl-3 gs-admin-stat">
        <a href="{{ route('custom-design.admin.orders', ['status' => 'waiting_admin_approval']) }}" class="text-decoration-none text-reset d-block h-100">
            <div class="stat-card h-100" style="border-left-color: #E45742;">
                <div class="small text-muted fw-bold text-uppercase">Perlu Approval</div>
                <div class="fs-2 fw-bold font-display mt-1 text-danger">{{ $stats['waiting_approval'] }}</div>
                <div class="small text-muted">Menunggu review desain →</div>
            </div>
        </a>
    </div>
    <div class="col-sm-6 col-xl-3 gs-admin-stat">
        <a href="{{ route('custom-design.admin.orders', ['status' => 'in_production']) }}" class="text-decoration-none text-reset d-block h-100">
            <div class="stat-card h-100" style="border-left-color: #AD3A05;">
                <div class="small text-muted fw-bold text-uppercase">Sedang Produksi</div>
                <div class="fs-2 fw-bold font-display mt-1" style="color: var(--primary);">{{ $stats['in_production'] }}</div>
                <div class="small text-muted">Proses jahit / tunggu pelunasan →</div>
            </div>
        </a>
    </div>
    <div class="col-sm-6 col-xl-3 gs-admin-stat">
        <a href="{{ route('custom-design.admin.orders', ['status' => 'completed']) }}" class="text-decoration-none text-reset d-block h-100">
            <div class="stat-card h-100" style="border-left-color: #198754;">
                <div class="small text-muted fw-bold text-uppercase">Dana Masuk (DP + Lunas)</div>
                <div class="fs-3 fw-bold font-display mt-1 text-success">Rp {{ number_format($stats['total_revenue'], 0, ',', '.') }}</div>
                <div class="small text-muted">{{ $stats['completed'] }} pesanan selesai →</div>
            </div>
        </a>
    </div>
</div>

<!-- 4 CHARTS SECTION -->
<div class="row g-3 mb-4">
    <!-- 1. Total Pembeli -->
    <div class="col-lg-6">
        <div class="bg-white border p-3 ht-card gs-admin-card ht-skeleton-wrap h-100">
            <div class="ht-skeleton-overlay">
                <div class="ht-skeleton ht-skeleton-line short"></div>
                <div class="ht-skeleton ht-skeleton-line" style="height: 140px;"></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <h6 class="font-display mb-0">1. TOTAL PEMBELI</h6>
                    <small class="text-muted">Pembeli unik per bulan (6 bulan terakhir)</small>
                </div>
                <span class="badge rounded-0" style="background-color: var(--dark); color: var(--text-maroon);">PEMBELI</span>
            </div>
            <div style="height: 175px;">
                <canvas id="chartTotalBuyers"></canvas>
            </div>
        </div>
    </div>

    <!-- 2. Total Produksi -->
    <div class="col-lg-6">
        <div class="bg-white border p-3 ht-card gs-admin-card ht-skeleton-wrap h-100">
            <div class="ht-skeleton-overlay">
                <div class="ht-skeleton ht-skeleton-line short"></div>
                <div class="ht-skeleton ht-skeleton-line" style="height: 140px;"></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <h6 class="font-display mb-0">2. TOTAL PRODUKSI</h6>
                    <small class="text-muted">Jumlah jersey (pcs) per tahap produksi</small>
                </div>
                <span class="badge rounded-0" style="background-color: var(--dark); color: var(--primary);">PCS JERSEY</span>
            </div>
            <div style="height: 175px;">
                <canvas id="chartTotalProduction"></canvas>
            </div>
        </div>
    </div>

    <!-- 3. Status Pembayaran -->
    <div class="col-lg-6">
        <div class="bg-white border p-3 ht-card gs-admin-card ht-skeleton-wrap h-100">
            <div class="ht-skeleton-overlay">
                <div class="ht-skeleton ht-skeleton-line short"></div>
                <div class="ht-skeleton ht-skeleton-line" style="height: 140px;"></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <h6 class="font-display mb-0">3. STATUS PEMBAYARAN</h6>
                    <small class="text-muted">Distribusi order Belum Bayar, DP 50%, dan Lunas</small>
                </div>
                <span class="badge rounded-0" style="background-color: var(--dark); color: var(--text-maroon);">ORDER</span>
            </div>
            <div style="height: 175px;">
                <canvas id="chartPaymentStatus"></canvas>
            </div>
        </div>
    </div>

    <!-- 4. Pemasukan -->
    <div class="col-lg-6">
        <div class="bg-white border p-3 ht-card gs-admin-card ht-skeleton-wrap h-100">
            <div class="ht-skeleton-overlay">
                <div class="ht-skeleton ht-skeleton-line short"></div>
                <div class="ht-skeleton ht-skeleton-line" style="height: 140px;"></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <h6 class="font-display mb-0">4. PEMASUKAN</h6>
                    <small class="text-muted">Dana masuk DP + Lunas (6 bulan terakhir)</small>
                </div>
                <span class="badge bg-success rounded-0">RUPIAH</span>
            </div>
            <div style="height: 175px;">
                <canvas id="chartRevenue"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="bg-white border p-4 ht-card gs-admin-card ht-skeleton-wrap">
    <div class="ht-skeleton-overlay">
        <div class="ht-skeleton ht-skeleton-line short"></div>
        <div class="ht-skeleton ht-skeleton-line"></div>
        <div class="ht-skeleton ht-skeleton-line medium"></div>
    </div>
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
                <tr class="gs-admin-row">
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

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof Chart === 'undefined') return;

        const data = @json($chartData);
        const fontFamily = "'Plus Jakarta Sans', sans-serif";
        Chart.defaults.font.family = fontFamily;
        Chart.defaults.color = '#6B4A50';

        // 1. Total Pembeli (Line / Area)
        new Chart(document.getElementById('chartTotalBuyers'), {
            type: 'line',
            data: {
                labels: data.months,
                datasets: [{
                    label: 'Total Pembeli',
                    data: data.buyers,
                    borderColor: '#800020',
                    backgroundColor: 'rgba(128, 0, 32, 0.12)',
                    borderWidth: 2.5,
                    pointBackgroundColor: '#800020',
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    fill: true,
                    tension: 0.35
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: ctx => ` ${ctx.parsed.y} pembeli`
                        }
                    }
                },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                    x: { grid: { display: false } }
                }
            }
        });

        // 2. Total Produksi (Bar)
        new Chart(document.getElementById('chartTotalProduction'), {
            type: 'bar',
            data: {
                labels: data.production.labels,
                datasets: [{
                    label: 'Total Produksi (pcs)',
                    data: data.production.values,
                    backgroundColor: [
                        'rgba(107, 74, 80, 0.75)',
                        'rgba(173, 58, 5, 0.85)',
                        'rgba(228, 87, 66, 0.85)',
                        'rgba(128, 0, 32, 0.85)',
                        'rgba(13, 110, 253, 0.8)',
                        'rgba(25, 135, 84, 0.85)'
                    ],
                    borderRadius: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: ctx => ` ${ctx.parsed.y} pcs`
                        }
                    }
                },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                    x: { grid: { display: false } }
                }
            }
        });

        // 3. Status Pembayaran (Doughnut)
        new Chart(document.getElementById('chartPaymentStatus'), {
            type: 'doughnut',
            data: {
                labels: data.payment_status.labels,
                datasets: [{
                    data: data.payment_status.values,
                    backgroundColor: ['#6c757d', '#ffc107', '#198754'],
                    borderColor: '#FFFFFF',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label: ctx => ` ${ctx.label}: ${ctx.parsed} order`
                        }
                    }
                }
            }
        });

        // 4. Pemasukan (Bar / Area)
        new Chart(document.getElementById('chartRevenue'), {
            type: 'bar',
            data: {
                labels: data.months,
                datasets: [{
                    label: 'Pemasukan',
                    data: data.revenue,
                    backgroundColor: 'rgba(25, 135, 84, 0.82)',
                    borderColor: '#198754',
                    borderWidth: 1,
                    borderRadius: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: ctx => ' Rp ' + Number(ctx.parsed.y).toLocaleString('id-ID')
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: val => 'Rp ' + Number(val).toLocaleString('id-ID')
                        }
                    },
                    x: { grid: { display: false } }
                }
            }
        });
    });
</script>
@endpush