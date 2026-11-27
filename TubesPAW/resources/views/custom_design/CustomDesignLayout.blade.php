<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Custom Jersey | Hoops & Threads')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #AD3A05;
            --secondary: #E45742;
            --dark: #F3E6D5;
            --bg-cream: #FFF9F2;
            --text-maroon: #800020;
            --muted: #6B4A50;
        }
        html, html.lenis, html.lenis body {
            height: auto;
        }
        .lenis.lenis-smooth {
            scroll-behavior: auto !important;
        }
        .lenis.lenis-smooth [data-lenis-prevent] {
            overscroll-behavior: contain;
        }
        body {
            background-color: var(--bg-cream);
            color: var(--text-maroon);
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        h1, h2, h3, .font-display {
            font-family: 'Oswald', sans-serif;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .top-promo-bar {
            background-color: var(--text-maroon);
            color: #FFF9F2;
            font-size: 0.72rem;
            letter-spacing: 1px;
            font-weight: 600;
        }
        .navbar-ht {
            background-color: var(--bg-cream);
            border-bottom: 1px solid rgba(128, 0, 32, 0.12);
        }
        .brand-box {
            border: 2px solid var(--text-maroon);
            padding: 4px 8px;
            font-family: 'Oswald', sans-serif;
            font-weight: 700;
            color: var(--text-maroon);
            line-height: 1;
        }
        .nav-link-ht {
            color: var(--text-maroon);
            font-size: 0.8rem;
            font-weight: 600;
            letter-spacing: 0.8px;
            text-transform: uppercase;
        }
        .nav-link-ht.active {
            border-bottom: 2px solid var(--primary);
            color: var(--primary);
        }
        .hero-section {
            background-color: var(--dark);
            border-bottom: 1px solid rgba(128, 0, 32, 0.1);
        }
        .text-muted-ht {
            color: var(--muted) !important;
        }
        .btn-ht-primary {
            position: relative;
            overflow: hidden;
            background-color: var(--text-maroon);
            color: #FFF9F2;
            border: 1px solid var(--text-maroon);
            border-radius: 0;
            font-family: 'Oswald', sans-serif;
            letter-spacing: 1px;
            padding: 12px 24px;
            transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1), background-color 0.25s ease, border-color 0.25s ease, box-shadow 0.28s ease;
        }
        .btn-ht-primary::after {
            content: "";
            position: absolute;
            top: 0;
            left: -120%;
            width: 60%;
            height: 100%;
            background: linear-gradient(120deg, transparent, rgba(255, 249, 242, 0.22), transparent);
            transition: left 0.55s cubic-bezier(0.22, 1, 0.36, 1);
            pointer-events: none;
        }
        .btn-ht-primary:hover {
            background-color: var(--primary);
            border-color: var(--primary);
            color: #FFF9F2;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px -6px rgba(173, 58, 5, 0.45);
        }
        .btn-ht-primary:hover::after {
            left: 140%;
        }
        .btn-ht-primary:active, .btn-ht-outline:active {
            transform: translateY(0) scale(0.97);
        }
        .btn-ht-outline {
            background-color: transparent;
            color: var(--text-maroon);
            border: 1px solid var(--text-maroon);
            border-radius: 0;
            font-family: 'Oswald', sans-serif;
            letter-spacing: 1px;
            padding: 12px 24px;
            transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1), background-color 0.25s ease, box-shadow 0.28s ease;
        }
        .btn-ht-outline:hover {
            background-color: var(--dark);
            color: var(--text-maroon);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px -6px rgba(128, 0, 32, 0.2);
        }
        .btn.is-loading {
            pointer-events: none;
            opacity: 0.85;
        }

        /* Hover Card Animation */
        .ht-card {
            transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.35s cubic-bezier(0.22, 1, 0.36, 1), border-color 0.25s ease;
        }
        .ht-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 14px 28px -10px rgba(128, 0, 32, 0.16);
        }

        /* Skeleton Loading Shimmer */
        .ht-skeleton-wrap {
            position: relative;
        }
        .ht-skeleton-overlay {
            position: absolute;
            inset: 0;
            z-index: 15;
            background-color: var(--bg-cream);
            padding: 1.25rem;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            justify-content: center;
            transition: opacity 0.4s ease, visibility 0.4s ease;
        }
        .ht-skeleton-overlay.is-loaded {
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
        }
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
            background-color: #FFFFFF;
            border: 1px solid rgba(128, 0, 32, 0.25);
            border-radius: 0;
            color: var(--text-maroon);
            padding: 10px 14px;
        }
        .form-control-ht:focus, .form-select-ht:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.2rem rgba(173, 58, 5, 0.15);
        }
        .section-number {
            color: var(--secondary);
            font-family: 'Oswald', sans-serif;
            font-size: 0.95rem;
            margin-right: 6px;
        }
        .footer-ht {
            background-color: var(--text-maroon);
            color: #F3E6D5;
        }
    </style>
    @stack('styles')
</head>
<body>
    <div class="top-promo-bar py-2">
        <div class="container d-flex justify-content-between align-items-center">
            <span>FREE SHIPPING ABOVE RP 750K</span>
            <span class="d-none d-md-inline">WEAR YOUR GAME. LIVE YOUR PASSION.</span>
            <span>MADE FOR THE CULTURE</span>
        </div>
    </div>

    <nav class="navbar navbar-expand-lg navbar-ht sticky-top py-3">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 text-decoration-none" href="{{ route('custom-design.create') }}">
                <span class="brand-box">H&T</span>
                <span style="font-size: 0.65rem; font-weight: 700; color: var(--text-maroon); line-height: 1.1;">HOOPS &<br>THREADS.CO</span>
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <i class="bi bi-list fs-2" style="color: var(--text-maroon);"></i>
            </button>
            <div class="collapse navbar-collapse justify-content-between" id="navbarNav">
                <ul class="navbar-nav mx-auto gap-lg-4 text-center my-2 my-lg-0">
                    <li class="nav-item">
                        <a class="nav-link nav-link-ht {{ request()->routeIs('custom-design.create') ? 'active' : '' }}" href="{{ route('custom-design.create') }}">Custom Jersey</a>
                    </li>
                    @auth
                        @if(Auth::user()->isAdmin())
                            <li class="nav-item"><a class="nav-link nav-link-ht" href="{{ route('custom-design.admin.index') }}">Dashboard Admin</a></li>
                        @else
                            <li class="nav-item">
                                <a class="nav-link nav-link-ht {{ request()->routeIs('custom-design.my-orders') ? 'active' : '' }}" href="{{ route('custom-design.my-orders') }}">Pesanan Saya</a>
                            </li>
                        @endif
                    @endauth
                </ul>

                <div class="d-flex align-items-center justify-content-center gap-2">
                    @guest
                        <a href="{{ route('login') }}" class="btn btn-sm btn-ht-outline py-1 px-3">LOGIN</a>
                        <a href="{{ route('custom-design.register') }}" class="btn btn-sm btn-ht-primary py-1 px-3">DAFTAR</a>
                    @else
                        <span class="small fw-bold me-2">Halo, {{ Auth::user()->name }}</span>
                        <form action="{{ route('custom-design.logout') }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-ht-outline py-1 px-3">LOGOUT</button>
                        </form>
                    @endguest
                </div>
            </div>
        </div>
    </nav>

    <main>
        @yield('content')
    </main>

    <footer class="footer-ht py-5 mt-5">
        <div class="container">
            <div class="row gy-4">
                <div class="col-md-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="border border-light px-2 py-1 fw-bold font-display">H&T</span>
                        <span class="small fw-bold">HOOPS & THREADS.CO</span>
                    </div>
                    <p class="small opacity-75">Independent sportswear for people who carry the game everywhere they go.</p>
                </div>
                <div class="col-6 col-md-2">
                    <h6 class="font-display mb-3">EXPLORE</h6>
                    <ul class="list-unstyled small opacity-75">
                        <li class="mb-1">Shop all</li>
                        <li class="mb-1">Jerseys</li>
                        <li class="mb-1">Custom jersey</li>
                    </ul>
                </div>
                <div class="col-6 col-md-2">
                    <h6 class="font-display mb-3">HELP</h6>
                    <ul class="list-unstyled small opacity-75">
                        <li class="mb-1">Contact</li>
                        <li class="mb-1">Track order</li>
                        <li class="mb-1">Size guide</li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h6 class="font-display mb-3">STAY IN THE GAME</h6>
                    <p class="small opacity-75">Get new drops, access, and members-only offers.</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/lenis@1.1.18/dist/lenis.min.js"></script>
    <script>
        const swalWithBootstrapButtons = Swal.mixin({
            customClass: {
                confirmButton: "btn btn-success ms-2",
                cancelButton: "btn btn-danger"
            },
            buttonsStyling: false
        });

        @if(session('success'))
            swalWithBootstrapButtons.fire({ title: "Berhasil!", text: "{{ session('success') }}", icon: "success", confirmButtonText: "OK" });
        @endif
        @if(session('error'))
            swalWithBootstrapButtons.fire({ title: "Perhatian!", text: "{{ session('error') }}", icon: "error", confirmButtonText: "Tutup" });
        @endif
        @if($errors->any())
            swalWithBootstrapButtons.fire({
                title: "Periksa Kembali Form!",
                html: `{!! '<ul class="text-start small mb-0">' . implode('', $errors->all('<li>:message</li>')) . '</ul>' !!}`,
                icon: "error",
                confirmButtonText: "OK"
            });
        @endif

        document.addEventListener('DOMContentLoaded', () => {
            const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            // 1. Skeleton Loading Shimmer reveal
            const skeletonOverlays = document.querySelectorAll('.ht-skeleton-overlay');
            const hideSkeletons = () => {
                setTimeout(() => {
                    skeletonOverlays.forEach(el => el.classList.add('is-loaded'));
                }, 260);
            };
            if (document.fonts && document.fonts.ready) {
                document.fonts.ready.then(hideSkeletons);
            } else {
                hideSkeletons();
            }

            // Helper untuk memicu shimmer ulang saat interaksi dinamis (misal ganti template)
            window.htFlashShimmer = (wrapper, duration = 240) => {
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

            // 3. Lenis Smooth Scroll + sync ke GSAP ScrollTrigger
            if (typeof Lenis !== 'undefined') {
                const lenis = new Lenis({
                    lerp: 0.18,
                    wheelMultiplier: 1,
                    smoothWheel: true
                });
                lenis.on('scroll', ScrollTrigger.update);
                function raf(time) {
                    lenis.raf(time);
                    requestAnimationFrame(raf);
                }
                requestAnimationFrame(raf);
                window.htLenis = lenis;
            }

            // 4. Hero & Header Stagger Entrance
            document.querySelectorAll('.gs-hero-stagger').forEach(container => {
                gsap.from(container.children, {
                    y: 24,
                    opacity: 0,
                    duration: 0.7,
                    stagger: 0.08,
                    ease: 'power3.out',
                    clearProps: 'transform,opacity'
                });
            });

            // 5. ScrollTrigger Reveal Sections
            gsap.utils.toArray('.gs-reveal').forEach(el => {
                gsap.from(el, {
                    y: 28,
                    opacity: 0,
                    duration: 0.65,
                    ease: 'power2.out',
                    clearProps: 'transform,opacity',
                    scrollTrigger: {
                        trigger: el,
                        start: 'top 88%',
                        once: true
                    }
                });
            });

            // 6. ScrollTrigger Stagger Groups (cards / table rows)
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
                    scrollTrigger: {
                        trigger: group,
                        start: 'top 88%',
                        once: true
                    }
                });
            });
        });
    </script>
    @stack('scripts')
</body>
</html>