@extends('layouts.admin')
@section('title', 'Kelola Pengguna')
@section('page-title', 'Kelola Pengguna')
@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="bg-white border p-4 ht-card">
            <h5 class="font-display mb-3">TAMBAH PENGGUNA</h5>
            <form action="{{ route('admin.users.store') }}" method="POST">
                @csrf
                <div class="mb-2"><label class="small fw-bold">NAMA</label><input type="text" name="name" value="{{ old('name') }}" maxlength="100" class="form-control" required></div>
                <div class="mb-2"><label class="small fw-bold">EMAIL</label><input type="email" name="email" value="{{ old('email') }}" maxlength="150" class="form-control" required></div>
                <div class="mb-2">
                    <label class="small fw-bold">ROLE</label>
                    <select name="role" class="form-select" required>
                        <option value="admin" @selected(old('role') === 'admin')>Staf (Admin)</option>
                        <option value="customer" @selected(old('role') === 'customer')>Customer</option>
                    </select>
                </div>
                <div class="mb-2"><label class="small fw-bold">NO. WHATSAPP</label><input type="text" name="whatsapp_number" value="{{ old('whatsapp_number') }}" inputmode="numeric" class="form-control"></div>
                <div class="mb-2"><label class="small fw-bold">ALAMAT</label><textarea name="address" rows="2" maxlength="255" class="form-control">{{ old('address') }}</textarea></div>
                <div class="mb-2"><label class="small fw-bold">PASSWORD (MIN. 8 KARAKTER)</label><input type="password" name="password" class="form-control" required></div>
                <div class="mb-3"><label class="small fw-bold">KONFIRMASI PASSWORD</label><input type="password" name="password_confirmation" class="form-control" required></div>
                <button class="btn btn-ht-primary w-100">BUAT PENGGUNA</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="bg-white border p-3 ht-card">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h5 class="font-display mb-0">DAFTAR PENGGUNA</h5>
                <form method="GET" action="{{ route('admin.users') }}" class="d-flex flex-wrap gap-1">
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Cari nama, email, WhatsApp...">
                    <select name="role" class="form-select form-select-sm" aria-label="Filter role">
                        <option value="">Semua role</option>
                        <option value="owner" @selected(request('role') === 'owner')>Pemilik</option>
                        <option value="admin" @selected(request('role') === 'admin')>Staf</option>
                        <option value="customer" @selected(request('role') === 'customer')>Customer</option>
                    </select>
                    <select name="sort" class="form-select form-select-sm" aria-label="Urutkan pengguna">
                        <option value="newest" @selected($sort === 'newest')>Terbaru</option>
                        <option value="oldest" @selected($sort === 'oldest')>Terlama</option>
                        <option value="name_asc" @selected($sort === 'name_asc')>Nama A-Z</option>
                        <option value="name_desc" @selected($sort === 'name_desc')>Nama Z-A</option>
                    </select>
                    <button class="btn btn-sm btn-dark">Terapkan</button>
                    @if(request('search') || request('role') || (request('sort') && request('sort') !== 'newest'))
                        <a href="{{ route('admin.users') }}" class="btn btn-sm btn-outline-secondary" title="Reset"><i class="bi bi-x-lg"></i></a>
                    @endif
                </form>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light small"><tr><th>PENGGUNA</th><th>ROLE</th><th>WHATSAPP</th><th>AKSI</th></tr></thead>
                    <tbody>
                        @forelse($users as $user)
                            <tr>
                                <td><strong>{{ $user->name }}</strong><div class="small text-muted">{{ $user->email }}</div></td>
                                <td>{{ $user->roleLabel() }}</td>
                                <td>{{ $user->whatsapp_number ?: '-' }}</td>
                                <td>
                                    @if(!$user->isOwner())
                                        <div class="d-flex gap-1">
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editUser{{ $user->id }}" aria-label="Edit {{ $user->name }}"><i class="bi bi-pencil"></i></button>
                                            <form action="{{ route('admin.users.destroy', $user->id) }}" method="POST" onsubmit="return confirm('Hapus pengguna {{ $user->name }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" aria-label="Hapus {{ $user->name }}"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="small text-muted">Akun pemilik dilindungi</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">Pengguna tidak ditemukan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-center mt-3">{{ $users->links('pagination::bootstrap-5') }}</div>
        </div>
    </div>
</div>

@foreach($users->getCollection()->where('role', '!=', 'owner') as $user)
    <div class="modal fade" id="editUser{{ $user->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <form action="{{ route('admin.users.update', $user->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title font-display">EDIT PENGGUNA</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6"><label class="small fw-bold">NAMA</label><input type="text" name="name" value="{{ $user->name }}" maxlength="100" class="form-control" required></div>
                            <div class="col-md-6"><label class="small fw-bold">EMAIL</label><input type="email" name="email" value="{{ $user->email }}" maxlength="150" class="form-control" required></div>
                            <div class="col-md-6">
                                <label class="small fw-bold">ROLE</label>
                                <select name="role" class="form-select" required>
                                    <option value="admin" @selected($user->role === 'admin')>Staf (Admin)</option>
                                    <option value="customer" @selected($user->role === 'customer')>Customer</option>
                                </select>
                            </div>
                            <div class="col-md-6"><label class="small fw-bold">NO. WHATSAPP</label><input type="text" name="whatsapp_number" value="{{ $user->whatsapp_number }}" inputmode="numeric" class="form-control"></div>
                            <div class="col-12"><label class="small fw-bold">ALAMAT</label><textarea name="address" rows="2" maxlength="255" class="form-control">{{ $user->address }}</textarea></div>
                            <div class="col-md-6"><label class="small fw-bold">PASSWORD BARU (KOSONGKAN JIKA TIDAK DIUBAH)</label><input type="password" name="password" class="form-control" autocomplete="new-password"></div>
                            <div class="col-md-6"><label class="small fw-bold">KONFIRMASI PASSWORD</label><input type="password" name="password_confirmation" class="form-control" autocomplete="new-password"></div>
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
