@extends('layouts.app')
@section('title', 'Reset Password | Hoops & Threads')
@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5 bg-white border p-4 p-md-5 ht-card gs-hero-stagger">
            <h2 class="font-display mb-1">RESET PASSWORD</h2>
            <p class="small text-muted-ht mb-4">Masukkan password baru untuk akun kamu.</p>
            <form action="{{ route('password.update') }}" method="POST">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div class="mb-3">
                    <label for="resetEmail" class="small fw-bold">EMAIL</label>
                    <input type="email" id="resetEmail" name="email" value="{{ old('email', $email) }}" class="form-control form-control-ht @error('email') is-invalid @enderror" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label for="resetPassword" class="small fw-bold">PASSWORD BARU</label>
                    <input type="password" id="resetPassword" name="password" class="form-control form-control-ht @error('password') is-invalid @enderror" minlength="6" autocomplete="new-password" required>
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-4">
                    <label for="resetPasswordConfirm" class="small fw-bold">KONFIRMASI PASSWORD BARU</label>
                    <input type="password" id="resetPasswordConfirm" name="password_confirmation" class="form-control form-control-ht" minlength="6" autocomplete="new-password" required>
                </div>
                <button type="submit" class="btn btn-ht-primary w-100 py-3">SIMPAN PASSWORD BARU</button>
            </form>
        </div>
    </div>
</div>
@endsection
