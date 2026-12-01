<header class="gis-topbar">
    <div class="tb-left">
        <button type="button" class="tb-icon-btn" id="toggle-layer-panel" aria-expanded="true" aria-controls="layer-panel" title="Panel layer">
            <svg class="ic"><use href="#i-panel" /></svg>
        </button>
        <a href="{{ route('home') }}" class="tb-brand">
            <span class="tb-logo"><img src="{{ asset('img/citanduy.png') }}" alt="Logo BBWS Citanduy"></span>
            <span class="tb-brand-text">
                <strong>{{ config('webgis.app_name') }}</strong>
                <small>{{ config('webgis.app_full_name') }}</small>
            </span>
        </a>
    </div>

    <div class="tb-search">
        <svg class="ic tb-search-icon"><use href="#i-search" /></svg>
        <input type="search" id="search-input" placeholder="Cari data atau koordinat (lat, lng)…" autocomplete="off" spellcheck="false">
        <kbd class="tb-kbd">/</kbd>
        <button type="button" id="search-clear" class="tb-search-clear" title="Hapus" hidden>
            <svg class="ic"><use href="#i-x" /></svg>
        </button>
        <div id="search-results" class="tb-results" hidden></div>
    </div>

    <nav class="tb-right">
        @can('create laporan bencana')
            <a href="{{ route('bencana.lapor') }}" class="tb-link tb-link--lapor" title="Laporkan bencana dari lapangan">
                <svg class="ic"><use href="#i-alert" /></svg><span>Lapor Bencana</span>
            </a>
        @endcan
        @include('partials.notif-bell', ['tema' => 'gelap'])
        @can('view dashboard')
            <a href="{{ route('dashboard') }}" class="tb-link" title="Dashboard admin">
                <svg class="ic"><use href="#i-dashboard" /></svg><span>Dashboard</span>
            </a>
        @endcan
        @auth
            <div class="tb-user" title="{{ Auth::user()->name }}">
                <span class="tb-avatar">{{ strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</span>
                <span class="tb-user-name">{{ Auth::user()->name }}</span>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="tb-icon-btn" title="Keluar">
                    <svg class="ic"><use href="#i-logout" /></svg>
                </button>
            </form>
        @else
            <a href="{{ route('login') }}" class="tb-link">Masuk</a>
        @endauth
    </nav>
    <div class="tb-progress" aria-hidden="true"></div>
</header>
