<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with(['roles', 'unit'])->get();
        $roles = $this->assignableRoles();
        $units = Unit::tree();

        return view('backend.users.index', compact('users', 'roles', 'units'));
    }

    public function store(Request $request)
    {
        $data = $this->validateUser($request);

        $user = User::create([
            'name'     => $data['name'],
            'username' => $data['username'],
            'email'    => $data['email'],
            'unit_id'  => $data['unit_id'] ?? null,
            'no_hp'    => $data['no_hp'] ?? null,
            'password' => Hash::make($data['password']),
        ]);

        $user->syncRoles($data['role']);

        return response()->json([
            'status'  => true,
            'message' => 'User berhasil ditambahkan.',
            'data'    => $this->rowData($user),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $this->guardSuperadmin($user);
        $data = $this->validateUser($request, $user);

        $user->update([
            'name'     => $data['name'],
            'username' => $data['username'],
            'email'    => $data['email'],
            'unit_id'  => $data['unit_id'] ?? null,
            'no_hp'    => $data['no_hp'] ?? null,
        ]);

        if ($request->filled('password')) {
            $user->update(['password' => Hash::make($data['password'])]);
        }

        // jangan sampai superadmin mencabut role Superadmin miliknya sendiri
        $roles = $data['role'];
        if ($user->is(auth()->user()) && $user->isSuperadmin() && !in_array(User::SUPERADMIN, $roles)) {
            $roles[] = User::SUPERADMIN;
        }
        $user->syncRoles($roles);

        return response()->json([
            'status'  => true,
            'message' => 'User berhasil diperbarui.',
            'data'    => $this->rowData($user),
        ]);
    }

    public function destroy(User $user)
    {
        $this->guardSuperadmin($user);

        if ($user->is(auth()->user())) {
            return response()->json(['status' => false, 'message' => 'Tidak bisa menghapus akun sendiri.'], 422);
        }

        $user->delete();

        return response()->json([
            'status'  => true,
            'message' => 'User berhasil dihapus.',
            'data'    => $user,
        ]);
    }

    /* ------------------------------------------------------------------ */

    private function validateUser(Request $request, ?User $user = null): array
    {
        // 0812-3456-7890 / +62 812... -> 6281234567890
        $request->merge(['no_hp' => User::normalisasiNoHp($request->input('no_hp'))]);

        return $request->validate([
            'name'     => 'required|string|max:255',
            'username' => ['required', 'string', 'max:255', 'alpha_dash', Rule::unique('users', 'username')->ignore($user?->id)],
            'email'    => ['required', 'email', Rule::unique('users', 'email')->ignore($user?->id)],
            'unit_id'  => 'nullable|exists:units,id',
            'no_hp'    => ['nullable', 'regex:/^62\d{8,13}$/'],
            'password' => ($user ? 'nullable' : 'required') . '|string|min:6|confirmed',
            'role'     => 'required|array',
            'role.*'   => ['string', Rule::in($this->assignableRoles()->pluck('name'))],
        ], [
            'no_hp.regex' => 'Format No. HP tidak valid. Contoh: 081234567890',
        ], [
            'unit_id' => 'unit',
            'no_hp'   => 'No. HP',
        ]);
    }

    /** Role Superadmin hanya boleh diberikan oleh Superadmin. */
    private function assignableRoles()
    {
        return Role::orderBy('name')->get()
            ->reject(fn ($role) => $role->name === User::SUPERADMIN && !auth()->user()->isSuperadmin())
            ->values();
    }

    /** Akun Superadmin hanya boleh diubah/dihapus oleh Superadmin. */
    private function guardSuperadmin(User $user): void
    {
        abort_if($user->isSuperadmin() && !auth()->user()->isSuperadmin(), 403, 'Hanya Superadmin yang bisa mengubah akun Superadmin.');
    }

    private function rowData(User $user): array
    {
        $user->load('unit');

        return [
            'id'       => $user->id,
            'name'     => $user->name,
            'username' => $user->username,
            'email'    => $user->email,
            'unit_id'  => $user->unit_id,
            'no_hp'    => $user->no_hp,
            'no_hp_tampil' => $user->no_hp_tampil,
            'unit'     => $user->unit?->nama ?? '-',
            'role'     => implode(', ', $user->getRoleNames()->toArray()),
            'is_superadmin' => $user->isSuperadmin(),
        ];
    }
}
