<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\ApartmentResident;
use App\Models\Building;
use App\Models\Floor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResidentTest extends TestCase
{
    use RefreshDatabase;

    private function seedTwoApartments(): array
    {
        $building = Building::create(['BuildingName' => 'Tòa A', 'Address' => 'Hà Nội', 'IsDeleted' => false]);
        $floor = Floor::create(['BuildingId' => $building->BuildingId, 'FloorNumber' => 1, 'IsDeleted' => false]);
        $apt1 = Apartment::create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0101',
            'Area' => 68.5,
            'Status' => 'VACANT',
            'IsDeleted' => false,
        ]);
        $apt2 = Apartment::create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0102',
            'Area' => 72.0,
            'Status' => 'VACANT',
            'IsDeleted' => false,
        ]);

        return [$apt1, $apt2];
    }

    public function test_manager_can_create_resident_with_multiple_apartments(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$apt1, $apt2] = $this->seedTwoApartments();

        $this->actingAs($manager)->postJson('/residents', [
            'UserName' => 'resident_multi',
            'FullName' => 'Nguyễn Đa Căn',
            'Password' => 'secret123',
            'Phone' => '0911222333',
            'Email' => 'multi@example.com',
            'CitizenId' => '079099888777',
            'apartment_id' => "{$apt1->ApartmentId},{$apt2->ApartmentId}",
        ])->assertStatus(200)->assertJson(['success' => true]);

        $resident = User::where('UserName', 'resident_multi')->firstOrFail();

        $this->assertDatabaseHas('ApartmentResident', [
            'UserId' => $resident->UserId,
            'ApartmentId' => $apt1->ApartmentId,
            'Status' => 'ACTIVE',
        ]);
        $this->assertDatabaseHas('ApartmentResident', [
            'UserId' => $resident->UserId,
            'ApartmentId' => $apt2->ApartmentId,
            'Status' => 'ACTIVE',
        ]);
        $this->assertSame('OCCUPIED', $apt1->fresh()->Status);
        $this->assertSame('OCCUPIED', $apt2->fresh()->Status);
    }

    public function test_resident_can_leave_specific_apartment_and_stay_active_in_remaining_apartment(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$apt1, $apt2] = $this->seedTwoApartments();
        $apt1->update(['Status' => 'OCCUPIED']);
        $apt2->update(['Status' => 'OCCUPIED']);

        $resident = User::factory()->create(['Role' => 'RESIDENT', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        ApartmentResident::create([
            'UserId' => $resident->UserId,
            'ApartmentId' => $apt1->ApartmentId,
            'StartDate' => now()->subMonth()->toDateString(),
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
        ]);
        ApartmentResident::create([
            'UserId' => $resident->UserId,
            'ApartmentId' => $apt2->ApartmentId,
            'StartDate' => now()->subMonth()->toDateString(),
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
        ]);

        // Leave only apt1 -> apt1 becomes VACANT, resident stays ACTIVE in apt2
        $this->actingAs($manager)->patchJson("/residents/{$resident->UserId}/status", [
            'Status' => 'INACTIVE',
            'leave_apartment_ids' => [$apt1->ApartmentId],
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertSame('ACTIVE', $resident->fresh()->Status);
        $this->assertSame('VACANT', $apt1->fresh()->Status);
        $this->assertSame('OCCUPIED', $apt2->fresh()->Status);

        // Leave remaining apt2 -> resident becomes INACTIVE and apt2 becomes VACANT
        $this->actingAs($manager)->patchJson("/residents/{$resident->UserId}/status", [
            'Status' => 'INACTIVE',
            'leave_apartment_ids' => [$apt2->ApartmentId],
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertSame('INACTIVE', $resident->fresh()->Status);
        $this->assertSame('VACANT', $apt2->fresh()->Status);
    }

    public function test_reactivating_resident_requires_at_least_one_apartment_and_supports_multi_select(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$apt1, $apt2] = $this->seedTwoApartments();
        $resident = User::factory()->create(['Role' => 'RESIDENT', 'Status' => 'INACTIVE', 'IsDeleted' => false]);

        // Missing apartment when reactivating -> 422
        $this->actingAs($manager)->patchJson("/residents/{$resident->UserId}/status", [
            'Status' => 'ACTIVE',
        ])->assertStatus(422)->assertJsonValidationErrors(['apartment_ids']);

        // Reactivate with 2 apartments -> 200
        $this->actingAs($manager)->patchJson("/residents/{$resident->UserId}/status", [
            'Status' => 'ACTIVE',
            'apartment_id' => "{$apt1->ApartmentId},{$apt2->ApartmentId}",
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertSame('ACTIVE', $resident->fresh()->Status);
        $this->assertSame('OCCUPIED', $apt1->fresh()->Status);
        $this->assertSame('OCCUPIED', $apt2->fresh()->Status);
    }
}
