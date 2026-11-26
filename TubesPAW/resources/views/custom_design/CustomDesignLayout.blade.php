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
            background-color: var(--text-maroon);
            color: #FFF9F2;
            border: 1px solid var(--text-maroon);
            border-radius: 0;
            font-family: 'Oswald', sans-serif;
            letter-spacing: 1px;
            padding: 12px 24px;
            transition: all 0.2s;
        }
        .btn-ht-primary:hover {
            background-color: var(--primary);
            border-color: var(--primary);
            color: #FFF9F2;
        }
        .btn-ht-outline {
            background-color: transparent;
            color: var(--text-maroon);
            border: 1px solid var(--text-maroon);
            border-radius: 0;
            font-family: 'Oswald', sans-serif;
            letter-spacing: 1px;
            padding: 12px 24px;
        }
        .btn-ht-outline:hover {
            background-color: var(--dark);
            color: var(--text-maroon);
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
    </script>
    @stack('scripts')
</body>
</html>