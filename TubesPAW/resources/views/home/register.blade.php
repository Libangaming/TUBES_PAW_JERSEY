@extends('layouts.app')
@section('title', 'Daftar Akun | Hoops & Threads')
@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5 bg-white border p-4 p-md-5 ht-card gs-hero-stagger">
            <h2 class="font-display mb-4">CREATE ACCOUNT</h2>
            <form action="{{ route('register.post') }}" method="POST">
                @csrf
                <div class="mb-2"><label class="small fw-bold">NAMA LENGKAP</label><input type="text" name="name" class="form-control form-control-ht" required></div>
                <div class="mb-2"><label class="small fw-bold">EMAIL</label><input type="email" name="email" class="form-control form-control-ht" required></div>
                <div class="mb-2"><label class="small fw-bold">NO. WHATSAPP</label><input type="text" name="whatsapp_number" class="form-control form-control-ht" placeholder="0812xxxx" required></div>
                <div class="mb-2"><label class="small fw-bold">ALAMAT LENGKAP</label><textarea name="address" rows="2" class="form-control form-control-ht" required></textarea></div>
                <div class="mb-2">
                    <label for="registerPassword" class="small fw-bold">PASSWORD</label>
                    <div class="input-group">
                        <input type="password" id="registerPassword" name="password" class="form-control form-control-ht" autocomplete="new-password" required>
                        <button type="button" class="btn btn-ht-outline" data-password-toggle="registerPassword" aria-label="Tampilkan password" aria-pressed="false"><i class="bi bi-eye"></i></button>
                    </div>
                </div>
                <div class="mb-4">
                    <label for="registerPasswordConfirmation" class="small fw-bold">KONFIRMASI PASSWORD</label>
                    <div class="input-group">
                        <input type="password" id="registerPasswordConfirmation" name="password_confirmation" class="form-control form-control-ht" autocomplete="new-password" required>
                        <button type="button" class="btn btn-ht-outline" data-password-toggle="registerPasswordConfirmation" aria-label="Tampilkan konfirmasi password" aria-pressed="false"><i class="bi bi-eye"></i></button>
                    </div>
                </div>
                <button class="btn btn-ht-primary w-100 py-3">DAFTAR SEKARANG</button>
            </form>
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