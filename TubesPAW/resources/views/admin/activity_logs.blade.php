@extends('layouts.admin')
@section('title', 'Log Aktivitas Admin')
@section('page-title', 'Log Aktivitas Admin & Pemilik')
@section('content')
<div class="bg-white border p-3 mb-4 ht-card gs-admin-card">
    <form method="GET" action="{{ route('admin.activity-logs') }}" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="small fw-bold mb-1">CARI AKTIVITAS</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Cari aktor, kode order, SKU, aksi...">
        </div>
        <div class="col-md-2">
            <label class="small fw-bold mb-1">PENGGUNA</label>
            <select name="user_id" class="form-select form-select-sm">
                <option value="">Semua Akun</option>
                @foreach($actors as $actor)
                    <option value="{{ $actor->id }}" @selected((string) request('user_id') === (string) $actor->id)>
                        {{ $actor->name }} ({{ $actor->role === 'owner' ? 'Owner' : 'Staf' }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-1">
            <label class="small fw-bold mb-1">ROLE</label>
            <select name="role" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="admin" @selected(request('role') === 'admin')>Staf</option>
                <option value="owner" @selected(request('role') === 'owner')>Owner</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="small fw-bold mb-1">MODUL</label>
            <select name="module" class="form-select form-select-sm">
                <option value="">Semua Modul</option>
                @foreach($modules as $key => $label)
                    <option value="{{ $key }}" @selected(request('module') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="small fw-bold mb-1">TANGGAL</label>
            <div class="d-flex align-items-center gap-1">
                <input type="date" name="start_date" value="{{ request('start_date') }}" class="form-control form-control-sm">
                <span class="small text-muted">-</span>
                <input type="date" name="end_date" value="{{ request('end_date') }}" class="form-control form-control-sm">
            </div>
        </div>
        <div class="col-md-1 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-ht-primary w-100" title="Terapkan Filter"><i class="bi bi-funnel"></i></button>
            @if(request()->query())
                <a href="{{ route('admin.activity-logs') }}" class="btn btn-sm btn-outline-secondary" title="Reset"><i class="bi bi-x-lg"></i></a>
            @endif
        </div>
    </form>
</div>

<div class="bg-white border table-responsive ht-card gs-admin-card ht-skeleton-wrap">
    <div class="ht-skeleton-overlay">
        <div class="ht-skeleton ht-skeleton-line"></div>
        <div class="ht-skeleton ht-skeleton-line medium"></div>
        <div class="ht-skeleton ht-skeleton-line"></div>
    </div>
    <table class="table align-middle mb-0">
        <thead class="table-light small">
            <tr>
                <th style="min-width: 130px;">WAKTU</th>
                <th style="min-width: 160px;">AKTOR</th>
                <th>MODUL</th>
                <th>AKSI</th>
                <th>TARGET</th>
                <th style="min-width: 260px;">DESKRIPSI</th>
                <th>IP</th>
            </tr>
        </thead>
        <tbody>
            @forelse($logs as $log)
            <tr class="gs-admin-row">
                <td class="small">
                    <strong>{{ $log->created_at?->format('d/m/Y') }}</strong><br>
                    <span class="text-muted">{{ $log->created_at?->format('H:i:s') }}</span>
                </td>
                <td>
                    <div class="fw-bold small">{{ $log->actor_name }}</div>
                    <span class="badge {{ $log->actor_role === 'owner' ? 'bg-danger' : 'bg-dark' }}">
                        {{ $log->actor_role === 'owner' ? 'Pemilik' : 'Staf' }}
                    </span>
                </td>
                <td><span class="badge bg-light text-dark border">{{ $modules[$log->module] ?? strtoupper($log->module) }}</span></td>
                <td class="small fw-semibold">{{ strtoupper(str_replace('_', ' ', $log->action)) }}</td>
                <td class="small">{{ $log->target_label ?? '-' }}</td>
                <td class="small">{{ $log->description }}</td>
                <td class="small text-muted">{{ $log->ip_address ?? '-' }}</td>
            </tr>
            @empty
            <tr><td colspan="7" class="text-center py-4 text-muted">Belum ada catatan aktivitas admin yang sesuai filter.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="d-flex justify-content-center mt-4">
    {{ $logs->links('pagination::bootstrap-5') }}
</div>
@endsection
