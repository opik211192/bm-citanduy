<?php

/*
|--------------------------------------------------------------------------
| Modul Pelaporan Bencana
|--------------------------------------------------------------------------
*/

return [

    // Jenis bencana => warna titik di peta. Tambah jenis baru cukup di sini.
    'jenis' => [
        'Banjir'                 => '#2563eb',
        'Banjir Bandang'         => '#1e3a8a',
        'Tanah Longsor'          => '#a16207',
        'Kekeringan'             => '#ea580c',
        'Abrasi Pantai'          => '#0891b2',
        'Angin Puting Beliung'   => '#7c3aed',
        'Kebakaran Hutan/Lahan'  => '#dc2626',
        'Gempa Bumi'             => '#57534e',
        'Kerusakan Infrastruktur' => '#db2777',
        'Lainnya'                => '#64748b',
    ],

    'status' => [
        'menunggu'      => ['label' => 'Menunggu verifikasi', 'warna' => '#d97706'],
        'terverifikasi' => ['label' => 'Terverifikasi',       'warna' => '#16a34a'],
        'ditolak'       => ['label' => 'Ditolak',             'warna' => '#dc2626'],
    ],

    // Disk & folder penyimpanan foto (disk "local" = storage/app, tidak bisa diakses langsung
    // dari browser; foto ditampilkan lewat route yang mengecek hak akses)
    'disk'   => 'local',
    'folder' => 'bencana',

    // Rentang tanggal default filter di peta Home (hari ke belakang)
    'default_hari' => 30,
];
