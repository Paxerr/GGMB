<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\Building;
use App\Models\FeeRate;
use App\Models\FeeType;
use App\Models\Floor;
use App\Models\Invoice;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\FeeRateService;
use App\Services\InvoiceService;
use App\Services\VehicleService;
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
            'VehicleType' => 'MOTORBIKE',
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

    public function test_tu_choi_loai_phuong_tien_khong_hop_le_va_khong_dung_ma_fee_type(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        $building = Building::create(['BuildingName' => 'Tòa A', 'Address' => 'Hà Nội', 'IsDeleted' => false]);
        $floor = Floor::create(['BuildingId' => $building->BuildingId, 'FloorNumber' => 1, 'IsDeleted' => false]);
        $apt = Apartment::create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0102',
            'Area' => 65.0,
            'Status' => 'OCCUPIED',
            'IsDeleted' => false,
        ]);

        // Không được phép gửi mã FeeType (PARKING_MOTO) hoặc giá trị lạ làm VehicleType
        $this->actingAs($manager)->postJson('/vehicles', [
            'ApartmentId' => $apt->ApartmentId,
            'LicensePlate' => '29A1-99999',
            'VehicleType' => 'PARKING_MOTO',
        ])->assertStatus(422)->assertJsonValidationErrors(['VehicleType']);

        $this->actingAs($manager)->postJson('/vehicles', [
            'ApartmentId' => $apt->ApartmentId,
            'LicensePlate' => '29A1-99998',
            'VehicleType' => 'HELICOPTER',
        ])->assertStatus(422)->assertJsonValidationErrors(['VehicleType']);

        $vehicle = Vehicle::create([
            'ApartmentId' => $apt->ApartmentId,
            'LicensePlate' => '29A1-11111',
            'VehicleType' => 'MOTORBIKE',
            'IsDeleted' => false,
        ]);

        $this->actingAs($manager)->putJson("/vehicles/{$vehicle->VehicleId}", [
            'ApartmentId' => $apt->ApartmentId,
            'LicensePlate' => '29A1-11111',
            'VehicleType' => 'PARKING_CAR',
        ])->assertStatus(422)->assertJsonValidationErrors(['VehicleType']);
    }

    public function test_tinh_phi_gui_xe_preview_khop_backend_khong_gop_xe_dien_xe_dap_vao_xe_may(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        $building = Building::create(['BuildingName' => 'Tòa A', 'Address' => 'Hà Nội', 'IsDeleted' => false]);
        $floor = Floor::create(['BuildingId' => $building->BuildingId, 'FloorNumber' => 1, 'IsDeleted' => false]);
        $apt = Apartment::create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0103',
            'Area' => 70.0,
            'Status' => 'OCCUPIED',
            'IsDeleted' => false,
        ]);

        $feeMoto = FeeType::create(['Code' => 'PARKING_MOTO', 'Name' => 'Gửi xe máy', 'Unit' => 'xe/tháng', 'IsActive' => true]);
        $feeCar = FeeType::create(['Code' => 'PARKING_CAR', 'Name' => 'Gửi ô tô', 'Unit' => 'xe/tháng', 'IsActive' => true]);
        $feeEbike = FeeType::create(['Code' => 'PARKING_EBIKE', 'Name' => 'Gửi xe máy điện', 'Unit' => 'xe/tháng', 'IsActive' => true]);

        FeeRate::create(['FeeTypeId' => $feeMoto->FeeTypeId, 'UnitPrice' => 100000, 'EffectiveFrom' => now()->subYear()->toDateString()]);
        FeeRate::create(['FeeTypeId' => $feeCar->FeeTypeId, 'UnitPrice' => 1200000, 'EffectiveFrom' => now()->subYear()->toDateString()]);
        FeeRate::create(['FeeTypeId' => $feeEbike->FeeTypeId, 'UnitPrice' => 80000, 'EffectiveFrom' => now()->subYear()->toDateString()]);

        $moto = Vehicle::create(['ApartmentId' => $apt->ApartmentId, 'LicensePlate' => '29A1-00001', 'VehicleType' => 'MOTORBIKE', 'IsDeleted' => false]);
        Vehicle::create(['ApartmentId' => $apt->ApartmentId, 'LicensePlate' => '30A-00002', 'VehicleType' => 'CAR', 'IsDeleted' => false]);
        Vehicle::create(['ApartmentId' => $apt->ApartmentId, 'LicensePlate' => '29MD-00003', 'VehicleType' => 'ELECTRIC_BIKE', 'IsDeleted' => false]);
        Vehicle::create(['ApartmentId' => $apt->ApartmentId, 'LicensePlate' => 'XD-00004', 'VehicleType' => 'BICYCLE', 'IsDeleted' => false]);

        $previewData = app(InvoiceService::class)->getIndexData([]);
        $aptPreview = $previewData['apartmentBillingData'][$apt->ApartmentId];

        $this->assertSame(1, $aptPreview['vehicles_moto']);
        $this->assertSame(1, $aptPreview['vehicles_car']);
        $this->assertSame(1, $aptPreview['vehicles_by_type']['ELECTRIC_BIKE']);
        $this->assertSame(1, $aptPreview['vehicles_by_type']['BICYCLE']);

        // KPI trang phương tiện không được gộp xe điện/xe đạp vào xe máy
        $vehicleKpi = app(VehicleService::class)->getIndexData([]);
        $this->assertSame(4, $vehicleKpi['totalVehicles']);
        $this->assertSame(1, $vehicleKpi['motorbikesCount']);
        $this->assertSame(1, $vehicleKpi['carsCount']);
        $this->assertSame(2, $vehicleKpi['otherVehiclesCount']);

        // Lập hóa đơn: số lượng backend phải khớp 100% với preview
        $this->actingAs($manager)->postJson('/invoices', [
            'ApartmentId' => $apt->ApartmentId,
            'BillingPeriod' => '05/2026',
            'DueDate' => now()->addDays(10)->toDateString(),
            'items' => [
                ['selected' => '1', 'fee_type_id' => $feeMoto->FeeTypeId, 'quantity' => 99],
                ['selected' => '1', 'fee_type_id' => $feeCar->FeeTypeId, 'quantity' => 99],
                ['selected' => '1', 'fee_type_id' => $feeEbike->FeeTypeId, 'quantity' => 99],
            ],
        ])->assertStatus(200)->assertJson(['success' => true]);

        $invoice = Invoice::with('items')->where('ApartmentId', $apt->ApartmentId)->where('BillingPeriod', '05/2026')->firstOrFail();
        $qtyByFeeType = $invoice->items->pluck('Quantity', 'FeeTypeId')->map(fn ($v) => (float) $v)->all();

        $this->assertEquals(1.0, $qtyByFeeType[$feeMoto->FeeTypeId]);
        $this->assertEquals(1.0, $qtyByFeeType[$feeCar->FeeTypeId]);
        $this->assertEquals(1.0, $qtyByFeeType[$feeEbike->FeeTypeId]);
        $this->assertEquals(1380000.0, (float) $invoice->TotalAmount);

        // Hủy xe máy -> preview và KPI cập nhật về 0 xe máy
        $this->actingAs($manager)->postJson("/vehicles/{$moto->VehicleId}/cancel")
            ->assertStatus(200)->assertJson(['success' => true]);

        $previewAfterCancel = app(InvoiceService::class)->getIndexData([]);
        $this->assertSame(0, $previewAfterCancel['apartmentBillingData'][$apt->ApartmentId]['vehicles_moto']);

        $kpiAfterCancel = app(VehicleService::class)->getIndexData([]);
        $this->assertSame(0, $kpiAfterCancel['motorbikesCount']);
        $this->assertSame(3, $kpiAfterCancel['totalVehicles']);
    }

    public function test_bieu_phi_hien_thi_dung_don_vi_trang_thai_va_chan_chong_lan_hieu_luc(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);

        $elec = FeeType::create(['Code' => 'ELECTRIC', 'Name' => 'Điện', 'IsActive' => true]);
        $water = FeeType::create(['Code' => 'WATER', 'Name' => 'Nước', 'IsActive' => true]);
        $mgmt = FeeType::create(['Code' => 'MANAGEMENT', 'Name' => 'Quản lý', 'IsActive' => true]);
        $moto = FeeType::create(['Code' => 'PARKING_MOTO', 'Name' => 'Gửi xe máy', 'IsActive' => true]);
        $inet = FeeType::create(['Code' => 'INTERNET', 'Name' => 'Internet', 'IsActive' => false]);

        FeeRate::create([
            'FeeTypeId' => $elec->FeeTypeId,
            'UnitPrice' => 3500,
            'EffectiveFrom' => now()->subDay()->toDateString(),
            'EffectiveTo' => now()->addMonth()->toDateString(),
        ]);

        $filtered = app(FeeRateService::class)->getFilteredFeeRates(['status' => 'ALL'])->keyBy('code');
        $this->assertSame('kWh', $filtered['ELECTRIC']->unit);
        $this->assertSame('m³', $filtered['WATER']->unit);
        $this->assertSame('m²/tháng', $filtered['MANAGEMENT']->unit);
        $this->assertSame('xe/tháng', $filtered['PARKING_MOTO']->unit);
        $this->assertSame('tháng', $filtered['INTERNET']->unit);
        $this->assertSame('Tạm dừng', $filtered['INTERNET']->status_label);

        $viewRes = $this->actingAs($manager)->get('/fee-rates?status=ALL')->assertStatus(200);
        $viewRes->assertSee('Tạm dừng');

        // Thêm biểu phí chồng lấn khoảng hiện tại -> bị chặn 400
        $this->actingAs($manager)->postJson("/fee-rates/{$elec->FeeTypeId}/rates", [
            'UnitPrice' => 4000,
            'EffectiveFrom' => now()->addDays(5)->toDateString(),
            'EffectiveTo' => now()->addDays(20)->toDateString(),
        ])->assertStatus(400);
    }
}
