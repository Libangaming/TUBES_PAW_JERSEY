@extends('layouts.app')
@section('title', 'Profil Saya | Hoops & Threads')
@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="bg-white border p-4 p-md-5 ht-card">
                <h1 class="display-6 fw-bold mb-1">PROFIL SAYA</h1>
                <p class="text-muted-ht mb-4">Perbarui informasi akun dan foto profilmu.</p>

                <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="d-flex align-items-center gap-3 mb-4">
                        @if($user->profile_photo_path)
                            <img id="profilePhotoPreview" src="{{ asset('storage/' . $user->profile_photo_path) }}" alt="Foto profil {{ $user->name }}" class="rounded-circle border" style="width: 88px; height: 88px; object-fit: cover;">
                        @else
                            <div id="profilePhotoPlaceholder" class="rounded-circle border d-flex align-items-center justify-content-center" style="width: 88px; height: 88px; background: var(--dark);">
                                <i class="bi bi-person-circle fs-1"></i>
                            </div>
                            <img id="profilePhotoPreview" src="#" alt="Preview foto profil" class="rounded-circle border d-none" style="width: 88px; height: 88px; object-fit: cover;">
                        @endif
                        <div class="flex-grow-1">
                            <label for="profilePhotoInput" class="form-label small fw-bold">FOTO PROFIL (JPG/PNG/WEBP, MAKS. 2MB)</label>
                            <input type="file" id="profilePhotoInput" name="profile_photo" class="form-control form-control-ht" accept=".jpg,.jpeg,.png,.webp">
                            @error('profile_photo')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="profileName" class="form-label small fw-bold">NAMA</label>
                            <input type="text" id="profileName" name="name" value="{{ old('name', $user->name) }}" class="form-control form-control-ht" maxlength="100" required>
                            @error('name')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="profileEmail" class="form-label small fw-bold">EMAIL</label>
                            @if($user->isAdmin())
                                <input type="email" id="profileEmail" name="email" value="{{ old('email', $user->email) }}" class="form-control form-control-ht" maxlength="150" required>
                                @error('email')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                            @else
                                <input type="email" id="profileEmail" value="{{ $user->email }}" class="form-control form-control-ht" disabled>
                                <div class="form-text">Email customer tidak dapat diubah.</div>
                            @endif
                        </div>
                        <div class="col-md-6">
                            <label for="profileWhatsapp" class="form-label small fw-bold">NOMOR WHATSAPP</label>
                            <input type="text" id="profileWhatsapp" name="whatsapp_number" value="{{ old('whatsapp_number', $user->whatsapp_number) }}" class="form-control form-control-ht" maxlength="20">
                            @error('whatsapp_number')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label for="profileAddress" class="form-label small fw-bold">ALAMAT</label>
                            <textarea id="profileAddress" name="address" rows="3" maxlength="255" class="form-control form-control-ht">{{ old('address', $user->address) }}</textarea>
                            @error('address')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="border-top mt-4 pt-4">
                        <h2 class="h5 fw-bold mb-1">GANTI PASSWORD</h2>
                        <p class="small text-muted-ht mb-3">Kosongkan jika tidak ingin mengganti password.</p>
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="currentPassword" class="form-label small fw-bold">PASSWORD SAAT INI</label>
                                <input type="password" id="currentPassword" name="current_password" class="form-control form-control-ht" autocomplete="current-password">
                                @error('current_password')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="newPassword" class="form-label small fw-bold">PASSWORD BARU</label>
                                <input type="password" id="newPassword" name="password" class="form-control form-control-ht" minlength="8" autocomplete="new-password">
                                @error('password')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="newPasswordConfirmation" class="form-label small fw-bold">KONFIRMASI PASSWORD BARU</label>
                                <input type="password" id="newPasswordConfirmation" name="password_confirmation" class="form-control form-control-ht" minlength="8" autocomplete="new-password">
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <button type="submit" class="btn btn-ht-primary">SIMPAN PROFIL</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('profilePhotoInput')?.addEventListener('change', function () {
        const file = this.files && this.files[0];
        if (!file) return;

        const preview = document.getElementById('profilePhotoPreview');
        const placeholder = document.getElementById('profilePhotoPlaceholder');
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
