@extends('layouts.admin')
@section('title', 'Dashboard Admin')
@section('page-title', 'Dashboard Ringkasan')
@section('content')
@php
    $presets = [
        'all' => 'Semua Waktu',
        'today' => 'Hari Ini',
        '7d' => '7 Hari Terakhir',
        '30d' => '30 Hari Terakhir',
        'this_month' => 'Bulan Ini',
    ];
    $activePeriod = $filterState['period'] ?? 'all';
@endphp

<!-- Filter Periode & Tanggal (Owner & Admin) -->
<div class="bg-white border p-3 mb-4 ht-card gs-admin-card">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="small fw-bold text-muted"><i class="bi bi-calendar3 me-1"></i>FILTER PERIODE:</span>
            @foreach($presets as $key => $label)
                <a href="{{ route('admin.dashboard', ['period' => $key]) }}"
                   class="btn btn-sm {{ $activePeriod === $key ? 'btn-ht-primary' : 'btn-ht-outline' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge bg-dark">Aktif: {{ $filterState['label'] ?? 'Semua Waktu' }}</span>
            <span class="badge bg-warning text-dark">Pesanan 7 Hari Terakhir: {{ $stats['last_7_days_orders'] ?? 0 }}</span>
        </div>
    </div>
    <form method="GET" action="{{ route('admin.dashboard') }}" class="d-flex flex-wrap align-items-center gap-2 pt-2 border-top">
        <input type="hidden" name="period" value="custom">
        <label class="small fw-bold text-muted mb-0">Rentang Tanggal:</label>
        <input type="date" name="start_date" value="{{ $filterState['start_date'] ?? '' }}" class="form-control form-control-sm" style="width: auto;" aria-label="Tanggal mulai">
        <span class="small text-muted">s/d</span>
        <input type="date" name="end_date" value="{{ $filterState['end_date'] ?? '' }}" class="form-control form-control-sm" style="width: auto;" aria-label="Tanggal akhir">
        <button type="submit" class="btn btn-sm btn-dark"><i class="bi bi-funnel me-1"></i> Terapkan</button>
        @if($activePeriod !== 'all')
            <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        @endif
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3 gs-admin-stat">
        <a href="{{ route('admin.orders') }}" class="text-decoration-none text-reset d-block h-100">
            <div class="bg-white border p-3 ht-card h-100">
                <small class="text-muted fw-bold">TOTAL PESANAN</small>
                <h2 class="font-display mb-0">{{ $stats['total_orders'] }}</h2>
                <small class="text-muted">{{ $filterState['label'] ?? 'Semua Waktu' }} →</small>
            </div>
        </a>
    </div>
    <div class="col-md-3 gs-admin-stat">
        <a href="{{ route('admin.orders', ['status' => 'waiting_admin_approval']) }}" class="text-decoration-none text-reset d-block h-100">
            <div class="bg-white border p-3 ht-card h-100">
                <small class="text-muted fw-bold">PERLU APPROVAL</small>
                <h2 class="font-display text-danger mb-0">{{ $stats['waiting_approval'] }}</h2>
                <small class="text-muted">Review desain →</small>
            </div>
        </a>
    </div>
    <div class="col-md-3 gs-admin-stat">
        <a href="{{ route('admin.orders', ['status' => 'in_production']) }}" class="text-decoration-none text-reset d-block h-100">
            <div class="bg-white border p-3 ht-card h-100">
                <small class="text-muted fw-bold">DALAM PRODUKSI</small>
                <h2 class="font-display text-warning mb-0">{{ $stats['in_production'] }}</h2>
                <small class="text-muted">Pantau progres →</small>
            </div>
        </a>
    </div>
    <div class="col-md-3 gs-admin-stat">
        <a href="{{ route('admin.orders', ['status' => 'completed']) }}" class="text-decoration-none text-reset d-block h-100">
            <div class="bg-white border p-3 ht-card h-100">
                @if(auth()->user()->isOwner())
                    <small class="text-muted fw-bold">TOTAL DANA MASUK</small>
                    <h3 class="font-display text-success mb-0">Rp {{ number_format($stats['total_revenue'], 0, ',', '.') }}</h3>
                    <small class="text-muted">{{ $stats['completed'] }} selesai →</small>
                @else
                    <small class="text-muted fw-bold">PESANAN SELESAI</small>
                    <h2 class="font-display text-success mb-0">{{ $stats['completed'] }}</h2>
                    <small class="text-muted">Lihat pesanan selesai →</small>
                @endif
            </div>
        </a>
    </div>
</div>

