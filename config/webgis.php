<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi WebGIS (halaman Home / peta)
|--------------------------------------------------------------------------
|
| Satu sumber untuk path file GeoJSON dan warna layer. Dipakai oleh
| HomeController, GeojsonController, view home, dan dikirim ke JavaScript
| (window.WEBGIS) supaya warna di legenda dan di peta selalu sama.
|
| Semua path GeoJSON relatif terhadap folder public/.
|
*/

return [

    // Nama aplikasi (dipakai di judul halaman, topbar, login, sidebar admin)
    'app_name'      => 'SIGI Citanduy',
    'app_full_name' => 'Sistem Informasi Geospasial Citanduy',

    // Posisi & zoom awal peta
    'center' => [-7.2098686, 108.237827],
    'zoom'   => 9,

    // Basemap default (kunci dari daftar basemap di public/js/webgis/core/basemaps.js)
    'default_basemap' => 'google-satellite',

    'geojson' => [
        'batas_das' => 'geojson/das/batas_das.geojson',
        'sungai'    => 'geojson/sungai/sungai.geojson',
    ],

    // Warna titik Data Infrastruktur, kunci = jenis_aset (huruf kecil)
    'aset_colors' => [
        'embung'             => '#2563eb',
        'bendung'            => '#64748b',
        'bendungan'          => '#0891b2',
        'pengaman pantai'    => '#7c3aed',
        'pengendali sedimen' => '#b45309',
        'pengendali banjir'  => '#db2777',
        'default'            => '#334155',
    ],

    // Warna titik Air Baku, kunci = jenis_aset (huruf kecil)
    'airbaku_colors' => [
        'sumur'              => '#16a34a',
        'mata air'           => '#0d9488',
        'intake sungai'      => '#0284c7',
        'pah/absah'          => '#ca8a04',
        'tampungan air baku' => '#dc2626',
        'default'            => '#6b7280',
    ],

    // Warna garis sungai per ORDE (gradasi biru: orde besar = lebih gelap & tebal)
    'sungai_colors' => [
        1 => '#1e3a8a',
        2 => '#1d4ed8',
        3 => '#2563eb',
        4 => '#3b82f6',
        5 => '#60a5fa',
        6 => '#93c5fd',
        'default' => '#94a3b8',
    ],

    'das_color' => '#facc15',

    // Daerah Irigasi: tiap DI punya area (poligon), bangunan (titik), jaringan (garis)
    'irigasi' => [
        [
            'key'   => 'cikunten-1',
            'label' => 'Cikunten I',
            'layers' => [
                'area'     => ['file' => 'geojson/irigasi/cikunten-1/area.geojson',     'color' => '#f97316'],
                'bangunan' => ['file' => 'geojson/irigasi/cikunten-1/bangunan.geojson', 'color' => '#ef4444'],
                'jaringan' => ['file' => 'geojson/irigasi/cikunten-1/jaringan.geojson', 'color' => '#facc15'],
            ],
        ],
        [
            'key'   => 'cikunten-2',
            'label' => 'Cikunten II',
            'layers' => [
                'area'     => ['file' => 'geojson/irigasi/cikunten-2/area.geojson',     'color' => '#22c55e'],
                'bangunan' => ['file' => 'geojson/irigasi/cikunten-2/bangunan.geojson', 'color' => '#06b6d4'],
                'jaringan' => ['file' => 'geojson/irigasi/cikunten-2/jaringan.geojson', 'color' => '#a3e635'],
            ],
        ],
    ],
];
