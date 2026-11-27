@extends('admin.CustomDesignAdminLayout')
@section('title', 'Master Template Jersey | Hoops & Threads')
@section('page-title', 'Master Data — Template Jersey Toko')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="bg-white border p-4 ht-card gs-admin-card">
            <h5 class="font-display mb-3">TAMBAH TEMPLATE BARU</h5>
            <form action="{{ route('custom-design.admin.templates.store') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label small fw-bold">Kode Template</label>
                    <input type="text" name="code" class="form-control rounded-0" placeholder="Contoh: TPL-D" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Nama Template</label>
                    <input type="text" name="name" class="form-control rounded-0" placeholder="Contoh: Template D" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-bold">Warna Utama</label>
                        <input type="color" name="default_color" class="form-control form-control-color w-100 rounded-0" value="#800020">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold">Warna Aksen</label>
                        <input type="color" name="accent_color" class="form-control form-control-color w-100 rounded-0" value="#E45742">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Harga Dasar (Rp)</label>
                    <input type="number" name="base_price" class="form-control rounded-0" value="425000" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Deskripsi Singkat</label>
                    <textarea name="description" rows="2" class="form-control rounded-0"></textarea>
                </div>
                <button type="submit" class="btn btn-ht-primary w-100 py-2">SIMPAN TEMPLATE</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="bg-white border table-responsive ht-card gs-admin-card ht-skeleton-wrap">
            <div class="ht-skeleton-overlay">
                <div class="ht-skeleton ht-skeleton-line"></div>
                <div class="ht-skeleton ht-skeleton-line medium"></div>
                <div class="ht-skeleton ht-skeleton-line"></div>
            </div>
            <table class="table align-middle mb-0">
                <thead class="table-light small text-uppercase">
                    <tr>
                        <th>Kode</th>
                        <th>Preview Warna</th>
                        <th>Nama & Deskripsi</th>
                        <th>Harga Satuan</th>
                        <th>Dipakai</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($templates as $tpl)
                    <tr class="gs-admin-row">
                        <td class="fw-bold">{{ $tpl->code }}</td>
                        <td>
                            <span class="d-inline-block border" style="width:24px; height:24px; background:{{ $tpl->default_color }};"></span>
                            <span class="d-inline-block border" style="width:24px; height:24px; background:{{ $tpl->accent_color }};"></span>
                        </td>
                        <td>
                            <strong>{{ $tpl->name }}</strong><br>
                            <small class="text-muted">{{ $tpl->description }}</small>
                        </td>
                        <td>Rp {{ number_format($tpl->base_price, 0, ',', '.') }}</td>
                        <td>{{ $tpl->custom_designs_count }} order</td>
                        <td>
                            <form action="{{ route('custom-design.admin.templates.destroy', $tpl->id) }}" method="POST"
                                  onsubmit="return confirm('Hapus template ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-0"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection