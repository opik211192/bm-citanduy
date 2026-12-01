<?php

/*
|--------------------------------------------------------------------------
| Daftar hak akses (permission) aplikasi
|--------------------------------------------------------------------------
|
| Dikelompokkan per modul. Kunci = nama permission (dipakai di route
| middleware "permission:..." dan @can di view), nilai = label di halaman
| Hak Akses. Kalau menambah fitur baru, tambahkan permission-nya di sini
| lalu jalankan: php artisan db:seed --class=RoleAndPermissionSeeder
|
| Role "Superadmin" otomatis boleh semuanya (lihat AuthServiceProvider).
|
*/

return [

    'modul' => [
        'Dashboard' => [
            'view dashboard' => 'Lihat dashboard',
        ],
        'Infrastruktur' => [
            'view infrastruktur'        => 'Lihat data',
            'import infrastruktur'      => 'Tambah / import data',
            'upload foto infrastruktur' => 'Ubah data & kelola foto',
            'delete infrastruktur'      => 'Hapus data',
        ],
        'Air Baku (SIATAB)' => [
            'view airbaku'        => 'Lihat data',
            'import airbaku'      => 'Import data',
            'upload foto airbaku' => 'Kelola foto',
        ],
        'Benchmark' => [
            'view benchmark'   => 'Lihat data',
            'create benchmark' => 'Tambah data',
            'edit benchmark'   => 'Ubah data & kelola foto',
            'delete benchmark' => 'Hapus data',
            'import benchmark' => 'Import data',
        ],
        'Bencana' => [
            'create laporan bencana' => 'Kirim laporan dari lapangan',
            'view laporan bencana'   => 'Lihat semua laporan (admin)',
            'verify laporan bencana' => 'Verifikasi / tolak laporan',
            'delete laporan bencana' => 'Hapus laporan',
        ],
        'Data DAS' => [
            'manage das' => 'Kelola file GeoJSON DAS',
        ],
        'Pengguna' => [
            'manage users' => 'Kelola data user',
            'manage roles' => 'Atur role & hak akses',
        ],
        'Sistem' => [
            'view log' => 'Lihat log aplikasi',
        ],
    ],

    /*
    | Hak akses awal tiap role. Seeder hanya MENAMBAHKAN hak akses ini
    | (tidak mencabut), jadi pengaturan yang dibuat Superadmin di halaman
    | Hak Akses tidak tertimpa saat seeder dijalankan ulang.
    | '*' = semua permission, '!nama' = kecuali permission itu.
    */
    'default_role' => [
        'Admin'                 => ['*', '!manage roles'],
        'Infrastruktur Manager' => ['view infrastruktur', 'import infrastruktur', 'upload foto infrastruktur'],
        'Infrastruktur Viewer'  => ['view infrastruktur'],
        'Air Baku Manager'      => ['view airbaku', 'import airbaku', 'upload foto airbaku'],
        'Air Baku Viewer'       => ['view airbaku'],
        'Benchmark Manager'     => ['view benchmark', 'create benchmark', 'edit benchmark', 'delete benchmark', 'import benchmark'],
        'Benchmark writer'      => ['view benchmark', 'create benchmark', 'edit benchmark'],
        'Data Das Manager'      => ['view dashboard', 'manage das'],
        'Petugas Lapangan'      => ['create laporan bencana'],
    ],
];
