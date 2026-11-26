<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Panel - Custom Design | Hoops & Threads')</title>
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
            --sidebar-width: 260px;
        }
        body {
            background-color: #F8F5F1;
            color: #2B1B1E;
            font-family: 'Plus Jakarta Sans', sans-serif;
            overflow-x: hidden;
        }
        .font-display { font-family: 'Oswald', sans-serif; text-transform: uppercase; letter-spacing: 0.5px; }
        #sidebar-wrapper {
            min-height: 100vh; width: var(--sidebar-width);
            background-color: var(--text-maroon); color: #FFF9F2;
            transition: margin 0.25s ease-out; position: fixed; top: 0; left: 0; z-index: 1040;
        }
        .sidebar-brand { padding: 1.5rem 1.25rem; border-bottom: 1px solid rgba(255, 249, 242, 0.12); }
        .sidebar-heading {
            font-size: 0.7rem; text-transform: uppercase; letter-spacing: 1.2px;
            color: rgba(243, 230, 213, 0.6); padding: 1.25rem 1.25rem 0.4rem; font-weight: 700;
        }
        .sidebar-nav .nav-link {
            color: rgba(255, 249, 242, 0.85); padding: 0.7rem 1.25rem; font-size: 0.88rem;
            font-weight: 500; display: flex; align-items: center; gap: 10px;
            border-left: 4px solid transparent; transition: all 0.2s;
        }
        .sidebar-nav .nav-link:hover { background-color: rgba(255, 249, 242, 0.08); color: #FFFFFF; }
        .sidebar-nav .nav-link.active {
            background-color: rgba(173, 58, 5, 0.45); color: #FFFFFF;
            border-left-color: var(--secondary); font-weight: 600;
        }
        #page-content-wrapper {
            margin-left: var(--sidebar-width); width: calc(100% - var(--sidebar-width));
            min-height: 100vh; display: flex; flex-direction: column; transition: all 0.25s ease-out;
        }
        .admin-topbar { background-color: #FFFFFF; border-bottom: 1px solid rgba(128, 0, 32, 0.12); padding: 0.85rem 1.5rem; }
        .stat-card { background: #FFFFFF; border: 1px solid rgba(128, 0, 32, 0.12); border-left: 4px solid var(--text-maroon); padding: 1.25rem; }
        .btn-ht-primary { background-color: var(--text-maroon); color: #FFF9F2; border: 1px solid var(--text-maroon); border-radius: 0; font-weight: 600; }
        .btn-ht-primary:hover { background-color: var(--primary); border-color: var(--primary); color: #FFF9F2; }

        @media (max-width: 991.98px) {
            #sidebar-wrapper { margin-left: calc(-1 * var(--sidebar-width)); }
            body.sb-sidenav-toggled #sidebar-wrapper { margin-left: 0; }
            #page-content-wrapper { margin-left: 0; width: 100%; }
        }
    </style>
    @stack('styles')
</head>
<body>
    <aside id="sidebar-wrapper">
        <div class="sidebar-brand d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <span class="border border-light px-2 py-1 fw-bold font-display">H&T</span>
                <div>
                    <div class="fw-bold small lh-1">HOOPS & THREADS</div>
                    <span class="badge bg-warning text-dark mt-1" style="font-size: 0.6rem;">ADMIN PANEL</span>
                </div>
            </div>
            <button class="btn btn-sm text-white d-lg-none" id="sidebarClose"><i class="bi bi-x-lg"></i></button>
        </div>

        <div class="sidebar-nav">
            <div class="sidebar-heading">Main Menu</div>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('custom-design.admin.index') ? 'active' : '' }}"
                       href="{{ route('custom-design.admin.index') }}">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('custom-design.admin.orders') ? 'active' : '' }}"
                       href="{{ route('custom-design.admin.orders') }}">
                        <i class="bi bi-bag-check"></i> Pengajuan & Produksi
                    </a>
                </li>
            </ul>

            <div class="sidebar-heading">Master Data</div>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('custom-design.admin.templates*') ? 'active' : '' }}"
                       href="{{ route('custom-design.admin.templates') }}">
                        <i class="bi bi-grid-1x2"></i> Template Jersey Toko
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('custom-design.admin.customers') ? 'active' : '' }}"
                       href="{{ route('custom-design.admin.customers') }}">
                        <i class="bi bi-people"></i> Data Customer
                    </a>
                </li>
            </ul>

            <div class="sidebar-heading">Shortcut</div>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('custom-design.create') }}" target="_blank">
                        <i class="bi bi-box-arrow-up-right"></i> Lihat Halaman Web
                    </a>
                </li>
            </ul>
        </div>
    </aside>

    <div id="page-content-wrapper">
        <header class="admin-topbar d-flex justify-content-between align-items-center sticky-top">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm btn-outline-secondary d-lg-none" id="sidebarToggle">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h6 class="mb-0 fw-bold text-uppercase" style="color: var(--text-maroon);">@yield('page-title', 'Dashboard Admin')</h6>
            </div>

            <div class="d-flex align-items-center gap-3">
                <span class="small text-muted d-none d-sm-inline">
                    <i class="bi bi-person-circle me-1"></i> {{ Auth::user()->name }}
                </span>
                <form action="{{ route('custom-design.logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-0">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </button>
                </form>
            </div>
        </header>

        <main class="p-4 flex-grow-1">
            @yield('content')
        </main>

        <footer class="bg-white border-top py-3 px-4 small text-muted text-center text-md-start">
            Hoops & Threads — Custom Design Module Admin Workspace
        </footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.getElementById('sidebarToggle')?.addEventListener('click', () => {
            document.body.classList.toggle('sb-sidenav-toggled');
        });
        document.getElementById('sidebarClose')?.addEventListener('click', () => {
            document.body.classList.remove('sb-sidenav-toggled');
        });

        const swalWithBootstrapButtons = Swal.mixin({
            customClass: {
                confirmButton: "btn btn-success ms-2",
                cancelButton: "btn btn-danger"
            },
            buttonsStyling: false
        });

        @if(session('success'))
            swalWithBootstrapButtons.fire({ title: "Berhasil!", text: "{{ session('success') }}", icon: "success" });
        @endif
        @if(session('error'))
            swalWithBootstrapButtons.fire({ title: "Perhatian!", text: "{{ session('error') }}", icon: "error" });
        @endif
        @if($errors->any())
            swalWithBootstrapButtons.fire({
                title: "Validasi Gagal",
                html: `{!! '<ul class="text-start small mb-0">' . implode('', $errors->all('<li>:message</li>')) . '</ul>' !!}`,
                icon: "error"
            });
        @endif
    </script>
    @stack('scripts')
</body>
</html>