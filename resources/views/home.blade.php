<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    {{-- halaman peta: cegah pinch-zoom browser di HP (yang di-zoom cukup petanya) --}}
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>{{ config('webgis.app_name') }} — {{ config('webgis.app_full_name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('img/citanduy.png') }}">

    {{-- buka koneksi lebih awal ke CDN & server citra --}}
    <link rel="preconnect" href="https://unpkg.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="preconnect" href="https://mt0.google.com">
    <link rel="preconnect" href="https://mt1.google.com">
    <link rel="preconnect" href="https://mt2.google.com">
    <link rel="preconnect" href="https://mt3.google.com">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <link rel="stylesheet" href="{{ asset('css/notifikasi.css') }}?v={{ filemtime(public_path('css/notifikasi.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/webgis.css') }}?v={{ filemtime(public_path('css/webgis.css')) }}">

    @php
        // modul peta + penanda versi (waktu file diubah) -> setelah deploy browser selalu ambil versi terbaru
        $modulPeta = collect(glob(public_path('js/webgis/*/*.js')) ?: [])
            ->mapWithKeys(fn ($f) => [asset('js/webgis/' . basename(dirname($f)) . '/' . basename($f)) => filemtime($f)]);
    @endphp
    {{-- import map: setiap "import ... from './core/x.js'" diarahkan ke URL ber-versi --}}
    <script type="importmap">
        {!! json_encode(['imports' => $modulPeta->mapWithKeys(fn ($v, $url) => [$url => $url . '?v=' . $v])->all()], JSON_UNESCAPED_SLASHES) !!}
    </script>

    {{-- semua modul peta diunduh paralel sejak awal (tanpa ini browser mengunduhnya bertahap) --}}
    <link rel="modulepreload" href="{{ asset('js/webgis/main.js') }}?v={{ $webgisVersion }}">
    @foreach ($modulPeta as $url => $versi)
        <link rel="modulepreload" href="{{ $url }}?v={{ $versi }}">
    @endforeach
</head>

<body>
    {{-- di layar kecil panel layer langsung tertutup (tanpa animasi saat halaman dibuka) --}}
    <script>
        if (window.matchMedia('(max-width: 768px)').matches) document.body.classList.add('panel-closed');
    </script>
    @include('webgis.partials.icons')
    @include('webgis.partials.topbar')

    <div class="gis-layout">
        @include('webgis.partials.layer-panel')

        <main class="gis-map-wrap">
            <div id="map" aria-label="Peta"></div>
            @include('webgis.partials.map-tools')
        </main>

        @include('webgis.partials.detail-panel')
    </div>

    @include('webgis.partials.statusbar')

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/proj4js/2.9.0/proj4.js"></script>

    {{-- Konfigurasi untuk JavaScript (sumber: config/webgis.php) --}}
    <script>
        window.WEBGIS = @json($webgis);
    </script>
    <script src="{{ asset('js/notifikasi.js') }}?v={{ filemtime(public_path('js/notifikasi.js')) }}"></script>
    <script type="module" src="{{ asset('js/webgis/main.js') }}?v={{ $webgisVersion }}"></script>
</body>

</html>
