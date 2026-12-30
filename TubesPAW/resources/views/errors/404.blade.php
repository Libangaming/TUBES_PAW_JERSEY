@extends('layouts.app')
@section('title', '404 - Halaman Tidak Ditemukan | Hoops & Threads')
@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 text-center bg-white border p-5 ht-card">
            <div class="display-1 font-display fw-bold" style="color: var(--maroon);">404</div>
            <h1 class="h3 font-display mb-2">HALAMAN TIDAK DITEMUKAN</h1>
            <p class="text-muted-ht mb-4">Maaf, halaman atau produk yang kamu cari mungkin sudah dipindahkan atau tidak tersedia.</p>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                <a href="{{ route('home') }}" class="btn btn-ht-primary">Kembali ke Beranda</a>
                <a href="{{ route('shop.catalog') }}" class="btn btn-ht-outline">Lihat Katalog</a>
            </div>
        </div>
    </div>
</div>
@endsection
