# Dokumentasi Teknis & Panduan Demo — Hoops & Threads (`TUBES_PAW_JERSEY`)

Dokumentasi ini disusun sebagai acuan teknis, referensi *live code* & tanya jawab, serta panduan presentasi Tugas Besar **Pengembangan Aplikasi Website (PAW)** — Kelompok 5, Sistem Informasi, Universitas Telkom.

---

## 1. Profil Aplikasi & Ringkasan Solusi UMKM

**Hoops & Threads** adalah aplikasi web penjualan *sportswear* siap pakai (*ready stock*) dan pemesanan *custom jersey* tim berbasis Laravel 12. Aplikasi ini menggantikan proses pencatatan manual (buku/Excel/chat WhatsApp) menjadi satu alur terintegrasi:

- Katalog produk & stok *real-time*.
- *Custom Jersey Builder* dengan pilihan paket template (*sleeve & fit*), *live SVG mockup preview*, download template daftar pemain `.xlsx`, dan upload roster pemain.
- Pembayaran fleksibel (**Lunas 100%** atau **DP 50%** khusus custom) dengan QRIS lokal & transfer bank.
- Pelacakan **8 tahap produksi** bernama beserta tombol notifikasi WhatsApp otomatis per tahap.
- Kwitansi pembelian siap cetak (muncul sejak tahap 7 *Finishing & packing*).
- Laporan penjualan & piutang DP khusus Pemilik dengan export **CSV (Excel-compatible)** dan **PDF (print view)**.

---

## 2. Arsitektur Kode & Struktur Folder Laravel

Controller admin yang sebelumnya berada dalam satu file besar (`AdminController.php`, 828 baris) telah dipecah per domain ke `app/Http/Controllers/Admin/` dan aturan validasi dipindahkan ke `FormRequest` di `app/Http/Requests/Admin/`.

```text
TubesPAW/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/
│   │   │   │   ├── DashboardController.php    # KPI & 4 grafik analitik (Owner vs Staf)
│   │   │   │   ├── OrderController.php        # Approval, progress 8 tahap, resi, selesai, kwitansi
│   │   │   │   ├── ProductController.php      # List/filter/sort, update stok (Staf), CRUD (Owner)
│   │   │   │   ├── ProfileController.php      # Profil akun Pemilik/Staf
│   │   │   │   ├── ReportController.php       # Laporan penjualan, export CSV & PDF (Owner only)
│   │   │   │   ├── TemplateController.php     # CRUD template custom jersey (Owner only)
│   │   │   │   └── UserController.php         # CRUD pengguna & reset password staf (Owner only)
│   │   │   ├── AuthController.php             # Login, register, logout, lupa password aman
│   │   │   ├── HomeController.php             # Beranda & featured products
│   │   │   ├── ProfileController.php          # Profil customer
│   │   │   └── ShopController.php             # Katalog (search/filter/sort), cart, custom, checkout, invoice
│   │   ├── Middleware/
│   │   │   └── EnsureUserHasRole.php          # Middleware alias `role:...`
│   │   └── Requests/
│   │       └── Admin/
│   │           ├── StoreProductRequest.php
│   │           ├── UpdateProductRequest.php
│   │           ├── StoreTemplateRequest.php
│   │           ├── UpdateTemplateRequest.php
│   │           ├── StoreUserRequest.php
│   │           ├── UpdateUserRequest.php
│   │           └── UpdateAdminProfileRequest.php
│   └── Models/
│       ├── CustomDesignTemplate.php
│       ├── Order.php
│       ├── OrderCheckout.php
│       ├── OrderCustomDesign.php
│       ├── OrderItem.php
│       ├── OrderPayment.php
│       ├── OrderProgress.php
│       ├── Product.php
│       └── User.php
├── database/
│   ├── migrations/                            # Skema ternormalisasi (users, products, templates, orders + 5 tabel detail)
│   └── seeders/
│       ├── DatabaseSeeder.php
│       └── HoopsThreadsSeeder.php             # 5 user, 14 produk, 6 template, 8 transaksi demo idempoten
├── public/
│   ├── images/
│   │   └── qris-hoopsthreads.svg              # QRIS statis lokal (tanpa internet)
│   └── vendor/                                # Bootstrap 5, Icons, SweetAlert2, GSAP, Chart.js (offline)
├── resources/views/
│   ├── admin/                                 # Dashboard, orders, products, templates, users, sales_report, pdf, receipt, profile
│   ├── auth/                                  # Login, register, forgot_password, reset_password
│   ├── home/                                  # Landing page
│   ├── layouts/                               # app.blade.php & admin.blade.php (offline + offcanvas mobile)
│   ├── profile/                               # Edit profil customer
│   └── shop/                                  # Catalog, product_detail, cart, checkout, invoice, my_orders
├── routes/
│   └── web.php
└── tests/Feature/                             # Feature tests PHPUnit
```

