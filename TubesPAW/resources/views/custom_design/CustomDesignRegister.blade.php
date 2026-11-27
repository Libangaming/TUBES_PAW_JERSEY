@extends('custom_design.CustomDesignLayout')
@section('title', 'Register | Hoops & Threads')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="p-4 p-md-5 bg-white border ht-card gs-hero-stagger" style="border-color: rgba(128,0,32,0.2) !important;">
                <div class="small fw-bold text-uppercase" style="color: var(--primary);">JOIN THE CULTURE</div>
                <h2 class="font-display mb-4">CREATE CUSTOMER ACCOUNT</h2>

                <form action="{{ route('custom-design.register.post') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-uppercase text-muted-ht">Nama Lengkap</label>
                        <input type="text" name="name" class="form-control form-control-ht" value="{{ old('name') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-uppercase text-muted-ht">Email</label>
                        <input type="email" name="email" class="form-control form-control-ht" value="{{ old('email') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-uppercase text-muted-ht">Nomor WhatsApp Aktif</label>
                        <input type="text" name="whatsapp_number" class="form-control form-control-ht" placeholder="0812xxxxxxxx" value="{{ old('whatsapp_number') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-uppercase text-muted-ht">Password</label>
                        <input type="password" name="password" class="form-control form-control-ht" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-bold text-uppercase text-muted-ht">Konfirmasi Password</label>
                        <input type="password" name="password_confirmation" class="form-control form-control-ht" required>
                    </div>
                    <button type="submit" class="btn btn-ht-primary w-100 py-3">DAFTAR SEKARANG</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection