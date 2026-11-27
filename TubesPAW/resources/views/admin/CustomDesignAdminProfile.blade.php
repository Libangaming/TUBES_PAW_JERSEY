@extends('admin.CustomDesignAdminLayout')
@section('title', 'Profil Admin | Hoops & Threads')
@section('page-title', 'Pengaturan Profil Admin')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="bg-white border p-4 text-center ht-card gs-admin-card">
            <div class="mb-3">
                @if($admin->profile_photo_path)
                    <img id="avatarPreview" src="{{ asset('storage/' . $admin->profile_photo_path) }}" alt="Foto Profil"
                         class="rounded-circle border" style="width: 120px; height: 120px; object-fit: cover;">
                @else
                    <div id="avatarFallback" class="rounded-circle border d-inline-flex align-items-center justify-content-center mx-auto"
                         style="width: 120px; height: 120px; background-color: var(--dark); color: var(--text-maroon); font-size: 2.5rem; font-family: 'Oswald', sans-serif;">
                        {{ strtoupper(substr($admin->name, 0, 2)) }}
                    </div>
                    <img id="avatarPreview" src="#" alt="Foto Profil" class="rounded-circle border d-none mx-auto"
                         style="width: 120px; height: 120px; object-fit: cover;">
                @endif
            </div>
            <h5 class="font-display mb-1">{{ $admin->name }}</h5>
            <div class="small text-muted mb-2">{{ $admin->email }}</div>
            <span class="badge bg-warning text-dark rounded-0">ADMIN</span>
            @if($admin->whatsapp_number)
                <div class="small text-muted mt-3">
                    <i class="bi bi-whatsapp text-success me-1"></i> {{ $admin->whatsapp_number }}
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-8">
        <div class="bg-white border p-4 ht-card gs-admin-card">
            <h5 class="font-display mb-3">EDIT DATA PROFIL</h5>
            <form action="{{ route('custom-design.admin.profile.update') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold text-uppercase">Nama Lengkap</label>
                        <input type="text" name="name" class="form-control rounded-0" value="{{ old('name', $admin->name) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold text-uppercase">Email</label>
                        <input type="email" name="email" class="form-control rounded-0" value="{{ old('email', $admin->email) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold text-uppercase">Nomor WhatsApp</label>
                        <input type="text" name="whatsapp_number" class="form-control rounded-0"
                               value="{{ old('whatsapp_number', $admin->whatsapp_number) }}" placeholder="0812xxxxxxxx">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold text-uppercase">Foto Profil (JPG/PNG/WEBP, Max 2MB)</label>
                        <input type="file" name="profile_photo" id="profilePhotoInput" class="form-control rounded-0" accept="image/*">
                    </div>

                    <div class="col-12 mt-4 pt-3 border-top">
                        <h6 class="font-display mb-2">GANTI PASSWORD (OPSIONAL)</h6>
                        <p class="small text-muted mb-3">Kosongkan jika tidak ingin mengganti password.</p>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-uppercase">Password Baru</label>
                                <input type="password" name="password" class="form-control rounded-0" placeholder="Minimal 6 karakter">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-uppercase">Konfirmasi Password Baru</label>
                                <input type="password" name="password_confirmation" class="form-control rounded-0" placeholder="Ulangi password baru">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-ht-primary px-4 py-2">
                        <i class="bi bi-save me-1"></i> SIMPAN PERUBAHAN
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('profilePhotoInput')?.addEventListener('change', function () {
        const file = this.files && this.files[0];
        if (!file) return;
        const preview = document.getElementById('avatarPreview');
        const fallback = document.getElementById('avatarFallback');
        const reader = new FileReader();
        reader.onload = (e) => {
            preview.src = e.target.result;
            preview.classList.remove('d-none');
            fallback?.classList.add('d-none');
        };
        reader.readAsDataURL(file);
    });
</script>
@endpush
