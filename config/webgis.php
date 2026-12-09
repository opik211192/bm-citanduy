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
        [
            'key'   => 'bantarheulang',
            'label' => 'Bantarheulang',
            'layers' => [
                'area'     => ['file' => 'geojson/irigasi/bantarheulang/area.geojson',     'color' => '#8b5cf6'],
                'bangunan' => ['file' => 'geojson/irigasi/bantarheulang/bangunan.geojson', 'color' => '#ec4899'],
                'jaringan' => ['file' => 'geojson/irigasi/bantarheulang/jaringan.geojson', 'color' => '#f9a8d4'],
            ],
        ],
        [
            'key'   => 'lakbok-utara',
            'label' => 'Lakbok Utara',
            'layers' => [
                'area'     => ['file' => 'geojson/irigasi/lakbok-utara/area.geojson',     'color' => '#0ea5e9'],
                'bangunan' => ['file' => 'geojson/irigasi/lakbok-utara/bangunan.geojson', 'color' => '#2563eb'],
                'jaringan' => ['file' => 'geojson/irigasi/lakbok-utara/jaringan.geojson', 'color' => '#7dd3fc'],
            ],
        ],
        [
            'key'   => 'manganti',
            'label' => 'Manganti',
            'layers' => [
                'area'     => ['file' => 'geojson/irigasi/manganti/area.geojson',     'color' => '#14b8a6'],
                'bangunan' => ['file' => 'geojson/irigasi/manganti/bangunan.geojson', 'color' => '#0f766e'],
                'jaringan' => ['file' => 'geojson/irigasi/manganti/jaringan.geojson', 'color' => '#5eead4'],
            ],
        ],
    ],

    /*
    | Layer GeoJSON tambahan (dari data Mini GIS Citanduy).
    | Tiap grup tampil sebagai satu bagian di panel layer Home.
    |   tipe     : titik | garis | area
    |   judul    : atribut untuk judul popup (atau 'judul_tetap' untuk teks tetap)
    |   sub      : atribut untuk subjudul popup (opsional)
    |   atribut  : [nama atribut => label] baris di popup
    |   satuan   : [nama atribut => satuan] (opsional)
|   interaktif: false = hanya tampilan (tanpa popup, tidak ikut pencarian, klik tembus)
    | File disiapkan dengan: python tools/geojson/siapkan.py "<folder JSON>"
    | Grup dengan 'sisip_ke' tidak tampil sendiri, tapi disisipkan ke bagian panel yang sudah ada.
    */
    'layer_tambahan' => [
        [
            'key' => 'das', 'label' => 'DAS Citanduy', 'sisip_ke' => 'das-citanduy',
            'layers' => [
                ['key' => 'ws-citanduy', 'label' => 'WS Citanduy', 'tipe' => 'area', 'warna' => '#facc15', 'garis_putus' => false,
                 // hanya batas wilayah: tidak bisa diklik, klik tembus ke layer di bawahnya
                 'interaktif' => false,
                 'file' => 'geojson/das/ws_citanduy.geojson', 'judul_tetap' => 'Wilayah Sungai Citanduy',
                 'atribut' => ['HECTARES' => 'Luas'], 'satuan' => ['HECTARES' => 'ha'], 'isi' => 0.02, 'tebal' => 2.5],
            ],
        ],
        [
            'key' => 'administrasi', 'label' => 'Administrasi',
            'layers' => [
                ['key' => 'batas-desa', 'label' => 'Batas Desa', 'tipe' => 'area', 'warna' => '#fb923c',
                 'file' => 'geojson/administrasi/batas_desa.geojson', 'judul' => 'WADMKD', 'awalan_judul' => 'Desa ',
                 'atribut' => ['WADMKC' => 'Kecamatan', 'WADMKK' => 'Kabupaten/Kota', 'WADMPR' => 'Provinsi', 'LUASWH' => 'Luas', 'KDEPUM' => 'Kode Desa'],
                 'satuan' => ['LUASWH' => 'ha'], 'isi' => 0.03, 'tebal' => 1],
            ],
        ],
        [
            'key' => 'hidrologi', 'label' => 'Hidrologi',
            'layers' => [
                ['key' => 'pos-curah-hujan', 'label' => 'Pos Curah Hujan', 'tipe' => 'titik', 'warna' => '#16a34a',
                 'file' => 'geojson/hidrologi/pos_curah_hujan.geojson', 'judul' => 'Pos', 'sub' => 'Jenis',
                 'atribut' => ['z' => 'Elevasi'], 'satuan' => ['z' => 'mdpl']],
                ['key' => 'pos-duga-air', 'label' => 'Pos Duga Air', 'tipe' => 'titik', 'warna' => '#2563eb',
                 'file' => 'geojson/hidrologi/pos_duga_air.geojson', 'judul' => 'Pos', 'sub' => 'Jenis',
                 'atribut' => ['z' => 'Elevasi'], 'satuan' => ['z' => 'mdpl']],
                ['key' => 'polygon-thiessen', 'label' => 'Polygon Thiessen', 'tipe' => 'area', 'warna' => '#fde047', 'garis_putus' => true,
                 'file' => 'geojson/hidrologi/polygon_thiessen.geojson', 'judul' => 'Name', 'sub_tetap' => 'Polygon Thiessen',
                 'atribut' => ['Nomor_Regi' => 'Nomor Register', 'Vendor_Ala' => 'Vendor Alat'], 'isi' => 0.06, 'tebal' => 1.2],
            ],
        ],
        [
            'key' => 'pengendali-banjir', 'label' => 'Pengendali Banjir & Sedimen',
            'layers' => [
                ['key' => 'tanggul', 'label' => 'Tanggul', 'tipe' => 'garis', 'warna' => '#22c55e',
                 'file' => 'geojson/pengendali-banjir/tanggul.geojson', 'judul' => 'Name', 'sub_tetap' => 'Tanggul',
                 'atribut' => ['Desa' => 'Desa', 'Length' => 'Panjang', 'kd_barang' => 'Kode Barang', 'nup' => 'NUP'],
                 'satuan' => ['Length' => 'm'], 'tebal' => 3.5],
                ['key' => 'klep', 'label' => 'Klep', 'tipe' => 'titik', 'warna' => '#dc2626',
                 'file' => 'geojson/pengendali-banjir/klep.geojson', 'judul' => 'Nama Sunga', 'sub' => 'Jenis Bang',
                 'atribut' => ['Nomenklatu' => 'Nomenklatur', 'Tipe Bangu' => 'Tipe', 'Material' => 'Material', 'Desa' => 'Desa',
                               'Kecamatan' => 'Kecamatan', 'Kabupaten' => 'Kabupaten', 'Kode_BMN' => 'Kode BMN']],
                ['key' => 'krib', 'label' => 'Krib', 'tipe' => 'titik', 'warna' => '#eab308',
                 'file' => 'geojson/pengendali-banjir/krib.geojson', 'judul' => 'Nomenklatu', 'sub_tetap' => 'Krib',
                 'atribut' => ['Nama Sunga' => 'Sungai', 'Tipe Bangu' => 'Tipe', 'Panjang Kr' => 'Panjang', 'Desa' => 'Desa',
                               'Kecamatan' => 'Kecamatan', 'Kabupaten' => 'Kabupaten'],
                 'satuan' => ['Panjang Kr' => 'm']],
                ['key' => 'leuwikeris', 'label' => 'Bendungan Leuwikeris', 'tipe' => 'area', 'warna' => '#10b981',
                 'file' => 'geojson/pengendali-banjir/leuwikeris.geojson', 'judul_tetap' => 'Bendungan Leuwikeris',
                 'sub_tetap' => 'Area bendungan', 'atribut' => [], 'isi' => 0.35, 'tebal' => 1.5],
            ],
        ],
        [
            'key' => 'sumber-air', 'label' => 'Sumber Air',
            'layers' => [
                ['key' => 'situ', 'label' => 'Situ', 'tipe' => 'titik', 'warna' => '#06b6d4',
                 'file' => 'geojson/sumber-air/situ.geojson', 'judul' => 'Nama Aset', 'sub_tetap' => 'Situ',
                 'atribut' => ['Volume Tampungan m3' => 'Volume Tampungan'], 'satuan' => ['Volume Tampungan m3' => 'm³']],
            ],
        ],
    ],
];
