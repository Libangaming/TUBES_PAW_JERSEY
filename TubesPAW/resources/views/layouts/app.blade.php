<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Hoops & Threads | Courtside Sportswear')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #AD3A05;
             --secondary: #E45742;
              --dark: #F3E6D5; 
              --bg: #FFF9F2; 
              --maroon: #800020; 
              --muted: #6B4A50; }
        html {
            font-size: 12px;
        }
        @media (min-width: 992px) { .container { max-width: 820px; } }
        @media (min-width: 1200px) { .container { max-width: 960px; } }
        @media (min-width: 1400px) { .container { max-width: 1040px; } }
        .ht-product-thumb { height: 170px; }
        .ht-product-thumb-lg { height: 185px; }
        .ht-hero-card { min-height: 330px; }
        body { 
            min-height: 100vh;
            display: flex; 
            flex-direction: column;
            background-color: var(--bg);
            color: var(--maroon);
            font-family: 'Plus Jakarta Sans', sans-serif; }
        main { 
            flex: 1 0 auto;
         }
        h1, h2, h3, h4, .font-display { 
            font-family: 'Oswald', sans-serif; 
            text-transform: uppercase;
            letter-spacing: 0.5px; }
        .top-bar {
            background: var(--maroon); 
            color: #FFF9F2; 
            font-size: 0.72rem; 
            font-weight: 600; 
            letter-spacing: 1px;
             }
        .navbar-ht { 
            background: var(--bg); 
            border-bottom: 1px solid rgba(128,0,32,0.12); 
            z-index: 1040;
        }
        .brand-box { 
            border: 2px solid var(--maroon); 
            border-radius: 3px;
            padding: 4px 8px; 
            font-family: 'Oswald', sans-serif; 
            font-weight: 700; 
            color: var(--maroon); 
        }
        .nav-link-ht { 
            color: var(--maroon); 
            font-size: 0.82rem; 
            font-weight: 600; 
            text-transform: uppercase; 
            letter-spacing: 0.8px; 
            transition: color 0.2s ease; 
        }
        .nav-link-ht.active, .nav-link-ht:hover { 
            color: var(--primary); 
        }
        .user-profile-trigger {
            border-radius: 5px !important;
            transition: all 0.22s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .user-profile-trigger:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px -4px rgba(128, 0, 32, 0.22);
        }
        .user-profile-menu {
            top: 100% !important;
            right: 0 !important;
            left: auto !important;
            margin-top: 8px !important;
            min-width: 225px;
            padding: 0.5rem;
            border-radius: 8px !important;
            border: 1px solid rgba(128, 0, 32, 0.14) !important;
            box-shadow: 0 14px 32px -8px rgba(128, 0, 32, 0.2), 0 4px 12px -4px rgba(0, 0, 0, 0.08);
            z-index: 1055;
            transform-origin: top right;
        }
        .user-profile-menu .user-profile-menu-item {
            border-radius: 8px;
            padding: 0.45rem 0.75rem;
            transition: background-color 0.18s ease, transform 0.18s ease;
        }
        .user-profile-menu .user-profile-menu-item:hover {
            background-color: #FFF5EE;
            color: var(--maroon);
            transform: translateX(2px);
        }
        .user-profile-menu.show {
            animation: profileDropdownEnter 0.26s cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        @keyframes profileDropdownEnter {
            from { opacity: 0; transform: translateY(-10px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        @media (prefers-reduced-motion: reduce) {
            .user-profile-menu.show { animation: none; }
        }

        .btn-ht-primary {
            position: relative;
            overflow: hidden;
            background: var(--maroon);
            color: #FFF9F2;
            border: 1px solid var(--maroon);
            border-radius: 3px;
            font-family: 'Oswald', sans-serif;
            letter-spacing: 1px;
            padding: 11px 22px;
            transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1), background-color 0.25s ease, border-color 0.25s ease, box-shadow 0.28s ease;
        }
        .btn-ht-primary::after {
            content: "";
            position: absolute;
            top: 0;
            left: -120%;
            width: 60%;
            height: 100%;
            background: linear-gradient(120deg, transparent, rgba(255, 249, 242, 0.24), transparent);
            transition: left 0.55s cubic-bezier(0.22, 1, 0.36, 1);
            pointer-events: none;
        }
        .btn-ht-primary:hover {
            background: var(--primary);
            border-color: var(--primary);
            color: #FFF9F2;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px -6px rgba(173, 58, 5, 0.45);
        }
        .btn-ht-primary:hover::after { left: 140%; }
        .btn-ht-outline {
            background: transparent;
            color: var(--maroon);
            border: 1px solid var(--maroon);
            border-radius: 3px;
            font-family: 'Oswald', sans-serif;
            letter-spacing: 1px;
            padding: 11px 22px;
            transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1), background-color 0.25s ease, box-shadow 0.28s ease;
        }
        .btn-ht-outline:hover {
            background: var(--dark);
            color: var(--maroon);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px -6px rgba(128, 0, 32, 0.2);
        }
        .btn-ht-primary:active, .btn-ht-outline:active, .btn:active { transform: translateY(0) scale(0.97); }
        .btn.is-loading { pointer-events: none; opacity: 0.82; }

        .ht-card {
            transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.35s cubic-bezier(0.22, 1, 0.36, 1), border-color 0.25s ease;
        }
        .ht-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 14px 28px -10px rgba(128, 0, 32, 0.16);
        }

        .ht-skeleton-wrap { position: relative; }
        .ht-skeleton-overlay {
            position: absolute;
            inset: 0;
            z-index: 15;
            background-color: var(--bg);
            padding: 1.25rem;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            justify-content: center;
            transition: opacity 0.4s ease, visibility 0.4s ease;
        }
        .ht-skeleton-overlay.is-loaded { opacity: 0; visibility: hidden; pointer-events: none; }
        .ht-skeleton {
            background: linear-gradient(90deg, #F3E6D5 25%, #FFF9F2 50%, #F3E6D5 75%);
            background-size: 200% 100%;
            animation: htShimmer 1.35s infinite linear;
        }
        .ht-skeleton-line { 
            height: 14px; 
            width: 100%; 
        }
        .ht-skeleton-line.short { width: 45%; }
        .ht-skeleton-line.medium { width: 72%; }
        .ht-skeleton-box { 
            height: 160px; 
            width: 100%; 
        }
        @keyframes htShimmer {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
        .form-control-ht, .form-select-ht {
            border-radius: 3px;
            border: 1px solid rgba(128,0,32,0.25);
            color: var(--maroon);
        }
        .card,
        .ht-card,
        .ht-product-card,
        .btn:not(.user-profile-trigger),
        button:not(.user-profile-trigger),
        input[type="button"],
        input[type="submit"],
        input[type="reset"],
        .form-control,
        .form-select,
        .input-group-text,
        .dropdown-menu:not(.user-profile-menu),
        .dropdown-item:not(.user-profile-menu-item),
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
        .text-muted-ht { 
            color: var(--muted) !important;
        }
        .footer-ht {
             background: var(--maroon); 
             color: var(--dark); 
        }
    </style>
    @stack('styles')
</head>
<body>
    <div class="top-bar py-2">
        <div class="container d-flex justify-content-between">
            <span>FREE SHIPPING ABOVE RP 750K</span>
            <span class="d-none d-md-inline">WEAR YOUR GAME. LIVE YOUR PASSION.</span>
            <span>MADE FOR THE CULTURE</span>
        </div>
    </div>

    <nav class="navbar navbar-expand-lg navbar-ht sticky-top py-3">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 text-decoration-none" href="{{ route('home') }}">
                <span class="brand-box">H&T</span>
                <span style="font-size: 0.65rem; font-weight: 700; color: var(--maroon); line-height: 1.1;">HOOPS &<br>THREADS.CO</span>
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu"><i class="bi bi-list fs-2"></i></button>
            <div class="collapse navbar-collapse" id="navMenu">
                <ul class="navbar-nav mx-auto gap-lg-4 text-center my-2 my-lg-0">
                    <li class="nav-item"><a class="nav-link nav-link-ht {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Home</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-ht {{ request()->routeIs('shop.catalog') && request('tab') !== 'custom' ? 'active' : '' }}" href="{{ route('shop.catalog') }}">Shop</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-ht {{ request('tab') === 'custom' ? 'active' : '' }}" href="{{ route('shop.catalog', ['tab' => 'custom']) }}">Custom Jersey</a></li>
                    @auth
                        <li class="nav-item"><a class="nav-link nav-link-ht {{ request()->routeIs('shop.my-orders') ? 'active' : '' }}" href="{{ route('shop.my-orders') }}">Pesanan Saya</a></li>
                    @endauth
                </ul>
                <div class="d-flex align-items-center justify-content-center gap-2">
                    @auth
                        <a href="{{ route('shop.cart') }}" class="btn btn-sm btn-ht-outline py-1 px-2 position-relative">
                            <i class="bi bi-bag"></i>
                            <span class="badge bg-danger rounded-pill">{{ count(session('cart', [])) }}</span>
                        </a>
                        @if(Auth::user()->isAdmin())
                            <a href="{{ Auth::user()->isOwner() ? route('admin.dashboard') : route('admin.orders') }}" class="btn btn-sm btn-warning rounded-0 fw-bold">
                                {{ Auth::user()->isOwner() ? 'Pemilik' : 'Staf' }}
                            </a>
                        @endif
                        <div class="dropdown">
                            <button class="btn btn-sm btn-ht-outline py-1 px-3 d-flex align-items-center gap-2 dropdown-toggle user-profile-trigger"
                                    type="button" id="userProfileDropdown" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false"
                                    aria-label="Profil {{ Auth::user()->name }}">
                                @if(Auth::user()->profile_photo_path)
                                    <img src="{{ asset('storage/' . Auth::user()->profile_photo_path) }}" alt="" class="rounded-circle" style="width: 24px; height: 24px; object-fit: cover;">
                                @else
                                    <i class="bi bi-person-circle"></i>
                                @endif
                                <span class="d-none d-md-inline">{{ Auth::user()->name }}</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end user-profile-menu" aria-labelledby="userProfileDropdown">
                                <li><span class="dropdown-item-text fw-bold">{{ Auth::user()->name }}</span></li>
                                <li><span class="dropdown-item-text small text-muted pt-0">{{ Auth::user()->email }}</span></li>
                                <li><hr class="dropdown-divider my-1"></li>
                                <li><a class="dropdown-item user-profile-menu-item" href="{{ route('profile.edit') }}"><i class="bi bi-person-gear me-2"></i>Edit Profil</a></li>
                                <li class="px-2 py-2">
                                    <form action="{{ route('logout') }}" method="POST" class="m-0 d-flex justify-content-center">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-ht-primary py-1 px-3 w-100">Logout</button>
                                    </form>
                                </li>
                                <li><span class="dropdown-item-text small text-muted pb-1"><span class="badge bg-light text-dark border rounded-pill px-2">{{ Auth::user()->isAdmin() ? 'Administrator' : 'Customer' }}</span></span></li>
                            </ul>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-sm btn-ht-outline py-1 px-3">Login</a>
                        <a href="{{ route('register') }}" class="btn btn-sm btn-ht-primary py-1 px-3">Daftar</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <main>@yield('content')</main>

    <footer class="footer-ht py-4 mt-auto">
        <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
            <div>
                <span class="border border-light px-2 py-1 fw-bold font-display me-2">H&T</span>
                <span class="small">HOOPS & THREADS.CO — Courtside Sportswear & Custom Atelier</span>
            </div>
            <div class="small opacity-75">© {{ date('Y') }} Kelomppok 5 TUBES PAW</div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js"></script>
    <script>
        const swalBS = Swal.mixin({ customClass: { confirmButton: "btn btn-success ms-2", cancelButton: "btn btn-danger" }, buttonsStyling: false });
        @if(session('success')) swalBS.fire({ title: "Berhasil!", text: "{{ session('success') }}", icon: "success" }); @endif
        @if(session('error')) swalBS.fire({ title: "Perhatian!", text: "{{ session('error') }}", icon: "error" }); @endif
        @if($errors->any() && !request()->routeIs('login')) swalBS.fire({ title: "Cek Form!", html: `{!! '<ul class="text-start small mb-0">' . implode('', $errors->all('<li>:message</li>')) . '</ul>' !!}`, icon: "error" }); @endif

        document.addEventListener('DOMContentLoaded', () => {
            const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            // 1. Skeleton Loading Shimmer reveal
            const skeletonOverlays = document.querySelectorAll('.ht-skeleton-overlay');
            const hideSkeletons = () => {
                setTimeout(() => skeletonOverlays.forEach(el => el.classList.add('is-loaded')), 240);
            };
            if (document.fonts && document.fonts.ready) {
                document.fonts.ready.then(hideSkeletons);
            } else {
                hideSkeletons();
            }

            window.htFlashShimmer = (wrapper, duration = 220) => {
                const overlay = wrapper?.querySelector('.ht-skeleton-overlay');
                if (!overlay) return;
                overlay.classList.remove('is-loaded');
                setTimeout(() => overlay.classList.add('is-loaded'), duration);
            };

            // 2. Button submit loading state
            document.querySelectorAll('form').forEach(form => {
                form.addEventListener('submit', () => {
                    const btn = form.querySelector('button[type="submit"]');
                    if (btn && !btn.classList.contains('no-loading')) {
                        btn.classList.add('is-loading');
                    }
                });
            });

            if (prefersReduced || typeof gsap === 'undefined') return;
            gsap.registerPlugin(ScrollTrigger);

            // 3. Hero & Header Stagger Entrance
            document.querySelectorAll('.gs-hero-stagger').forEach(container => {
                gsap.from(container.children, {
                    y: 22,
                    opacity: 0,
                    duration: 0.65,
                    stagger: 0.08,
                    ease: 'power3.out',
                    clearProps: 'transform,opacity'
                });
            });

            // 4. ScrollTrigger Reveal
            gsap.utils.toArray('.gs-reveal').forEach(el => {
                gsap.from(el, {
                    y: 26,
                    opacity: 0,
                    duration: 0.6,
                    ease: 'power2.out',
                    clearProps: 'transform,opacity',
                    scrollTrigger: { trigger: el, start: 'top 88%', once: true }
                });
            });

            // 5. ScrollTrigger Stagger Groups
            gsap.utils.toArray('.gs-stagger-group').forEach(group => {
                const items = group.querySelectorAll('.gs-stagger-item');
                if (!items.length) return;
                gsap.from(items, {
                    y: 20,
                    opacity: 0,
                    duration: 0.5,
                    stagger: 0.06,
                    ease: 'power2.out',
                    clearProps: 'transform,opacity',
                    scrollTrigger: { trigger: group, start: 'top 88%', once: true }
                });
            });
        });
    </script>
    @stack('scripts')
</body>
</html>