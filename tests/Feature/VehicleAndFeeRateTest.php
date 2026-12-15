<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\Building;
use App\Models\FeeType;
use App\Models\Floor;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehicleAndFeeRateTest extends TestCase
{
    use RefreshDatabase;

    public function test_quan_ly_dang_ky_va_huy_phuong_tien_thanh_cong(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        $building = Building::create(['BuildingName' => 'Tòa A', 'Address' => 'Hà Nội', 'IsDeleted' => false]);
        $floor = Floor::create(['BuildingId' => $building->BuildingId, 'FloorNumber' => 1, 'IsDeleted' => false]);
        $apt = Apartment::create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0101',
            'Area' => 65.0,
            'Status' => 'OCCUPIED',
            'IsDeleted' => false,
        ]);

        FeeType::create([
            'Code' => 'PARKING_MOTO',
            'Name' => 'Gửi xe máy',
            'Unit' => 'xe/tháng',
            'CalculationType' => 'FIXED',
            'IsActive' => true,
            'IsDeleted' => false,
        ]);

        $this->actingAs($manager)->postJson('/vehicles', [
            'ApartmentId' => $apt->ApartmentId,
            'LicensePlate' => '29A1-12345',
            'VehicleType' => 'PARKING_MOTO',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $vehicle = Vehicle::where('LicensePlate', '29A1-12345')->firstOrFail();

        $this->actingAs($manager)->postJson("/vehicles/{$vehicle->VehicleId}/cancel")
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertTrue((bool) $vehicle->fresh()->IsDeleted);
    }

    public function test_quan_ly_tao_bieu_phi_va_bat_tat_trang_thai(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);

        $this->actingAs($manager)->postJson('/fee-rates', [
            'Code' => 'PARKING_EBIKE',
            'Name' => 'Gửi xe đạp điện',
            'Unit' => 'xe/tháng',
            'CalculationType' => 'FIXED',
            'UnitPrice' => 80000,
            'EffectiveFrom' => now()->toDateString(),
        ])->assertStatus(200)->assertJson(['success' => true]);

        $fee = FeeType::where('Code', 'PARKING_EBIKE')->firstOrFail();
        $this->assertTrue((bool) $fee->IsActive);

        $this->actingAs($manager)->postJson("/fee-rates/{$fee->FeeTypeId}/deactivate")
            ->assertStatus(200)
            ->assertJson(['success' => true]);
        $this->assertFalse((bool) $fee->fresh()->IsActive);

        $this->actingAs($manager)->postJson("/fee-rates/{$fee->FeeTypeId}/activate")
            ->assertStatus(200)
            ->assertJson(['success' => true]);
        $this->assertTrue((bool) $fee->fresh()->IsActive);
    }
}

