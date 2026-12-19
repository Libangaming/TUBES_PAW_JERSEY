# Hoops & Threads — Aplikasi Web Penjualan & Custom Jersey UMKM

Tugas Besar **Pengembangan Aplikasi Website (PAW)** — Kelompok 5, Program Studi Sistem Informasi, Fakultas Rekayasa Industri, Universitas Telkom.

Aplikasi web berbasis **Laravel 12** + **MySQL** + **Bootstrap 5 (lokal/offline)** untuk mendigitalisasi proses pemesanan produk siap pakai (*ready stock*) dan pemesanan *custom jersey* tim (termasuk manajemen DP 50%, pelunasan, 8 tahap produksi, cetak kwitansi, dan laporan penjualan).

> Dokumentasi teknis lengkap (arsitektur, ERD, matriks hak akses, alur transaksi, changelog perbaikan, dan skenario demo 10 menit) tersedia di [DOKUMENTASI.md](DOKUMENTASI.md).

---

## Peran & Hak Akses Pengguna

| Peran | Role DB | Hak Akses Utama |
| :--- | :--- | :--- |
| **Pemilik (Owner)** | `owner` | Akses penuh: Dashboard analitik (4 grafik & omzet), Kelola Pesanan, CRUD Master Produk, CRUD Template Custom, CRUD Kelola Pengguna, dan **Laporan Penjualan (CSV & PDF)**. |
| **Staf Toko (Admin)** | `admin` | Operasional harian: Dashboard ringkas (tanpa omzet/grafik keuangan), Kelola Pesanan (approval, update progres, resi, selesai, kwitansi), serta lihat produk & update **stok saja**. Tidak dapat mengakses Laporan Penjualan, CRUD katalog, template, atau manajemen pengguna. |
| **Pelanggan (Customer)** | `customer` | Menjelajah katalog, mencari/filter/mengurutkan produk, keranjang belanja, *custom jersey builder* (download template Excel & upload daftar pemain), checkout (QRIS / Transfer, Lunas / DP 50%), upload bukti bayar, revisi desain, pantau progres 8 tahap, dan konfirmasi pesanan diterima. |

---

## 10 Fitur Wajib Tugas Besar

1. Login, registrasi, reset password pelanggan (token via email/log, akun admin/owner dilindungi), dan manajemen sesi.
2. Pemisahan hak akses tegas antar peran (`owner`, `admin`, `customer`) melalui middleware `role:...` dan otorisasi `FormRequest` / controller.
3. CRUD 3+ data master: **Produk**, **Template Custom Jersey**, dan **Pengguna**.
4. Alur transaksi inti lengkap + status: Reguler & Custom (8 tahap produksi dari *Pembuatan Sampel* sampai *Pengiriman*).
5. Perhitungan otomatis: subtotal, ongkos kirim (gratis >= Rp 750.000), grand total, DP 50% / sisa tagihan, pengurangan & pengembalian stok otomatis.
6. Laporan Penjualan khusus Pemilik + export **CSV (Excel-compatible)** dan **PDF (print view)**.
7. Pencarian (*search*), filter kategori/tipe/status/role, dan pengurutan (*sort*) whitelisted.
8. Validasi input di backend (`FormRequest`) & pesan error yang jelas di UI publik maupun panel admin (beserta `old()` input).
9. Dashboard ringkas: KPI + 4 grafik interaktif Chart.js lokal khusus Pemilik.
10. Tampilan responsif (mobile & desktop), termasuk **offcanvas sidebar** di panel admin mobile.

---

## Stack Teknologi (100% Siap Demo Offline)

- **Backend:** PHP `^8.2`, Laravel `^12.0`
- **Database:** MySQL (`custom_design`) — SQLite `:memory:` untuk automated test
- **Frontend:** Blade + Bootstrap 5.3.3, Bootstrap Icons, SweetAlert2, GSAP, Chart.js (seluruhnya disimpan lokal di `public/vendor/` tanpa bergantung CDN internet)
- **QRIS Lokal:** `public/images/qris-hoopsthreads.svg`

---

## Cara Instalasi & Menjalankan Lokal

1. **Clone repository & masuk ke folder proyek Laravel:**
   ```bash
   git clone https://github.com/Libangaming/TUBES_PAW_JERSEY.git
   cd TUBES_PAW_JERSEY/TubesPAW
   ```
2. **Pasang dependency PHP:**
   ```bash
   composer install
   ```
3. **Salin file environment:**
   ```bash
   copy .env.example .env
   ```
   *(Di Linux/macOS gunakan `cp .env.example .env`)*
4. **Sesuaikan konfigurasi MySQL di `.env`:**
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=custom_design
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   Pastikan database `custom_design` sudah dibuat di MySQL (Laragon/XAMPP).
5. **Generate application key:**
   ```bash
   php artisan key:generate
   ```
6. **Jalankan migration & seeder (termasuk 8 transaksi demo lintas 5 bulan):**
   ```bash
   php artisan migrate:fresh --seed
   ```
7. **Buat symlink penyimpanan publik:**
   ```bash
   php artisan storage:link
   ```
8. **Jalankan server lokal:**
   ```bash
   php artisan serve
   ```
   Buka `http://127.0.0.1:8000` di browser.

> **Catatan:** Aplikasi **tidak memerlukan `npm install` / `npm run build`** untuk berjalan karena seluruh aset CSS/JS sudah tersedia secara lokal di `public/vendor/`.

---

## Akun Demo (Hasil Seeder)

| Peran | Email | Password |
| :--- | :--- | :--- |
| **Pemilik (Owner)** | `owner@gmail.com` | `owner123` |
| **Staf Toko (Admin)** | `admin@gmail.com` | `admin123` |
| **Pelanggan 1** | `nabil@gmail.com` | `nabil123` |
| **Pelanggan 2** | `budi@gmail.com` | `budi123` |
| **Pelanggan 3** | `sinta@gmail.com` | `sinta123` |

---

## Menjalankan Pengujian Otomatis

```bash
php artisan test
```
Suite test mencakup alur checkout reguler & custom 8 tahap, manajemen role & pembatasan laporan staf, export CSV/PDF, proteksi hapus produk/template/user yang berelasi, pencarian/filter/sorting, keamanan reset password, serta idempotensi seeder.
