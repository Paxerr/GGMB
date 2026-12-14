<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\Building;
use App\Models\FeeRate;
use App\Models\FeeType;
use App\Models\Floor;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\MeterReading;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UtilityAndInvoiceTest extends TestCase
{
    use RefreshDatabase;

    private function seedUtilityFixtures(): array
    {
        $building = Building::create(['BuildingName' => 'Tòa A', 'Address' => 'Hà Nội', 'IsDeleted' => false]);
        $floor = Floor::create(['BuildingId' => $building->BuildingId, 'FloorNumber' => 1, 'IsDeleted' => false]);
        $apt = Apartment::create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0101',
            'Area' => 60.0,
            'Status' => 'OCCUPIED',
            'IsDeleted' => false,
        ]);

        $electric = FeeType::create([
            'Code' => 'ELECTRIC',
            'Name' => 'Tiền điện',
            'Unit' => 'kWh',
            'CalculationType' => 'METER',
            'IsActive' => true,
            'IsDeleted' => false,
        ]);

        $rate = FeeRate::create([
            'FeeTypeId' => $electric->FeeTypeId,
            'UnitPrice' => 3500,
            'EffectiveFrom' => now()->subYear()->toDateString(),
        ]);

        return [$apt, $electric, $rate];
    }

    public function test_sua_chi_so_dien_nuoc_dong_bo_hoa_don_chua_thu_va_chan_ky_da_thanh_toan(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$apt, $electric, $rate] = $this->seedUtilityFixtures();

        $reading = MeterReading::create([
            'ApartmentId' => $apt->ApartmentId,
            'FeeTypeId' => $electric->FeeTypeId,
            'BillingPeriod' => '02/2026',
            'PreviousReading' => 100,
            'CurrentReading' => 150,
            'Consumption' => 50,
            'RecordedByUserId' => $manager->UserId,
            'RecordedAt' => now(),
        ]);

        $invoice = Invoice::create([
            'ApartmentId' => $apt->ApartmentId,
            'BillingPeriod' => '02/2026',
            'TotalAmount' => 175000,
            'Status' => 'UNPAID',
            'DueDate' => now()->addDays(10)->toDateString(),
            'CreatedByUserId' => $manager->UserId,
            'CreatedAt' => now(),
        ]);

        InvoiceItem::create([
            'InvoiceId' => $invoice->InvoiceId,
            'FeeTypeId' => $electric->FeeTypeId,
            'FeeRateId' => $rate->FeeRateId,
            'Quantity' => 50,
            'UnitPrice' => 3500,
            'Amount' => 175000,
        ]);

        // Correct reading from 150 -> 170 (consumption 70 -> 245,000) -> syncs unpaid invoice
        $this->actingAs($manager)->postJson('/utilities/correct', [
            'MeterReadingId' => $reading->MeterReadingId,
            'PreviousReading' => 100,
            'CurrentReading' => 170,
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertEquals(70, (float) $reading->fresh()->Consumption);
        $this->assertEquals(245000, (float) $invoice->fresh()->TotalAmount);

        // Once invoice is PAID, correcting meter reading must be blocked
        $invoice->update(['Status' => 'PAID', 'PaidAt' => now()]);

        $this->actingAs($manager)->postJson('/utilities/correct', [
            'MeterReadingId' => $reading->MeterReadingId,
            'PreviousReading' => 100,
            'CurrentReading' => 180,
        ])->assertStatus(400);

        $this->assertEquals(70, (float) $reading->fresh()->Consumption);
    }

    public function test_quan_ly_lap_hoa_don_chan_trung_ky_va_thu_tien_thanh_cong(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$apt, $electric] = $this->seedUtilityFixtures();

        MeterReading::create([
            'ApartmentId' => $apt->ApartmentId,
            'FeeTypeId' => $electric->FeeTypeId,
            'BillingPeriod' => '03/2026',
            'PreviousReading' => 0,
            'CurrentReading' => 100,
            'Consumption' => 100,
            'RecordedByUserId' => $manager->UserId,
            'RecordedAt' => now(),
        ]);

        $this->actingAs($manager)->postJson('/invoices', [
            'ApartmentId' => $apt->ApartmentId,
            'BillingPeriod' => '03/2026',
            'DueDate' => now()->addDays(10)->toDateString(),
            'TotalAmount' => 350000,
            'items' => [
                [
                    'selected' => '1',
                    'fee_type_id' => $electric->FeeTypeId,
                    'quantity' => 100,
                    'unit_price' => 3500,
                    'amount' => 350000,
                ],
            ],
        ])->assertStatus(200)->assertJson(['success' => true]);

        $invoice = Invoice::where('ApartmentId', $apt->ApartmentId)
            ->where('BillingPeriod', '03/2026')
            ->firstOrFail();

        // Duplicate billing period -> blocked
        $this->actingAs($manager)->postJson('/invoices', [
            'ApartmentId' => $apt->ApartmentId,
            'BillingPeriod' => '03/2026',
            'DueDate' => now()->addDays(10)->toDateString(),
            'TotalAmount' => 350000,
            'items' => [
                [
                    'selected' => '1',
                    'fee_type_id' => $electric->FeeTypeId,
                    'quantity' => 100,
                    'unit_price' => 3500,
                    'amount' => 350000,
                ],
            ],
        ])->assertStatus(400);

        // Collect payment -> PAID
        $this->actingAs($manager)->postJson("/invoices/{$invoice->InvoiceId}/collect", [
            'PaymentType' => 'TRANSFER',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertSame('PAID', $invoice->fresh()->Status);
        $this->assertSame('TRANSFER', $invoice->fresh()->PaymentType);
    }

    public function test_lap_hoa_don_tu_tinh_tien_tu_bieu_phi_khong_tin_gia_tu_client(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$apt, $electric] = $this->seedUtilityFixtures();

        MeterReading::create([
            'ApartmentId' => $apt->ApartmentId,
            'FeeTypeId' => $electric->FeeTypeId,
            'BillingPeriod' => '04/2026',
            'PreviousReading' => 0,
            'CurrentReading' => 100,
            'Consumption' => 100,
            'RecordedByUserId' => $manager->UserId,
            'RecordedAt' => now(),
        ]);

        // Client cố tình gửi giá 1đ và tổng 1đ -> Server phải tự tính 100 * 3500 = 350000
        $this->actingAs($manager)->postJson('/invoices', [
            'ApartmentId' => $apt->ApartmentId,
            'BillingPeriod' => '04/2026',
            'DueDate' => now()->addDays(10)->toDateString(),
            'TotalAmount' => 1,
            'items' => [
                [
                    'selected' => '1',
                    'fee_type_id' => $electric->FeeTypeId,
                    'quantity' => 100,
                    'unit_price' => 1,
                    'amount' => 1,
                ],
            ],
        ])->assertStatus(200)->assertJson(['success' => true]);

        $invoice = Invoice::where('ApartmentId', $apt->ApartmentId)
            ->where('BillingPeriod', '04/2026')
            ->firstOrFail();

        $this->assertEquals(350000, (float) $invoice->TotalAmount);
    }

    public function test_ky_thuat_vien_bi_chan_neu_gui_chi_so_moi_nho_hon_chi_so_cu(): void
    {
        $tech = User::factory()->create(['Role' => 'TECHNICIAN', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$apt, $electric] = $this->seedUtilityFixtures();

        $this->actingAs($tech)->postJson('/tech/utilities', [
            'readings' => [
                [
                    'apartment_id' => $apt->ApartmentId,
                    'fee_type_id' => $electric->FeeTypeId,
                    'previous_reading' => 200,
                    'current_reading' => 100,
                    'billing_period' => '05/2026',
                ],
            ],
        ])->assertStatus(422);
    }

    public function test_bo_chon_checkbox_khoan_phi_khong_bi_tinh_vao_hoa_don(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$apt, $electric] = $this->seedUtilityFixtures();

        $water = FeeType::create(['Code' => 'WATER', 'Name' => 'Nước sinh hoạt', 'Unit' => 'm3', 'IsActive' => true]);
        FeeRate::create([
            'FeeTypeId' => $water->FeeTypeId,
            'UnitPrice' => 18000,
            'EffectiveFrom' => now()->subYear()->toDateString(),
        ]);

        MeterReading::create([
            'ApartmentId' => $apt->ApartmentId,
            'FeeTypeId' => $electric->FeeTypeId,
            'BillingPeriod' => '06/2026',
            'PreviousReading' => 0,
            'CurrentReading' => 50,
            'Consumption' => 50,
            'RecordedByUserId' => $manager->UserId,
            'RecordedAt' => now(),
        ]);
        MeterReading::create([
            'ApartmentId' => $apt->ApartmentId,
            'FeeTypeId' => $water->FeeTypeId,
            'BillingPeriod' => '06/2026',
            'PreviousReading' => 0,
            'CurrentReading' => 10,
            'Consumption' => 10,
            'RecordedByUserId' => $manager->UserId,
            'RecordedAt' => now(),
        ]);

        $this->actingAs($manager)->postJson('/invoices', [
            'ApartmentId' => $apt->ApartmentId,
            'BillingPeriod' => '06/2026',
            'DueDate' => now()->addDays(10)->toDateString(),
            'TotalAmount' => 355000,
            'items' => [
                [
                    'selected' => '1',
                    'fee_type_id' => $electric->FeeTypeId,
                    'quantity' => 50,
                ],
                [
                    // Không có 'selected' (mô phỏng checkbox bị bỏ tick nhưng hidden input vẫn gửi)
                    'fee_type_id' => $water->FeeTypeId,
                    'quantity' => 10,
                ],
            ],
        ])->assertStatus(200)->assertJson(['success' => true]);

        $invoice = Invoice::where('ApartmentId', $apt->ApartmentId)
            ->where('BillingPeriod', '06/2026')
            ->firstOrFail();

        $this->assertEquals(175000, (float) $invoice->TotalAmount);
        $this->assertCount(1, $invoice->items);
    }

    public function test_lap_hoa_don_tu_lay_so_luong_tu_db_va_bo_qua_don_gia_tuong_lai(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$apt, $electric] = $this->seedUtilityFixtures();

        // Biểu phí tương lai không được phép áp dụng hôm nay
        FeeRate::create([
            'FeeTypeId' => $electric->FeeTypeId,
            'UnitPrice' => 99999,
            'EffectiveFrom' => now()->addMonth()->toDateString(),
        ]);

        MeterReading::create([
            'ApartmentId' => $apt->ApartmentId,
            'FeeTypeId' => $electric->FeeTypeId,
            'BillingPeriod' => '07/2026',
            'PreviousReading' => 10,
            'CurrentReading' => 90,
            'Consumption' => 80,
            'RecordedByUserId' => $manager->UserId,
            'RecordedAt' => now(),
        ]);

        // Client cố tình gửi quantity = 1 để gian lận -> server phải lấy 80 từ DB * 3500 = 280000
        $this->actingAs($manager)->postJson('/invoices', [
            'ApartmentId' => $apt->ApartmentId,
            'BillingPeriod' => '07/2026',
            'DueDate' => now()->addDays(10)->toDateString(),
            'TotalAmount' => 3500,
            'items' => [
                [
                    'selected' => '1',
                    'fee_type_id' => $electric->FeeTypeId,
                    'quantity' => 1,
                ],
            ],
        ])->assertStatus(200)->assertJson(['success' => true]);

        $invoice = Invoice::where('ApartmentId', $apt->ApartmentId)
            ->where('BillingPeriod', '07/2026')
            ->firstOrFail();

        $this->assertEquals(280000, (float) $invoice->TotalAmount);
    }

    public function test_ky_thuat_vien_khong_the_sua_chi_so_cu_tu_request(): void
    {
        $tech = User::factory()->create(['Role' => 'TECHNICIAN', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$apt, $electric] = $this->seedUtilityFixtures();

        MeterReading::create([
            'ApartmentId' => $apt->ApartmentId,
            'FeeTypeId' => $electric->FeeTypeId,
            'BillingPeriod' => '08/2026',
            'PreviousReading' => 100,
            'CurrentReading' => 150,
            'Consumption' => 50,
            'RecordedByUserId' => $tech->UserId,
            'RecordedAt' => now()->subDay(),
        ]);

        // Client gửi previous_reading = 50, current_reading = 120 (< 150 trong DB) -> bị chặn 400
        $this->actingAs($tech)->postJson('/tech/utilities', [
            'readings' => [
                [
                    'apartment_id' => $apt->ApartmentId,
                    'fee_type_id' => $electric->FeeTypeId,
                    'previous_reading' => 50,
                    'current_reading' => 120,
                    'billing_period' => '09/2026',
                ],
            ],
        ])->assertStatus(400);
    }
}
