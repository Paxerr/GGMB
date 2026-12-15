<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\ApartmentResident;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Ticket;
use App\Models\TicketAssignment;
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

    public function test_chan_support_nghiem_thu_va_cam_move_thang_sang_closed(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        $support = User::factory()->create(['Role' => 'SUPPORT', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$building, $floor, $apt, $resident] = $this->seedApartmentWithResident();

        $ticket = Ticket::create([
            'CreatedByUserId' => $resident->UserId,
            'ApartmentId' => $apt->ApartmentId,
            'Category' => 'TECHNICAL',
            'Subject' => 'Hỏng khóa cửa',
            'Description' => 'Cần kiểm tra khóa cửa chính.',
            'Status' => 'RESOLVED',
            'CreatedAt' => now(),
            'ResolvedAt' => now(),
        ]);

        // SUPPORT gọi verify -> 403
        $this->actingAs($support)->postJson("/tickets/{$ticket->TicketId}/verify", [
            'action' => 'CLOSE',
            'confirmed' => 1,
        ])->assertStatus(403);

        // Không thể move thẳng sang CLOSED qua API Kanban -> 422
        $this->actingAs($manager)->postJson("/tickets/{$ticket->TicketId}/move", [
            'status' => 'CLOSED',
        ])->assertStatus(422);

        $this->assertSame('RESOLVED', $ticket->fresh()->Status);

        // Chỉ MANAGER mới nghiệm thu CLOSE thành công
        $this->actingAs($manager)->postJson("/tickets/{$ticket->TicketId}/verify", [
            'action' => 'CLOSE',
            'confirmed' => 1,
            'notes' => 'Đã kiểm tra đạt yêu cầu.',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertSame('CLOSED', $ticket->fresh()->Status);
    }

    public function test_cu_dan_nhieu_can_ho_tao_ticket_dung_can_ho_va_chan_can_ho_nguoi_khac(): void
    {
        [$building, $floor, $apt1, $resident] = $this->seedApartmentWithResident();
        $apt2 = Apartment::create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0102',
            'Area' => 70.0,
            'Status' => 'OCCUPIED',
            'IsDeleted' => false,
        ]);
        $aptOther = Apartment::create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0103',
            'Area' => 70.0,
            'Status' => 'OCCUPIED',
            'IsDeleted' => false,
        ]);

        ApartmentResident::create([
            'ApartmentId' => $apt2->ApartmentId,
            'UserId' => $resident->UserId,
            'RelationType' => 'OWNER',
            'Status' => 'ACTIVE',
            'StartDate' => now()->toDateString(),
            'IsDeleted' => false,
        ]);

        // Thiếu Description -> 422
        $this->actingAs($resident)->postJson('/portal/tickets', [
            'ApartmentId' => $apt2->ApartmentId,
            'Category' => 'TECHNICAL',
            'Subject' => 'Hỏng đèn ban công',
        ])->assertStatus(422)->assertJsonValidationErrors(['Description']);

        // Chọn căn hộ người khác -> 403
        $this->actingAs($resident)->postJson('/portal/tickets', [
            'ApartmentId' => $aptOther->ApartmentId,
            'Category' => 'TECHNICAL',
            'Subject' => 'Hỏng đèn ban công',
            'Description' => 'Chi tiết mô tả.',
        ])->assertStatus(403);

        // Tạo ticket cho căn hộ thứ 2 -> thành công
        $this->actingAs($resident)->postJson('/portal/tickets', [
            'ApartmentId' => $apt2->ApartmentId,
            'Category' => 'TECHNICAL',
            'Subject' => 'Hỏng đèn ban công 0102',
            'Description' => 'Đèn ban công không sáng.',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertDatabaseHas('Ticket', [
            'Subject' => 'Hỏng đèn ban công 0102',
            'ApartmentId' => $apt2->ApartmentId,
            'CreatedByUserId' => $resident->UserId,
        ]);
    }

    public function test_gui_thong_bao_all_chi_gui_cho_cu_dan_dang_cu_tru_active_va_khong_trung_lap(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$building, $floor, $apt1, $activeResident] = $this->seedApartmentWithResident();

        $apt2 = Apartment::create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0102',
            'Area' => 70.0,
            'Status' => 'OCCUPIED',
            'IsDeleted' => false,
        ]);

        // Cư dân active ở cả 2 căn -> chỉ được nhận 1 thông báo
        ApartmentResident::create([
            'ApartmentId' => $apt2->ApartmentId,
            'UserId' => $activeResident->UserId,
            'RelationType' => 'OWNER',
            'Status' => 'ACTIVE',
            'StartDate' => now()->toDateString(),
            'IsDeleted' => false,
        ]);

        // Cư dân LOCKED (dù còn gắn căn) -> không được nhận ALL
        $lockedResident = User::factory()->create(['Role' => 'RESIDENT', 'Status' => 'LOCKED', 'IsDeleted' => false]);
        ApartmentResident::create([
            'ApartmentId' => $apt2->ApartmentId,
            'UserId' => $lockedResident->UserId,
            'RelationType' => 'MEMBER',
            'Status' => 'ACTIVE',
            'StartDate' => now()->toDateString(),
            'IsDeleted' => false,
        ]);

        // Cư dân INACTIVE (đã rời đi) -> không được nhận ALL
        User::factory()->create(['Role' => 'RESIDENT', 'Status' => 'INACTIVE', 'IsDeleted' => false]);

        $this->actingAs($manager)->postJson('/notifications', [
            'Title' => 'Thông báo toàn khu',
            'Content' => 'Nội dung thông báo toàn chung cư.',
            'TargetType' => 'ALL',
        ])->assertStatus(200)->assertJson([
            'success' => true,
            'recipients_count' => 1,
        ]);
    }

    public function test_chan_tai_file_ticket_khi_cu_dan_ngung_cu_tru_hoac_lien_ket_da_xoa_va_tai_khoan_khoa(): void
    {
        Storage::fake('local');

        $support = User::factory()->create(['Role' => 'SUPPORT', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        $assignedTech = User::factory()->create(['Role' => 'TECHNICIAN', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        $otherTech = User::factory()->create(['Role' => 'TECHNICIAN', 'Status' => 'ACTIVE', 'IsDeleted' => false]);
        [$building, $floor, $apt, $owner] = $this->seedApartmentWithResident();

        $file = UploadedFile::fake()->image('issue.jpg');
        $this->actingAs($owner)->post('/portal/tickets', [
            'ApartmentId' => $apt->ApartmentId,
            'Category' => 'TECHNICAL',
            'Subject' => 'Kiểm tra ống nước',
            'Description' => 'Đính kèm ảnh minh họa.',
            'attachment' => $file,
        ])->assertRedirect();

        $ticket = Ticket::latest('TicketId')->firstOrFail();
        $attachment = TicketAttachment::latest('TicketAttachmentId')->firstOrFail();
        TicketAssignment::create([
            'TicketId' => $ticket->TicketId,
            'AssignedToUserId' => $assignedTech->UserId,
            'AssignedByUserId' => $support->UserId,
            'AssignedAt' => now(),
            'IsDeleted' => false,
        ]);

        $downloadUrl = route('tickets.attachments.download', ['attachmentId' => $attachment->TicketAttachmentId]);

        // Support và kỹ thuật viên được gán tải thành công, kỹ thuật viên khác bị 403
        $this->actingAs($support)->get($downloadUrl)->assertStatus(200);
        $this->actingAs($assignedTech)->get($downloadUrl)->assertStatus(200);
        $this->actingAs($otherTech)->get($downloadUrl)->assertStatus(403);

        // Nếu ApartmentResident bị xóa mềm (IsDeleted = true) dù Status vẫn ACTIVE -> cư dân bị chặn 403
        ApartmentResident::where('UserId', $owner->UserId)
            ->where('ApartmentId', $apt->ApartmentId)
            ->update(['IsDeleted' => true]);

        $this->actingAs($owner)->get($downloadUrl)->assertStatus(403);

        // Khôi phục liên kết nhưng khóa tài khoản -> cũng bị chặn 403
        ApartmentResident::where('UserId', $owner->UserId)
            ->where('ApartmentId', $apt->ApartmentId)
            ->update(['IsDeleted' => false]);
        $owner->update(['Status' => 'LOCKED']);

        $this->actingAs($owner->fresh())->get($downloadUrl)->assertStatus(403);
    }
}
