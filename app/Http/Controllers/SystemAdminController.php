<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\RolePermission;
use App\Models\SystemSetting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SystemAdminController extends BackendController
{
    private const ROLES = ['admin_sistem', 'petugas_bpbd', 'koordinator_relawan', 'masyarakat'];

    public function activityLogPage(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:100'],
        ]);
        $logs = ActivityLog::query()
            ->with('user:id,name,email,role')
            ->when($validated['category'] ?? null, fn (Builder $query, string $category) => $query->where('category', $category))
            ->when($validated['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('action', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.log-aktivitas', compact('logs'));
    }

    public function settingsPage()
    {
        $settings = SystemSetting::query()->pluck('value', 'key');

        return view('admin.pengaturan-sistem', compact('settings'));
    }

    public function permissionsPage()
    {
        $permissions = Permission::query()
            ->with(['rolePermissions' => fn ($query) => $query->orderBy('role')])
            ->orderBy('module')
            ->orderBy('label')
            ->get();

        return view('admin.peran-hak-akses', compact('permissions'));
    }

    public function activityLogs(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['nullable', 'string', 'max:100'],
            'action' => ['nullable', 'string', 'max:100'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $logs = ActivityLog::query()
            ->with('user:id,name,email')
            ->when($validated['category'] ?? null, fn (Builder $query, string $category) => $query->where('category', $category))
            ->when($validated['action'] ?? null, fn (Builder $query, string $action) => $query->where('action', $action))
            ->when($validated['user_id'] ?? null, fn (Builder $query, int $userId) => $query->where('user_id', $userId))
            ->when($validated['from'] ?? null, fn (Builder $query, string $from) => $query->whereDate('created_at', '>=', $from))
            ->when($validated['to'] ?? null, fn (Builder $query, string $to) => $query->whereDate('created_at', '<=', $to))
            ->latest('created_at')
            ->paginate(min(max($request->integer('per_page', 25), 1), 100))
            ->withQueryString();

        return response()->json($logs);
    }

    public function settings(): JsonResponse
    {
        return response()->json(SystemSetting::query()->with('updater:id,name')->orderBy('key')->get());
    }

    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'settings' => ['required', 'array', 'min:1', 'max:100'],
            'settings.*.key' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/', 'distinct'],
            'settings.*.value' => ['present', 'nullable', 'string', 'max:10000'],
            'settings.*.type' => ['required', Rule::in(['string', 'integer', 'boolean', 'json'])],
        ]);

        DB::transaction(function () use ($request, $validated): void {
            foreach ($validated['settings'] as $setting) {
                $this->assertSettingValue($setting['type'], $setting['value'], $setting['key']);
                SystemSetting::updateOrCreate(
                    ['key' => $setting['key']],
                    [
                        'value' => $setting['value'],
                        'type' => $setting['type'],
                        'updated_by' => $request->user()->id,
                    ]
                );
            }
            $this->activityLogger->log($request, 'system_setting', 'updated', null, [
                'keys' => collect($validated['settings'])->pluck('key')->all(),
            ]);
        });

        return $this->respond($request, null, 'Pengaturan sistem berhasil disimpan.');
    }

    public function permissions(): JsonResponse
    {
        return response()->json(
            Permission::query()
                ->with(['rolePermissions' => fn ($query) => $query->orderBy('role')])
                ->orderBy('module')
                ->orderBy('label')
                ->get()
        );
    }

    public function updatePermissions(Request $request)
    {
        $validated = $request->validate([
            'permissions' => ['required', 'array', 'min:1', 'max:500'],
            'permissions.*.permission_id' => ['required', 'integer', 'exists:permissions,id'],
            'permissions.*.role' => ['required', Rule::in(self::ROLES)],
            'permissions.*.can_view' => ['required', 'boolean'],
            'permissions.*.can_create' => ['required', 'boolean'],
            'permissions.*.can_update' => ['required', 'boolean'],
            'permissions.*.can_approve' => ['required', 'boolean'],
            'permissions.*.can_confirm' => ['required', 'boolean'],
        ]);
        $pairs = collect($validated['permissions'])->map(fn (array $row): string => $row['role'].':'.$row['permission_id']);
        if ($pairs->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages(['permissions' => 'Setiap kombinasi peran dan izin hanya boleh dikirim satu kali.']);
        }
        foreach ($validated['permissions'] as $row) {
            $key = Permission::whereKey($row['permission_id'])->value('key');
            if ($row['role'] === 'admin_sistem'
                && in_array($key, ['admin.settings', 'admin.permissions'], true)
                && (! $row['can_view'] || ! $row['can_update'])) {
                throw ValidationException::withMessages([
                    'permissions' => 'Akses administrator ke pengaturan dan hak akses harus tetap tersedia.',
                ]);
            }
        }

        DB::transaction(function () use ($request, $validated): void {
            foreach ($validated['permissions'] as $permission) {
                $role = $permission['role'];
                $permissionId = $permission['permission_id'];
                unset($permission['role'], $permission['permission_id']);
                RolePermission::updateOrCreate(
                    ['role' => $role, 'permission_id' => $permissionId],
                    $permission
                );
            }
            $this->activityLogger->log($request, 'permission', 'updated', null, [
                'count' => count($validated['permissions']),
            ]);
        });

        return $this->respond($request, null, 'Hak akses berhasil diperbarui.');
    }

    private function assertSettingValue(string $type, ?string $value, string $key): void
    {
        if ($value === null) {
            return;
        }

        $valid = match ($type) {
            'integer' => filter_var($value, FILTER_VALIDATE_INT) !== false,
            'boolean' => in_array(strtolower($value), ['0', '1', 'true', 'false'], true),
            'json' => json_decode($value) !== null || $value === 'null',
            default => true,
        };
        if (! $valid) {
            throw ValidationException::withMessages([
                'settings' => "Nilai pengaturan {$key} tidak sesuai dengan tipe {$type}.",
            ]);
        }
    }
}
