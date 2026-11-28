<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Panel | Hoops & Threads')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #AD3A05; --secondary: #E45742; --dark: #F3E6D5; --maroon: #800020; }
        body { background: #F8F5F1; font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-display { font-family: 'Oswald', sans-serif; text-transform: uppercase; }
        .sidebar { width: 250px; min-height: 100vh; background: var(--maroon); color: #FFF9F2; position: fixed; }
        .sidebar .nav-link { color: rgba(255,249,242,0.85); padding: 12px 20px; border-left: 4px solid transparent; font-size: 0.9rem; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(173,58,5,0.45); color: #FFF; border-left-color: var(--secondary); }
        .content-wrap { margin-left: 250px; }
        .btn-ht-primary {
            position: relative;
            overflow: hidden;
            background: var(--maroon);
            color: #FFF;
            border-radius: 0;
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
        .btn:active { transform: scale(0.97); }
        .ht-card {
            transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.3s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .ht-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 22px -8px rgba(128, 0, 32, 0.14);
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
        @media (max-width: 768px) { .sidebar { position: relative; width: 100%; min-height: auto; } .content-wrap { margin-left: 0; } }
    </style>
    @stack('styles')
</head>
<body>
    <div class="sidebar p-0">
        <div class="p-4 border-bottom border-light border-opacity-10">
            <span class="border border-light px-2 py-1 fw-bold font-display">H&T</span>
            <span class="ms-2 fw-bold small">ADMIN WORKSPACE</span>
        </div>
        <nav class="nav flex-column mt-3">
            <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
            <a class="nav-link {{ request()->routeIs('admin.orders') ? 'active' : '' }}" href="{{ route('admin.orders') }}"><i class="bi bi-bag-check me-2"></i> Kelola Pesanan</a>
            <a class="nav-link {{ request()->routeIs('admin.products') ? 'active' : '' }}" href="{{ route('admin.products') }}"><i class="bi bi-box-seam me-2"></i> Master Produk</a>
            <a class="nav-link {{ request()->routeIs('admin.reports') ? 'active' : '' }}" href="{{ route('admin.reports') }}"><i class="bi bi-file-earmark-bar-graph me-2"></i> Laporan Penjualan</a>
            <a class="nav-link {{ request()->routeIs('admin.profile*') ? 'active' : '' }}" href="{{ route('admin.profile') }}"><i class="bi bi-person-circle me-2"></i> Profil Saya</a>
            <hr class="border-light opacity-25 mx-3">
            <a class="nav-link" href="{{ route('home') }}"><i class="bi bi-shop me-2"></i> Lihat Toko</a>
        </nav>
    </div>

    <div class="content-wrap">
        <header class="bg-white border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-bold text-uppercase" style="color: var(--maroon);">@yield('page-title')</h6>
            <form action="{{ route('logout') }}" method="POST" class="m-0">@csrf<button class="btn btn-sm btn-outline-danger rounded-0">Logout</button></form>
        </header>
        <main class="p-4">@yield('content')</main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js"></script>
    <script>
        @if(session('success')) Swal.fire({ title: "Berhasil!", text: "{{ session('success') }}", icon: "success" }); @endif
        @if(session('error')) Swal.fire({ title: "Perhatian!", text: "{{ session('error') }}", icon: "error" }); @endif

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