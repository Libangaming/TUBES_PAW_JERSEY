@extends('layouts.admin')
@section('title', 'Template Custom Jersey')
@section('page-title', 'Kelola Template Custom Jersey')
@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="bg-white border p-4 ht-card">
            <h5 class="font-display mb-3">TAMBAH TEMPLATE</h5>
            <form action="{{ route('admin.templates.store') }}" method="POST">
                @csrf
                <div class="mb-2">
                    <label class="small fw-bold">KODE</label>
                    <input type="text" name="code" value="{{ old('code') }}" class="form-control" maxlength="30" required>
                </div>
                <div class="mb-2">
                    <label class="small fw-bold">NAMA TEMPLATE</label>
                    <input type="text" name="name" value="{{ old('name') }}" class="form-control" maxlength="120" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="small fw-bold">LENGAN</label>
                        <select name="sleeve_type" class="form-select" required>
                            @foreach(['Short Sleeve', 'Long Sleeve', 'Sleeveless'] as $sleeve)
                                <option value="{{ $sleeve }}" @selected(old('sleeve_type') === $sleeve)>{{ $sleeve }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="small fw-bold">FIT</label>
                        <select name="fit_type" class="form-select" required>
                            @foreach(['Regular Fit', 'Loose Fit / Oversize'] as $fit)
                                <option value="{{ $fit }}" @selected(old('fit_type') === $fit)>{{ $fit }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="small fw-bold">WARNA UTAMA</label>
                        <input type="color" name="default_color" value="{{ old('default_color', '#800020') }}" class="form-control form-control-color w-100" required>
                    </div>
                    <div class="col-6">
                        <label class="small fw-bold">WARNA AKSEN</label>
                        <input type="color" name="accent_color" value="{{ old('accent_color', '#E45742') }}" class="form-control form-control-color w-100" required>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="small fw-bold">HARGA DASAR (RP)</label>
                    <input type="number" name="base_price" value="{{ old('base_price', 425000) }}" min="10000" step="1000" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="small fw-bold">DESKRIPSI</label>
                    <textarea name="description" rows="3" maxlength="500" class="form-control">{{ old('description') }}</textarea>
                </div>
                <button class="btn btn-ht-primary w-100">SIMPAN TEMPLATE</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="bg-white border p-3 ht-card">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h5 class="font-display mb-0">DAFTAR TEMPLATE</h5>
                <form method="GET" action="{{ route('admin.templates') }}" class="d-flex flex-wrap gap-1">
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Cari kode, nama, model...">
                    <select name="sort" class="form-select form-select-sm" aria-label="Urutkan template">
                        <option value="newest" @selected($sort === 'newest')>Terbaru</option>
                        <option value="name_asc" @selected($sort === 'name_asc')>Nama A-Z</option>
                        <option value="name_desc" @selected($sort === 'name_desc')>Nama Z-A</option>
                        <option value="price_asc" @selected($sort === 'price_asc')>Harga terendah</option>
                        <option value="price_desc" @selected($sort === 'price_desc')>Harga tertinggi</option>
                    </select>
                    <button class="btn btn-sm btn-dark">Terapkan</button>
                    @if(request('search') || (request('sort') && request('sort') !== 'newest'))
                        <a href="{{ route('admin.templates') }}" class="btn btn-sm btn-outline-secondary" title="Reset"><i class="bi bi-x-lg"></i></a>
                    @endif
                </form>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light small">
                        <tr><th>KODE / NAMA</th><th>MODEL</th><th>HARGA</th><th>WARNA</th><th>AKSI</th></tr>
                    </thead>
                    <tbody>
                        @forelse($templates as $template)
                            <tr>
                                <td><strong>{{ $template->code }}</strong><div>{{ $template->name }}</div></td>
                                <td>{{ $template->sleeve_type }}<br><small class="text-muted">{{ $template->fit_type }}</small></td>
                                <td>Rp {{ number_format($template->base_price, 0, ',', '.') }}</td>
                                <td>
                                    <span class="d-inline-block border" title="Warna utama" style="width: 18px; height: 18px; background: {{ $template->default_color }};"></span>
                                    <span class="d-inline-block border" title="Warna aksen" style="width: 18px; height: 18px; background: {{ $template->accent_color }};"></span>
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editTemplate{{ $template->id }}" aria-label="Edit {{ $template->name }}">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <form action="{{ route('admin.templates.destroy', $template->id) }}" method="POST" onsubmit="return confirm('Hapus template {{ $template->name }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" aria-label="Hapus {{ $template->name }}"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Template tidak ditemukan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-center mt-3">{{ $templates->links('pagination::bootstrap-5') }}</div>
        </div>
    </div>
</div>

@foreach($templates as $template)
    <div class="modal fade" id="editTemplate{{ $template->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <form action="{{ route('admin.templates.update', $template->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title font-display">EDIT TEMPLATE {{ $template->code }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-3"><label class="small fw-bold">KODE</label><input type="text" name="code" value="{{ $template->code }}" class="form-control" maxlength="30" required></div>
                            <div class="col-md-9"><label class="small fw-bold">NAMA TEMPLATE</label><input type="text" name="name" value="{{ $template->name }}" class="form-control" maxlength="120" required></div>
                            <div class="col-md-6">
                                <label class="small fw-bold">LENGAN</label>
                                <select name="sleeve_type" class="form-select" required>
                                    @foreach(['Short Sleeve', 'Long Sleeve', 'Sleeveless'] as $sleeve)
                                        <option value="{{ $sleeve }}" @selected($template->sleeve_type === $sleeve)>{{ $sleeve }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="small fw-bold">FIT</label>
                                <select name="fit_type" class="form-select" required>
                                    @foreach(['Regular Fit', 'Loose Fit / Oversize'] as $fit)
                                        <option value="{{ $fit }}" @selected($template->fit_type === $fit)>{{ $fit }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4"><label class="small fw-bold">WARNA UTAMA</label><input type="color" name="default_color" value="{{ $template->default_color }}" class="form-control form-control-color w-100" required></div>
                            <div class="col-md-4"><label class="small fw-bold">WARNA AKSEN</label><input type="color" name="accent_color" value="{{ $template->accent_color }}" class="form-control form-control-color w-100" required></div>
                            <div class="col-md-4"><label class="small fw-bold">HARGA DASAR (RP)</label><input type="number" name="base_price" value="{{ (int) $template->base_price }}" min="10000" step="1000" class="form-control" required></div>
                            <div class="col-12"><label class="small fw-bold">DESKRIPSI</label><textarea name="description" rows="3" maxlength="500" class="form-control">{{ $template->description }}</textarea></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">BATAL</button>
                        <button class="btn btn-ht-primary">SIMPAN PERUBAHAN</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach
@endsection
