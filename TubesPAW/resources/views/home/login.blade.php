@extends('layouts.app')
@section('title', 'Login | Hoops & Threads')
@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5 bg-white border p-4 p-md-5 ht-card gs-hero-stagger">
            <h2 class="font-display mb-4">LOGIN TO ACCOUNT</h2>
            <form action="{{ route('login.post') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label for="loginEmail" class="small fw-bold">EMAIL</label>
                    <input type="email" id="loginEmail" name="email" value="{{ old('email') }}" class="form-control form-control-ht @error('email') is-invalid @enderror" autocomplete="email" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-4">
                    <label for="loginPassword" class="small fw-bold">PASSWORD</label>
                    <input type="password" id="loginPassword" name="password" class="form-control form-control-ht @error('password') is-invalid @enderror" autocomplete="current-password" required>
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <button class="btn btn-ht-primary w-100 py-3">MASUK</button>
            </form>
        </div>
    </div>
</div>
@endsection