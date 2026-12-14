<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\ApartmentResident;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TicketAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function seedApartmentWithResident(): array
    {
        $building = Building::create(['BuildingName' => 'Tòa A', 'Address' => 'Hà Nội', 'IsDeleted' => false]);
        $floor = Floor::create(['BuildingId' => $building->BuildingId, 'FloorNumber' => 1, 'IsDeleted' => false]);
        $apt = Apartment::create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0101',
            'Area' => 68.5,
            'Status' => 'OCCUPIED',
            'IsDeleted' => false,
        ]);
        $resident = User::factory()->create(['Role' => 'RESIDENT', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        ApartmentResident::create([
            'UserId' => $resident->UserId,
            'ApartmentId' => $apt->ApartmentId,
            'StartDate' => now()->toDateString(),
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
        ]);

        return [$building, $floor, $apt, $resident];
    }

    public function test_phan_cong_chuyen_trang_thai_phan_hoi_va_nghiem_thu_dong_yeu_cau(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        $tech = User::factory()->create(['Role' => 'TECHNICIAN', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        $lockedTech = User::factory()->create(['Role' => 'TECHNICIAN', 'Status' => 'LOCKED', 'IsDeleted' => false]);
        [, , $apt, $resident] = $this->seedApartmentWithResident();

        $ticket = Ticket::create([
            'CreatedByUserId' => $resident->UserId,
            'ApartmentId' => $apt->ApartmentId,
            'Subject' => 'Hỏng khóa cửa',
            'Description' => 'Khóa cửa không mở được.',
            'Category' => 'TECHNICAL',
            'Status' => 'WAITING',
            'IsDeleted' => false,
        ]);

        // Cannot move unassigned ticket to ASSIGNED -> 422
        $this->actingAs($manager)->postJson("/tickets/{$ticket->TicketId}/move", [
            'status' => 'ASSIGNED',
        ])->assertStatus(422);

        // Cannot assign to locked tech -> 422
        $this->actingAs($manager)->postJson("/tickets/{$ticket->TicketId}/assign", [
            'AssignedToUserId' => $lockedTech->UserId,
        ])->assertStatus(422);

        // Assign to active tech -> 200
        $this->actingAs($manager)->postJson("/tickets/{$ticket->TicketId}/assign", [
            'AssignedToUserId' => $tech->UserId,
        ])->assertStatus(200);
        $this->assertSame('ASSIGNED', $ticket->fresh()->Status);

        // Reply persists TicketResponse and returns responses_count
        $this->actingAs($manager)->postJson("/tickets/{$ticket->TicketId}/reply", [
            'content' => 'Kỹ thuật sẽ kiểm tra ngay.',
        ])->assertStatus(200)->assertJson([
            'success' => true,
            'responses_count' => 1,
        ]);

        // Verify CLOSE -> CLOSED and blocks re-verify -> 400
        $ticket->update(['Status' => 'RESOLVED', 'ResolvedAt' => now()]);
        $this->actingAs($manager)->postJson("/tickets/{$ticket->TicketId}/verify", [
            'action' => 'CLOSE',
            'confirmed' => 1,
            'notes' => 'Đã nghiệm thu.',
        ])->assertStatus(200);

        $this->assertSame('CLOSED', $ticket->fresh()->Status);

        $this->actingAs($manager)->postJson("/tickets/{$ticket->TicketId}/verify", [
            'action' => 'CLOSE',
            'confirmed' => 1,
        ])->assertStatus(400);
    }

    public function test_gui_thong_bao_dung_pham_vi_va_dem_chinh_xac_so_nguoi_nhan(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$building, $floor, $apt1] = $this->seedApartmentWithResident();
        $emptyApt = Apartment::create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0109',
            'Area' => 50.0,
            'Status' => 'VACANT',
            'IsDeleted' => false,
        ]);

        // Empty apartment -> 0 recipients
        $this->actingAs($manager)->postJson('/notifications', [
            'Title' => 'Thông báo căn trống',
            'Content' => 'Nội dung test.',
            'TargetType' => 'APARTMENT',
            'ApartmentId' => $emptyApt->ApartmentId,
        ])->assertStatus(200)->assertJson([
            'success' => true,
            'recipients_count' => 0,
        ]);

        // Occupied apartment -> 1 recipient
        $this->actingAs($manager)->postJson('/notifications', [
            'Title' => 'Thông báo căn 0101',
            'Content' => 'Nội dung test.',
            'TargetType' => 'APARTMENT',
            'ApartmentId' => $apt1->ApartmentId,
        ])->assertStatus(200)->assertJson([
            'success' => true,
            'recipients_count' => 1,
        ]);
    }

    public function test_tep_dinh_kem_ticket_luu_private_va_chan_truy_cap_trai_phep(): void
    {
        Storage::fake('local');

        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        $otherResident = User::factory()->create(['Role' => 'RESIDENT', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$building, $floor, $apt, $owner] = $this->seedApartmentWithResident();

        $file = UploadedFile::fake()->image('evidence.jpg');

        $this->actingAs($owner)->post('/portal/tickets', [
            'ApartmentId' => $apt->ApartmentId,
            'Category' => 'PLUMBING',
            'Subject' => 'Rò rỉ nước bồn rửa',
            'Description' => 'Có hình ảnh đính kèm.',
            'attachment' => $file,
        ])->assertRedirect();

        $attachment = TicketAttachment::latest('TicketAttachmentId')->firstOrFail();
        $this->assertStringStartsWith('private:', (string) $attachment->FilePath);

        $downloadUrl = route('tickets.attachments.download', ['attachmentId' => $attachment->TicketAttachmentId]);

        $this->actingAs($otherResident)->get($downloadUrl)->assertStatus(403);
        $this->actingAs($owner)->get($downloadUrl)->assertStatus(200);
        $this->actingAs($manager)->get($downloadUrl)->assertStatus(200);

        auth()->logout();
        $this->get($downloadUrl)->assertRedirect('/login');
    }
}
