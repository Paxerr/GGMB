<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\ApartmentResident;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Invoice;
use App\Models\Notification;
use App\Models\NotificationRecipient;
use App\Models\NotificationTarget;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    private function seedMultiApartmentResident(): array
    {
        $building = Building::create(['BuildingName' => 'Tòa A', 'Address' => 'Hà Nội', 'IsDeleted' => false]);
        $floor = Floor::create(['BuildingId' => $building->BuildingId, 'FloorNumber' => 1, 'IsDeleted' => false]);
        $apt1 = Apartment::create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0101',
            'Area' => 60.0,
            'Status' => 'OCCUPIED',
            'IsDeleted' => false,
        ]);
        $apt2 = Apartment::create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0102',
            'Area' => 70.0,
            'Status' => 'OCCUPIED',
            'IsDeleted' => false,
        ]);

        $resident = User::factory()->create(['Role' => 'RESIDENT', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        foreach ([$apt1, $apt2] as $apt) {
            ApartmentResident::create([
                'UserId' => $resident->UserId,
                'ApartmentId' => $apt->ApartmentId,
                'StartDate' => now()->toDateString(),
                'Status' => 'ACTIVE',
                'IsDeleted' => false,
            ]);
        }

        return [$building, $floor, $apt1, $apt2, $resident];
    }

    public function test_resident_portal_supports_multi_apartment_dashboard_invoices_and_reconciliation(): void
    {
        [, , $apt1, $apt2, $resident] = $this->seedMultiApartmentResident();

        $inv2 = Invoice::create([
            'ApartmentId' => $apt2->ApartmentId,
            'BillingPeriod' => '02/2026',
            'TotalAmount' => 500000,
            'Status' => 'UNPAID',
            'DueDate' => now()->addDays(5)->toDateString(),
            'CreatedByUserId' => 1,
            'CreatedAt' => now(),
        ]);

        $this->actingAs($resident)->get('/portal')
            ->assertStatus(200)
            ->assertSee('HỒ SƠ CĂN HỘ (2 CĂN)')
            ->assertSee('0101, 0102');

        // Confirm payment reconciliation on second apartment invoice -> 200
        $this->actingAs($resident)->postJson("/portal/invoices/{$inv2->InvoiceId}/confirm-payment")
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertSame('RECONCILING', $inv2->fresh()->Status);
    }

    public function test_resident_portal_notifications_tab_deduplicates_floor_notices_and_labels_apartment_notices(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [, $floor, $apt1, , $resident] = $this->seedMultiApartmentResident();

        $floorNtf = Notification::create([
            'Title' => 'Bảo trì thang máy tầng 1',
            'Content' => 'Thông báo chung tầng 1.',
            'TargetType' => 'FLOOR',
            'CreatedByUserId' => $manager->UserId,
            'CreatedAt' => now(),
            'IsDeleted' => false,
        ]);
        NotificationTarget::create([
            'NotificationId' => $floorNtf->NotificationId,
            'FloorId' => $floor->FloorId,
            'IsDeleted' => false,
        ]);
        NotificationRecipient::create([
            'NotificationId' => $floorNtf->NotificationId,
            'UserId' => $resident->UserId,
            'IsRead' => false,
            'IsDeleted' => false,
        ]);

        $aptNtf = Notification::create([
            'Title' => 'Nhắc riêng căn 0101',
            'Content' => 'Thông báo riêng căn 0101.',
            'TargetType' => 'APARTMENT',
            'CreatedByUserId' => $manager->UserId,
            'CreatedAt' => now(),
            'IsDeleted' => false,
        ]);
        NotificationTarget::create([
            'NotificationId' => $aptNtf->NotificationId,
            'ApartmentId' => $apt1->ApartmentId,
            'IsDeleted' => false,
        ]);
        NotificationRecipient::create([
            'NotificationId' => $aptNtf->NotificationId,
            'UserId' => $resident->UserId,
            'IsRead' => false,
            'IsDeleted' => false,
        ]);

        $res = $this->actingAs($resident)->get('/portal/notifications');
        $res->assertStatus(200);
        $res->assertSee('Bảo trì thang máy tầng 1');
        $res->assertSee('Tầng 1');
        $res->assertSee('Nhắc riêng căn 0101');
        $res->assertSee('Căn 0101');
    }

    public function test_resident_portal_tickets_shows_all_active_apartment_tickets_and_supports_filters(): void
    {
        [, , $apt1, $apt2, $resident] = $this->seedMultiApartmentResident();
        $roommate = User::factory()->create(['Role' => 'RESIDENT', 'Status' => 'ACTIVE', 'IsDeleted' => false]);

        Ticket::create([
            'CreatedByUserId' => $resident->UserId,
            'ApartmentId' => $apt1->ApartmentId,
            'Subject' => 'Sửa đèn 0101',
            'Description' => 'Đèn phòng khách không sáng.',
            'Category' => 'TECHNICAL',
            'Status' => 'WAITING',
            'IsDeleted' => false,
        ]);
        Ticket::create([
            'CreatedByUserId' => $roommate->UserId,
            'ApartmentId' => $apt2->ApartmentId,
            'Subject' => 'Kiểm tra nước 0102',
            'Description' => 'Nước yếu.',
            'Category' => 'BILLING',
            'Status' => 'RESOLVED',
            'IsDeleted' => false,
        ]);

        // Unfiltered shows both apartments' tickets
        $this->actingAs($resident)->get('/portal/tickets')
            ->assertStatus(200)
            ->assertSee('Sửa đèn 0101')
            ->assertSee('Kiểm tra nước 0102');

        // Filter by apartment_id=apt2 shows only apt2 ticket
        $this->actingAs($resident)->get("/portal/tickets?apartment_id={$apt2->ApartmentId}")
            ->assertStatus(200)
            ->assertSee('Kiểm tra nước 0102')
            ->assertDontSee('Sửa đèn 0101');
    }

    public function test_tech_portal_enforces_assignment_scope_and_blocks_closed_task_completion(): void
    {
        [, , $apt1, , $resident] = $this->seedMultiApartmentResident();
        $tech1 = User::factory()->create(['Role' => 'TECHNICIAN', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        $tech2 = User::factory()->create(['Role' => 'TECHNICIAN', 'Status' => 'ACTIVE', 'IsDeleted' => false]);

        $myTicket = Ticket::create([
            'CreatedByUserId' => $resident->UserId,
            'ApartmentId' => $apt1->ApartmentId,
            'Subject' => 'Kiểm tra công tơ điện',
            'Description' => 'Kiểm tra chỉ số.',
            'Category' => 'TECHNICAL',
            'Status' => 'ASSIGNED',
            'IsDeleted' => false,
        ]);
        \App\Models\TicketAssignment::create([
            'TicketId' => $myTicket->TicketId,
            'AssignedToUserId' => $tech1->UserId,
            'AssignedAt' => now(),
        ]);

        $otherTicket = Ticket::create([
            'CreatedByUserId' => $resident->UserId,
            'ApartmentId' => $apt1->ApartmentId,
            'Subject' => 'Phiếu của kỹ thuật khác',
            'Description' => 'Không được xem.',
            'Category' => 'TECHNICAL',
            'Status' => 'ASSIGNED',
            'IsDeleted' => false,
        ]);
        \App\Models\TicketAssignment::create([
            'TicketId' => $otherTicket->TicketId,
            'AssignedToUserId' => $tech2->UserId,
            'AssignedAt' => now(),
        ]);

        // Tech1 can view own task, gets 403 on tech2's task
        $this->actingAs($tech1)->get("/tech/tasks/{$myTicket->TicketId}")->assertStatus(200);
        $this->actingAs($tech1)->get("/tech/tasks/{$otherTicket->TicketId}")->assertStatus(403);

        // Closed task cannot be updated by tech -> 422
        $myTicket->update(['Status' => 'CLOSED', 'ResolvedAt' => now()]);
        $this->actingAs($tech1)->postJson("/tech/tasks/{$myTicket->TicketId}/complete", [
            'status' => 'RESOLVED',
            'content' => 'Thử cập nhật phiếu đã đóng',
        ])->assertStatus(422);
    }
}

