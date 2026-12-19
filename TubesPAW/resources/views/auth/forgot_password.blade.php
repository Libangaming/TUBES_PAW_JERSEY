@extends('layouts.app')
@section('title', 'Lupa Password | Hoops & Threads')
@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5 bg-white border p-4 p-md-5 ht-card gs-hero-stagger">
            <h2 class="font-display mb-1">FORGOT PASSWORD</h2>
            <p class="small text-muted-ht mb-4">Masukkan email akun <strong>pelanggan</strong> yang terdaftar untuk menerima tautan reset password. Untuk akun Pemilik/Staf, reset password hanya dapat dilakukan oleh Pemilik melalui menu Kelola Pengguna.</p>
            <form action="{{ route('password.email') }}" method="POST">
                @csrf
                <div class="mb-4">
                    <label for="forgotEmail" class="small fw-bold">EMAIL TERDAFTAR</label>
                    <input type="email" id="forgotEmail" name="email" value="{{ old('email') }}" class="form-control form-control-ht @error('email') is-invalid @enderror" placeholder="nama@email.com" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <button type="submit" class="btn btn-ht-primary w-100 py-3">LANJUT RESET PASSWORD</button>
            </form>
            <div class="border-top mt-4 pt-3 text-center small">
                <a href="{{ route('login') }}" class="fw-bold text-decoration-none" style="color: var(--maroon);">← Kembali ke Login</a>
            </div>
        </div>
    </div>
</div>
@endsection
