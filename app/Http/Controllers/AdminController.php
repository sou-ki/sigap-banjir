<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminController extends BackendController
{
    /** Mapping label tampilan → value enum di DB */
    private const ROLE_MAP = [
        'Petugas Penanggulangan Bencana' => 'petugas_bpbd',
        'Koordinator Relawan' => 'koordinator_relawan',
        'Masyarakat' => 'masyarakat',
        'Admin Sistem' => 'admin_sistem',
    ];

    /** Daftar pengguna */
    public function manajemenPengguna(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'role' => ['nullable', Rule::in(array_values(self::ROLE_MAP))],
            'is_active' => ['nullable', Rule::in(['0', '1'])],
        ]);
        $users = User::query()
            ->when($validated['search'] ?? null, function ($query, string $search): void {
                $query->where(fn ($query) => $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"));
            })
            ->when($validated['role'] ?? null, fn ($query, string $role) => $query->where('role', $role))
            ->when(isset($validated['is_active']), fn ($query) => $query->where('is_active', (bool) $validated['is_active']))
            ->orderBy('created_at', 'desc')
            ->get();

        return view('admin.manajemen-pengguna', compact('users'));
    }

    /** Tambah pengguna baru */
    public function tambahPengguna(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::in(array_keys(self::ROLE_MAP))],
            'password' => ['required', 'string', 'min:6'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email sudah digunakan.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
            'role.required' => 'Peran wajib dipilih.',
        ]);

        $user = DB::transaction(function () use ($request, $data): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'role' => self::ROLE_MAP[$data['role']],
                'password' => Hash::make($data['password']),
                'is_active' => true,
            ]);
            $this->activityLogger->log($request, 'user', 'created', $user, [
                'role' => $user->role,
            ]);

            return $user;
        });

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Pengguna berhasil ditambahkan.', 'data' => $user], 201);
        }

        return redirect()
            ->route('admin.manajemen-pengguna')
            ->with('success', 'Pengguna berhasil ditambahkan.');
    }

    /** Toggle aktif / nonaktif */
    public function toggleStatus(Request $request, User $user)
    {
        // Tidak boleh nonaktifkan diri sendiri
        if ($user->id === Auth::id()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Tidak dapat mengubah status akun Anda sendiri.'], 422);
            }

            return back()->with('error', 'Tidak dapat mengubah status akun Anda sendiri.');
        }
        if ($user->role === 'admin_sistem' && $user->is_active
            && User::where('role', 'admin_sistem')->where('is_active', true)->count() <= 1) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Tidak dapat menonaktifkan administrator aktif terakhir.'], 409);
            }

            return back()->with('error', 'Tidak dapat menonaktifkan administrator aktif terakhir.');
        }

        DB::transaction(function () use ($request, $user): void {
            $user->update(['is_active' => ! $user->is_active]);
            $this->activityLogger->log($request, 'user', $user->is_active ? 'activated' : 'deactivated', $user);
        });

        $status = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        if ($request->expectsJson()) {
            return response()->json(['message' => "Akun {$user->name} berhasil {$status}.", 'data' => $user]);
        }

        return back()->with('success', "Akun {$user->name} berhasil {$status}.");
    }

    /** Hapus pengguna */
    public function hapusPengguna(Request $request, User $user)
    {
        // Tidak boleh hapus diri sendiri
        if ($user->id === Auth::id()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Tidak dapat menghapus akun Anda sendiri.'], 422);
            }

            return back()->with('error', 'Tidak dapat menghapus akun Anda sendiri.');
        }
        if ($user->role === 'admin_sistem' && $user->is_active
            && User::where('role', 'admin_sistem')->where('is_active', true)->count() <= 1) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Tidak dapat menghapus administrator aktif terakhir.'], 409);
            }

            return back()->with('error', 'Tidak dapat menghapus administrator aktif terakhir.');
        }

        $nama = $user->name;
        $userId = $user->id;
        DB::transaction(function () use ($request, $user): void {
            $this->activityLogger->log($request, 'user', 'deleted', $user, [
                'name' => $user->name,
                'email' => $user->email,
            ]);
            $user->delete();
        });

        if ($request->expectsJson()) {
            return response()->json(['message' => "Akun {$nama} berhasil dihapus.", 'data' => ['id' => $userId]]);
        }

        return back()->with('success', "Akun {$nama} berhasil dihapus.");
    }

    public function backendUsers(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'role' => ['nullable', Rule::in(array_values(self::ROLE_MAP))],
            'is_active' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $users = User::query()
            ->when($validated['search'] ?? null, function ($query, string $search): void {
                $query->where(fn ($query) => $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"));
            })
            ->when($validated['role'] ?? null, fn ($query, string $role) => $query->where('role', $role))
            ->when(array_key_exists('is_active', $validated), fn ($query) => $query->where('is_active', $validated['is_active']))
            ->latest()
            ->paginate(min(max($request->integer('per_page', 25), 1), 100))
            ->withQueryString();

        return response()->json($users);
    }

    public function updateUser(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'role' => ['sometimes', 'required', Rule::in(array_merge(array_keys(self::ROLE_MAP), array_values(self::ROLE_MAP)))],
            'is_active' => ['sometimes', 'boolean'],
            'password' => ['sometimes', 'required', 'string', 'min:8', 'confirmed'],
        ]);
        if (isset($validated['role'])) {
            $validated['role'] = self::ROLE_MAP[$validated['role']] ?? $validated['role'];
        }
        if (array_key_exists('is_active', $validated)) {
            $validated['is_active'] = $request->boolean('is_active');
        }
        if ($user->id === Auth::id()
            && (($validated['role'] ?? $user->role) !== $user->role
                || ($validated['is_active'] ?? true) === false
                || array_key_exists('password', $validated))) {
            return response()->json(['message' => 'Peran atau status akun Anda sendiri tidak dapat diubah.'], 422);
        }
        if ($user->role === 'admin_sistem' && $user->is_active
            && (($validated['role'] ?? $user->role) !== 'admin_sistem' || ($validated['is_active'] ?? true) === false)
            && User::where('role', 'admin_sistem')->where('is_active', true)->count() <= 1) {
            return response()->json(['message' => 'Tidak dapat menonaktifkan atau menurunkan peran administrator aktif terakhir.'], 409);
        }

        $updated = DB::transaction(function () use ($request, $user, $validated): User {
            if (isset($validated['password'])) {
                $validated['password'] = Hash::make($validated['password']);
            }
            $user->update($validated);
            $this->activityLogger->log($request, 'user', 'updated', $user, [
                'changed_fields' => array_values(array_diff(array_keys($validated), ['password'])),
            ]);

            return $user->fresh();
        });

        return response()->json(['message' => 'Data pengguna berhasil diperbarui.', 'data' => $updated]);
    }
}
