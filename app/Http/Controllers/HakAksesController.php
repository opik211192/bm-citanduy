<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Halaman Hak Akses: matriks role x permission.
 * Centang = role tersebut boleh melakukan aksi itu.
 */
class HakAksesController extends Controller
{
    public function index()
    {
        $roles = Role::withCount('users')->with('permissions:id,name')->orderBy('name')->get()
            // Superadmin selalu di kolom pertama
            ->sortBy(fn ($r) => $r->name === User::SUPERADMIN ? 0 : 1)->values();

        $modul = config('hak-akses.modul');

        // permission yang ada di database tapi belum terdaftar di config
        $terdaftar = collect($modul)->flatMap(fn ($p) => array_keys($p));
        $lainnya = Permission::whereNotIn('name', $terdaftar)->orderBy('name')->pluck('name');
        if ($lainnya->isNotEmpty()) {
            $modul['Lainnya'] = $lainnya->mapWithKeys(fn ($n) => [$n => ucfirst($n)])->all();
        }

        // hanya tampilkan permission yang benar-benar ada di database
        $ada = Permission::pluck('name')->flip();
        $modul = collect($modul)
            ->map(fn ($perms) => array_filter($perms, fn ($name) => isset($ada[$name]), ARRAY_FILTER_USE_KEY))
            ->filter();

        return view('backend.hak-akses.index', compact('roles', 'modul'));
    }

    public function toggle(Request $request)
    {
        $data = $request->validate([
            'role_id'    => 'required|exists:roles,id',
            'permission' => 'required|exists:permissions,name',
            'granted'    => 'required|boolean',
        ]);

        $role = Role::findOrFail($data['role_id']);

        if ($role->name === User::SUPERADMIN) {
            return response()->json(['message' => 'Hak akses Superadmin tidak bisa diubah (selalu boleh semua).'], 422);
        }

        $data['granted']
            ? $role->givePermissionTo($data['permission'])
            : $role->revokePermissionTo($data['permission']);

        return response()->json([
            'message' => ($data['granted'] ? 'Diberikan: ' : 'Dicabut: ') . "{$role->name} — {$data['permission']}",
        ]);
    }
}
