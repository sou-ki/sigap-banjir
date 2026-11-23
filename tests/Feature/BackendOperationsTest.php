<?php

namespace Tests\Feature;

use App\Models\EvacuationRequest;
use App\Models\LogisticsNeed;
use App\Models\ReliefAllocation;
use App\Models\Shelter;
use App\Models\StockItem;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Volunteer;
use App\Models\VolunteerNeed;
use App\Models\VolunteerSkill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackendOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_petugas_can_create_a_shelter_and_audit_it(): void
    {
        $officer = $this->makeUser('petugas_bpbd');

        $response = $this->actingAs($officer)
            ->postJson(route('backend.petugas.shelters.store'), [
                'name' => 'Aula Pengungsian',
                'address' => 'Jalan Merdeka',
                'village' => 'Mon Geudong',
                'latitude' => 5.18,
                'longitude' => 97.15,
                'capacity' => 100,
                'occupant_count' => 8,
                'status' => 'active',
                'facilities' => ['Toilet', 'Air bersih'],
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Aula Pengungsian')
            ->assertJsonCount(2, 'data.facilities');
        $this->assertDatabaseHas('activity_logs', [
            'category' => 'shelter',
            'action' => 'created',
            'user_id' => $officer->id,
        ]);
    }

    public function test_allocation_dispatch_and_receipt_update_stock_and_need_atomically(): void
    {
        $officer = $this->makeUser('petugas_bpbd');
        $stock = StockItem::create([
            'item_code' => 'STK-TEST-1',
            'name' => 'Air minum',
            'quantity' => 40,
            'unit' => 'dus',
            'storage_location' => 'Gudang BPBD',
        ]);
        $need = LogisticsNeed::create([
            'need_number' => 'KBT-TEST-1',
            'location' => 'Mon Geudong',
            'item_name' => 'Air minum',
            'quantity_required' => 10,
            'unit' => 'dus',
            'urgency' => 'high',
        ]);

        $allocationResponse = $this->actingAs($officer)
            ->postJson(route('backend.logistics.allocations.store'), [
                'stock_item_id' => $stock->id,
                'logistics_need_id' => $need->id,
                'quantity' => 10,
            ]);
        $allocationResponse->assertCreated();
        $allocation = ReliefAllocation::firstOrFail();

        $this->patchJson(route('backend.logistics.allocations.status', $allocation), ['status' => 'approved'])
            ->assertOk();
        $this->assertSame(40.0, (float) $stock->fresh()->quantity);
        $this->assertSame(10.0, (float) $need->fresh()->quantity_allocated);
        $this->assertSame('fulfilled', $need->fresh()->status);
        $this->postJson(route('backend.logistics.stocks.movements.store', $stock), [
            'movement_type' => 'adjustment',
            'quantity' => -35,
            'notes' => 'Koreksi inventaris',
        ])->assertUnprocessable();
        $dispatchResponse = $this->postJson(route('backend.logistics.allocations.dispatch', $allocation));
        $dispatchResponse->assertCreated();
        $distributionId = $dispatchResponse->json('data.id');

        $this->assertSame(30.0, (float) $stock->fresh()->quantity);
        $this->assertSame(10.0, (float) $need->fresh()->quantity_allocated);
        $this->assertSame('fulfilled', $need->fresh()->status);

        $this->patchJson(route('backend.logistics.distributions.update', $distributionId), ['status' => 'delivered'])
            ->assertOk();
        $this->patchJson(route('backend.logistics.distributions.update', $distributionId), [
            'status' => 'confirmed',
            'quantity_received' => 10,
        ])->assertOk();

        $this->assertSame('received', $allocation->fresh()->status);
        $this->assertDatabaseHas('stock_movements', [
            'stock_item_id' => $stock->id,
            'movement_type' => 'dispatched',
            'quantity' => 10,
        ]);
    }

    public function test_logistics_need_can_be_updated_and_cannot_be_below_allocated_quantity(): void
    {
        $officer = $this->makeUser('petugas_bpbd');
        $need = LogisticsNeed::create([
            'need_number' => 'KBT-UPDATE-1',
            'location' => 'Lokasi Lama',
            'item_name' => 'Air minum',
            'quantity_required' => 20,
            'quantity_allocated' => 5,
            'unit' => 'dus',
            'urgency' => 'medium',
            'status' => 'partially_fulfilled',
        ]);

        $this->actingAs($officer)
            ->patchJson(route('backend.logistics.needs.update', $need), [
                'location' => 'Lokasi Baru',
                'item_name' => 'Air bersih',
                'quantity_required' => 4,
                'urgency' => 'urgent',
            ])
            ->assertUnprocessable();

        $this->patchJson(route('backend.logistics.needs.update', $need), [
            'location' => 'Lokasi Baru',
            'item_name' => 'Air bersih',
            'quantity_required' => 25,
            'urgency' => 'urgent',
        ])
            ->assertOk()
            ->assertJsonPath('data.location', 'Lokasi Baru');

        $this->assertDatabaseHas('logistics_needs', [
            'id' => $need->id,
            'location' => 'Lokasi Baru',
            'item_name' => 'Air bersih',
            'quantity_required' => 25,
            'urgency' => 'urgent',
        ]);
    }

    public function test_coordinator_can_assign_a_skill_matched_available_volunteer(): void
    {
        $coordinator = $this->makeUser('koordinator_relawan');
        $skill = VolunteerSkill::create(['name' => 'Medis']);
        $volunteer = Volunteer::create([
            'name' => 'Relawan Uji',
            'phone' => '081234567890',
            'status' => 'available',
        ]);
        $volunteer->skills()->attach($skill);
        $need = VolunteerNeed::create([
            'need_number' => 'RWT-TEST-1',
            'title' => 'Tim pertolongan pertama',
            'location' => 'Mon Geudong',
            'volunteers_required' => 1,
            'required_skills' => ['Medis'],
            'priority' => 'high',
        ]);

        $response = $this->actingAs($coordinator)
            ->postJson(route('backend.koordinator.assignments.store'), [
                'volunteer_need_id' => $need->id,
                'volunteer_id' => $volunteer->id,
            ]);

        $response->assertCreated();
        $this->assertSame('assigned', $volunteer->fresh()->status);
        $this->assertSame('filled', $need->fresh()->status);
        $this->assertSame(1, $need->fresh()->volunteers_assigned);
    }

    public function test_evacuation_completion_records_shelter_occupancy_and_enforces_capacity(): void
    {
        $officer = $this->makeUser('petugas_bpbd');
        $shelter = Shelter::create([
            'name' => 'Gedung Sekolah',
            'address' => 'Jalan Sekolah',
            'capacity' => 5,
            'occupant_count' => 0,
            'status' => 'active',
        ]);
        $request = $this->makeEvacuationRequest('EVK-TEST-1', 4);

        $this->actingAs($officer)
            ->patch(route('petugas.permintaan-evakuasi.update', $request), [
                'status' => 'accepted',
                'shelter_id' => $shelter->id,
            ])->assertRedirect();
        $this->patch(route('petugas.permintaan-evakuasi.update', $request), ['status' => 'in_progress'])
            ->assertRedirect();
        $this->patch(route('petugas.permintaan-evakuasi.update', $request), ['status' => 'completed'])
            ->assertRedirect();
        $this->assertSame(4, $shelter->fresh()->occupant_count);

        $secondRequest = $this->makeEvacuationRequest('EVK-TEST-2', 2);
        $this->patch(route('petugas.permintaan-evakuasi.update', $secondRequest), [
            'status' => 'accepted',
            'shelter_id' => $shelter->id,
        ])->assertRedirect();
        $this->patch(route('petugas.permintaan-evakuasi.update', $secondRequest), ['status' => 'in_progress'])
            ->assertRedirect();
        $this->patch(route('petugas.permintaan-evakuasi.update', $secondRequest), ['status' => 'completed'])
            ->assertStatus(409);

        $this->assertSame('in_progress', $secondRequest->fresh()->status);
        $this->assertSame(4, $shelter->fresh()->occupant_count);
    }

    public function test_backend_endpoints_enforce_roles_and_seeded_permissions(): void
    {
        $coordinator = $this->makeUser('koordinator_relawan');

        $this->actingAs($coordinator)
            ->getJson(route('backend.petugas.shelters.index'))
            ->assertForbidden();

        $this->actingAs($this->makeUser('petugas_bpbd'))
            ->getJson(route('backend.public.shelters'))
            ->assertOk();
    }

    public function test_admin_can_update_users_but_cannot_disable_themselves(): void
    {
        $admin = $this->makeUser('admin_sistem');
        $target = $this->makeUser('masyarakat');

        $this->actingAs($admin)
            ->patchJson(route('backend.admin.users.update', $target), [
                'name' => 'Nama Diperbarui',
                'role' => 'Koordinator Relawan',
            ])
            ->assertOk()
            ->assertJsonPath('data.role', 'koordinator_relawan');

        $this->patchJson(route('backend.admin.users.update', $admin), ['is_active' => false])
            ->assertUnprocessable();
        $this->assertTrue($admin->fresh()->is_active);
        $this->assertDatabaseHas('activity_logs', [
            'category' => 'user',
            'action' => 'updated',
            'subject_id' => $target->id,
        ]);
    }

    public function test_admin_settings_are_type_checked_and_persisted(): void
    {
        $admin = $this->makeUser('admin_sistem');

        $this->actingAs($admin)
            ->putJson(route('backend.admin.settings.update'), [
                'settings' => [
                    ['key' => 'map.default_zoom', 'value' => '13', 'type' => 'integer'],
                    ['key' => 'feature.reports_enabled', 'value' => 'true', 'type' => 'boolean'],
                ],
            ])->assertOk();

        $this->assertSame('13', SystemSetting::whereKey('map.default_zoom')->value('value'));
        $this->assertSame($admin->id, SystemSetting::whereKey('feature.reports_enabled')->value('updated_by'));

        $this->putJson(route('backend.admin.settings.update'), [
            'settings' => [['key' => 'map.default_zoom', 'value' => 'zoom', 'type' => 'integer']],
        ])->assertUnprocessable();
    }

    public function test_public_evacuation_api_accepts_and_tracks_requests(): void
    {
        $response = $this->postJson(route('backend.public.evacuation-requests.store'), [
            'requester_name' => 'Pemohon API',
            'contact_phone' => '081234567890',
            'pickup_address' => 'Jalan Pasar',
            'village' => 'Mon Geudong',
            'latitude' => 5.18,
            'longitude' => 97.15,
            'people_count' => 2,
            'agreement' => '1',
        ]);
        $response->assertCreated()->assertJsonPath('data.status', 'pending');
        $request = EvacuationRequest::firstOrFail();

        $this->postJson(route('backend.public.status.lookup'), [
            'type' => 'evacuation_request',
            'reference' => $request->request_number,
            'contact_phone' => '081234567890',
        ])->assertOk()->assertJsonPath('data.reference', $request->request_number);

        $this->getJson(route('backend.public.flood-reports'))->assertOk();
        $this->getJson(route('backend.public.shelters'))->assertOk();
    }

    private function makeUser(string $role): User
    {
        return User::create([
            'name' => ucfirst($role).' Uji',
            'email' => uniqid($role.'-', true).'@example.test',
            'password' => 'password123',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function makeEvacuationRequest(string $number, int $people): EvacuationRequest
    {
        return EvacuationRequest::create([
            'request_number' => $number,
            'requester_name' => 'Warga Uji',
            'contact_phone' => '081234567890',
            'pickup_address' => 'Jalan Pasar',
            'village' => 'Mon Geudong',
            'latitude' => 5.18,
            'longitude' => 97.15,
            'people_count' => $people,
            'priority' => 'medium',
            'status' => 'pending',
        ]);
    }
}
