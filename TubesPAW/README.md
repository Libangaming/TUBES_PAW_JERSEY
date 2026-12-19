# Hoops & Threads — Laravel Application (`TubesPAW`)

Aplikasi web Laravel 12 untuk **Tugas Besar Pengembangan Aplikasi Website (PAW)** Kelompok 5.

## Dokumentasi Lengkap

- Panduan instalasi & akun demo: [../README.md](../README.md)
- Dokumentasi teknis lengkap (arsitektur, ERD, route, alur produksi, changelog perbaikan, dan skenario demo): [../DOKUMENTASI.md](../DOKUMENTASI.md)

## Quick Start

```bash
composer install
copy .env.example .env
php artisan key:generate
# Buat database MySQL bernama "custom_design", lalu:
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```

## Menjalankan Test

```bash
php artisan test
```

## Akun Demo

- **Pemilik (Owner):** `owner@gmail.com` / `owner123`
- **Staf Toko (Admin):** `admin@gmail.com` / `admin123`
- **Pelanggan:** `nabil@gmail.com` / `nabil123` (serta `budi@gmail.com` / `budi123`, `sinta@gmail.com` / `sinta123`)
