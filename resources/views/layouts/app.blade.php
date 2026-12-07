<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Admin') — {{ config('webgis.app_name') }}</title>

    {{--
    <!-- Scripts -->
    <script src="{{ asset('js/app.js') }}" defer></script> --}}

    <!-- Fonts -->
    <link rel="dns-prefetch" href="//fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css?family=Nunito" rel="stylesheet">


    <!-- Styles -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    {{--
    <link href="{{ asset('css/app.css') }}" rel="stylesheet"> --}}

    <link rel="stylesheet" href="{{ asset('css/adminlte.css') }}">
    <link rel="stylesheet" href="{{ asset('css/datatables.min.css') }}">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .main-sidebar {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            height: 100vh !important;
            min-height: 100vh !important;
            overflow: hidden !important;
            z-index: 1038 !important;
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/notifikasi.css') }}?v={{ filemtime(public_path('css/notifikasi.css')) }}">
    @stack('styles')
</head>

<body class="hold-transition sidebar-mini">
    <div class="wrapper">

        <!-- Main Header -->
        <nav class="main-header navbar navbar-expand navbar-white navbar-light">
            <!-- Left navbar links -->
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" data-widget="pushmenu" href="#"><i class="fas fa-bars"></i></a>
                </li>
            </ul>

            <!-- Right navbar links -->
            @php
                $adUser = Auth::user();
                $adPeran = $adUser->getRoleNames()->first() ?? 'Pengguna';
            @endphp
            <ul class="navbar-nav ml-auto align-items-center">
                <li class="nav-item">
                    @include('partials.notif-bell', ['tema' => 'terang'])
                </li>
                <li class="nav-item d-none d-sm-block">
                    <div class="ad-user">
                        <span class="ad-avatar">{{ strtoupper(mb_substr($adUser->name, 0, 1)) }}</span>
                        <span class="ad-user-text">
                            <b>{{ $adUser->name }}</b>
                            <small>{{ $adPeran }}{{ $adUser->unit ? ' · ' . \Illuminate\Support\Str::limit($adUser->unit->nama, 28) : '' }}</small>
                        </span>
                    </div>
                </li>
                <li class="nav-item">
                    <a class="nav-link ad-logout" href="{{ route('logout') }}" title="Keluar" onclick="event.preventDefault();
                        document.getElementById('logout-form').submit();">
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                        @csrf
                    </form>
                </li>
            </ul>
        </nav>
        <!-- /.main-header -->

        <!-- Sidebar -->
        {{-- <aside class="main-sidebar sidebar-dark-primary elevation-4"> --}}
            <aside class="main-sidebar sidebar-light-primary">
                <!-- Brand Logo -->
                <a href="{{ route('home') }}" class="brand-link" title="Buka peta">
                    <span class="ad-brand-logo"><img src="{{ asset('img/citanduy.png') }}" alt="Logo BBWS Citanduy"></span>
                    <span class="ad-brand-text">
                        <b>{{ config('webgis.app_name') }}</b>
                        <small>Panel Admin</small>
                    </span>
                </a>

                <!-- Sidebar -->
                <div class="sidebar">
                    <!-- Sidebar Menu -->
                    <nav class="mt-2">
                        <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu"
                            data-accordion="false">

                            <!-- Home -->
                            <li class="nav-item">
                                <a href="{{ route('home') }}"
                                    class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-home"></i>
                                    <p>Home</p>
                                </a>
                            </li>

                            <!-- Dashboard -->
                            @can('view dashboard')
                            <li class="nav-item">
                                <a href="{{ route('dashboard') }}"
                                    class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-tachometer-alt"></i>
                                    <p>Dashboard</p>
                                </a>
                            </li>
                            @endcan

                            <!-- ================= Data Aset ================= -->
                            @canany(['view infrastruktur', 'view airbaku', 'manage das', 'view benchmark'])
                            @php $menuAsetAktif = request()->routeIs('aset.*', 'airbaku.*', 'batas-das.*', 'bm.*', 'benchmark.*'); @endphp
                            <li class="nav-item {{ $menuAsetAktif ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $menuAsetAktif ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-layer-group"></i>
                                    <p>
                                        Data Aset
                                        <i class="right fas fa-angle-left"></i>
                                    </p>
                                </a>

                                <ul class="nav nav-treeview">
                                    @can('view infrastruktur')
                                    <li class="nav-item">
                                        <a href="{{ route('aset.index') }}"
                                            class="nav-link {{ request()->routeIs('aset.*') ? 'active' : '' }}">
                                            <i class="fas fa-building nav-icon"></i>
                                            <p>Infrastruktur</p>
                                        </a>
                                    </li>
                                    @endcan

                                    @can('view airbaku')
                                    <li class="nav-item">
                                        <a href="{{ route('airbaku.index') }}"
                                            class="nav-link {{ request()->routeIs('airbaku.*') ? 'active' : '' }}">
                                            <i class="fas fa-tint nav-icon"></i>
                                            <p>Air Baku (SIATAB)</p>
                                        </a>
                                    </li>
                                    @endcan

                                    @can('manage das')
                                    <li class="nav-item">
                                        <a href="{{ route('batas-das.index') }}"
                                            class="nav-link {{ request()->routeIs('batas-das.*') ? 'active' : '' }}">
                                            <i class="fas fa-water nav-icon"></i>
                                            <p>Data DAS</p>
                                        </a>
                                    </li>
                                    @endcan

                                    @can('view benchmark')
                                    <li class="nav-item">
                                        <a href="{{ route('bm.index') }}"
                                            class="nav-link {{ request()->routeIs('bm.*', 'benchmark.*') ? 'active' : '' }}">
                                            <i class="fas fa-map-marked-alt nav-icon"></i>
                                            <p>Benchmark</p>
                                        </a>
                                    </li>
                                    @endcan
                                </ul>
                            </li>
                            @endcanany

                            <!-- ================= Data Bencana ================= -->
                            @canany(['view laporan bencana', 'create laporan bencana'])
                            @php
                                $menuBencanaAktif = request()->routeIs('bencana.admin.*', 'bencana.lapor');
                                $bencanaMenunggu = auth()->user()->can('view laporan bencana')
                                    ? \App\Models\LaporanBencana::where('status', 'menunggu')->count()
                                    : 0;
                            @endphp
                            <li class="nav-item {{ $menuBencanaAktif ? 'menu-open' : '' }} {{ $bencanaMenunggu ? 'has-alert' : '' }}" data-live-alert="bencana-menunggu">
                                <a href="#" class="nav-link {{ $menuBencanaAktif ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-house-flood-water"></i>
                                    <p>
                                        Data Bencana
                                        <i class="right fas fa-angle-left"></i>
                                        <span class="right badge badge-danger" title="Laporan menunggu verifikasi"
                                            data-live-count="bencana-menunggu" @if (!$bencanaMenunggu) hidden @endif>{{ $bencanaMenunggu }}</span>
                                    </p>
                                </a>

                                <ul class="nav nav-treeview">
                                    @can('view laporan bencana')
                                    <li class="nav-item">
                                        <a href="{{ route('bencana.admin.index') }}"
                                            class="nav-link {{ request()->routeIs('bencana.admin.*') ? 'active' : '' }}">
                                            <i class="fas fa-clipboard-list nav-icon"></i>
                                            <p>
                                                Laporan Bencana
                                                <span class="right badge badge-danger" data-live-count="bencana-menunggu"
                                                    @if (!$bencanaMenunggu) hidden @endif>{{ $bencanaMenunggu }}</span>
                                            </p>
                                        </a>
                                    </li>
                                    @endcan

                                    @can('create laporan bencana')
                                    <li class="nav-item">
                                        <a href="{{ route('bencana.lapor') }}"
                                            class="nav-link {{ request()->routeIs('bencana.lapor') ? 'active' : '' }}">
                                            <i class="fas fa-camera nav-icon"></i>
                                            <p>Lapor Bencana</p>
                                        </a>
                                    </li>
                                    @endcan
                                </ul>
                            </li>
                            @endcanany

                            <!-- Manajemen User -->
                            @canany(['manage users', 'manage roles'])
                            @php $menuUserAktif = request()->is('users*') || request()->is('roles*') || request()->is('hak-akses*'); @endphp
                            <li class="nav-item {{ $menuUserAktif ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $menuUserAktif ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-users-cog"></i>
                                    <p>
                                        Manajemen User
                                        <i class="right fas fa-angle-left"></i>
                                    </p>
                                </a>

                                <ul class="nav nav-treeview">
                                    @can('manage users')
                                    <li class="nav-item">
                                        <a href="{{ route('users.index') }}"
                                            class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                                            <i class="fas fa-user nav-icon"></i>
                                            <p>Data User</p>
                                        </a>
                                    </li>
                                    @endcan

                                    @can('manage roles')
                                    <li class="nav-item">
                                        <a href="{{ route('hak-akses.index') }}"
                                            class="nav-link {{ request()->routeIs('hak-akses.*') ? 'active' : '' }}">
                                            <i class="fas fa-key nav-icon"></i>
                                            <p>Hak Akses</p>
                                        </a>
                                    </li>

                                    <li class="nav-item">
                                        <a href="{{ route('roles.index') }}"
                                            class="nav-link {{ request()->routeIs('roles.*') ? 'active' : '' }}">
                                            <i class="fas fa-user-shield nav-icon"></i>
                                            <p>Role & Permission</p>
                                        </a>
                                    </li>
                                    @endcan
                                </ul>
                            </li>
                            @endcanany

                        </ul>
                    </nav>
                </div>
                <!-- /.sidebar -->
                <div class="ad-sidebar-user">
                    <span class="ad-avatar">{{ strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</span>
                    <span class="ad-user-text">
                        <b>{{ Auth::user()->name }}</b>
                        <small>{{ Auth::user()->getRoleNames()->first() ?? 'Pengguna' }}</small>
                    </span>
                </div>
            </aside>
            <!-- /.main-sidebar -->

            <!-- Content Wrapper. Contains page content -->
            <div class="content-wrapper pt-4 pb-2">
                <!-- Main content -->
                <section class="content">

                    @yield('content')
                    <div class="row"></div>
                </section>
                <!-- /.content -->
            </div>
            <!-- /.content-wrapper -->

            <!-- Main Footer -->
            <footer class="main-footer">
                &copy; {{ date('Y') }} <a href="{{ route('home') }}">{{ config('webgis.app_name') }}</a>
                · {{ config('webgis.app_full_name') }}
            </footer>
    </div>

    <script src="{{ asset('js/jquery.js') }}"></script>
    <script src="{{ asset('js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('js/adminlte.min.js') }}"></script>
    <script src="{{ asset('js/datatables.min.js') }}"></script>
    <script src="{{ asset('js/UTMLatLng.js') }}"></script>
    <script src="{{ asset('js/notifikasi.js') }}?v={{ filemtime(public_path('js/notifikasi.js')) }}"></script>
    @stack('scripts')
</body>

</html>