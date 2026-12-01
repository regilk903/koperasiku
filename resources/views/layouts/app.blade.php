<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'KoperasiKu') | KoperasiKu</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <style>
        :root {
            --kop-navy: #0f1f3d;
            --kop-navy-2: #1b2a4a;
            --kop-accent: #2563eb;
            --kop-accent-2: #3b82f6;
            --kop-bg: #f1f5f9;
            --kop-text: #0f172a;
            --kop-muted: #64748b;
            --kop-line: #e2e8f0;
        }

        body, h1, h2, h3, h4, h5, h6, .nav-link, .btn, .form-control, .table {
            font-family: 'Inter', 'Source Sans Pro', -apple-system, 'Segoe UI', sans-serif;
        }
        .content-wrapper { background: var(--kop-bg) !important; }
        .content-header h1 { font-weight: 700; font-size: 1.6rem; color: var(--kop-text); }
        .breadcrumb { background: transparent; }

        /* ===== Sidebar ===== */
        .main-sidebar, .sidebar-dark-primary {
            background: linear-gradient(180deg, var(--kop-navy) 0%, var(--kop-navy-2) 100%) !important;
        }
        .main-sidebar .brand-link {
            border-bottom: 1px solid rgba(255,255,255,.08);
            padding: 1rem .5rem;
            font-size: 1.15rem;
        }
        .main-sidebar .brand-link .fa-landmark { color: var(--kop-accent-2); }
        .user-panel { border-bottom: 1px solid rgba(255,255,255,.08) !important; }
        .sidebar { overflow-x: hidden; }
        .nav-sidebar .nav-header {
            color: #7f93b8; font-size: .68rem; font-weight: 700;
            letter-spacing: .1em; padding: 1rem 1rem .35rem;
        }
        .nav-sidebar .nav-link {
            border-radius: 10px !important;
            margin: 2px 0;
            color: #c3cfe6;
            transition: background .15s ease, color .15s ease;
        }
        .nav-sidebar .nav-link:hover {
            background: rgba(255,255,255,.08) !important;
            color: #fff !important;
        }
        .sidebar-dark-primary .nav-sidebar > .nav-item > .nav-link.active {
            background: linear-gradient(90deg, var(--kop-accent), var(--kop-accent-2)) !important;
            color: #fff !important;
            box-shadow: 0 4px 14px rgba(37, 99, 235, .4);
        }

        /* Submenu (Laporan) */
        .sidebar-dark-primary .nav-sidebar > .nav-item.menu-open > .nav-link {
            background: rgba(255,255,255,.06);
            color: #fff;
        }
        .nav-sidebar .nav-treeview { padding-left: .6rem; }
        .nav-sidebar .nav-treeview > .nav-item > .nav-link { color: #aebbd6; font-size: .92rem; }
        .nav-sidebar .nav-treeview > .nav-item > .nav-link .nav-icon { font-size: .6rem; }
        .sidebar-dark-primary .nav-sidebar .nav-treeview > .nav-item > .nav-link.active {
            background: rgba(59,130,246,.25) !important;
            color: #fff !important;
            box-shadow: none;
        }

        /* ===== Navbar atas ===== */
        .main-header.navbar {
            border-bottom: 1px solid var(--kop-line);
            box-shadow: 0 1px 8px rgba(15, 23, 42, .05);
        }

        /* ===== Kartu ===== */
        .card {
            border: 0;
            border-radius: 14px;
            box-shadow: 0 1px 3px rgba(15,23,42,.06), 0 8px 24px rgba(15,23,42,.05);
        }
        .card-header {
            background: transparent;
            border-bottom: 1px solid #eef2f7;
            padding: 1rem 1.25rem;
        }
        .card-header .card-title { font-weight: 600; color: var(--kop-text); }
        .card-body { padding: 1.25rem; }
        .card-body.p-0 { padding: 0 !important; }
        .card-footer { background: transparent; border-top: 1px solid #eef2f7; }
        .card-outline { overflow: hidden; }

        /* ===== Kotak statistik (dashboard) ===== */
        .small-box {
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 6px 20px rgba(15,23,42,.12);
            transition: transform .2s ease, box-shadow .2s ease;
        }
        .small-box:hover { transform: translateY(-4px); box-shadow: 0 12px 28px rgba(15,23,42,.18); }
        .small-box .icon { z-index: 0; }
        .small-box .icon > i,
        .small-box .icon > i.fas,
        .small-box .icon > i.fa {
            font-size: 52px !important;
            top: 24px !important;
            right: 14px !important;
            color: rgba(255,255,255,.42);
            opacity: 1;
        }
        .small-box .inner { position: relative; z-index: 2; }
        .small-box:hover .icon > i { color: rgba(255,255,255,.6); }
        .small-box > .small-box-footer { background: rgba(0,0,0,.12); }
        .small-box.bg-info    { background: linear-gradient(135deg, #06b6d4, #0e7490) !important; }
        .small-box.bg-success { background: linear-gradient(135deg, #22c55e, #15803d) !important; }
        .small-box.bg-primary { background: linear-gradient(135deg, #3b82f6, #1d4ed8) !important; }
        .small-box.bg-danger  { background: linear-gradient(135deg, #f43f5e, #be123c) !important; }
        .small-box.bg-teal    { background: linear-gradient(135deg, #2dd4bf, #0f766e) !important; }
        .small-box.bg-warning { background: linear-gradient(135deg, #fbbf24, #d97706) !important; color: #1f2937 !important; }
        .small-box.bg-warning .inner h3, .small-box.bg-warning .inner p { color: #1f2937 !important; }
        .small-box.bg-warning .icon > i { color: rgba(31,41,55,.3); }

        /* ===== Tabel ===== */
        .table thead th {
            background: #f8fafc;
            color: #475569;
            font-size: .74rem;
            text-transform: uppercase;
            letter-spacing: .05em;
            border-bottom: 2px solid var(--kop-line);
            border-top: 0;
            white-space: nowrap;
        }
        .table td { vertical-align: middle; border-color: #eef2f7; }
        .table-striped tbody tr:nth-of-type(odd) { background-color: #fafbfd; }
        .table-hover tbody tr:hover { background-color: #eef4ff; }

        /* ===== Tombol, input, badge ===== */
        .btn { border-radius: 8px; font-weight: 500; transition: all .15s ease; }
        .btn:hover { transform: translateY(-1px); }
        .btn-sm { border-radius: 6px; }
        .btn-primary { background: var(--kop-accent); border-color: var(--kop-accent); }
        .btn-primary:hover { background: #1d4ed8; border-color: #1d4ed8; }
        .form-control, .custom-select {
            border-radius: 8px;
            border-color: #dbe3ee;
        }
        .form-control:focus {
            border-color: var(--kop-accent-2);
            box-shadow: 0 0 0 .2rem rgba(59,130,246,.15);
        }
        .badge { border-radius: 999px; padding: .4em .8em; font-weight: 600; letter-spacing: .01em; }
        .alert { border: 0; border-radius: 12px; box-shadow: 0 2px 10px rgba(15,23,42,.06); }
        .page-item .page-link { border-radius: 8px; margin: 0 2px; border-color: var(--kop-line); color: var(--kop-accent); }
        .page-item.active .page-link { background: var(--kop-accent); border-color: var(--kop-accent); }
        .dropdown-menu { border: 0; border-radius: 12px; box-shadow: 0 10px 30px rgba(15,23,42,.15); }

        /* ===== Footer ===== */
        .main-footer { background: #fff; border-top: 1px solid var(--kop-line); color: var(--kop-muted); }
    </style>
    @stack('styles')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
@php
    $user = auth()->user();
    $role = $user?->role;
    $isAdmin = $role === 'admin';
    $isStaff = in_array($role, ['admin', 'pengurus'], true);
    $isUser = $role === 'user';
    $roleLabel = ['admin' => 'Admin', 'pengurus' => 'Pengurus', 'user' => 'Anggota'][$role] ?? ucfirst((string) $role);

    $menuAngsuran = Route::has('angsuran.index');
    $menuUser = $isAdmin && Route::has('users.index') && view()->exists('users.index');
    $laporanOpen = request()->routeIs('laporan.*');

    // Ganti nomor default di bawah dengan nomor WA admin Anda (format 628xxxxxxxxxx)
    $waAdminNumber = preg_replace('/[^0-9]/', '', config('services.whatsapp.admin_number', '6281234567890'));
    $waAdminText = urlencode('Halo Admin KoperasiKu, saya ingin menghubungi terkait aplikasi.');
@endphp
<div class="wrapper">

    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button" aria-label="Buka atau tutup sidebar">
                    <i class="fas fa-bars"></i>
                </a>
            </li>
        </ul>

        <ul class="navbar-nav ml-auto">
            @auth
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" data-toggle="dropdown" href="#" role="button" aria-expanded="false">
                        <i class="fas fa-user-circle mr-1"></i>
                        {{ $user->name }} ({{ $roleLabel }})
                    </a>
                    <div class="dropdown-menu dropdown-menu-right">
                        @if(Route::has('profile.edit'))
                            <a href="{{ route('profile.edit') }}" class="dropdown-item">
                                <i class="fas fa-user mr-2"></i> Profil
                            </a>
                            <div class="dropdown-divider"></div>
                        @endif
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger">
                                <i class="fas fa-sign-out-alt mr-2"></i> Logout
                            </button>
                        </form>
                    </div>
                </li>
            @endauth
        </ul>
    </nav>

    <aside class="main-sidebar sidebar-dark-primary elevation-4">
        <a href="{{ url('/') }}" class="brand-link text-center">
            <i class="fas fa-landmark ml-2 mr-1"></i>
            <span class="brand-text font-weight-light"><strong>KoperasiKu</strong></span>
        </a>

        <div class="sidebar">
            @auth
                <div class="user-panel mt-3 pb-3 mb-3 d-flex">
                    <div class="image"><i class="fas fa-user-circle fa-2x text-white"></i></div>
                    <div class="info">
                        <span class="d-block text-white font-weight-bold">{{ $user->name }}</span>
                        <small class="text-light">{{ $roleLabel }}</small>
                    </div>
                </div>
            @endauth

            <nav class="mt-2">
                <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">

                    {{-- DASHBOARD (semua role) --}}
                    <li class="nav-item">
                        <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-tachometer-alt"></i><p>Dashboard</p>
                        </a>
                    </li>

                    {{-- ADMIN DAN PENGURUS --}}
                    @if($isStaff)
                        <li class="nav-header">MANAJEMEN KOPERASI</li>
                        <li class="nav-item">
                            <a href="{{ route('anggota.index') }}" class="nav-link {{ request()->routeIs('anggota.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-users"></i><p>Data Anggota</p>
                            </a>
                        </li>

                        <li class="nav-header">TRANSAKSI KOPERASI</li>
                        <li class="nav-item">
                            <a href="{{ route('simpanan.index') }}" class="nav-link {{ request()->routeIs('simpanan.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-wallet"></i><p>Simpanan</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('pinjaman.index') }}" class="nav-link {{ request()->routeIs('pinjaman.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-hand-holding-usd"></i><p>Pinjaman</p>
                            </a>
                        </li>
                        @if($menuAngsuran)
                            <li class="nav-item">
                                <a href="{{ route('angsuran.index') }}" class="nav-link {{ request()->routeIs('angsuran.*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-money-check-alt"></i><p>Angsuran</p>
                                </a>
                            </li>
                        @endif

                        <li class="nav-header">LAPORAN</li>
                        <li class="nav-item has-treeview {{ $laporanOpen ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link">
                                <i class="nav-icon fas fa-chart-bar"></i>
                                <p>Laporan <i class="right fas fa-angle-left"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                @if(Route::has('laporan.index'))
                                    <li class="nav-item">
                                        <a href="{{ route('laporan.index') }}" class="nav-link {{ request()->routeIs('laporan.index', 'laporan.pdf', 'laporan.excel') ? 'active' : '' }}">
                                            <i class="far fa-circle nav-icon"></i><p>Laporan Umum</p>
                                        </a>
                                    </li>
                                @endif
                                @if(Route::has('laporan.pinjaman'))
                                    <li class="nav-item">
                                        <a href="{{ route('laporan.pinjaman') }}" class="nav-link {{ request()->routeIs('laporan.pinjaman*', 'laporan.kartu', 'laporan.kwitansi') ? 'active' : '' }}">
                                            <i class="far fa-circle nav-icon"></i><p>Laporan Pinjaman</p>
                                        </a>
                                    </li>
                                @endif
                                @if(Route::has('laporan.simpanan'))
                                    <li class="nav-item">
                                        <a href="{{ route('laporan.simpanan') }}" class="nav-link {{ request()->routeIs('laporan.simpanan*') ? 'active' : '' }}">
                                            <i class="far fa-circle nav-icon"></i><p>Laporan Simpanan</p>
                                        </a>
                                    </li>
                                @endif
                                @if(Route::has('laporan.angsuran'))
                                    <li class="nav-item">
                                        <a href="{{ route('laporan.angsuran') }}" class="nav-link {{ request()->routeIs('laporan.angsuran*') ? 'active' : '' }}">
                                            <i class="far fa-circle nav-icon"></i><p>Laporan Angsuran</p>
                                        </a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif

                    {{-- ADMIN SAJA --}}
                    @if($menuUser)
                        <li class="nav-header">PENGATURAN SISTEM</li>
                        <li class="nav-item">
                            <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-user-cog"></i><p>Manajemen User</p>
                            </a>
                        </li>
                    @endif

                    {{-- KONTAK & MEDIA SOSIAL --}}
                    <li class="nav-header">KONTAK &amp; MEDIA SOSIAL</li>
                    <li class="nav-item">
                        <a href="https://wa.me/{{ $waAdminNumber }}?text={{ $waAdminText }}" target="_blank" rel="noopener noreferrer" class="nav-link">
                            <i class="nav-icon fab fa-whatsapp text-success"></i>
                            <p>Whatsapp Admin</p>
                        </a>
                    </li>

                    {{-- USER / ANGGOTA --}}
                    @if($isUser && Route::has('transaksi.saya'))
                        <li class="nav-header">AREA ANGGOTA</li>
                        <li class="nav-item">
                            <a href="{{ route('transaksi.saya') }}" class="nav-link {{ request()->routeIs('transaksi.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-file-alt"></i><p>Transaksi Saya</p>
                            </a>
                        </li>
                    @endif

                </ul>
            </nav>
        </div>
    </aside>

    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">@yield('page-title', 'Dashboard')</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
                            <li class="breadcrumb-item active">@yield('page-title', 'Dashboard')</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-circle mr-1"></i> {{ session('error') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                    </div>
                @endif

                @yield('content')
            </div>
        </section>
    </div>

    <footer class="main-footer">
        <strong>&copy; {{ date('Y') }} KoperasiKu.</strong> Sistem Informasi Koperasi Simpan Pinjam.
        <div class="float-right d-none d-sm-inline-block"><b>Versi</b> 1.0</div>
    </footer>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
@stack('scripts')
</body>
</html>