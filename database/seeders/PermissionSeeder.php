<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\RolePermission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $definitions = [
            'petugas.dashboard' => ['Dashboard Petugas', 'operasional'],
            'petugas.reports' => ['Data kejadian banjir', 'operasional'],
            'petugas.shelters' => ['Lokasi pengungsian', 'operasional'],
            'petugas.roads' => ['Kondisi jalan', 'operasional'],
            'petugas.evacuation_routes' => ['Rute evakuasi', 'operasional'],
            'petugas.statistics' => ['Statistik', 'laporan'],
            'koordinator.dashboard' => ['Dashboard Koordinator', 'relawan'],
            'koordinator.volunteers' => ['Manajemen relawan', 'relawan'],
            'logistics.operations' => ['Operasional logistik', 'logistik'],
            'admin.dashboard' => ['Dashboard Admin', 'administrasi'],
            'admin.users' => ['Manajemen pengguna', 'administrasi'],
            'admin.activity_logs' => ['Log aktivitas', 'administrasi'],
            'admin.settings' => ['Pengaturan sistem', 'administrasi'],
            'admin.permissions' => ['Hak akses', 'administrasi'],
            'profile' => ['Profil pengguna', 'akun'],
        ];

        foreach ($definitions as $key => [$label, $module]) {
            $permission = Permission::updateOrCreate(
                ['key' => $key],
                ['label' => $label, 'module' => $module]
            );

            foreach (['admin_sistem', 'petugas_bpbd', 'koordinator_relawan', 'masyarakat'] as $role) {
                $allowed = match (true) {
                    $role === 'admin_sistem' => str_starts_with($key, 'admin.') || $key === 'profile',
                    $role === 'petugas_bpbd' => str_starts_with($key, 'petugas.') || $key === 'logistics.operations' || $key === 'profile',
                    $role === 'koordinator_relawan' => str_starts_with($key, 'koordinator.') || $key === 'logistics.operations' || $key === 'profile',
                    default => $key === 'profile',
                };
                RolePermission::updateOrCreate(
                    ['role' => $role, 'permission_id' => $permission->id],
                    [
                        'can_view' => $allowed,
                        'can_create' => $allowed && ! in_array($key, ['petugas.dashboard', 'koordinator.dashboard', 'admin.dashboard', 'petugas.statistics', 'admin.activity_logs'], true),
                        'can_update' => $allowed,
                        'can_approve' => $allowed && ($key === 'logistics.operations' || $key === 'petugas.reports'),
                        'can_confirm' => $allowed && $key === 'logistics.operations',
                    ]
                );
            }
        }
    }
}
