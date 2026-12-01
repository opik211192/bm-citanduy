<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

/**
 * Akun Superadmin bawaan.
 * PENTING: segera ganti password setelah login pertama di server produksi.
 */
class SuperadminSeeder extends Seeder
{
    public function run()
    {
        Role::firstOrCreate(['name' => User::SUPERADMIN, 'guard_name' => 'web']);

        $user = User::firstOrCreate(
            ['username' => 'superadmin'],
            [
                'name'     => 'Superadmin',
                'email'    => 'superadmin@contoh.com',
                'password' => Hash::make('password'),
            ]
        );

        $user->assignRole(User::SUPERADMIN);
    }
}
