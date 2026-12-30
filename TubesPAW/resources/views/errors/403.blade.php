@extends('layouts.app')
@section('title', '403 - Akses Ditolak | Hoops & Threads')
@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 text-center bg-white border p-5 ht-card">
            <div class="display-1 font-display fw-bold text-danger">403</div>
            <h1 class="h3 font-display mb-2">AKSES DITOLAK</h1>
            <p class="text-muted-ht mb-4">Kamu tidak memiliki izin untuk membuka halaman ini.</p>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                <a href="{{ route('home') }}" class="btn btn-ht-primary">Kembali ke Beranda</a>
                @auth
                    <a href="{{ route('shop.my-orders') }}" class="btn btn-ht-outline">Pesanan Saya</a>
                @endauth
            </div>
        </div>
    </div>
</div>
@endsection
