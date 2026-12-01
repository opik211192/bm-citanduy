<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Membuat permission (dari config/hak-akses.php) dan role bawaan.
 * Aman dijalankan berulang: hanya menambah, tidak mencabut hak akses yang
 * sudah diatur Superadmin lewat halaman Hak Akses.
 */
class RoleAndPermissionSeeder extends Seeder
{
    public function run()
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $semua = collect(config('hak-akses.modul'))->flatMap(fn ($perms) => array_keys($perms));

        foreach ($semua as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Superadmin: semua permission
        Role::firstOrCreate(['name' => User::SUPERADMIN, 'guard_name' => 'web'])
            ->syncPermissions(Permission::all());

        // Role lain: tambahkan hak akses bawaan
        foreach (config('hak-akses.default_role') as $roleName => $aturan) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->givePermissionTo($this->pilihPermission($aturan, $semua));
        }

        // akun admin bawaan tetap ber-role Admin
        User::where('email', 'admin@gmail.com')->first()?->assignRole('Admin');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** ['*', '!manage roles'] -> semua permission kecuali manage roles */
    private function pilihPermission(array $aturan, $semua): array
    {
        $kecuali = collect($aturan)->filter(fn ($a) => str_starts_with($a, '!'))->map(fn ($a) => substr($a, 1));
        $pilih = in_array('*', $aturan, true)
            ? $semua
            : collect($aturan)->reject(fn ($a) => $a === '*' || str_starts_with($a, '!'));

        return $pilih->diff($kecuali)->values()->all();
    }
}
