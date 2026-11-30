<?php

namespace Tests\Feature;

use App\Models\FloodReport;
use App\Models\LogisticsNeed;
use App\Models\ReliefAllocation;
use App\Models\ReliefDistribution;
use App\Models\RoadCondition;
use App\Models\Shelter;
use App\Models\StockItem;
use App\Models\User;
use App\Models\Volunteer;
use App\Models\VolunteerAssignment;
use App\Models\VolunteerNeed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->seedSampleData();
    }

    public function test_public_pages_render_successfully(): void
    {
        $routes = [
            'home', 'peta-banjir', 'lokasi-pengungsian', 'panduan-evakuasi',
            'lapor-banjir', 'permintaan-evakuasi', 'status-warga', 'masuk', 'daftar', 'lupa-sandi',
        ];

        foreach ($routes as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    public function test_petugas_pages_render_successfully(): void
    {
        $officer = User::factory()->create(['role' => 'petugas_bpbd', 'is_active' => true]);

        $routes = [
            'petugas.dashboard', 'petugas.peta-monitoring', 'petugas.verifikasi-laporan',
            'petugas.data-kejadian', 'petugas.kondisi-jalan', 'petugas.rute-evakuasi',
            'petugas.permintaan-evakuasi', 'petugas.lokasi-pengungsian', 'petugas.dashboard-logistik',
            'petugas.stok-bantuan', 'petugas.kebutuhan-logistik', 'petugas.prioritas-kebutuhan',
            'petugas.alokasi-bantuan', 'petugas.penyaluran-bantuan', 'petugas.riwayat-logistik',
            'petugas.statistik', 'petugas.profil',
        ];

        foreach ($routes as $route) {
            $this->actingAs($officer)->get(route($route))->assertOk();
        }
    }

    public function test_koordinator_pages_render_successfully(): void
    {
        $coordinator = User::factory()->create(['role' => 'koordinator_relawan', 'is_active' => true]);

        $routes = [
            'koordinator.dashboard', 'koordinator.kebutuhan-relawan', 'koordinator.data-relawan',
            'koordinator.alokasi-relawan', 'koordinator.penugasan-aktif', 'koordinator.riwayat-penugasan',
            'koordinator.dashboard-logistik', 'koordinator.bantuan-dihimpun', 'koordinator.kebutuhan-lapangan',
            'koordinator.kebutuhan-berdasarkan-prioritas', 'koordinator.alokasi-penyaluran',
            'koordinator.konfirmasi-penerimaan', 'koordinator.riwayat-distribusi',
            'koordinator.laporan-kegiatan', 'koordinator.profil',
        ];

        foreach ($routes as $route) {
            $this->actingAs($coordinator)->get(route($route))->assertOk();
        }
    }

    public function test_admin_pages_render_successfully(): void
    {
        $admin = User::factory()->create(['role' => 'admin_sistem', 'is_active' => true]);

        $routes = [
            'admin.dashboard', 'admin.manajemen-pengguna', 'admin.peran-hak-akses',
            'admin.log-aktivitas', 'admin.pengaturan-sistem', 'admin.profil',
        ];

        foreach ($routes as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }
    }

    private function seedSampleData(): void
    {
        $officer = User::factory()->create(['role' => 'petugas_bpbd', 'is_active' => true]);
        $coordinator = User::factory()->create(['role' => 'koordinator_relawan', 'is_active' => true]);

        $report = FloodReport::create([
            'report_number' => 'LPR-SMOKE-1',
            'reporter_name' => 'Pelapor Uji',
            'title' => 'Laporan banjir uji',
            'description' => 'Keterangan laporan banjir untuk pengujian.',
            'occurred_at' => now()->subHour(),
            'village' => 'Mon Geudong',
            'address' => 'Jalan Uji',
            'latitude' => 5.18,
            'longitude' => 97.15,
            'water_level_cm' => 45,
            'flow_condition' => 'slow',
            'danger_level' => 'medium',
            'impacts' => [],
            'status' => 'verified',
        ]);

        $shelter = Shelter::create([
            'name' => 'Posko Uji',
            'address' => 'Jalan Posko',
            'village' => 'Mon Geudong',
            'latitude' => 5.18,
            'longitude' => 97.15,
            'capacity' => 50,
            'occupant_count' => 10,
            'status' => 'active',
        ]);
        $shelter->facilities()->create(['name' => 'Air bersih']);

        RoadCondition::create([
            'road_name' => 'Jalan Uji',
            'access_status' => 'limited',
            'notes' => 'Genangan',
            'coordinates' => [[5.18, 97.15], [5.19, 97.16]],
            'reported_by' => $officer->id,
            'observed_at' => now(),
        ]);

        $stock = StockItem::create([
            'item_code' => 'STK-SMOKE-1',
            'name' => 'Air minum',
            'category' => 'Air Minum',
            'quantity' => 20,
            'unit' => 'dus',
            'storage_location' => 'Gudang Uji',
            'contributed_by' => $coordinator->id,
            'responsible_user_id' => $coordinator->id,
        ]);

        $need = LogisticsNeed::create([
            'need_number' => 'KBT-SMOKE-1',
            'location' => 'Posko Uji',
            'shelter_id' => $shelter->id,
            'flood_report_id' => $report->id,
            'item_name' => 'Air minum',
            'quantity_required' => 12,
            'quantity_allocated' => 5,
            'unit' => 'dus',
            'urgency' => 'urgent',
            'reported_by' => $coordinator->id,
            'reported_at' => now(),
        ]);

        $allocation = ReliefAllocation::create([
            'allocation_number' => 'ALK-SMOKE-1',
            'stock_item_id' => $stock->id,
            'logistics_need_id' => $need->id,
            'shelter_id' => $shelter->id,
            'quantity' => 5,
            'status' => 'received',
            'allocated_by' => $coordinator->id,
        ]);

        ReliefDistribution::create([
            'distribution_number' => 'PNY-SMOKE-1',
            'relief_allocation_id' => $allocation->id,
            'origin' => 'Gudang Uji',
            'destination' => 'Posko Uji',
            'quantity_sent' => 5,
            'status' => 'delivered',
            'prepared_by' => $coordinator->id,
            'shipped_at' => now(),
        ]);

        $volunteer = Volunteer::create([
            'name' => 'Relawan Uji',
            'phone' => '081234567890',
            'domicile' => 'Mon Geudong',
            'status' => 'assigned',
        ]);

        $volunteerNeed = VolunteerNeed::create([
            'need_number' => 'RWT-SMOKE-1',
            'title' => 'Evakuasi warga',
            'location' => 'Posko Uji',
            'shelter_id' => $shelter->id,
            'volunteers_required' => 1,
            'volunteers_assigned' => 1,
            'priority' => 'high',
            'status' => 'filled',
            'created_by' => $coordinator->id,
        ]);

        VolunteerAssignment::create([
            'assignment_number' => 'TGS-SMOKE-1',
            'volunteer_need_id' => $volunteerNeed->id,
            'volunteer_id' => $volunteer->id,
            'status' => 'assigned',
            'assigned_by' => $coordinator->id,
            'assigned_at' => now(),
        ]);
    }
}
