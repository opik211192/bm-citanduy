<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('webgis.app_name') }} — {{ config('webgis.app_full_name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('img/citanduy.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <link rel="stylesheet" href="{{ asset('css/notifikasi.css') }}?v={{ filemtime(public_path('css/notifikasi.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/webgis.css') }}?v={{ filemtime(public_path('css/webgis.css')) }}">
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
