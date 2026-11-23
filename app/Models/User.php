<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    public function isMasyarakat(): bool
    {
        return $this->role === 'masyarakat';
    }

    public function isPetugasBpbd(): bool
    {
        return $this->role === 'petugas_bpbd';
    }

    public function isKoordinator(): bool
    {
        return $this->role === 'koordinator_relawan';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin_sistem';
    }

    public function hasPermission(string $key, string $action = 'view'): bool
    {
        if (! in_array($action, ['view', 'create', 'update', 'approve', 'confirm'], true)) {
            return false;
        }

        // Core operational permissions are always available to their built-in
        // roles. This prevents an incomplete or manually altered permission
        // seed from blocking the primary petugas/coordinator workflows.
        $corePermissions = match ($this->role) {
            'petugas_bpbd' => ['petugas.dashboard', 'petugas.reports', 'petugas.shelters', 'petugas.roads', 'petugas.evacuation_routes', 'petugas.statistics', 'logistics.operations', 'profile'],
            'koordinator_relawan' => ['koordinator.dashboard', 'koordinator.volunteers', 'logistics.operations', 'profile'],
            'admin_sistem' => ['admin.dashboard', 'admin.users', 'admin.activity_logs', 'admin.settings', 'admin.permissions', 'profile'],
            default => [],
        };
        if (in_array($key, $corePermissions, true)) {
            return true;
        }

        return RolePermission::query()
            ->where('role', $this->role)
            ->whereHas('permission', fn ($query) => $query->where('key', $key))
            ->where('can_'.$action, true)
            ->exists();
    }

    /** Redirect path setelah login */
    public function dashboardRoute(): string
    {
        return match ($this->role) {
            'admin_sistem' => route('admin.dashboard'),
            'petugas_bpbd' => route('petugas.dashboard'),
            'koordinator_relawan' => route('koordinator.dashboard'),
            default => route('home'),
        };
    }

    /** Label peran untuk tampilan */
    public function roleLabel(): string
    {
        return match ($this->role) {
            'masyarakat' => 'Masyarakat',
            'petugas_bpbd' => 'Petugas BPBD',
            'koordinator_relawan' => 'Koordinator Relawan',
            'admin_sistem' => 'Admin Sistem',
            default => 'Pengguna',
        };
    }

    /** Inisial untuk avatar */
    public function initials(): string
    {
        $words = explode(' ', trim($this->name));
        $init = strtoupper(substr($words[0], 0, 1));
        if (count($words) > 1) {
            $init .= strtoupper(substr($words[1], 0, 1));
        }

        return $init;
    }
}
