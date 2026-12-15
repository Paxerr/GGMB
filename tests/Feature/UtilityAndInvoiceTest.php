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
use App\Services\BillingPeriodNormalizationService;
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

    public function test_nhap_bo_sung_ky_cu_lay_dung_chi_so_ky_nho_hon_gan_nhat_theo_thoi_gian(): void
    {
        $tech = User::factory()->create(['Role' => 'TECHNICIAN', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$apt, $electric] = $this->seedUtilityFixtures();

        MeterReading::create([
            'ApartmentId' => $apt->ApartmentId,
            'FeeTypeId' => $electric->FeeTypeId,
            'BillingPeriod' => '01/2026',
            'PreviousReading' => 100,
            'CurrentReading' => 150,
            'Consumption' => 50,
            'RecordedByUserId' => $tech->UserId,
            'RecordedAt' => now()->subDays(10),
        ]);

        MeterReading::create([
            'ApartmentId' => $apt->ApartmentId,
            'FeeTypeId' => $electric->FeeTypeId,
            'BillingPeriod' => '03/2026',
            'PreviousReading' => 180,
            'CurrentReading' => 240,
            'Consumption' => 60,
            'RecordedByUserId' => $tech->UserId,
            'RecordedAt' => now()->subDays(2),
        ]);

        // Nhập bổ sung kỳ 02/2026 sau khi đã có 03/2026 -> phải lấy 150 từ 01/2026, không lấy 240 của 03/2026
        $this->actingAs($tech)->postJson('/tech/utilities', [
            'readings' => [
                [
                    'apartment_id' => $apt->ApartmentId,
                    'fee_type_id' => $electric->FeeTypeId,
                    'previous_reading' => 0,
                    'current_reading' => 180,
                    'billing_period' => '02/2026',
                ],
            ],
        ])->assertStatus(200)->assertJson(['success' => true]);

        $febReading = MeterReading::where('ApartmentId', $apt->ApartmentId)
            ->where('BillingPeriod', '02/2026')
            ->firstOrFail();

        $this->assertEquals(150.0, (float) $febReading->PreviousReading);
        $this->assertEquals(30.0, (float) $febReading->Consumption);
    }

    public function test_chan_loai_phi_khong_phai_dien_nuoc_va_chan_billing_period_khong_hop_le(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        $tech = User::factory()->create(['Role' => 'TECHNICIAN', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$apt, $electric] = $this->seedUtilityFixtures();

        $mgmt = FeeType::create(['Code' => 'MANAGEMENT', 'Name' => 'Phí quản lý', 'Unit' => 'm²/tháng', 'IsActive' => true]);
        $inactiveWater = FeeType::create(['Code' => 'WATER', 'Name' => 'Nước', 'Unit' => 'm³', 'IsActive' => false]);

        // MANAGEMENT & inactive WATER bị từ chối ở tech/utilities và utilities/first-time
        $this->actingAs($tech)->postJson('/tech/utilities', [
            'readings' => [[
                'apartment_id' => $apt->ApartmentId,
                'fee_type_id' => $mgmt->FeeTypeId,
                'previous_reading' => 0,
                'current_reading' => 10,
                'billing_period' => '05/2026',
            ]],
        ])->assertStatus(422);

        $this->actingAs($manager)->postJson('/utilities/first-time', [
            'ApartmentId' => $apt->ApartmentId,
            'FeeTypeId' => $inactiveWater->FeeTypeId,
            'BillingPeriod' => '05/2026',
            'PreviousReading' => 0,
            'CurrentReading' => 10,
        ])->assertStatus(422);

        // BillingPeriod tháng 13 / 00 bị từ chối
        $this->actingAs($tech)->postJson('/tech/utilities', [
            'readings' => [[
                'apartment_id' => $apt->ApartmentId,
                'fee_type_id' => $electric->FeeTypeId,
                'previous_reading' => 0,
                'current_reading' => 10,
                'billing_period' => '13/2026',
            ]],
        ])->assertStatus(422);

        $this->actingAs($manager)->postJson('/invoices', [
            'ApartmentId' => $apt->ApartmentId,
            'BillingPeriod' => '00/2026',
            'DueDate' => now()->addDays(10)->toDateString(),
            'items' => [['selected' => '1', 'fee_type_id' => $electric->FeeTypeId, 'quantity' => 10]],
        ])->assertStatus(422);
    }

    public function test_sap_xep_so_chi_so_dung_thu_tu_thoi_gian_qua_nam_moi(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$apt, $electric] = $this->seedUtilityFixtures();

        MeterReading::create([
            'ApartmentId' => $apt->ApartmentId,
            'FeeTypeId' => $electric->FeeTypeId,
            'BillingPeriod' => '12/2025',
            'PreviousReading' => 100,
            'CurrentReading' => 120,
            'Consumption' => 20,
            'RecordedByUserId' => $manager->UserId,
            'RecordedAt' => now()->subMonths(2),
        ]);

        MeterReading::create([
            'ApartmentId' => $apt->ApartmentId,
            'FeeTypeId' => $electric->FeeTypeId,
            'BillingPeriod' => '01/2026',
            'PreviousReading' => 120,
            'CurrentReading' => 160,
            'Consumption' => 40,
            'RecordedByUserId' => $manager->UserId,
            'RecordedAt' => now()->subMonth(),
        ]);

        $response = $this->actingAs($manager)->get('/utilities')->assertStatus(200);
        $readings = $response->viewData('readings');
        $periodsOrder = $readings->getCollection()->pluck('period')->values()->all();

        $this->assertSame(['01/2026', '12/2025'], $periodsOrder);
    }

    public function test_chan_thieu_meter_reading_cho_phep_consumption_0_va_chan_tao_lai_hoa_don_da_huy(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$apt, $electric] = $this->seedUtilityFixtures();

        // Chưa có MeterReading kỳ 10/2026 -> bị chặn 400, không tạo hóa đơn
        $this->actingAs($manager)->postJson('/invoices', [
            'ApartmentId' => $apt->ApartmentId,
            'BillingPeriod' => '10/2026',
            'DueDate' => now()->addDays(10)->toDateString(),
            'items' => [['selected' => '1', 'fee_type_id' => $electric->FeeTypeId, 'quantity' => 50]],
        ])->assertStatus(400);

        $this->assertDatabaseMissing('Invoice', ['ApartmentId' => $apt->ApartmentId, 'BillingPeriod' => '10/2026']);

        // MeterReading tồn tại với Consumption = 0 -> hợp lệ
        MeterReading::create([
            'ApartmentId' => $apt->ApartmentId,
            'FeeTypeId' => $electric->FeeTypeId,
            'BillingPeriod' => '10/2026',
            'PreviousReading' => 200,
            'CurrentReading' => 200,
            'Consumption' => 0,
            'RecordedByUserId' => $manager->UserId,
            'RecordedAt' => now(),
        ]);

        $this->actingAs($manager)->postJson('/invoices', [
            'ApartmentId' => $apt->ApartmentId,
            'BillingPeriod' => '10/2026',
            'DueDate' => now()->addDays(10)->toDateString(),
            'items' => [['selected' => '1', 'fee_type_id' => $electric->FeeTypeId, 'quantity' => 99]],
        ])->assertStatus(200)->assertJson(['success' => true]);

        $invoice = Invoice::where('ApartmentId', $apt->ApartmentId)->where('BillingPeriod', '10/2026')->firstOrFail();
        $this->assertEquals(0.0, (float) $invoice->TotalAmount);

        // Hủy hóa đơn -> tạo lại cùng kỳ 10/2026 phải bị từ chối 400 (không lỗi 500)
        $this->actingAs($manager)->postJson("/invoices/{$invoice->InvoiceId}/cancel")
            ->assertStatus(200)->assertJson(['success' => true]);

        $this->actingAs($manager)->postJson('/invoices', [
            'ApartmentId' => $apt->ApartmentId,
            'BillingPeriod' => '10/2026',
            'DueDate' => now()->addDays(10)->toDateString(),
            'items' => [['selected' => '1', 'fee_type_id' => $electric->FeeTypeId, 'quantity' => 0]],
        ])->assertStatus(400);

        $this->assertSame(1, Invoice::where('ApartmentId', $apt->ApartmentId)->where('BillingPeriod', '10/2026')->count());
    }

    public function test_phi_internet_co_dinh_1_thang_va_ap_dung_don_gia_theo_ky_hoa_don(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$apt, $electric, $currentRate] = $this->seedUtilityFixtures();

        // Cập nhật rate hiện tại bắt đầu từ đầu tháng này (3500đ), và thêm rate tháng trước (3000đ)
        $lastMonth = now()->subMonth();
        $currentRate->update(['EffectiveFrom' => now()->startOfMonth()->toDateString()]);
        FeeRate::create([
            'FeeTypeId' => $electric->FeeTypeId,
            'UnitPrice' => 3000,
            'EffectiveFrom' => $lastMonth->copy()->startOfMonth()->toDateString(),
            'EffectiveTo' => $lastMonth->copy()->endOfMonth()->toDateString(),
        ]);

        $internet = FeeType::create(['Code' => 'INTERNET', 'Name' => 'Internet', 'Unit' => 'tháng', 'IsActive' => true]);
        FeeRate::create([
            'FeeTypeId' => $internet->FeeTypeId,
            'UnitPrice' => 200000,
            'EffectiveFrom' => now()->subYear()->toDateString(),
        ]);

        $prevPeriod = $lastMonth->format('m/Y');
        MeterReading::create([
            'ApartmentId' => $apt->ApartmentId,
            'FeeTypeId' => $electric->FeeTypeId,
            'BillingPeriod' => $prevPeriod,
            'PreviousReading' => 0,
            'CurrentReading' => 10,
            'Consumption' => 10,
            'RecordedByUserId' => $manager->UserId,
            'RecordedAt' => now(),
        ]);

        // Gửi quantity = 999 cho INTERNET -> server phải lấy 1 * 200000; Điện kỳ tháng trước lấy 10 * 3000 = 30000
        $this->actingAs($manager)->postJson('/invoices', [
            'ApartmentId' => $apt->ApartmentId,
            'BillingPeriod' => $prevPeriod,
            'DueDate' => now()->addDays(10)->toDateString(),
            'items' => [
                ['selected' => '1', 'fee_type_id' => $electric->FeeTypeId, 'quantity' => 10],
                ['selected' => '1', 'fee_type_id' => $internet->FeeTypeId, 'quantity' => 999],
            ],
        ])->assertStatus(200)->assertJson(['success' => true]);

        $invoice = Invoice::where('ApartmentId', $apt->ApartmentId)->where('BillingPeriod', $prevPeriod)->firstOrFail();
        $this->assertEquals(230000.0, (float) $invoice->TotalAmount);
    }

    public function test_chuan_hoa_billing_period_01_2026_va_2026_01_duoc_coi_la_cung_ky(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$apt, $electric] = $this->seedUtilityFixtures();

        // Dữ liệu cũ trong DB lưu dưới dạng YYYY-MM ('2026-01')
        MeterReading::create([
            'ApartmentId' => $apt->ApartmentId,
            'FeeTypeId' => $electric->FeeTypeId,
            'BillingPeriod' => '2026-01',
            'PreviousReading' => 0,
            'CurrentReading' => 40,
            'Consumption' => 40,
            'RecordedByUserId' => $manager->UserId,
            'RecordedAt' => now(),
        ]);

        // Lập hóa đơn với '2026-01' -> chuẩn hóa lưu thành '01/2026' và tìm đúng MeterReading cũ
        $this->actingAs($manager)->postJson('/invoices', [
            'ApartmentId' => $apt->ApartmentId,
            'BillingPeriod' => '2026-01',
            'DueDate' => now()->addDays(10)->toDateString(),
            'items' => [['selected' => '1', 'fee_type_id' => $electric->FeeTypeId, 'quantity' => 1]],
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertDatabaseHas('Invoice', [
            'ApartmentId' => $apt->ApartmentId,
            'BillingPeriod' => '01/2026',
            'TotalAmount' => 140000,
        ]);

        // Tạo tiếp hóa đơn với '01/2026' -> bị chặn trùng kỳ (coi là cùng kỳ với 2026-01)
        $this->actingAs($manager)->postJson('/invoices', [
            'ApartmentId' => $apt->ApartmentId,
            'BillingPeriod' => '01/2026',
            'DueDate' => now()->addDays(10)->toDateString(),
            'items' => [['selected' => '1', 'fee_type_id' => $electric->FeeTypeId, 'quantity' => 1]],
        ])->assertStatus(400);
    }

    public function test_sap_xep_danh_sach_hoa_don_theo_nam_thang_thuc_te_va_chuan_hoa_du_lieu_cu(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$apt, $electric] = $this->seedUtilityFixtures();

        Invoice::create([
            'ApartmentId' => $apt->ApartmentId,
            'BillingPeriod' => '12/2025',
            'TotalAmount' => 100000,
            'Status' => 'PAID',
            'DueDate' => '2025-12-20',
            'CreatedByUserId' => $manager->UserId,
            'CreatedAt' => now()->subMonths(3),
        ]);
        Invoice::create([
            'ApartmentId' => $apt->ApartmentId,
            'BillingPeriod' => '2026-01',
            'TotalAmount' => 120000,
            'Status' => 'UNPAID',
            'DueDate' => '2026-01-20',
            'CreatedByUserId' => $manager->UserId,
            'CreatedAt' => now()->subMonths(2),
        ]);
        Invoice::create([
            'ApartmentId' => $apt->ApartmentId,
            'BillingPeriod' => '02/2026',
            'TotalAmount' => 150000,
            'Status' => 'UNPAID',
            'DueDate' => '2026-02-20',
            'CreatedByUserId' => $manager->UserId,
            'CreatedAt' => now()->subMonth(),
        ]);

        // Migration chuẩn hóa dữ liệu cũ '2026-01' -> '01/2026'
        $migration = require database_path('migrations/2026_12_15_000001_normalize_billing_period_format.php');
        $migration->up();

        $this->assertDatabaseHas('Invoice', [
            'ApartmentId' => $apt->ApartmentId,
            'BillingPeriod' => '01/2026',
        ]);

        $response = $this->actingAs($manager)->get('/invoices')->assertStatus(200);
        $invoices = $response->viewData('invoices');
        $periods = $invoices->getCollection()->pluck('period')->values()->all();

        $this->assertSame(['02/2026', '01/2026', '12/2025'], $periods);
    }

    public function test_migration_chuan_hoa_billing_period_va_phat_hien_du_lieu_trung_ky_an_toan(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$apt1, $electric, $rate] = $this->seedUtilityFixtures();

        $apt2 = Apartment::create([
            'FloorId' => $apt1->FloorId,
            'ApartmentNumber' => '0102',
            'Area' => 70.0,
            'Status' => 'OCCUPIED',
            'IsDeleted' => false,
        ]);

        // Case 1, 2, 4, 5, 6: dữ liệu sạch (có thanh toán + 2 căn hộ cùng kỳ + 2 kỳ khác nhau)
        $paidInv = Invoice::create([
            'ApartmentId' => $apt1->ApartmentId,
            'BillingPeriod' => '2026-01',
            'TotalAmount' => 350000,
            'Status' => 'PAID',
            'PaymentType' => 'TRANSFER',
            'PaidAt' => now()->subDays(5),
            'DueDate' => '2026-01-20',
            'CreatedByUserId' => $manager->UserId,
            'CreatedAt' => now()->subMonth(),
        ]);
        InvoiceItem::create([
            'InvoiceId' => $paidInv->InvoiceId,
            'FeeTypeId' => $electric->FeeTypeId,
            'FeeRateId' => $rate->FeeRateId,
            'Quantity' => 100,
            'UnitPrice' => 3500,
            'Amount' => 350000,
        ]);

        Invoice::create([
            'ApartmentId' => $apt1->ApartmentId,
            'BillingPeriod' => '2026-02',
            'TotalAmount' => 140000,
            'Status' => 'UNPAID',
            'DueDate' => '2026-02-20',
            'CreatedByUserId' => $manager->UserId,
            'CreatedAt' => now(),
        ]);

        Invoice::create([
            'ApartmentId' => $apt2->ApartmentId,
            'BillingPeriod' => '2026-01',
            'TotalAmount' => 200000,
            'Status' => 'UNPAID',
            'DueDate' => '2026-01-20',
            'CreatedByUserId' => $manager->UserId,
            'CreatedAt' => now(),
        ]);

        $migration = require database_path('migrations/2026_12_15_000001_normalize_billing_period_format.php');
        $migration->up();

        // Không mất dữ liệu thanh toán / chi tiết và chuẩn hóa đúng MM/YYYY
        $paidFresh = $paidInv->fresh();
        $this->assertSame('01/2026', $paidFresh->BillingPeriod);
        $this->assertSame('PAID', $paidFresh->Status);
        $this->assertSame('TRANSFER', $paidFresh->PaymentType);
        $this->assertNotNull($paidFresh->PaidAt);
        $this->assertCount(1, $paidFresh->items);

        // Case 3 & 7: Cùng căn hộ có cả '2026-03' và '03/2026' (Invoice) và MeterReading trùng -> phát hiện, báo ID, không xóa
        $invDup1 = Invoice::create([
            'ApartmentId' => $apt1->ApartmentId,
            'BillingPeriod' => '2026-03',
            'TotalAmount' => 100000,
            'Status' => 'PAID',
            'PaidAt' => now(),
            'DueDate' => '2026-03-20',
            'CreatedByUserId' => $manager->UserId,
            'CreatedAt' => now(),
        ]);
        $invDup2 = Invoice::create([
            'ApartmentId' => $apt1->ApartmentId,
            'BillingPeriod' => '03/2026',
            'TotalAmount' => 150000,
            'Status' => 'UNPAID',
            'DueDate' => '2026-03-20',
            'CreatedByUserId' => $manager->UserId,
            'CreatedAt' => now(),
        ]);

        $mrDup1 = MeterReading::create([
            'ApartmentId' => $apt1->ApartmentId,
            'FeeTypeId' => $electric->FeeTypeId,
            'BillingPeriod' => '2026-04',
            'PreviousReading' => 100,
            'CurrentReading' => 120,
            'Consumption' => 20,
            'RecordedByUserId' => $manager->UserId,
            'RecordedAt' => now(),
        ]);
        $mrDup2 = MeterReading::create([
            'ApartmentId' => $apt1->ApartmentId,
            'FeeTypeId' => $electric->FeeTypeId,
            'BillingPeriod' => '04/2026',
            'PreviousReading' => 100,
            'CurrentReading' => 130,
            'Consumption' => 30,
            'RecordedByUserId' => $manager->UserId,
            'RecordedAt' => now(),
        ]);

        $service = app(BillingPeriodNormalizationService::class);
        $inspect = $service->inspect();
        $this->assertCount(1, $inspect['invoice_conflicts']);
        $this->assertCount(1, $inspect['meter_reading_conflicts']);
        $this->assertEquals([$invDup1->InvoiceId, $invDup2->InvoiceId], $inspect['invoice_conflicts'][0]['record_ids']);
        $this->assertEquals([$mrDup1->MeterReadingId, $mrDup2->MeterReadingId], $inspect['meter_reading_conflicts'][0]['record_ids']);

        try {
            $migration->up();
            $this->fail('Migration phải dừng và báo cáo khi phát hiện dữ liệu trùng kỳ.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString((string) $invDup1->InvoiceId, $e->getMessage());
            $this->assertStringContainsString((string) $mrDup1->MeterReadingId, $e->getMessage());
        }

        // Dữ liệu gốc vẫn được bảo toàn nguyên vẹn (không bị xóa)
        $this->assertNotNull($invDup1->fresh());
        $this->assertNotNull($invDup2->fresh());
        $this->assertNotNull($mrDup1->fresh());
        $this->assertNotNull($mrDup2->fresh());
    }

    public function test_chan_hai_request_tao_cung_hoa_don_dong_thoi_bang_unique_constraint(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$apt, $electric] = $this->seedUtilityFixtures();

        MeterReading::create([
            'ApartmentId' => $apt->ApartmentId,
            'FeeTypeId' => $electric->FeeTypeId,
            'BillingPeriod' => '05/2026',
            'PreviousReading' => 0,
            'CurrentReading' => 25,
            'Consumption' => 25,
            'RecordedByUserId' => $manager->UserId,
            'RecordedAt' => now(),
        ]);

        $payload = [
            'ApartmentId' => $apt->ApartmentId,
            'BillingPeriod' => '05/2026',
            'DueDate' => now()->addDays(10)->toDateString(),
            'items' => [['selected' => '1', 'fee_type_id' => $electric->FeeTypeId, 'quantity' => 25]],
        ];

        $this->actingAs($manager)->postJson('/invoices', $payload)->assertStatus(200);
        $this->actingAs($manager)->postJson('/invoices', $payload)->assertStatus(400);
        $this->assertSame(1, Invoice::where('ApartmentId', $apt->ApartmentId)->where('BillingPeriod', '05/2026')->count());
    }
}