<!-- Kategori Paling Banyak Dipesan (Owner & Admin) -->
<div class="bg-white border p-4 mb-4 ht-card gs-admin-card">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 class="font-display mb-0">KATEGORI PALING BANYAK DIPESAN</h5>
            <small class="text-muted">Akumulasi jumlah item &amp; pesanan (tidak termasuk pesanan ditolak) pada periode: <strong>{{ $filterState['label'] ?? 'Semua Waktu' }}</strong></small>
        </div>
        @if($topCategory)
            <span class="badge bg-success px-3 py-2">
                <i class="bi bi-trophy me-1"></i> Terbanyak: {{ $topCategory['category'] }} ({{ $topCategory['total_qty'] }} pcs)
            </span>
        @endif
    </div>

    @if($topCategory)
        <div class="p-3 mb-3 border" style="background: #FFF5EE; border-left: 4px solid var(--maroon) !important;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <div class="small fw-bold text-uppercase" style="color: var(--primary);">PERINGKAT #1 • KATEGORI TERLARIS</div>
                    <h4 class="font-display mb-0" style="color: var(--maroon);">{{ $topCategory['category'] }}</h4>
                </div>
                <div class="text-md-end">
                    <div class="fw-bold fs-5">{{ $topCategory['total_qty'] }} pcs</div>
                    <small class="text-muted">{{ $topCategory['total_orders'] }} pesanan • {{ $topCategory['percentage'] }}% dari total qty</small>
                </div>
            </div>
        </div>
    @endif

    <div class="row g-3">
        @foreach($categoryStats as $index => $cat)
            <div class="col-md-6">
                <div class="border p-3 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-bold small">
                            #{{ $index + 1 }} {{ $cat['category'] }}
                        </span>
                        <span class="small fw-semibold">{{ $cat['total_qty'] }} pcs ({{ $cat['percentage'] }}%)</span>
                    </div>
                    <div class="progress mb-2" style="height: 8px; background: var(--dark);">
                        <div class="progress-bar" style="width: {{ $cat['percentage'] }}%; background: {{ $index === 0 && $cat['total_qty'] > 0 ? 'var(--maroon)' : 'var(--secondary)' }};"></div>
                    </div>
                    <div class="d-flex justify-content-between small text-muted">
                        <span>{{ $cat['total_orders'] }} pesanan</span>
                        @if(auth()->user()->isOwner())
                            <span>Nilai: Rp {{ number_format($cat['total_value'], 0, ',', '.') }}</span>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

@if(auth()->user()->isOwner())
<!-- CHARTS SECTION (OWNER ONLY) -->
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="bg-white border p-3 ht-card gs-admin-card ht-skeleton-wrap h-100">
            <div class="ht-skeleton-overlay">
                <div class="ht-skeleton ht-skeleton-line short"></div>
                <div class="ht-skeleton ht-skeleton-line" style="height: 140px;"></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <h6 class="font-display mb-0">1. TOTAL PEMBELI</h6>
                    <small class="text-muted">Pembeli unik ({{ $filterState['label'] ?? 'Semua Waktu' }})</small>
                </div>
                <span class="badge rounded-0" style="background-color: var(--dark); color: var(--maroon);">PEMBELI</span>
            </div>
            <div style="height: 175px;">
                <canvas id="chartTotalBuyers"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="bg-white border p-3 ht-card gs-admin-card ht-skeleton-wrap h-100">
            <div class="ht-skeleton-overlay">
                <div class="ht-skeleton ht-skeleton-line short"></div>
                <div class="ht-skeleton ht-skeleton-line" style="height: 140px;"></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <h6 class="font-display mb-0">2. TOTAL PRODUKSI</h6>
                    <small class="text-muted">Jumlah jersey custom (pcs) per tahap</small>
                </div>
                <span class="badge rounded-0" style="background-color: var(--dark); color: var(--primary);">PCS JERSEY</span>
            </div>
            <div style="height: 175px;">
                <canvas id="chartTotalProduction"></canvas>
            </div>
        </div>
    </div>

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
                <span class="badge rounded-0" style="background-color: var(--dark); color: var(--maroon);">ORDER</span>
            </div>
            <div style="height: 175px;">
                <canvas id="chartPaymentStatus"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="bg-white border p-3 ht-card gs-admin-card ht-skeleton-wrap h-100">
            <div class="ht-skeleton-overlay">
                <div class="ht-skeleton ht-skeleton-line short"></div>
                <div class="ht-skeleton ht-skeleton-line" style="height: 140px;"></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <h6 class="font-display mb-0">4. PEMASUKAN</h6>
                    <small class="text-muted">Dana masuk ({{ $filterState['label'] ?? 'Semua Waktu' }})</small>
                </div>
                <span class="badge bg-success rounded-0">RUPIAH</span>
            </div>
            <div style="height: 175px;">
                <canvas id="chartRevenue"></canvas>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="bg-white border p-3 ht-card gs-admin-card ht-skeleton-wrap">
            <div class="ht-skeleton-overlay">
                <div class="ht-skeleton ht-skeleton-line short"></div>
                <div class="ht-skeleton ht-skeleton-line" style="height: 120px;"></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <h6 class="font-display mb-0">5. PERBANDINGAN KATEGORI DIPESAN</h6>
                    <small class="text-muted">Distribusi jumlah item (pcs) per kategori produk &amp; custom jersey</small>
                </div>
                <span class="badge rounded-0" style="background-color: var(--dark); color: var(--primary);">KATEGORI</span>
            </div>
            <div style="height: 175px;">
                <canvas id="chartTopCategories"></canvas>
            </div>
        </div>
    </div>
