@extends('admin.CustomDesignAdminLayout')
@section('title', 'Data Customer | Hoops & Threads')
@section('page-title', 'Master Data — Customer Terdaftar')

@section('content')
<div class="bg-white border table-responsive ht-card gs-admin-card ht-skeleton-wrap">
    <div class="ht-skeleton-overlay">
        <div class="ht-skeleton ht-skeleton-line"></div>
        <div class="ht-skeleton ht-skeleton-line medium"></div>
        <div class="ht-skeleton ht-skeleton-line"></div>
    </div>
    <table class="table align-middle mb-0">
        <thead class="table-light small text-uppercase">
            <tr>
                <th>#</th>
                <th>Nama Customer</th>
                <th>Email</th>
                <th>No. WhatsApp</th>
                <th>Tanggal Daftar</th>
            </tr>
        </thead>
        <tbody>
            @forelse($customers as $index => $cust)
            <tr class="gs-admin-row">
                <td>{{ $index + 1 }}</td>
                <td class="fw-bold">{{ $cust->name }}</td>
                <td>{{ $cust->email }}</td>
                <td>
                    <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $cust->whatsapp_number)) }}"
                       target="_blank" class="text-success text-decoration-none fw-semibold">
                        <i class="bi bi-whatsapp"></i> {{ $cust->whatsapp_number ?? '-' }}
                    </a>
                </td>
                <td class="small text-muted">{{ $cust->created_at->format('d M Y') }}</td>
            </tr>
            @empty
            <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada customer terdaftar.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection