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
use App\Models\VolunteerAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BladeBackendIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_public_pages_render_current_verified_reports_and_shelters(): void
    {
        $this->makeReport('Laporan terverifikasi', 'verified');
        $this->makeReport('Laporan privat menunggu', 'pending');
        $this->makeReport('Laporan yang ditolak', 'rejected');
        $shelter = Shelter::create([
            'name' => 'Posko Database',
            'address' => 'Jalan Uji',
            'capacity' => 50,
            'occupant_count' => 12,
            'status' => 'active',
            'latitude' => 5.18,
            'longitude' => 97.15,
        ]);
        $shelter->facilities()->create(['name' => 'Air bersih']);

        $this->get(route('peta-banjir'))
            ->assertOk()
            ->assertSee('Laporan terverifikasi')
            ->assertDontSee('Laporan privat menunggu')
            ->assertDontSee('Laporan yang ditolak')
            ->assertSee('Posko Database');
        $this->get(route('lokasi-pengungsian'))
            ->assertOk()
            ->assertSee('Posko Database')
            ->assertSee('Air bersih');
    }

    public function test_officer_operational_pages_render_database_records_and_shelter_form_saves(): void
    {
        $officer = User::factory()->create(['role' => 'petugas_bpbd', 'is_active' => true]);
        $this->makeReport('Insiden dari database', 'verified');
        $this->makeReport('Insiden yang ditolak', 'rejected');
        RoadCondition::create([
            'road_name' => 'Jalan Database',
            'access_status' => 'limited',
            'notes' => 'Genangan',
            'coordinates' => [[5.18, 97.15], [5.19, 97.16]],
            'reported_by' => $officer->id,
            'observed_at' => now(),
        ]);
        StockItem::create([
            'item_code' => 'STK-BLADE-1',
            'name' => 'Air minum database',
            'category' => 'Air Minum',
            'quantity' => 20,
            'unit' => 'dus',
        ]);

        $this->actingAs($officer)
            ->get(route('petugas.peta-monitoring'))
            ->assertOk()
            ->assertSee('Insiden dari database')
            ->assertDontSee('Insiden yang ditolak');
        $this->get(route('petugas.data-kejadian'))
            ->assertOk()
            ->assertSee('Insiden dari database');
        $this->get(route('petugas.kondisi-jalan'))
            ->assertOk()
            ->assertSee('Jalan Database')
            ->assertSee('Genangan');
        $this->get(route('petugas.stok-bantuan'))
            ->assertOk()
            ->assertSee('Air minum database');

        $this->from(route('petugas.lokasi-pengungsian'))
            ->post(route('backend.petugas.shelters.store'), [
                'name' => 'Posko Form',
                'address' => 'Jalan Form',
                'village' => 'Mon Geudong',
                'latitude' => 5.18,
                'longitude' => 97.15,
                'capacity' => 30,
                'status' => 'active',
                'facilities' => ['Toilet', 'Air bersih'],
            ])
            ->assertRedirect(route('petugas.lokasi-pengungsian'));

        $this->assertDatabaseHas('shelters', ['name' => 'Posko Form', 'capacity' => 30]);
        $this->assertDatabaseHas('shelter_facilities', ['name' => 'Toilet']);
    }

    public function test_coordinator_logistics_and_assignment_pages_render_persisted_records(): void
    {
        $coordinator = User::factory()->create(['role' => 'koordinator_relawan', 'is_active' => true]);
        $need = LogisticsNeed::create([
            'need_number' => 'KBT-BLADE-1',
            'location' => 'Posko Pengujian',
            'item_name' => 'Air minum',
            'quantity_required' => 12,
            'unit' => 'dus',
            'urgency' => 'high',
            'reported_by' => $coordinator->id,
            'reported_at' => now(),
        ]);
        $stock = StockItem::create([
            'item_code' => 'STK-BLADE-2',
            'name' => 'Air minum',
            'quantity' => 20,
            'unit' => 'dus',
            'storage_location' => 'Gudang Uji',
        ]);
        $allocation = ReliefAllocation::create([
            'allocation_number' => 'ALK-BLADE-1',
            'stock_item_id' => $stock->id,
            'logistics_need_id' => $need->id,
            'quantity' => 5,
            'status' => 'approved',
            'allocated_by' => $coordinator->id,
        ]);
        $distribution = ReliefDistribution::create([
            'distribution_number' => 'PNY-BLADE-1',
            'relief_allocation_id' => $allocation->id,
            'origin' => 'Gudang Uji',
            'destination' => 'Posko Pengujian',
            'quantity_sent' => 5,
            'status' => 'delivered',
            'prepared_by' => $coordinator->id,
            'shipped_at' => now(),
        ]);
        $volunteer = \App\Models\Volunteer::create([
            'name' => 'Relawan Aktif Uji',
            'phone' => '081234567890',
            'status' => 'assigned',
        ]);
        $volunteerNeed = \App\Models\VolunteerNeed::create([
            'need_number' => 'RWT-BLADE-1',
            'title' => 'Evakuasi warga',
            'location' => 'Posko Pengujian',
            'volunteers_required' => 1,
            'volunteers_assigned' => 1,
            'priority' => 'medium',
            'status' => 'filled',
        ]);
        $assignment = VolunteerAssignment::create([
            'assignment_number' => 'TGS-BLADE-1',
            'volunteer_need_id' => $volunteerNeed->id,
            'volunteer_id' => $volunteer->id,
            'status' => 'assigned',
            'assigned_at' => now(),
        ]);

        $this->actingAs($coordinator)
            ->get(route('koordinator.kebutuhan-lapangan'))
            ->assertOk()
            ->assertSee('KBT-BLADE-1')
            ->assertSee('Air minum');
        $this->get(route('koordinator.dashboard-logistik'))
            ->assertOk()
            ->assertSee('KBT-BLADE-1')
            ->assertSee('PNY-BLADE-1');
        $this->get(route('koordinator.alokasi-penyaluran'))
            ->assertOk()
            ->assertSee('PNY-BLADE-1')
            ->assertSee('ALK-BLADE-1');
        $this->get(route('koordinator.konfirmasi-penerimaan'))
            ->assertOk()
            ->assertSee('PNY-BLADE-1')
            ->assertSee('name="quantity_received"', false);
        $this->get(route('koordinator.penugasan-aktif'))
            ->assertOk()
            ->assertSee('Relawan Aktif Uji')
            ->assertSee('Mulai Perjalanan');
        $this->get(route('koordinator.riwayat-distribusi'))
            ->assertOk()
            ->assertSee('PNY-BLADE-1');
        $assignment->update(['status' => 'completed', 'completed_at' => now()]);
        $this->get(route('koordinator.riwayat-penugasan'))
            ->assertOk()
            ->assertSee('Relawan Aktif Uji')
            ->assertSee('Detail Penugasan');

        $this->from(route('koordinator.kebutuhan-lapangan'))
            ->post(route('backend.logistics.needs.store'), [
                'location' => 'Lokasi kebutuhan baru',
                'item_name' => 'Selimut',
                'quantity_required' => 8,
                'unit' => 'lembar',
                'urgency' => 'urgent',
            ])
            ->assertRedirect(route('koordinator.kebutuhan-lapangan'));
        $this->assertDatabaseHas('logistics_needs', [
            'location' => 'Lokasi kebutuhan baru',
            'item_name' => 'Selimut',
            'reported_by' => $coordinator->id,
        ]);

        $this->patch(route('backend.logistics.distributions.update', $distribution), [
            'status' => 'confirmed',
            'quantity_received' => 5,
        ])->assertRedirect();
        $this->assertSame('confirmed', $distribution->fresh()->status);
    }

    public function test_admin_management_pages_render_database_backed_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin_sistem', 'is_active' => true]);
        $inactiveUser = User::factory()->create(['role' => 'masyarakat', 'is_active' => false]);
        $this->actingAs($admin);

        $this->get(route('admin.manajemen-pengguna'))
            ->assertOk()
            ->assertSee('data-update-url', false)
            ->assertSee(route('backend.admin.users.update', $admin), false);
        $this->get(route('admin.manajemen-pengguna', ['search' => '', 'role' => '', 'is_active' => '']))
            ->assertOk()
            ->assertSee($admin->email)
            ->assertSee($inactiveUser->email);
        $this->get(route('admin.manajemen-pengguna', ['is_active' => '0']))
            ->assertOk()
            ->assertSee($inactiveUser->email)
            ->assertDontSee($admin->email);
        $this->get(route('admin.peran-hak-akses'))
            ->assertOk()
            ->assertSee('permission-value', false)
            ->assertSee('Simpan Hak Akses');
        $this->get(route('admin.pengaturan-sistem'))
            ->assertOk()
            ->assertSee('system_name', false)
            ->assertSee('Simpan Pengaturan');
        $this->get(route('admin.log-aktivitas'))
            ->assertOk()
            ->assertSee('Semua kategori')
            ->assertSee('Menampilkan 0–0 dari 0 entri.');
    }

    public function test_logistics_dashboards_and_collected_aid_use_database_records(): void
    {
        $officer = User::factory()->create(['role' => 'petugas_bpbd', 'is_active' => true]);
        $coordinator = User::factory()->create(['role' => 'koordinator_relawan', 'is_active' => true]);
        LogisticsNeed::create([
            'need_number' => 'KBT-DASH-1',
            'location' => 'Lokasi Dashboard',
            'item_name' => 'Air minum',
            'quantity_required' => 10,
            'unit' => 'dus',
            'urgency' => 'urgent',
            'reported_by' => $coordinator->id,
            'reported_at' => now(),
        ]);
        StockItem::create([
            'item_code' => 'STK-DASH-1',
            'name' => 'Air minum',
            'category' => 'Air Minum',
            'quantity' => 8,
            'unit' => 'dus',
            'contributed_by' => $coordinator->id,
            'responsible_user_id' => $coordinator->id,
        ]);

        $this->actingAs($officer)
            ->get(route('petugas.dashboard-logistik'))
            ->assertOk()
            ->assertSee('KBT-DASH-1')
            ->assertSee('Lokasi Dashboard');
        $this->get(route('petugas.kebutuhan-logistik'))
            ->assertOk()
            ->assertSee('KBT-DASH-1')
            ->assertSee('Detail')
            ->assertSee('Ubah');
        $this->get(route('petugas.prioritas-kebutuhan'))
            ->assertOk()
            ->assertSee('KBT-DASH-1')
            ->assertSee('Air minum');
        $this->get(route('petugas.riwayat-logistik'))
            ->assertOk()
            ->assertSee('Belum ada riwayat penyaluran.');

        $this->actingAs($coordinator)
            ->get(route('koordinator.bantuan-dihimpun'))
            ->assertOk()
            ->assertSee('STK-DASH-1')
            ->assertSee('Air minum');
        $this->from(route('koordinator.bantuan-dihimpun'))
            ->post(route('backend.logistics.stocks.store'), [
                'name' => 'Selimut relawan',
                'category' => 'Selimut',
                'quantity' => 14,
                'unit' => 'lembar',
                'source' => 'Himpunan relawan',
                'storage_location' => 'Gudang Koordinator',
            ])
            ->assertRedirect(route('koordinator.bantuan-dihimpun'));
        $this->assertDatabaseHas('stock_items', [
            'name' => 'Selimut relawan',
            'contributed_by' => $coordinator->id,
            'responsible_user_id' => $coordinator->id,
        ]);
    }

    private function makeReport(string $title, string $status): FloodReport
    {
        return FloodReport::create([
            'report_number' => 'LPR-TEST-'.uniqid(),
            'reporter_name' => 'Pelapor Uji',
            'title' => $title,
            'description' => 'Keterangan laporan banjir untuk pengujian.',
            'occurred_at' => now()->subHour(),
            'village' => 'Mon Geudong',
            'address' => 'Jalan Pengujian',
            'latitude' => 5.18,
            'longitude' => 97.15,
            'water_level_cm' => 45,
            'flow_condition' => 'slow',
            'danger_level' => 'medium',
            'impacts' => [],
            'status' => $status,
        ]);
    }
}
