@extends('layouts.app')
@section('title', 'Daftar Akun | Hoops & Threads')
@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5 bg-white border p-4 p-md-5 ht-card gs-hero-stagger">
            <h2 class="font-display mb-1">CREATE ACCOUNT</h2>
            <p class="small text-muted-ht mb-4">Buat akun baru untuk belanja atau custom jersey timmu.</p>
            <form action="{{ route('register.post') }}" method="POST">
                @csrf
                <div class="mb-2">
                    <label for="registerName" class="small fw-bold">NAMA LENGKAP</label>
                    <input type="text" id="registerName" name="name" value="{{ old('name') }}" class="form-control form-control-ht @error('name') is-invalid @enderror" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-2">
                    <label for="registerEmail" class="small fw-bold">EMAIL</label>
                    <input type="email" id="registerEmail" name="email" value="{{ old('email') }}" class="form-control form-control-ht @error('email') is-invalid @enderror" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-2">
                    <label for="registerWhatsapp" class="small fw-bold">NO. WHATSAPP (ANGKA SAJA)</label>
                    <input type="text" id="registerWhatsapp" name="whatsapp_number" value="{{ old('whatsapp_number') }}" inputmode="numeric" class="form-control form-control-ht @error('whatsapp_number') is-invalid @enderror" placeholder="081234567890" required>
                    @error('whatsapp_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-2">
                    <label for="registerAddress" class="small fw-bold">ALAMAT LENGKAP</label>
                    <textarea id="registerAddress" name="address" rows="2" class="form-control form-control-ht @error('address') is-invalid @enderror" required>{{ old('address') }}</textarea>
                    @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-2">
                    <label for="registerPassword" class="small fw-bold">PASSWORD</label>
                    <div class="input-group has-validation">
                        <input type="password" id="registerPassword" name="password" class="form-control form-control-ht @error('password') is-invalid @enderror" autocomplete="new-password" required>
                        <button type="button" class="btn btn-ht-outline" data-password-toggle="registerPassword" aria-label="Tampilkan password" aria-pressed="false"><i class="bi bi-eye"></i></button>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="mb-4">
                    <label for="registerPasswordConfirmation" class="small fw-bold">KONFIRMASI PASSWORD</label>
                    <div class="input-group">
                        <input type="password" id="registerPasswordConfirmation" name="password_confirmation" class="form-control form-control-ht" autocomplete="new-password" required>
                        <button type="button" class="btn btn-ht-outline" data-password-toggle="registerPasswordConfirmation" aria-label="Tampilkan konfirmasi password" aria-pressed="false"><i class="bi bi-eye"></i></button>
                    </div>
                </div>
                <button type="submit" class="btn btn-ht-primary w-100 py-3">DAFTAR SEKARANG</button>
            </form>
            <div class="border-top mt-4 pt-3 text-center small">
                <span class="text-muted-ht">Sudah punya akun?</span>
                <a href="{{ route('login') }}" class="fw-bold text-decoration-none ms-1" style="color: var(--maroon);">Login di sini</a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.passwordToggle);
            const visible = input.type === 'password';

            input.type = visible ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(visible));
            button.setAttribute('aria-label', visible ? 'Sembunyikan password' : 'Tampilkan password');
            button.innerHTML = `<i class="bi ${visible ? 'bi-eye-slash' : 'bi-eye'}"></i>`;
        });
    });
</script>
@endpush
