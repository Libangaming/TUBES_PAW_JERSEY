@extends('layouts.admin')
@section('title', 'Profil Admin')
@section('page-title', 'Profil Admin')
@section('content')
<div class="row justify-content-center">
    <div class="col-xl-8">
        <div class="bg-white border p-4 p-md-5 ht-card">
            <h4 class="font-display mb-1">PROFIL ADMIN</h4>
            <p class="text-muted mb-4">Kelola informasi akun admin secara terpisah dari profil customer.</p>

            <form action="{{ route('admin.profile.update') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="d-flex align-items-center gap-3 mb-4">
                    @if($admin->profile_photo_path)
                        <img id="adminPhotoPreview" src="{{ asset('storage/' . $admin->profile_photo_path) }}" alt="Foto profil admin" class="rounded-circle border" style="width: 88px; height: 88px; object-fit: cover;">
                    @else
                        <div id="adminPhotoPlaceholder" class="rounded-circle border d-flex align-items-center justify-content-center" style="width: 88px; height: 88px; background: var(--dark);">
                            <i class="bi bi-person-circle fs-1"></i>
                        </div>
                        <img id="adminPhotoPreview" src="#" alt="Preview foto profil admin" class="rounded-circle border d-none" style="width: 88px; height: 88px; object-fit: cover;">
                    @endif
                    <div class="flex-grow-1">
                        <label for="adminPhotoInput" class="form-label small fw-bold">FOTO PROFIL (JPG/PNG/WEBP, MAKS. 2MB)</label>
                        <input type="file" id="adminPhotoInput" name="profile_photo" class="form-control rounded-0" accept=".jpg,.jpeg,.png,.webp">
                        @error('profile_photo')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="adminName" class="form-label small fw-bold">NAMA</label>
                        <input type="text" id="adminName" name="name" value="{{ old('name', $admin->name) }}" class="form-control rounded-0" maxlength="100" required>
                        @error('name')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="adminEmail" class="form-label small fw-bold">EMAIL</label>
                        <input type="email" id="adminEmail" name="email" value="{{ old('email', $admin->email) }}" class="form-control rounded-0" maxlength="150" required>
                        @error('email')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="adminWhatsapp" class="form-label small fw-bold">NOMOR WHATSAPP</label>
                        <input type="text" id="adminWhatsapp" name="whatsapp_number" value="{{ old('whatsapp_number', $admin->whatsapp_number) }}" class="form-control rounded-0" maxlength="20">
                        @error('whatsapp_number')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label for="adminAddress" class="form-label small fw-bold">ALAMAT</label>
                        <textarea id="adminAddress" name="address" rows="3" class="form-control rounded-0" maxlength="255">{{ old('address', $admin->address) }}</textarea>
                        @error('address')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12"><hr><h6 class="font-display">GANTI PASSWORD (OPSIONAL)</h6></div>
                    <div class="col-md-6">
                        <label for="adminPassword" class="form-label small fw-bold">PASSWORD BARU</label>
                        <input type="password" id="adminPassword" name="password" class="form-control rounded-0" minlength="8" autocomplete="new-password">
                        @error('password')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="adminPasswordConfirmation" class="form-label small fw-bold">KONFIRMASI PASSWORD BARU</label>
                        <input type="password" id="adminPasswordConfirmation" name="password_confirmation" class="form-control rounded-0" minlength="8" autocomplete="new-password">
                    </div>
                </div>

                <div class="d-flex justify-content-end mt-4">
                    <button type="submit" class="btn btn-ht-primary rounded-0">SIMPAN PROFIL ADMIN</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('adminPhotoInput')?.addEventListener('change', function () {
        const file = this.files && this.files[0];
        if (!file) return;

        const preview = document.getElementById('adminPhotoPreview');
        const placeholder = document.getElementById('adminPhotoPlaceholder');
        const reader = new FileReader();
        reader.onload = (event) => {
            preview.src = event.target.result;
            preview.classList.remove('d-none');
            placeholder?.classList.add('d-none');
        };
        reader.readAsDataURL(file);
    });
</script>
@endpush
