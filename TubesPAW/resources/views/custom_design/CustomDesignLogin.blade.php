@extends('custom_design.CustomDesignLayout')
@section('title', 'Login | Hoops & Threads')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="p-4 p-md-5 bg-white border ht-card gs-hero-stagger" style="border-color: rgba(128,0,32,0.2) !important;">
                <div class="small fw-bold text-uppercase" style="color: var(--primary);">MEMBER ACCESS</div>
                <h2 class="font-display mb-4">LOGIN TO YOUR ACCOUNT</h2>

                <form action="{{ route('custom-design.login.post') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-uppercase text-muted-ht">Email</label>
                        <input type="email" name="email" class="form-control form-control-ht" value="{{ old('email') }}" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-bold text-uppercase text-muted-ht">Password</label>
                        <input type="password" name="password" class="form-control form-control-ht" required>
                    </div>
                    <button type="submit" class="btn btn-ht-primary w-100 py-3 mb-3">MASUK</button>
                </form>

                <div class="text-center small text-muted-ht">
                    Belum punya akun? <a href="{{ route('custom-design.register') }}" class="fw-bold" style="color: var(--primary);">Daftar di sini</a>
                </div>

                <div class="mt-4 p-3 small" style="background-color: var(--dark);">
                    <strong>Akun Demo:</strong><br>
                    Admin: <code>admin@hoopsthreads.com</code> | <code>password123</code><br>
                    Customer: <code>customer@hoopsthreads.com</code> | <code>password123</code>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection