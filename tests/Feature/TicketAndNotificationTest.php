<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\Building;
use App\Models\FeeType;
use App\Models\Floor;
use App\Models\Invoice;
use App\Models\Notification;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketAttachment;
use App\Models\TicketResponse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TicketAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'Role' => 'ADMIN',
            'Status' => 'ACTIVE',
        ]);

        $building = Building::factory()->create();
        $floor = Floor::factory()->create(['BuildingId' => $building->BuildingId]);
        Apartment::factory()->create(['FloorId' => $floor->FloorId]);
    }

    public function test_tickets_index_renders_kanban_board(): void
    {
        Ticket::create([
            'CreatedByUserId' => $this->user->UserId,
            'Subject' => 'Không xem được thông báo phí',
            'Description' => 'Không xem được thông báo phí trên cổng cư dân.',
            'Category' => 'ACCOUNT',
            'Status' => 'WAITING',
            'IsDeleted' => false,
        ]);

        Ticket::create([
            'CreatedByUserId' => $this->user->UserId,
            'Subject' => 'Đối chiếu tiền điện kỳ 02/2026',
            'Description' => 'Đối chiếu tiền điện kỳ 02/2026.',
            'Category' => 'BILLING',
            'Status' => 'ASSIGNED',
            'IsDeleted' => false,
        ]);

        $response = $this->actingAs($this->user)->get(route('tickets.index'));

        $response->assertStatus(200);
        $response->assertSee('Quản lý yêu cầu hỗ trợ');
        $response->assertSee('Chờ xử lý');
        $response->assertSee('Đã giao');
        $response->assertSee('Đang xử lý');
        $response->assertSee('Đã xử lý');
        $response->assertSee('Đã đóng');
        $response->assertSee('Đã hủy');
        $response->assertSee('Không xem được thông báo phí');
        $response->assertSee('Đối chiếu tiền điện kỳ 02/2026');
    }

    public function test_ticket_actions_redirect_successfully(): void
    {
        $ticket = Ticket::create([
            'CreatedByUserId' => $this->user->UserId,
            'Subject' => 'Test',
            'Description' => 'Test desc',
            'Category' => 'ACCOUNT',
            'Status' => 'WAITING',
            'IsDeleted' => false,
        ]);

        $assignee = User::factory()->create([
            'Role' => 'SUPPORT',
            'Status' => 'ACTIVE',
        ]);

        $storeRes = $this->actingAs($this->user)->post(route('tickets.store'), [
            'title' => 'Test',
            'description' => 'Test desc',
            'category' => 'Tài khoản',
        ]);
        $storeRes->assertRedirect(route('tickets.index'));

        $assignRes = $this->actingAs($this->user)->post(route('tickets.assign', $ticket->TicketId), [
            'assignee_id' => $assignee->UserId,
        ]);
        $assignRes->assertRedirect(route('tickets.index'));

        $verifyRes = $this->actingAs($this->user)->post(route('tickets.verify', $ticket->TicketId), [
            'result' => 'OK',
        ]);
        $verifyRes->assertRedirect(route('tickets.index'));

        $cancelRes = $this->actingAs($this->user)->post(route('tickets.cancel', $ticket->TicketId), [
            'reason' => 'Duplicate',
        ]);
        $cancelRes->assertRedirect(route('tickets.index'));
    }

    public function test_notifications_index_renders_correctly(): void
    {
        Notification::create([
            'Title' => 'Thông báo lịch bảo trì thang máy',
            'Content' => 'Chi tiết bảo trì...',
            'TargetType' => 'BUILDING',
            'CreatedByUserId' => $this->user->UserId,
            'IsDeleted' => false,
        ]);

        Notification::create([
            'Title' => 'Nhắc thanh toán phí tháng 02/2026',
            'Content' => 'Chi tiết thu phí...',
            'TargetType' => 'ALL',
            'CreatedByUserId' => $this->user->UserId,
            'IsDeleted' => false,
        ]);

        $response = $this->actingAs($this->user)->get(route('notifications.index'));

        $response->assertStatus(200);
        $response->assertSee('Bảng tin tòa nhà');
        $response->assertSee('Thông báo lịch bảo trì thang máy');
        $response->assertSee('Nhắc thanh toán phí tháng 02/2026');
        $response->assertSee('Toàn tòa A');
    }

    public function test_invoice_cancel_action_redirects(): void
    {
        $apartment = Apartment::first();
        $invoice = Invoice::factory()->create([
            'ApartmentId' => $apartment->ApartmentId,
            'Status' => 'UNPAID',
        ]);

        $response = $this->actingAs($this->user)->post(route('invoices.cancel', $invoice->InvoiceId));

        $response->assertRedirect(route('invoices.index'));
    }

    public function test_notifications_create_screen_renders(): void
    {
        $response = $this->actingAs($this->user)->get(route('notifications.create'));

        $response->assertStatus(200);
        $response->assertSee('Soạn thông báo mới');
    }

    public function test_fee_rates_screens_render(): void
    {
        $feeType = FeeType::factory()->create();

        $resIndex = $this->actingAs($this->user)->get(route('fee-rates.index'));
        $resIndex->assertStatus(200);
        $resIndex->assertSee('Cấu hình biểu phí');

        $resShow = $this->actingAs($this->user)->get(route('fee-rates.show', $feeType->FeeTypeId));
        $resShow->assertStatus(200);
        $resShow->assertSee('Chi tiết loại phí');

        $resCreate = $this->actingAs($this->user)->get(route('fee-rates.create'));
        $resCreate->assertStatus(200);
        $resCreate->assertSee('Thêm loại phí');

        $resEdit = $this->actingAs($this->user)->get(route('fee-rates.edit', $feeType->FeeTypeId));
        $resEdit->assertStatus(200);
        $resEdit->assertSee('Chỉnh sửa loại phí');

        $resDeact = $this->actingAs($this->user)->get(route('fee-rates.deactivate', $feeType->FeeTypeId));
        $resDeact->assertStatus(200);
        $resDeact->assertSee('Ngừng sử dụng loại phí');

        $resAct = $this->actingAs($this->user)->get(route('fee-rates.activate', $feeType->FeeTypeId));
        $resAct->assertStatus(200);
        $resAct->assertSee('Kích hoạt lại loại phí');

        $resRate = $this->actingAs($this->user)->get(route('fee-rates.rates.create', $feeType->FeeTypeId));
        $resRate->assertStatus(200);
        $resRate->assertSee('Thêm đơn giá mới');
    }

    public function test_accounts_screens_render(): void
    {
        $targetUser = User::factory()->create([
            'Role' => 'SUPPORT',
            'Status' => 'ACTIVE',
        ]);

        $resIndex = $this->actingAs($this->user)->get(route('accounts.index'));
        $resIndex->assertStatus(200);
        $resIndex->assertSee('Quản trị tài khoản');

        $resShow = $this->actingAs($this->user)->get(route('accounts.show', $targetUser->UserId));
        $resShow->assertStatus(200);
        $resShow->assertSee('Chi tiết tài khoản');

        $resEdit = $this->actingAs($this->user)->get(route('accounts.edit', $targetUser->UserId));
        $resEdit->assertStatus(200);
        $resEdit->assertSee('Chỉnh sửa tài khoản');

        $resLock = $this->actingAs($this->user)->get(route('accounts.lock', $targetUser->UserId));
        $resLock->assertStatus(200);
        $resLock->assertSee('Khóa tài khoản');

        $resUnlock = $this->actingAs($this->user)->get(route('accounts.unlock', $targetUser->UserId));
        $resUnlock->assertStatus(200);
        $resUnlock->assertSee('Mở khóa tài khoản');
    }

    public function test_vehicles_and_utilities_render(): void
    {
        $resVeh = $this->actingAs($this->user)->get(route('vehicles.index'));
        $resVeh->assertStatus(200);
        $resVeh->assertSee('Đăng ký xe mới');

        $resUtil = $this->actingAs($this->user)->get(route('utilities.index'));
        $resUtil->assertStatus(200);
        $resUtil->assertSee('Sổ chỉ số điện nước');
    }

    public function test_ticket_move_status_via_ajax(): void
    {
        $ticket = Ticket::create([
            'CreatedByUserId' => $this->user->UserId,
            'Subject' => 'Kiểm tra đường truyền mạng',
            'Description' => 'Mất kết nối Internet phòng khách.',
            'Category' => 'Kỹ thuật',
            'Status' => 'WAITING',
            'IsDeleted' => false,
        ]);

        $response = $this->actingAs($this->user)->postJson(route('tickets.move', $ticket->TicketId), [
            'status' => 'PROCESSING',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'oldStatus' => 'WAITING',
            'newStatus' => 'PROCESSING',
        ]);

        $this->assertDatabaseHas('Ticket', [
            'TicketId' => $ticket->TicketId,
            'Status' => 'PROCESSING',
            'ResolvedAt' => null,
        ]);

        // Move to CLOSED
        $resClosed = $this->actingAs($this->user)->postJson(route('tickets.move', $ticket->TicketId), [
            'status' => 'CLOSED',
        ]);

        $resClosed->assertStatus(200);
        $ticket->refresh();
        $this->assertEquals('CLOSED', $ticket->Status);
        $this->assertNotNull($ticket->ResolvedAt);

        // Cannot move from CLOSED to CANCELLED
        $resCancel = $this->actingAs($this->user)->postJson(route('tickets.move', $ticket->TicketId), [
            'status' => 'CANCELLED',
        ]);

        $resCancel->assertStatus(422);
        $resCancel->assertJson([
            'success' => false,
        ]);
    }

    public function test_tickets_index_filters_and_loads_real_attachments_and_responses(): void
    {
        $apartment = Apartment::firstOrFail();
        $resident = User::factory()->create([
            'FullName' => 'Lê Minh Cư Dân',
            'Role' => 'RESIDENT',
            'Status' => 'ACTIVE',
        ]);
        $tech = User::factory()->create([
            'FullName' => 'Phạm Kỹ Thuật',
            'Role' => 'TECHNICIAN',
            'Status' => 'ACTIVE',
        ]);

        $techTicket = Ticket::create([
            'CreatedByUserId' => $resident->UserId,
            'ApartmentId' => $apartment->ApartmentId,
            'Subject' => 'Hỏng khóa cửa hành lang',
            'Description' => 'Khóa từ bị lỗi không nhận thẻ.',
            'Category' => 'TECHNICAL',
            'Status' => 'PROCESSING',
            'IsDeleted' => false,
        ]);

        TicketAssignment::create([
            'TicketId' => $techTicket->TicketId,
            'AssignedToUserId' => $tech->UserId,
            'AssignedAt' => now(),
        ]);

        TicketAttachment::create([
            'TicketId' => $techTicket->TicketId,
            'FileName' => 'khoa-cua-hong.jpg',
            'FilePath' => '/demo/tickets/khoa-cua-hong.jpg',
            'ContentType' => 'image/jpeg',
            'FileSize' => 45056,
            'UploadedByUserId' => $resident->UserId,
            'UploadedAt' => now(),
            'IsDeleted' => false,
        ]);

        TicketResponse::create([
            'TicketId' => $techTicket->TicketId,
            'RespondedByUserId' => $tech->UserId,
            'Content' => 'Đã kiểm tra ổ khóa và đặt linh kiện thay thế.',
            'CreatedAt' => now(),
        ]);

        $unassignedTicket = Ticket::create([
            'CreatedByUserId' => $this->user->UserId,
            'ApartmentId' => null,
            'Subject' => 'Hỏi thủ tục đổi mật khẩu',
            'Description' => 'Cần hỗ trợ đặt lại mật khẩu cổng cư dân.',
            'Category' => 'ACCOUNT',
            'Status' => 'WAITING',
            'IsDeleted' => false,
        ]);

        // Lọc theo danh mục tiếng Việt khớp với mã DB TECHNICAL
        $byCategoryVi = $this->actingAs($this->user)->get(route('tickets.index', ['category' => 'Kỹ thuật']));
        $byCategoryVi->assertStatus(200);
        $byCategoryVi->assertSee('Hỏng khóa cửa hành lang');
        $byCategoryVi->assertDontSee('Hỏi thủ tục đổi mật khẩu');
        $byCategoryVi->assertSee('khoa-cua-hong.jpg');
        $byCategoryVi->assertSee('Đã kiểm tra ổ khóa và đặt linh kiện thay thế.', false);
        $byCategoryVi->assertDontSee('minh-chung-10.jpg');

        // Lọc phiếu chưa phân công
        $byUnassigned = $this->actingAs($this->user)->get(route('tickets.index', ['assignee_id' => 'UNASSIGNED']));
        $byUnassigned->assertStatus(200);
        $byUnassigned->assertSee('Hỏi thủ tục đổi mật khẩu');
        $byUnassigned->assertDontSee('Hỏng khóa cửa hành lang');

        // Tìm theo mã phiếu (#id) và số căn hộ
        $byKeywordId = $this->actingAs($this->user)->get(route('tickets.index', ['keyword' => "#{$unassignedTicket->TicketId}"]));
        $byKeywordId->assertStatus(200);
        $byKeywordId->assertSee('Hỏi thủ tục đổi mật khẩu');
        $byKeywordId->assertDontSee('Hỏng khóa cửa hành lang');

        $byApartment = $this->actingAs($this->user)->get(route('tickets.index', ['apartment_id' => $apartment->ApartmentId]));
        $byApartment->assertStatus(200);
        $byApartment->assertSee('Hỏng khóa cửa hành lang');
        $byApartment->assertDontSee('Hỏi thủ tục đổi mật khẩu');
    }

    public function test_ticket_store_and_verify_persist_uploaded_images_and_render_in_index(): void
    {
        Storage::fake('public');

        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $upload = UploadedFile::fake()->createWithContent('anh-su-co.png', $tinyPng);

        $storeRes = $this->actingAs($this->user)->post(route('tickets.store'), [
            'Subject' => 'Rò rỉ ống nước trần nhà',
            'Description' => 'Nước nhỏ giọt ở phòng tắm.',
            'Category' => 'TECHNICAL',
            'attachment' => $upload,
        ]);

        $storeRes->assertRedirect(route('tickets.index'));

        $ticket = Ticket::where('Subject', 'Rò rỉ ống nước trần nhà')->firstOrFail();
        $attachment = TicketAttachment::where('TicketId', $ticket->TicketId)->first();

        $this->assertNotNull($attachment);
        $this->assertSame('anh-su-co.png', $attachment->FileName);
        $this->assertStringStartsWith("/storage/tickets/{$ticket->TicketId}/", $attachment->FilePath);
        Storage::disk('public')->assertExists(ltrim(str_replace('/storage/', '', $attachment->FilePath), '/'));

        $indexRes = $this->actingAs($this->user)->get(route('tickets.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertSee('anh-su-co.png');
        $indexRes->assertSee($attachment->FilePath, false);

        // Kiểm tra thêm upload ảnh nghiệm thu (after_image)
        $afterUpload = UploadedFile::fake()->createWithContent('anh-sau-sua.png', $tinyPng);
        $verifyRes = $this->actingAs($this->user)->post(route('tickets.verify', $ticket->TicketId), [
            'action' => 'CLOSE',
            'after_image' => $afterUpload,
        ]);

        $verifyRes->assertRedirect(route('tickets.index'));
        $this->assertDatabaseHas('TicketAttachment', [
            'TicketId' => $ticket->TicketId,
            'FileName' => 'anh-sau-sua.png',
        ]);
    }
}