</div>
@endif

<div class="bg-white border p-4 mb-4 ht-card gs-admin-card ht-skeleton-wrap">
    <div class="ht-skeleton-overlay">
        <div class="ht-skeleton ht-skeleton-line short"></div>
        <div class="ht-skeleton ht-skeleton-line"></div>
        <div class="ht-skeleton ht-skeleton-line medium"></div>
    </div>
    <div class="d-flex justify-content-between mb-3">
        <h5 class="font-display mb-0">TRANSAKSI TERBARU (HARI INI • {{ now()->format('d/m/Y') }})</h5>
        <a href="{{ route('admin.orders') }}" class="btn btn-sm btn-ht-primary">Kelola Semua →</a>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light small"><tr><th>TANGGAL</th><th>KODE</th><th>CUSTOMER</th><th>TIPE</th><th>TOTAL</th><th>TAHAP PROGRES</th></tr></thead>
            <tbody>
                @forelse($recentOrders as $r)
                <tr class="gs-admin-row">
                    <td class="small text-muted">{{ $r->created_at?->format('d/m/Y H:i') }}</td>
                    <td class="fw-bold">{{ $r->order_code }}</td>
                    <td>{{ $r->checkout?->recipient_name ?? ($r->user?->name ?? '-') }}</td>
                    <td>{{ strtoupper($r->order_type) }}</td>
                    <td>Rp {{ number_format($r->grand_total,0,',','.') }}</td>
                    <td>{{ $r->progress?->stage_label ?? strtoupper(str_replace('_',' ',$r->status)) }}</td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-3 text-muted">Belum ada transaksi pada hari ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if(auth()->user()->isOwner())
<!-- Preview Log Aktivitas Admin Terbaru (Owner Only) -->
<div class="bg-white border p-4 ht-card gs-admin-card">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="font-display mb-0">LOG AKTIVITAS ADMIN TERBARU</h5>
            <small class="text-muted">Pantau perubahan pesanan, stok, dan tindakan staf secara langsung</small>
        </div>
        <a href="{{ route('admin.activity-logs') }}" class="btn btn-sm btn-ht-outline">Lihat Semua Log →</a>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light small"><tr><th>WAKTU</th><th>AKTOR</th><th>MODUL</th><th>DESKRIPSI AKTIVITAS</th></tr></thead>
            <tbody>
                @forelse($recentAdminLogs as $log)
                <tr class="gs-admin-row">
                    <td class="small text-muted">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                    <td>
                        <div class="small fw-bold">{{ $log->actor_name }}</div>
                        <span class="badge {{ $log->actor_role === 'owner' ? 'bg-danger' : 'bg-dark' }}">
                            {{ $log->actor_role === 'owner' ? 'Pemilik' : 'Staf' }}
                        </span>
                    </td>
                    <td><span class="badge bg-light text-dark border">{{ strtoupper($log->module) }}</span></td>
                    <td class="small">{{ $log->description }}</td>
                </tr>
                @empty
                <tr><td colspan="4" class="text-center py-3 text-muted">Belum ada aktivitas admin yang tercatat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection

@if(auth()->user()->isOwner())
@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof Chart === 'undefined') return;

        const data = @json($chartData);
        Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
        Chart.defaults.color = '#6B4A50';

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
                    fill: true,
                    tension: 0.35
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: ctx => ` ${ctx.parsed.y} pembeli` } } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } }
            }
        });

        new Chart(document.getElementById('chartTotalProduction'), {
            type: 'bar',
            data: {
                labels: data.production.labels,
                datasets: [{
                    label: 'Total Produksi (pcs)',
                    data: data.production.values,
                    backgroundColor: ['rgba(107,74,80,0.75)', 'rgba(173,58,5,0.85)', 'rgba(228,87,66,0.85)', 'rgba(128,0,32,0.85)', 'rgba(13,110,253,0.8)', 'rgba(25,135,84,0.85)'],
                    borderRadius: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: ctx => ` ${ctx.parsed.y} pcs` } } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } }
            }
        });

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
                plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: ctx => ` ${ctx.label}: ${ctx.parsed} order` } } }
            }
        });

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
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: ctx => ' Rp ' + Number(ctx.parsed.y).toLocaleString('id-ID') } } },
                scales: {
                    y: { beginAtZero: true, ticks: { callback: val => 'Rp ' + Number(val).toLocaleString('id-ID') } },
                    x: { grid: { display: false } }
                }
            }
        });

        new Chart(document.getElementById('chartTopCategories'), {
            type: 'bar',
            data: {
                labels: data.categories.labels,
                datasets: [{
                    label: 'Jumlah Dipesan (pcs)',
                    data: data.categories.values,
                    backgroundColor: ['#800020', '#AD3A05', '#E45742', '#6B4A50'],
                    borderRadius: 0
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: ctx => ` ${ctx.parsed.x} pcs` } } },
                scales: { x: { beginAtZero: true, ticks: { precision: 0 } }, y: { grid: { display: false } } }
            }
        });
    });
</script>
@endpush
@endif
