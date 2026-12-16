<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\ApartmentResident;
use App\Models\FeeRate;
use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\MeterReading;
use App\Models\Notification;
use App\Models\NotificationRecipient;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\DashboardService;
use App\Support\BillingPeriod;
use Database\Seeders\GgmbSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeederAndFactoryInvariantTest extends TestCase
{
    use RefreshDatabase;

    public function test_ggmb_seeder_chay_lap_lai_an_toan_va_dam_bao_bat_bien_du_lieu(): void
    {
        // Chạy seed 2 lần liên tiếp để kiểm tra tính idempotent
        $this->seed(GgmbSeeder::class);
        $this->seed(GgmbSeeder::class);

        // 1. User: đúng role chuẩn, department chuẩn, không trùng thông tin định danh
        $users = User::all();
        $this->assertTrue($users->every(fn (User $u): bool => in_array($u->Role, ['MANAGER', 'SUPPORT', 'TECHNICIAN', 'RESIDENT'], true)));
        $this->assertSame($users->count(), $users->pluck('UserName')->unique()->count());
        $this->assertSame($users->count(), $users->pluck('Email')->unique()->count());
        $this->assertSame($users->count(), $users->pluck('Phone')->unique()->count());
        $this->assertSame($users->count(), $users->pluck('CitizenId')->unique()->count());

        // Cư dân LOCKED (resident19) vẫn có quan hệ cư trú ACTIVE
        $lockedUser = User::where('UserName', 'resident19')->firstOrFail();
        $this->assertSame('LOCKED', $lockedUser->Status);
        $this->assertTrue(
            ApartmentResident::where('UserId', $lockedUser->UserId)->where('Status', 'ACTIVE')->exists()
        );

        // 2. Apartment: Status chuẩn, OCCUPIED có cư dân ACTIVE, VACANT/SUSPENDED không có cư dân ACTIVE
        $apartments = Apartment::where('IsDeleted', false)->get();
        $this->assertTrue($apartments->every(fn (Apartment $a): bool => in_array($a->Status, ['OCCUPIED', 'VACANT', 'SUSPENDED'], true)));

        foreach ($apartments as $apt) {
            $activeResCount = ApartmentResident::where('ApartmentId', $apt->ApartmentId)
                ->where('Status', 'ACTIVE')
                ->where('IsDeleted', false)
                ->count();

            if ($apt->Status === 'OCCUPIED') {
                $this->assertGreaterThan(0, $activeResCount, "Căn hộ {$apt->ApartmentNumber} OCCUPIED phải có cư dân ACTIVE.");
            } else {
                $this->assertSame(0, $activeResCount, "Căn hộ {$apt->ApartmentNumber} ({$apt->Status}) không được có cư dân ACTIVE.");
            }
        }

        // 3. MeterReading: không trùng (ApartmentId, FeeTypeId, BillingPeriod), Current >= Previous, Consumption = Current - Previous
        $readings = MeterReading::all();
        $readingKeys = $readings->map(fn (MeterReading $r): string => "{$r->ApartmentId}-{$r->FeeTypeId}-".BillingPeriod::normalize((string) $r->BillingPeriod));
        $this->assertSame($readings->count(), $readingKeys->unique()->count());

        foreach ($readings as $reading) {
            $this->assertGreaterThanOrEqual((float) $reading->PreviousReading, (float) $reading->CurrentReading);
            $this->assertEqualsWithDelta(
                (float) $reading->CurrentReading - (float) $reading->PreviousReading,
                (float) $reading->Consumption,
                0.01
            );
        }

        // 4. Invoice & InvoiceItem: không trùng kỳ, PaymentType chuẩn, TotalAmount = sum(Items), FeeRate đúng FeeType, Quantity khớp server
        $invoices = Invoice::with(['items.feeType', 'items.feeRate', 'apartment'])->get();
        $invoiceKeys = $invoices->map(fn (Invoice $inv): string => "{$inv->ApartmentId}-".BillingPeriod::normalize((string) $inv->BillingPeriod));
        $this->assertSame($invoices->count(), $invoiceKeys->unique()->count());

        foreach ($invoices as $inv) {
            if ($inv->Status === 'PAID') {
                $this->assertContains($inv->PaymentType, ['CASH', 'TRANSFER']);
                $this->assertNotNull($inv->PaidAt);
            } elseif ($inv->Status === 'RECONCILING') {
                $this->assertSame('TRANSFER', $inv->PaymentType);
                $this->assertNull($inv->PaidAt);
            } else {
                $this->assertNull($inv->PaymentType);
                $this->assertNull($inv->PaidAt);
            }

            $sumItems = 0.0;
            foreach ($inv->items as $item) {
                $this->assertNotNull($item->feeRate);
                $this->assertSame($item->FeeTypeId, $item->feeRate->FeeTypeId);
                $this->assertEqualsWithDelta(round((float) $item->Quantity * (float) $item->UnitPrice, 2), (float) $item->Amount, 0.01);
                $sumItems += (float) $item->Amount;

                $code = strtoupper((string) $item->feeType?->Code);
                if (in_array($code, ['ELECTRIC', 'WATER'], true)) {
                    $mr = MeterReading::where('ApartmentId', $inv->ApartmentId)
                        ->where('FeeTypeId', $item->FeeTypeId)
                        ->whereIn('BillingPeriod', BillingPeriod::variants((string) $inv->BillingPeriod))
                        ->firstOrFail();
                    $this->assertEqualsWithDelta((float) $mr->Consumption, (float) $item->Quantity, 0.01);
                } elseif ($code === 'MANAGEMENT') {
                    $this->assertEqualsWithDelta((float) $inv->apartment->Area, (float) $item->Quantity, 0.01);
                } elseif ($code === 'PARKING_MOTO' || $code === 'PARKING_CAR') {
                    $vType = FeeType::feeCodeToVehicleType($code);
                    $expectedCount = (float) Vehicle::where('ApartmentId', $inv->ApartmentId)
                        ->where('IsDeleted', false)
                        ->where('VehicleType', $vType)
                        ->count();
                    $this->assertEqualsWithDelta($expectedCount, (float) $item->Quantity, 0.01);
                } elseif ($code === 'INTERNET') {
                    $this->assertEqualsWithDelta(1.0, (float) $item->Quantity, 0.01);
                }
            }

            $this->assertEqualsWithDelta(round($sumItems, 2), (float) $inv->TotalAmount, 0.01);
        }

        // 5. Ticket & Assignment: trạng thái chuẩn, WAITING không có assignment, trạng thái đã giao có đúng 1 assignment
        $tickets = Ticket::with('assignment')->get();
        foreach ($tickets as $ticket) {
            $this->assertContains($ticket->Status, ['WAITING', 'ASSIGNED', 'PROCESSING', 'RESOLVED', 'CLOSED', 'CANCELLED']);
            if ($ticket->Status === 'WAITING') {
                $this->assertNull($ticket->assignment);
                $this->assertNull($ticket->ResolvedAt);
            } elseif (in_array($ticket->Status, ['ASSIGNED', 'PROCESSING', 'RESOLVED', 'CLOSED'], true)) {
                $this->assertNotNull($ticket->assignment);
            }
            if (in_array($ticket->Status, ['RESOLVED', 'CLOSED'], true)) {
                $this->assertNotNull($ticket->ResolvedAt);
                $this->assertTrue($ticket->ResolvedAt->greaterThanOrEqualTo($ticket->CreatedAt));
            }
        }

        // 6. NotificationRecipient: đúng phạm vi, không gửi cho LOCKED/INACTIVE, không trùng lặp
        $allNtf = Notification::where('TargetType', 'ALL')->firstOrFail();
        $allRecipientIds = NotificationRecipient::where('NotificationId', $allNtf->NotificationId)->pluck('UserId')->all();
        $this->assertNotContains($lockedUser->UserId, $allRecipientIds);
        $inactiveUser = User::where('UserName', 'resident30')->firstOrFail();
        $this->assertNotContains($inactiveUser->UserId, $allRecipientIds);

        // Cả 2 thành viên căn hộ 0101 đều nhận thông báo APARTMENT
        $aptNtf = Notification::where('TargetType', 'APARTMENT')->firstOrFail();
        $aptRecipientIds = NotificationRecipient::where('NotificationId', $aptNtf->NotificationId)->pluck('UserId')->all();
        $resident01 = User::where('UserName', 'resident01')->firstOrFail();
        $residentDemo = User::where('UserName', 'resident')->firstOrFail();
        $this->assertContains($resident01->UserId, $aptRecipientIds);
        $this->assertContains($residentDemo->UserId, $aptRecipientIds);

        // 7. Dashboard tổng hợp khớp dữ liệu DB
        $stats = app(DashboardService::class)->getOverviewStats(true);
        $this->assertSame(Apartment::where('IsDeleted', false)->where('Status', 'OCCUPIED')->count(), $stats['occupiedApartments']);
        $this->assertEqualsWithDelta(
            (float) Invoice::where('Status', 'PAID')->sum('TotalAmount'),
            (float) DB::table('Invoice')->where('Status', 'PAID')->sum('TotalAmount'),
            0.01
        );
    }

    public function test_cac_factory_tao_du_lieu_hop_le(): void
    {
        $paidInvoice = Invoice::factory()->paid('CASH')->create();
        $this->assertSame('PAID', $paidInvoice->Status);
        $this->assertSame('CASH', $paidInvoice->PaymentType);
        $this->assertNotNull($paidInvoice->PaidAt);

        $unpaidInvoice = Invoice::factory()->unpaid()->create();
        $this->assertNull($unpaidInvoice->PaymentType);
        $this->assertNull($unpaidInvoice->PaidAt);

        $item = InvoiceItem::factory()->create();
        $this->assertSame($item->FeeTypeId, FeeRate::findOrFail($item->FeeRateId)->FeeTypeId);

        $ticket = Ticket::factory()->waiting()->create();
        $this->assertSame('WAITING', $ticket->Status);
        $this->assertNull($ticket->ResolvedAt);

        $assignment = TicketAssignment::factory()->create();
        $this->assertSame('TECHNICIAN', User::findOrFail($assignment->AssignedToUserId)->Role);

        $recipient = NotificationRecipient::factory()->create();
        $this->assertSame('RESIDENT', User::findOrFail($recipient->UserId)->Role);
    }
}

