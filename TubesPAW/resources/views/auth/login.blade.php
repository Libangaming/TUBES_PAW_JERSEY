@extends('layouts.app')
@section('title', 'Login | Hoops & Threads')
@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5 bg-white border p-4 p-md-5 ht-card gs-hero-stagger">
            <h2 class="font-display mb-1">LOGIN TO ACCOUNT</h2>
            <p class="small text-muted-ht mb-4">Masuk untuk memesan jersey custom & melacak pesananmu.</p>
            <form action="{{ route('login.post') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label for="loginEmail" class="small fw-bold">EMAIL</label>
                    <input type="email" id="loginEmail" name="email" value="{{ old('email') }}" class="form-control form-control-ht @error('email') is-invalid @enderror" autocomplete="email" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-2">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="loginPassword" class="small fw-bold mb-0">PASSWORD</label>
                        <a href="{{ route('password.request') }}" class="small fw-semibold text-decoration-none" style="color: var(--primary);">Lupa Password?</a>
                    </div>
                    <div class="input-group has-validation">
                        <input type="password" id="loginPassword" name="password" class="form-control form-control-ht @error('password') is-invalid @enderror" autocomplete="current-password" required>
                        <button type="button" class="btn btn-ht-outline" id="toggleLoginPassword" aria-label="Tampilkan password" aria-pressed="false"><i class="bi bi-eye"></i></button>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <button type="submit" class="btn btn-ht-primary w-100 py-3 mt-3">MASUK</button>
            </form>
            <div class="border-top mt-4 pt-3 text-center small">
                <span class="text-muted-ht">Belum punya akun?</span>
                <a href="{{ route('register') }}" class="fw-bold text-decoration-none ms-1" style="color: var(--maroon);">Daftar Akun Baru</a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('toggleLoginPassword')?.addEventListener('click', function () {
        const input = document.getElementById('loginPassword');
        if (!input) return;
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        this.setAttribute('aria-pressed', String(visible));
        this.setAttribute('aria-label', visible ? 'Sembunyikan password' : 'Tampilkan password');
        this.innerHTML = `<i class="bi ${visible ? 'bi-eye-slash' : 'bi-eye'}"></i>`;
    });
</script>
@endpush
