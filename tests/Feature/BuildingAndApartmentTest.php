<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\ApartmentResident;
use App\Models\Building;
use App\Models\Floor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuildingAndApartmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_quan_ly_tao_toa_nha_va_tang_thanh_cong(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);

        $this->actingAs($manager)->postJson('/buildings', [
            'BuildingName' => 'Tòa S1',
            'Address' => '123 Đường Giải Phóng',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $building = Building::where('BuildingName', 'Tòa S1')->firstOrFail();

        $this->actingAs($manager)->postJson("/buildings/{$building->BuildingId}/floors", [
            'FloorNumber' => 1,
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertDatabaseHas('Floor', [
            'BuildingId' => $building->BuildingId,
            'FloorNumber' => 1,
            'IsDeleted' => false,
        ]);
    }

    public function test_tao_can_ho_va_chi_hien_thi_cu_dan_dang_o(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        $building = Building::create(['BuildingName' => 'Tòa A', 'Address' => 'Hà Nội', 'IsDeleted' => false]);
        $floor = Floor::create(['BuildingId' => $building->BuildingId, 'FloorNumber' => 1, 'IsDeleted' => false]);

        $this->actingAs($manager)->postJson('/apartments', [
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0101',
            'Area' => 68.5,
            'Status' => 'VACANT',
            'Description' => 'Căn góc 2PN',
        ])->assertStatus(200);

        $apartment = Apartment::where('ApartmentNumber', '0101')->firstOrFail();

        $activeUser = User::factory()->create(['FullName' => 'Cư Dân Đang Ở', 'Role' => 'RESIDENT', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        $leftUser = User::factory()->create(['FullName' => 'Cư Dân Đã Rời', 'Role' => 'RESIDENT', 'Status' => 'INACTIVE', 'IsDeleted' => false]);

        ApartmentResident::create([
            'UserId' => $activeUser->UserId,
            'ApartmentId' => $apartment->ApartmentId,
            'StartDate' => now()->toDateString(),
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
        ]);
        ApartmentResident::create([
            'UserId' => $leftUser->UserId,
            'ApartmentId' => $apartment->ApartmentId,
            'StartDate' => now()->subMonths(6)->toDateString(),
            'EndDate' => now()->subDay()->toDateString(),
            'Status' => 'INACTIVE',
            'IsDeleted' => false,
        ]);

        // Detail drawer & standalone edit only show ACTIVE residents, never INACTIVE
        $detailRes = $this->actingAs($manager)->get("/apartments?selected_id={$apartment->ApartmentId}");
        $detailRes->assertStatus(200);
        $detailRes->assertSee('Cư Dân Đang Ở');
        $detailRes->assertDontSee('Cư Dân Đã Rời');

        $editRes = $this->actingAs($manager)->get("/apartments/{$apartment->ApartmentId}/edit");
        $editRes->assertStatus(200);
        $editRes->assertSee('Cư Dân Đang Ở');
        $editRes->assertDontSee('Cư Dân Đã Rời');
    }

    public function test_sinh_ma_can_ho_theo_tien_to_toa_nha_chuan_seeder(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        $buildingA = Building::create(['BuildingName' => 'GGMB Residence · Tòa A', 'Address' => 'Hà Nội', 'IsDeleted' => false]);
        $buildingB = Building::create(['BuildingName' => 'GGMB Residence · Tòa B', 'Address' => 'Hà Nội', 'IsDeleted' => false]);

        $this->actingAs($manager)->postJson("/buildings/{$buildingA->BuildingId}/floors", [
            'floor_number' => 1,
            'unit_count' => 2,
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->actingAs($manager)->postJson("/buildings/{$buildingB->BuildingId}/floors", [
            'floor_number' => 1,
            'unit_count' => 2,
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertDatabaseHas('Apartment', ['ApartmentNumber' => '0101']);
        $this->assertDatabaseHas('Apartment', ['ApartmentNumber' => '0102']);
        $this->assertDatabaseHas('Apartment', ['ApartmentNumber' => 'B0101']);
        $this->assertDatabaseHas('Apartment', ['ApartmentNumber' => 'B0102']);
    }
}
