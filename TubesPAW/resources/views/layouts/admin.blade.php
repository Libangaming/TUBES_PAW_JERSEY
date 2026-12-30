<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Panel | Hoops & Threads')</title>
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
    <style>
        :root { --primary: #AD3A05; --secondary: #E45742; --dark: #F3E6D5; --maroon: #800020; }
        html { font-size: 12px; }
        body { background: #F8F5F1; font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, sans-serif; }
        .font-display { font-family: 'Oswald', 'Arial Narrow', Impact, sans-serif; text-transform: uppercase; }
        .sidebar {
            width: 205px;
            min-height: 100vh;
            background: var(--maroon);
            color: #FFF9F2;
            position: fixed;
            display: flex;
            flex-direction: column;
        }
        .sidebar .nav-link,
        .admin-offcanvas .nav-link { color: rgba(255,249,242,0.85); padding: 10px 18px; border-left: 4px solid transparent; font-size: 0.92rem; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active,
        .admin-offcanvas .nav-link:hover, .admin-offcanvas .nav-link.active { background: rgba(173,58,5,0.45); color: #FFF; border-left-color: var(--secondary); }
        .admin-offcanvas { background: var(--maroon); color: #FFF9F2; width: 240px !important; }
        .content-wrap { margin-left: 205px; }
        .btn-ht-primary {
            position: relative;
            overflow: hidden;
            background: var(--maroon);
            color: #FFF;
            border-radius: 3px;
            border: 1px solid var(--maroon);
            transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1), background-color 0.2s ease, box-shadow 0.25s ease;
        }
        .btn-ht-primary:hover {
            background: var(--primary);
            border-color: var(--primary);
            color: #FFF;
            transform: translateY(-1px);
            box-shadow: 0 6px 14px -5px rgba(173, 58, 5, 0.4);
        }
        .btn-ht-outline {
            background: transparent;
            color: var(--maroon);
            border: 1px solid var(--maroon);
            border-radius: 3px;
        }
        .btn-ht-outline:hover {
            background: var(--dark);
            color: var(--maroon);
        }
        .btn:active { transform: scale(0.97); }
        .ht-card {
            border-radius: 3px;
            transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.3s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .card,
        .ht-card,
        .ht-product-card,
        .btn,
        button,
        input[type="button"],
        input[type="submit"],
        input[type="reset"],
        .form-control,
        .form-select,
        .input-group-text,
        .dropdown-menu,
        .dropdown-item,
        .page-link,
        .list-group-item,
        .accordion-item,
        .accordion-button,
        .nav-pills .nav-link,
        .modal-content,
        .badge:not(.rounded-pill),
        .progress,
        .alert,
        .table-responsive,
        .rounded-0 {
            border-radius: 3px !important;
        }
        .ht-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 22px -8px rgba(128, 0, 32, 0.14);
        }
        .admin-header {
            position: relative;
            z-index: 1040;
        }
        .profile-trigger-btn {
            border-radius: 3px !important;
            transition: all 0.22s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .profile-trigger-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px -4px rgba(128, 0, 32, 0.22);
        }
        .profile-dropdown-menu {
            top: 100% !important;
            right: 0 !important;
            left: auto !important;
            margin-top: 8px !important;
            min-width: 225px;
            padding: 0.5rem;
            border-radius: 3px !important;
            border: 1px solid rgba(128, 0, 32, 0.14) !important;
            box-shadow: 0 14px 32px -8px rgba(128, 0, 32, 0.2), 0 4px 12px -4px rgba(0, 0, 0, 0.08);
            z-index: 1055;
            transform-origin: top right;
        }
        .profile-dropdown-menu .dropdown-item {
            border-radius: 8px;
            padding: 0.45rem 0.75rem;
            transition: background-color 0.18s ease, transform 0.18s ease;
        }
        .profile-dropdown-menu .dropdown-item:hover {
            background-color: #FFF5EE;
            color: var(--maroon);
            transform: translateX(2px);
        }
        .profile-dropdown-menu.show {
            animation: profileDropdownEnter 0.26s cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        @keyframes profileDropdownEnter {
            from { opacity: 0; transform: translateY(-10px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        /* Skeleton Loading Shimmer */
        .ht-skeleton-wrap { position: relative; }
        .ht-skeleton-overlay {
            position: absolute;
            inset: 0;
            z-index: 15;
            background-color: #FFFFFF;
            padding: 1.25rem;
            display: flex;
            flex-direction: column;
            gap: 0.65rem;
            justify-content: center;
            transition: opacity 0.35s ease, visibility 0.35s ease;
        }
        .ht-skeleton-overlay.is-loaded { opacity: 0; visibility: hidden; pointer-events: none; }
        .ht-skeleton {
            background: linear-gradient(90deg, #F3E6D5 25%, #FFF9F2 50%, #F3E6D5 75%);
            background-size: 200% 100%;
            animation: htShimmer 1.25s infinite linear;
        }
        .ht-skeleton-line { height: 13px; width: 100%; }
        .ht-skeleton-line.short { width: 40%; }
        .ht-skeleton-line.medium { width: 70%; }
        @keyframes htShimmer {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
        @media (max-width: 991.98px) { .content-wrap { margin-left: 0; } }
    </style>
    @stack('styles')
</head>
<body>
    <div class="sidebar p-0 d-none d-lg-flex">
        <div class="p-3 border-bottom border-light border-opacity-10">
            <span class="border border-light px-2 py-1 fw-bold font-display">H&T</span>
            <span class="ms-2 fw-bold small">ADMIN WORKSPACE</span>
        </div>
        <nav class="nav flex-column mt-3 flex-grow-1">
            @if(Auth::user()->isAdmin())
                <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
            @endif
            <a class="nav-link {{ request()->routeIs('admin.orders') ? 'active' : '' }}" href="{{ route('admin.orders') }}"><i class="bi bi-bag-check me-2"></i> Kelola Pesanan</a>
            <a class="nav-link {{ request()->routeIs('admin.products') ? 'active' : '' }}" href="{{ route('admin.products') }}"><i class="bi bi-box-seam me-2"></i> Master Produk</a>
            @if(Auth::user()->isAdmin())
                <a class="nav-link {{ request()->routeIs('admin.reports') ? 'active' : '' }}" href="{{ route('admin.reports') }}"><i class="bi bi-file-earmark-bar-graph me-2"></i> Laporan Penjualan</a>
            @endif
            @if(Auth::user()->isOwner())
                <a class="nav-link {{ request()->routeIs('admin.templates*') ? 'active' : '' }}" href="{{ route('admin.templates') }}"><i class="bi bi-palette me-2"></i> Template Custom</a>
                <a class="nav-link {{ request()->routeIs('admin.users*') ? 'active' : '' }}" href="{{ route('admin.users') }}"><i class="bi bi-people me-2"></i> Kelola Pengguna</a>
                <a class="nav-link {{ request()->routeIs('admin.activity-logs*') ? 'active' : '' }}" href="{{ route('admin.activity-logs') }}"><i class="bi bi-clock-history me-2"></i> Log Aktivitas</a>
            @endif
            <hr class="border-light opacity-25 mx-3">
            <a class="nav-link" href="{{ route('home') }}"><i class="bi bi-shop me-2"></i> Lihat Toko</a>
        </nav>

        <!-- Logout dipindah ke sidebar bawah -->
        <div class="mt-auto p-3 border-top border-light border-opacity-10">
            <form action="{{ route('logout') }}" method="POST" class="m-0">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-light rounded-0 w-100 d-flex align-items-center justify-content-center gap-2">
                    <i class="bi bi-box-arrow-left"></i> Logout
                </button>
            </form>
        </div>
    </div>

    <!-- Mobile Offcanvas Sidebar -->
    <div class="offcanvas offcanvas-start admin-offcanvas d-lg-none" tabindex="-1" id="adminMobileSidebar" aria-labelledby="adminMobileSidebarLabel">
        <div class="offcanvas-header border-bottom border-light border-opacity-10">
            <h6 class="offcanvas-title mb-0" id="adminMobileSidebarLabel">
                <span class="border border-light px-2 py-1 fw-bold font-display">H&T</span>
                <span class="ms-2 fw-bold small">ADMIN WORKSPACE</span>
            </h6>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup menu"></button>
        </div>
        <div class="offcanvas-body p-0 d-flex flex-column">
            <nav class="nav flex-column mt-2 flex-grow-1">
                @if(Auth::user()->isAdmin())
                    <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
                @endif
                <a class="nav-link {{ request()->routeIs('admin.orders') ? 'active' : '' }}" href="{{ route('admin.orders') }}"><i class="bi bi-bag-check me-2"></i> Kelola Pesanan</a>
                <a class="nav-link {{ request()->routeIs('admin.products') ? 'active' : '' }}" href="{{ route('admin.products') }}"><i class="bi bi-box-seam me-2"></i> Master Produk</a>
                @if(Auth::user()->isAdmin())
                    <a class="nav-link {{ request()->routeIs('admin.reports') ? 'active' : '' }}" href="{{ route('admin.reports') }}"><i class="bi bi-file-earmark-bar-graph me-2"></i> Laporan Penjualan</a>
                @endif
                @if(Auth::user()->isOwner())
                    <a class="nav-link {{ request()->routeIs('admin.templates*') ? 'active' : '' }}" href="{{ route('admin.templates') }}"><i class="bi bi-palette me-2"></i> Template Custom</a>
                    <a class="nav-link {{ request()->routeIs('admin.users*') ? 'active' : '' }}" href="{{ route('admin.users') }}"><i class="bi bi-people me-2"></i> Kelola Pengguna</a>
                    <a class="nav-link {{ request()->routeIs('admin.activity-logs*') ? 'active' : '' }}" href="{{ route('admin.activity-logs') }}"><i class="bi bi-clock-history me-2"></i> Log Aktivitas</a>
                @endif
                <hr class="border-light opacity-25 mx-3">
                <a class="nav-link" href="{{ route('home') }}"><i class="bi bi-shop me-2"></i> Lihat Toko</a>
            </nav>
            <div class="mt-auto p-3 border-top border-light border-opacity-10">
                <form action="{{ route('logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-light rounded-0 w-100 d-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-box-arrow-left"></i> Logout
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="content-wrap">
        <header class="bg-white border-bottom px-3 px-md-4 py-3 d-flex justify-content-between align-items-center gap-2 admin-header">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm btn-ht-outline d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminMobileSidebar" aria-controls="adminMobileSidebar" aria-label="Buka menu navigasi">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h6 class="mb-0 fw-bold text-uppercase" style="color: var(--maroon);">@yield('page-title')</h6>
            </div>

            <!-- Profil Admin dipindah ke pojok kanan atas (gaya seperti profile customer) -->
            <div class="dropdown">
                <button class="btn btn-sm btn-ht-outline py-1 px-3 d-flex align-items-center gap-2 dropdown-toggle profile-trigger-btn"
                        type="button" id="adminProfileDropdown" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false"
                        aria-label="Profil {{ Auth::user()->name }}">
                    @if(Auth::user()->profile_photo_path)
                        <img src="{{ asset('storage/' . Auth::user()->profile_photo_path) }}" alt="" class="rounded-circle" style="width: 24px; height: 24px; object-fit: cover;">
                    @else
                        <i class="bi bi-person-circle"></i>
                    @endif
                    <span class="d-none d-md-inline fw-semibold">{{ Auth::user()->name }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end profile-dropdown-menu" aria-labelledby="adminProfileDropdown">
                    <li><span class="dropdown-item-text fw-bold text-dark">{{ Auth::user()->name }}</span></li>
                    <li><span class="dropdown-item-text small text-muted pt-0">{{ Auth::user()->email }}</span></li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li><a class="dropdown-item" href="{{ route('admin.profile') }}"><i class="bi bi-person-gear me-2"></i>Edit Profil Admin</a></li>
                    <li><span class="dropdown-item-text small text-muted pb-1"><span class="badge bg-light text-dark border rounded-pill px-2">{{ Auth::user()->roleLabel() }}</span></span></li>
                </ul>
            </div>
        </header>
        <main class="p-3 p-md-4">
            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Data belum dapat disimpan:</strong>
                    <ul class="mb-0 mt-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif
            @yield('content')
        </main>
    </div>

    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('vendor/sweetalert2/sweetalert2.all.min.js') }}"></script>
    <script src="{{ asset('vendor/gsap/gsap.min.js') }}"></script>
    <script src="{{ asset('vendor/gsap/ScrollTrigger.min.js') }}"></script>
    <script>
        if (typeof Swal !== 'undefined') {
            @if(session('success')) Swal.fire({ title: "Berhasil!", text: @json(session('success')), icon: "success" }); @endif
            @if(session('error')) Swal.fire({ title: "Perhatian!", text: @json(session('error')), icon: "error" }); @endif
            @if($errors->any()) Swal.fire({ title: "Cek Form!", html: @json('<ul class="text-start small mb-0">' . implode('', $errors->all('<li>:message</li>')) . '</ul>'), icon: "error" }); @endif
        }

        document.addEventListener('DOMContentLoaded', () => {
            const overlays = document.querySelectorAll('.ht-skeleton-overlay');
            setTimeout(() => overlays.forEach(el => el.classList.add('is-loaded')), 200);

            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || typeof gsap === 'undefined') return;
            gsap.registerPlugin(ScrollTrigger);

            const stats = document.querySelectorAll('.gs-admin-stat');
            if (stats.length) {
                gsap.from(stats, { y: 14, opacity: 0, duration: 0.45, stagger: 0.06, ease: 'power2.out', clearProps: 'transform,opacity' });
            }
            const cards = document.querySelectorAll('.gs-admin-card');
            if (cards.length) {
                gsap.from(cards, { y: 16, opacity: 0, duration: 0.5, stagger: 0.07, ease: 'power2.out', clearProps: 'transform,opacity' });
            }
            const rows = document.querySelectorAll('.gs-admin-row');
            if (rows.length) {
                gsap.from(rows, { y: 10, opacity: 0, duration: 0.35, stagger: 0.03, ease: 'power2.out', clearProps: 'transform,opacity' });
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