---

## 3. Struktur Database & Relasi Tabel (ERD)

Tabel `orders` telah dinormalisasi menjadi 5 tabel detail (`order_checkouts`, `order_payments`, `order_progresses`, `order_custom_designs`, `order_items`) agar lebih terstruktur dan mudah dirawat.

```mermaid
erDiagram
    USERS ||--o{ ORDERS : places
    ORDERS ||--|| ORDER_CHECKOUTS : has
    ORDERS ||--|| ORDER_PAYMENTS : has
    ORDERS ||--|| ORDER_PROGRESSES : tracks
    ORDERS ||--o| ORDER_CUSTOM_DESIGNS : specifies
    ORDERS ||--o{ ORDER_ITEMS : contains
    PRODUCTS ||--o{ ORDER_ITEMS : referenced_by
    CUSTOM_DESIGN_TEMPLATES ||--o{ ORDER_CUSTOM_DESIGNS : used_by

    USERS {
        bigint id PK
        string name
        string email UK
        enum role "customer | admin | owner"
        string whatsapp_number
        text address
        string profile_photo_path
    }
    PRODUCTS {
        bigint id PK
        string sku UK
        string name
        enum category "Jerseys | Streetwear | Accessories"
        decimal price
        int stock
        string badge
        string color_hex
        string image_path
    }
    CUSTOM_DESIGN_TEMPLATES {
        bigint id PK
        string code UK
        string name
        string sleeve_type
        string fit_type
        string default_color
        string accent_color
        decimal base_price
    }
    ORDERS {
        bigint id PK
        string order_code UK
        bigint user_id FK
        enum order_type "regular | custom"
        decimal subtotal
        decimal shipping_cost
        decimal grand_total
        string status
    }
    ORDER_CHECKOUTS {
        bigint id PK
        bigint order_id FK
        string recipient_name
        string whatsapp_number
        text shipping_address
        string courier_name
        string tracking_number
        timestamp shipped_at
    }
    ORDER_PAYMENTS {
        bigint id PK
        bigint order_id FK
        enum payment_method "qris | transfer"
        enum payment_scheme "full_payment | dp_50"
        enum payment_status "unpaid | dp_verified | paid_in_full"
        decimal paid_amount
        decimal remaining_amount
        string payment_proof_path
        string final_proof_path
    }
    ORDER_PROGRESSES {
        bigint id PK
        bigint order_id FK
        string stage_code
        string stage_label
        tinyint stage_step
        timestamp sample_confirmed_at
    }
    ORDER_CUSTOM_DESIGNS {
        bigint id PK
        bigint order_id FK
        bigint custom_design_template_id FK
        string sport
        string jersey_type
        string team_name
        int custom_qty
        string uploaded_design_path
        string player_list_path
    }
    ORDER_ITEMS {
        bigint id PK
        bigint order_id FK
        bigint product_id FK
        string size
        int quantity
        decimal price
    }
```

### Aturan Integritas Penghapusan Data

- **Produk (`ProductController::destroy`):** Ditolak jika `product_id` masih ada di `order_items` (menjaga riwayat invoice & kwitansi).
- **Template Custom (`TemplateController::destroy`):** Ditolak jika masih dipakai pada `order_custom_designs`.
- **Pengguna (`UserController::destroy`):** Akun `owner`, akun sendiri, dan akun yang memiliki riwayat `orders` tidak dapat dihapus.
- **Pesanan (`OrderController::destroy`):** Pesanan yang sudah **lunas** tidak dapat dihapus; menghapus pesanan reguler yang belum lunas otomatis **mengembalikan stok** produk.

---

## 4. Matriks Peran, Hak Akses & Daftar Route

### Publik & Autentikasi

| Method | URI | Route Name | Akses |
| :--- | :--- | :--- | :--- |
| GET | `/` | `home` | Publik |
| GET | `/shop` | `shop.catalog` | Publik (search, category, sort) |
| GET | `/shop/product/{id}` | `shop.product` | Publik |
| GET | `/custom-jersey/player-template` | `shop.custom.player-template` | Publik (download `.xlsx`) |
| GET/POST | `/login`, `/register`, `/logout` | `login`, `register`, `logout` | Publik / Auth |
| GET/POST | `/forgot-password`, `/reset-password` | `password.request`, `password.email`, `password.reset`, `password.update` | Customer saja (Owner/Staf diblokir) |

### Pelanggan (`middleware: auth`)

| Method | URI | Route Name | Keterangan |
| :--- | :--- | :--- | :--- |
| GET/PUT | `/profile` | `profile.edit`, `profile.update` | Edit profil & ganti password (wajib `current_password`) |
| GET/POST/DELETE | `/cart`, `/cart/add/{id}`, `/cart/remove/{key}` | `shop.cart*` | Keranjang & validasi stok lintas ukuran |
| POST/GET/POST | `/custom-jersey/checkout`, `/checkout`, `/checkout/process` | `shop.custom.checkout`, `shop.checkout*` | Proses order reguler/custom (transaksi DB) |
| GET | `/my-orders` | `shop.my-orders` | Riwayat pesanan milik sendiri |
| GET/POST | `/invoice/{orderCode}` + `/pay`, `/revision`, `/received` | `shop.invoice*` | Upload bukti bayar/pelunasan, revisi, konfirmasi diterima |

### Bersama Pemilik & Staf (`middleware: auth, role:owner,admin`)

| Method | URI | Route Name | Controller |
| :--- | :--- | :--- | :--- |
| GET/PUT | `/admin/profile` | `admin.profile*` | `Admin\ProfileController` |
| GET | `/admin/dashboard` | `admin.dashboard` | `Admin\DashboardController` (4 grafik & omzet hanya muncul untuk Owner) |
| GET | `/admin/orders` | `admin.orders` | `Admin\OrderController@index` (stage, type, search, sort) |
| GET | `/admin/orders/{orderCode}/receipt` | `admin.orders.receipt` | `Admin\OrderController@showReceipt` |
| POST/DELETE | `/admin/orders/{id}/*` | `admin.orders.{approve,reject,progress,ship,complete,destroy}` | `Admin\OrderController` |
| GET | `/admin/products` | `admin.products` | `Admin\ProductController@index` (search, category, sort) |
| PUT | `/admin/products/{id}/stock` | `admin.products.stock` | `Admin\ProductController@updateStock` |

### Khusus Pemilik (`middleware: auth, role:owner`)

| Method | URI | Route Name | Controller |
| :--- | :--- | :--- | :--- |
| GET | `/admin/sales-report` | `admin.reports` | `Admin\ReportController@salesReport` (`?export=excel` / `?export=pdf`) |
| POST/PUT/DELETE | `/admin/products`, `/admin/products/{id}` | `admin.products.{store,update,destroy}` | `Admin\ProductController` |
| GET/POST/PUT/DELETE | `/admin/templates`, `/admin/templates/{id}` | `admin.templates*` | `Admin\TemplateController` |
| GET/POST/PUT/DELETE | `/admin/users`, `/admin/users/{id}` | `admin.users*` | `Admin\UserController` |

---

## 5. Alur Transaksi Inti & 8 Tahap Produksi

```mermaid
flowchart TD
    A[Customer Buat Pesanan] --> B{Tipe Pesanan?}
    B -->|Reguler| C[status: waiting_payment]
    B -->|Custom| D[status: waiting_admin_approval]
    D -->|Customer Revisi| D2[status: revision_requested]
    D2 --> D
    D -->|Staf/Owner Tolak| X[status: rejected]
    D -->|Staf/Owner Setujui| C
    C -->|Upload Bukti Bayar Awal| E{Skema Bayar}
    E -->|Reguler Lunas| F[7. Finishing & packing / ready_to_ship]
    E -->|Custom DP 50% / Lunas| G[0. Pembuatan Sampel]
    G --> H[1. Sampel disetujui]
    H --> I[2. Finalisasi desain & ukuran]
    I -->|DP 50% belum lunas| J[status: waiting_final_payment]
    J -->|Upload Bukti Pelunasan| K[3. Printing sublimasi]
    I -->|Sudah Lunas 100%| K
    K --> L[4. Cutting]
    L --> M[5. Sewing]
    M --> N[6. QC]
    N --> F
    F -->|Input Kurir & Resi| O[8. Pengiriman / status: shipped]
    O -->|Konfirmasi Diterima / Admin Selesaikan| P[status: completed]
```

**Aturan Bisnis Utama:**
- **Ongkos kirim:** Gratis untuk subtotal >= `Rp 750.000`, selain itu `Rp 25.000`.
- **Stok reguler:** Dikunci dengan `lockForUpdate()` saat checkout; dikurangi otomatis saat order dibuat dan dikembalikan jika order belum lunas dihapus.
- **Aturan pelunasan DP 50%:** Pesanan custom tidak dapat masuk ke tahap **3. Printing sublimasi** (`stage_step >= 3`) sebelum status pembayaran menjadi `paid_in_full`.
- **Kwitansi pembelian:** Baru dapat diunduh setelah pesanan masuk tahap **7. Finishing & packing** (`stage_step >= 7`).

---

## 6. Pemetaan 10 Fitur Wajib Tugas Besar PAW

| # | Fitur Wajib | Implementasi / File Utama |
| :-: | :--- | :--- |
| 1 | Login & manajemen sesi | `AuthController.php`, `resources/views/auth/*` |
| 2 | 2+ peran hak akses berbeda | `EnsureUserHasRole.php`, `routes/web.php`, `User::isOwner()/isStaff()/isAdmin()` |
| 3 | CRUD minimal 3 data master | `Admin\ProductController`, `Admin\TemplateController`, `Admin\UserController` |
| 4 | 1 alur transaksi inti + status | `ShopController.php`, `Admin\OrderController.php`, `Order::PRODUCTION_STAGES` |
| 5 | Perhitungan otomatis (total, stok) | `ShopController::processOrder()`, `Admin\OrderController::destroy()` |
| 6 | Laporan + export CSV/PDF | `Admin\ReportController::salesReport()`, `sales_report.blade.php`, `sales_report_pdf.blade.php` |
| 7 | Pencarian, filter & urutan | `ShopController::catalog()`, `Admin\ProductController::index()`, `Admin\OrderController::index()`, `TemplateController`, `UserController` |
| 8 | Validasi input & pesan error | `app/Http/Requests/Admin/*`, global `$errors` alert + SweetAlert di `layouts/admin.blade.php` & `layouts/app.blade.php`, `old()`/`@error` di form produk |
| 9 | Dashboard ringkas | `Admin\DashboardController@index`, `resources/views/admin/dashboard.blade.php` (Chart.js lokal) |
| 10 | Tampilan responsif | Bootstrap 5 grid, `table-responsive`, offcanvas mobile sidebar di `layouts/admin.blade.php` |

---

## 7. Changelog Perbaikan Kepatuhan Tugas Besar

Seluruh temuan audit kritis dan menengah telah diperbaiki:

1. **1A — Kesiapan Offline (Bebas CDN):** Mengganti seluruh link CDN Bootstrap, Bootstrap Icons, SweetAlert2, GSAP, dan Chart.js ke `asset('vendor/...')`, menghapus ketergantungan Google Fonts & `document.fonts.ready`, serta mengganti QRIS eksternal dengan SVG lokal `public/images/qris-hoopsthreads.svg`.
2. **1B — Pembatasan Laporan Penjualan Khusus Pemilik:** Memindahkan route `admin.reports` ke grup middleware `role:owner`, mengubah pengecekan di `ReportController` menjadi `isOwner()`, dan menyembunyikan menu Laporan Penjualan dari sidebar Staf.
3. **1C — Validasi Error di Panel Admin:** Menambahkan alert error global & SweetAlert `$errors->any()` di `layouts/admin.blade.php`, menghapus alert duplikat di `templates.blade.php` & `users.blade.php`, serta menambahkan `old()` dan `@error` pada form tambah produk di `admin/products.blade.php`.
4. **1D — Seeder Transaksi Demo:** Menambahkan 2 akun customer tambahan dan **8 pesanan demo idempoten** (`HTC-DEMO01` s/d `HTC-DEMO08`) lintas 5 bulan dengan beragam status (`completed`, `shipped`, `ready_to_ship`, `waiting_final_payment`, `in_production`, `waiting_admin_approval`) agar 4 grafik dashboard, filter pesanan, dan laporan penjualan langsung terisi setelah `migrate:fresh --seed`.
5. **1E — Perbaikan Celah Keamanan Lupa Password:** Memblokir self-reset untuk akun `owner`/`admin` (hanya bisa direset Pemilik via *Kelola Pengguna*), dan mengubah reset pelanggan agar mengirim tautan via `Mail::raw()` (tercatat di `storage/logs/laravel.log` saat demo lokal) tanpa mengekspos token pada URL redirect.
6. **2A — Proteksi Hapus Produk Berelasi:** Menambahkan pengecekan `OrderItem::where('product_id', $product->id)->exists()` di `Admin\ProductController::destroy()`.
7. **2B — Kelengkapan Pencarian, Filter & Sort:** Menambahkan kolom `search` + empty state di katalog `/shop`, filter dropdown `category` di `/admin/products`, dan filter dropdown `type` (`Reguler`/`Custom`) di `/admin/orders`.
8. **2C — Responsivitas & Detail UI:** Membungkus tabel `TRANSAKSI TERBARU` di dashboard dengan `table-responsive`, menambahkan Bootstrap Offcanvas sidebar untuk mobile di `layouts/admin.blade.php`, memperbaiki typo footer `Kelompok 5`, dan mengganti badge role statis `Administrator` menjadi `{{ Auth::user()->roleLabel() }}`.
9. **2D — Refactor Modular & Default MySQL:** Memecah `AdminController` (828 baris) menjadi 7 controller domain di `app/Http/Controllers/Admin/` + 7 `FormRequest` di `app/Http/Requests/Admin/`, serta mengubah `.env.example` menjadi `DB_CONNECTION=mysql`.

---

## 8. Skenario Demo 10 Menit (Offline-Ready)

1. **Persiapan sebelum masuk ruangan (0 menit):**
   - Pastikan MySQL berjalan dan sudah menjalankan `php artisan migrate:fresh --seed && php artisan storage:link`.
   - Matikan/abaikan internet — seluruh tampilan, ikon, animasi, grafik, dan QRIS berjalan lokal.
2. **Alur Pelanggan (3 menit):**
   - Buka `/shop` → tunjukkan pencarian (`search`), filter kategori, dan pengurutan (`sort`).
   - Login sebagai `nabil@gmail.com / nabil123` → tambah produk ke keranjang → checkout → lihat QRIS lokal & upload bukti bayar.
   - Buka tab **Custom Jersey** → pilih template (tunjukkan live SVG mockup berubah) → download template `.xlsx` → checkout skema DP 50%.
3. **Alur Staf Toko (2,5 menit):**
   - Login sebagai `admin@gmail.com / admin123` → perhatikan Staf langsung diarahkan ke `/admin/orders`, **tidak melihat omzet/grafik** di dashboard, dan **menu Laporan Penjualan tersembunyi** (akses langsung `/admin/sales-report` menghasilkan `403 Forbidden`).
   - Setujui pesanan custom, update progres bertahap, tunjukkan aturan wajib lunas sebelum *Printing sublimasi*.
   - Buka `/admin/products` → tunjukkan Staf hanya bisa mengubah **stok** (tanpa CRUD produk).
4. **Alur Pemilik (3 menit):**
   - Login sebagai `owner@gmail.com / owner123` → tunjukkan **4 grafik analitik** & total dana masuk di Dashboard (sudah terisi dari 8 transaksi demo).
   - Uji validasi gagal (SKU duplikat / harga < Rp 10.000) di Master Produk → pesan error & `old()` tampil jelas.
   - Uji proteksi hapus produk yang sudah pernah dibeli (`HT-JRS-01`).
   - Buka **Laporan Penjualan** → filter tanggal → demo **Export Excel (CSV)** dan **Export / Cetak PDF**.
   - Tunjukkan **Template Custom** & **Kelola Pengguna**.
5. **Tips Tambahan Sebelum Pengumpulan Akhir:**
   - Sesuaikan nama usaha, alamat, kontak, dan rekening pada `sales_report_pdf.blade.php` & `order_receipt.blade.php` agar cocok 100% dengan profil UMKM mitra di Proposal M1.
   - Pastikan seluruh anggota kelompok sudah mengatur `git config user.name` & `user.email` sesuai akun GitHub masing-masing dan mengundang asisten sebagai *collaborator*.
