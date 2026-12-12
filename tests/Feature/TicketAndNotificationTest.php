<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\ApartmentResident;
use App\Models\Building;
use App\Models\FeeType;
use App\Models\Floor;
use App\Models\Invoice;
use App\Models\Notification;
use App\Models\NotificationRecipient;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketAttachment;
use App\Models\TicketResponse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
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

        Ticket::create([
            'CreatedByUserId' => $this->user->UserId,
            'Subject' => 'Phiếu đã xử lý chờ nghiệm thu',
            'Description' => 'Mô tả phiếu đã xử lý.',
            'Category' => 'TECHNICAL',
            'Status' => 'RESOLVED',
            'IsDeleted' => false,
        ]);

        Ticket::create([
            'CreatedByUserId' => $this->user->UserId,
            'Subject' => 'Phiếu đã đóng hoàn tất',
            'Description' => 'Mô tả phiếu đã đóng.',
            'Category' => 'TECHNICAL',
            'Status' => 'CLOSED',
            'IsDeleted' => false,
        ]);

        $response = $this->actingAs($this->user)->get(route('tickets.index'));

        $response->assertStatus(200);
        $response->assertSee('Quản lý yêu cầu hỗ trợ');
        $response->assertSee('Chờ xử lý');
        $response->assertSee('Đang xử lý');
        $response->assertSee('Đã xử lý');
        $response->assertSee('Đã đóng');
        $response->assertSee('Đã hủy');
        $response->assertSee('Không xem được thông báo phí');
        $response->assertSee('Đối chiếu tiền điện kỳ 02/2026');

        $this->actingAs($this->user)->get(route('tickets.index', ['status' => 'CLOSED']))
            ->assertStatus(200)
            ->assertSee('Phiếu đã đóng hoàn tất')
            ->assertDontSee('Phiếu đã xử lý chờ nghiệm thu');

        $this->actingAs($this->user)->get(route('tickets.index', ['status' => 'RESOLVED']))
            ->assertStatus(200)
            ->assertSee('Phiếu đã xử lý chờ nghiệm thu')
            ->assertDontSee('Phiếu đã đóng hoàn tất');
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

    public function test_manager_verify_close_reopen_notifications_and_role_restrictions(): void
    {
        $manager = User::factory()->create([
            'Role' => 'MANAGER',
            'Status' => 'ACTIVE',
        ]);
        $support = User::factory()->create([
            'Role' => 'SUPPORT',
            'Status' => 'ACTIVE',
        ]);
        $tech = User::factory()->create([
            'Role' => 'TECHNICIAN',
            'Status' => 'ACTIVE',
        ]);
        $resident = User::factory()->create([
            'Role' => 'RESIDENT',
            'Status' => 'ACTIVE',
        ]);

        $ticket = Ticket::create([
            'CreatedByUserId' => $resident->UserId,
            'ApartmentId' => Apartment::firstOrFail()->ApartmentId,
            'Subject' => 'Sửa điều hòa phòng khách',
            'Description' => 'Điều hòa chạy nhưng không mát.',
            'Category' => 'TECHNICAL',
            'Status' => 'RESOLVED',
            'ResolvedAt' => now(),
            'IsDeleted' => false,
        ]);

        TicketAssignment::create([
            'TicketId' => $ticket->TicketId,
            'AssignedToUserId' => $tech->UserId,
            'AssignedAt' => now(),
        ]);

        // Cư dân / kỹ thuật viên không có quyền nghiệm thu -> 403
        $this->actingAs($resident)->postJson(route('tickets.verify', $ticket->TicketId), [
            'action' => 'CLOSE',
            'notes' => 'Cư dân thử đóng phiếu',
        ])->assertStatus(403);

        // Nhân viên SUPPORT được phép nghiệm thu (ví dụ trả lại xử lý)
        $supportReopenRes = $this->actingAs($support)->postJson(route('tickets.verify', $ticket->TicketId), [
            'action' => 'REOPEN',
            'notes' => 'Support kiểm tra thấy cần xử lý thêm.',
        ]);
        $supportReopenRes->assertStatus(200);
        $ticket->update(['Status' => 'RESOLVED', 'ResolvedAt' => now()]);

        // Manager trả lại xử lý mà không nhập lý do -> 422
        $reopenMissingNotes = $this->actingAs($manager)->postJson(route('tickets.verify', $ticket->TicketId), [
            'action' => 'REOPEN',
            'notes' => '',
        ]);
        $reopenMissingNotes->assertStatus(422);
        $reopenMissingNotes->assertJsonValidationErrors(['notes']);

        // Manager trả lại xử lý có lý do -> chuyển PROCESSING, xóa ResolvedAt, lưu TicketResponse và thông báo kỹ thuật viên
        $reopenRes = $this->actingAs($manager)->postJson(route('tickets.verify', $ticket->TicketId), [
            'action' => 'REOPEN',
            'notes' => 'Vẫn còn tiếng ồn cục nóng, đề nghị kiểm tra lại.',
        ]);
        $reopenRes->assertStatus(200);
        $ticket->refresh();
        $this->assertSame('PROCESSING', $ticket->Status);
        $this->assertNull($ticket->ResolvedAt);
        $this->assertDatabaseHas('TicketResponse', [
            'TicketId' => $ticket->TicketId,
            'RespondedByUserId' => $manager->UserId,
            'Content' => '[Trả lại xử lý] Vẫn còn tiếng ồn cục nóng, đề nghị kiểm tra lại.',
        ]);
        $this->assertDatabaseHas('NotificationRecipient', [
            'UserId' => $tech->UserId,
        ]);

        // Manager đóng phiếu khi bật require_confirm nhưng chưa tick confirmed -> 422
        $closeUnconfirmed = $this->actingAs($manager)->postJson(route('tickets.verify', $ticket->TicketId), [
            'action' => 'CLOSE',
            'require_confirm' => 1,
            'confirmed' => 0,
        ]);
        $closeUnconfirmed->assertStatus(422);
        $closeUnconfirmed->assertJsonValidationErrors(['confirmed']);

        // Manager xác nhận nghiệm thu & đóng phiếu -> CLOSED, set ResolvedAt, lưu biên bản và thông báo cư dân
        $closeRes = $this->actingAs($manager)->postJson(route('tickets.verify', $ticket->TicketId), [
            'action' => 'CLOSE',
            'require_confirm' => 1,
            'confirmed' => 1,
            'notes' => 'Đã kiểm tra thực tế, điều hòa hoạt động êm và mát.',
        ]);
        $closeRes->assertStatus(200);
        $ticket->refresh();
        $this->assertSame('CLOSED', $ticket->Status);
        $this->assertNotNull($ticket->ResolvedAt);
        $this->assertDatabaseHas('TicketResponse', [
            'TicketId' => $ticket->TicketId,
            'RespondedByUserId' => $manager->UserId,
            'Content' => '[Nghiệm thu & đóng] Đã kiểm tra thực tế, điều hòa hoạt động êm và mát.',
        ]);
        $this->assertDatabaseHas('NotificationRecipient', [
            'UserId' => $resident->UserId,
        ]);

        // Không thể nghiệm thu lại phiếu đã CLOSED
        $reVerifyClosed = $this->actingAs($manager)->postJson(route('tickets.verify', $ticket->TicketId), [
            'action' => 'CLOSE',
            'confirmed' => 1,
        ]);
        $reVerifyClosed->assertStatus(400);
    }

    public function test_manager_reply_on_assigned_ticket_persists_to_database_and_renders(): void
    {
        $manager = User::factory()->create([
            'FullName' => 'Nguyễn Minh Quản Lý',
            'Role' => 'MANAGER',
            'Status' => 'ACTIVE',
        ]);
        $tech = User::factory()->create([
            'Role' => 'TECHNICIAN',
            'Status' => 'ACTIVE',
        ]);

        $assignedTicket = Ticket::create([
            'CreatedByUserId' => $this->user->UserId,
            'ApartmentId' => Apartment::firstOrFail()->ApartmentId,
            'Subject' => 'Kiểm tra rò nước ban công',
            'Description' => 'Nước rò ở góc ban công sau mưa.',
            'Category' => 'TECHNICAL',
            'Status' => 'ASSIGNED',
            'IsDeleted' => false,
        ]);

        TicketAssignment::create([
            'TicketId' => $assignedTicket->TicketId,
            'AssignedToUserId' => $tech->UserId,
            'AssignedAt' => now(),
        ]);

        // Không nhập nội dung -> 422
        $emptyRes = $this->actingAs($manager)->postJson(route('tickets.reply', $assignedTicket->TicketId), [
            'content' => '   ',
        ]);
        $emptyRes->assertStatus(422);
        $emptyRes->assertJsonValidationErrors(['content']);

        // Manager gửi phản hồi trên ticket Đã giao -> lưu vào TicketResponse và hiển thị lại khi reload
        $replyRes = $this->actingAs($manager)->postJson(route('tickets.reply', $assignedTicket->TicketId), [
            'content' => 'Đề nghị kỹ thuật kiểm tra trong sáng nay và chụp ảnh báo lại.',
        ]);
        $replyRes->assertStatus(200);
        $replyRes->assertJson([
            'success' => true,
            'responses_count' => 1,
            'response' => [
                'author' => 'Nguyễn Minh Quản Lý',
                'content' => 'Đề nghị kỹ thuật kiểm tra trong sáng nay và chụp ảnh báo lại.',
            ],
        ]);

        $this->assertDatabaseHas('TicketResponse', [
            'TicketId' => $assignedTicket->TicketId,
            'RespondedByUserId' => $manager->UserId,
            'Content' => 'Đề nghị kỹ thuật kiểm tra trong sáng nay và chụp ảnh báo lại.',
        ]);

        $indexRes = $this->actingAs($manager)->get(route('tickets.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertSee('Đề nghị kỹ thuật kiểm tra trong sáng nay và chụp ảnh báo lại.', false);
    }

    public function test_ticket_move_assign_and_update_enforce_business_and_role_guards(): void
    {
        $manager = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE']);
        $support = User::factory()->create(['Role' => 'SUPPORT', 'Status' => 'ACTIVE']);
        $resident = User::factory()->create(['Role' => 'RESIDENT', 'Status' => 'ACTIVE']);
        $lockedTech = User::factory()->create(['Role' => 'TECHNICIAN', 'Status' => 'LOCKED']);
        $activeTech = User::factory()->create(['Role' => 'TECHNICIAN', 'Status' => 'ACTIVE']);

        $waitingTicket = Ticket::create([
            'CreatedByUserId' => $resident->UserId,
            'ApartmentId' => Apartment::firstOrFail()->ApartmentId,
            'Subject' => 'Kiểm tra cửa ra vào',
            'Description' => 'Bản lề cửa bị xệ.',
            'Category' => 'TECHNICAL',
            'Status' => 'WAITING',
            'IsDeleted' => false,
        ]);

        // Không thể kéo phiếu chưa có người phụ trách sang ASSIGNED -> 422
        $this->actingAs($manager)->postJson(route('tickets.move', $waitingTicket->TicketId), [
            'status' => 'ASSIGNED',
        ])->assertStatus(422);

        // Nhân viên SUPPORT có thể kéo phiếu sang CLOSED và CANCELLED
        $supportCloseTicket = Ticket::create([
            'CreatedByUserId' => $resident->UserId,
            'ApartmentId' => Apartment::firstOrFail()->ApartmentId,
            'Subject' => 'Phiếu SUPPORT kéo sang đóng',
            'Description' => 'Kiểm tra quyền kéo sang CLOSED.',
            'Category' => 'ACCOUNT',
            'Status' => 'RESOLVED',
            'IsDeleted' => false,
        ]);
        $this->actingAs($support)->postJson(route('tickets.move', $supportCloseTicket->TicketId), [
            'status' => 'CLOSED',
        ])->assertStatus(200);
        $this->assertSame('CLOSED', $supportCloseTicket->fresh()->Status);

        $supportCancelTicket = Ticket::create([
            'CreatedByUserId' => $resident->UserId,
            'ApartmentId' => Apartment::firstOrFail()->ApartmentId,
            'Subject' => 'Phiếu SUPPORT kéo sang hủy',
            'Description' => 'Kiểm tra quyền kéo sang CANCELLED.',
            'Category' => 'ACCOUNT',
            'Status' => 'WAITING',
            'IsDeleted' => false,
        ]);
        $this->actingAs($support)->postJson(route('tickets.move', $supportCancelTicket->TicketId), [
            'status' => 'CANCELLED',
        ])->assertStatus(200);
        $this->assertSame('CANCELLED', $supportCancelTicket->fresh()->Status);

        // Không thể phân công cho cư dân hoặc nhân sự bị khóa -> 422
        $this->actingAs($manager)->postJson(route('tickets.assign', $waitingTicket->TicketId), [
            'AssignedToUserId' => $resident->UserId,
        ])->assertStatus(422);

        $this->actingAs($manager)->postJson(route('tickets.assign', $waitingTicket->TicketId), [
            'AssignedToUserId' => $lockedTech->UserId,
        ])->assertStatus(422);

        // Phân công lại trên phiếu RESOLVED sẽ reset ResolvedAt = null và về ASSIGNED
        $waitingTicket->update(['Status' => 'RESOLVED', 'ResolvedAt' => now()]);
        $this->actingAs($manager)->postJson(route('tickets.assign', $waitingTicket->TicketId), [
            'AssignedToUserId' => $activeTech->UserId,
        ])->assertStatus(200);
        $waitingTicket->refresh();
        $this->assertSame('ASSIGNED', $waitingTicket->Status);
        $this->assertNull($waitingTicket->ResolvedAt);

        // Khi phiếu đã CLOSED: không cho kéo ngược trạng thái và không cho sửa -> 422
        $waitingTicket->update(['Status' => 'CLOSED', 'ResolvedAt' => now()]);
        $this->actingAs($manager)->postJson(route('tickets.move', $waitingTicket->TicketId), [
            'status' => 'PROCESSING',
        ])->assertStatus(422);

        $this->actingAs($manager)->putJson(route('tickets.update', $waitingTicket->TicketId), [
            'Subject' => 'Thử sửa phiếu đã đóng',
            'Description' => 'Không được phép.',
            'Category' => 'TECHNICAL',
        ])->assertStatus(422);
    }

    public function test_notifications_ajax_store_update_exact_targeting_scope_detail_and_pagination(): void
    {
        $building = Building::firstOrFail();
        $floor = Floor::firstOrFail();
        $apt1 = Apartment::firstOrFail();
        $apt2 = Apartment::factory()->create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0999',
        ]);
        $emptyApt = Apartment::factory()->create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0888',
        ]);

        $res1 = User::factory()->create(['Role' => 'RESIDENT', 'Status' => 'ACTIVE']);
        $res2 = User::factory()->create(['Role' => 'RESIDENT', 'Status' => 'ACTIVE']);

        ApartmentResident::create([
            'ApartmentId' => $apt1->ApartmentId,
            'UserId' => $res1->UserId,
            'StartDate' => now()->toDateString(),
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
        ]);
        ApartmentResident::create([
            'ApartmentId' => $apt2->ApartmentId,
            'UserId' => $res2->UserId,
            'StartDate' => now()->toDateString(),
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
        ]);

        // Chọn phạm vi BUILDING nhưng thiếu BuildingId -> 422
        $this->actingAs($this->user)->postJson(route('notifications.store'), [
            'Title' => 'Thiếu tòa nhà',
            'Content' => 'Nội dung test',
            'TargetType' => 'BUILDING',
        ])->assertStatus(422)->assertJsonValidationErrors(['BuildingId']);

        // Tạo thông báo AJAX gửi riêng căn hộ apt1 -> chỉ gửi cho res1, không gửi nhầm res2
        $storeRes = $this->actingAs($this->user)->postJson(route('notifications.store'), [
            'Title' => 'Nhắc phí riêng căn hộ',
            'Content' => 'Vui lòng đối soát phí tháng này.',
            'TargetType' => 'APARTMENT',
            'apartment_ids' => [$apt1->ApartmentId],
        ]);
        $storeRes->assertStatus(200)->assertJson([
            'success' => true,
            'recipients_count' => 1,
        ]);

        $notif = Notification::where('Title', 'Nhắc phí riêng căn hộ')->firstOrFail();
        $this->assertDatabaseHas('NotificationRecipient', [
            'NotificationId' => $notif->NotificationId,
            'UserId' => $res1->UserId,
        ]);
        $this->assertDatabaseMissing('NotificationRecipient', [
            'NotificationId' => $notif->NotificationId,
            'UserId' => $res2->UserId,
        ]);

        // Gửi vào căn hộ trống -> 0 người nhận (không fallback gửi toàn bộ cư dân)
        $emptyStoreRes = $this->actingAs($this->user)->postJson(route('notifications.store'), [
            'Title' => 'Thông báo căn trống',
            'Content' => 'Kiểm tra không gửi nhầm.',
            'TargetType' => 'APARTMENT',
            'apartment_ids' => [$emptyApt->ApartmentId],
        ]);
        $emptyStoreRes->assertStatus(200)->assertJson([
            'success' => true,
            'recipients_count' => 0,
        ]);
        $emptyNotif = Notification::where('Title', 'Thông báo căn trống')->firstOrFail();
        $this->assertSame(0, NotificationRecipient::where('NotificationId', $emptyNotif->NotificationId)->count());

        // Sửa thông báo qua AJAX -> trả JSON 200 không lỗi TypeError
        $this->actingAs($this->user)->putJson(route('notifications.update', $notif->NotificationId), [
            'Title' => 'Nhắc phí riêng căn hộ (đã cập nhật)',
            'Content' => 'Nội dung cập nhật mới.',
        ])->assertStatus(200)->assertJson(['success' => true]);

        // Tạo thêm để vượt quá 10 bản ghi và kiểm tra phân trang thật + scope_detail thật
        for ($i = 1; $i <= 10; $i++) {
            Notification::create([
                'CreatedByUserId' => $this->user->UserId,
                'Title' => "Thông báo phân trang #{$i}",
                'Content' => 'Nội dung phân trang.',
                'TargetType' => 'ALL',
                'CreatedAt' => now(),
                'IsDeleted' => false,
            ]);
        }

        $page1 = $this->actingAs($this->user)->get(route('notifications.index'));
        $page1->assertStatus(200);
        $page1->assertSee('?page=2');

        $page2 = $this->actingAs($this->user)->get(route('notifications.index', ['page' => 2]));
        $page2->assertStatus(200);
        $page2->assertSee('Nhắc phí riêng căn hộ (đã cập nhật)');
        $page2->assertSee("Căn {$apt1->ApartmentNumber}");
    }

    public function test_manager_ticket_reply_returns_drawer_keys(): void
    {
        $ticket = Ticket::create([
            'CreatedByUserId' => $this->user->UserId,
            'Subject' => 'Kiểm tra phản hồi AJAX',
            'Description' => 'Xác minh payload drawer.',
            'Category' => 'TECHNICAL',
            'Status' => 'PROCESSING',
            'IsDeleted' => false,
        ]);

        $response = $this->actingAs($this->user)->postJson(route('tickets.reply', $ticket->TicketId), [
            'content' => 'BQL đã tiếp nhận và đang xử lý.',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'response' => [
                    'role_label' => 'Ban quản lý',
                    'content' => 'BQL đã tiếp nhận và đang xử lý.',
                ],
            ])
            ->assertJsonStructure([
                'success',
                'response' => ['id', 'author', 'role', 'role_label', 'time', 'created_at', 'content'],
            ]);
    }

    public function test_auto_close_resolved_tickets_after_three_days_without_chat(): void
    {
        $resident = User::factory()->create([
            'Role' => 'RESIDENT',
            'Status' => 'ACTIVE',
        ]);

        // 1. Đã xử lý 4 ngày trước và không có chat mới -> phải tự đóng
        $staleNoChat = Ticket::create([
            'CreatedByUserId' => $resident->UserId,
            'Subject' => 'Ticket quá 3 ngày không chat',
            'Description' => 'Đã sửa xong nhưng không ai phản hồi thêm.',
            'Category' => 'TECHNICAL',
            'Status' => 'RESOLVED',
            'ResolvedAt' => now()->subDays(4),
            'IsDeleted' => false,
        ]);

        // 2. Đã xử lý 4 ngày trước nhưng có chat 1 ngày trước -> KHÔNG tự đóng
        $staleWithRecentChat = Ticket::create([
            'CreatedByUserId' => $resident->UserId,
            'Subject' => 'Ticket quá 3 ngày nhưng mới có chat',
            'Description' => 'Cư dân vẫn đang trao đổi thêm.',
            'Category' => 'TECHNICAL',
            'Status' => 'RESOLVED',
            'ResolvedAt' => now()->subDays(4),
            'IsDeleted' => false,
        ]);
        TicketResponse::create([
            'TicketId' => $staleWithRecentChat->TicketId,
            'RespondedByUserId' => $resident->UserId,
            'Content' => 'Mình vẫn thấy hơi rỉ nước nhẹ.',
            'CreatedAt' => now()->subDay(),
        ]);

        // 3. Đã xử lý 5 ngày trước, chat lần cuối cách đây 4 ngày -> đã quá 3 ngày không chat -> tự đóng
        $staleOldChat = Ticket::create([
            'CreatedByUserId' => $resident->UserId,
            'Subject' => 'Ticket chat lần cuối đã quá 3 ngày',
            'Description' => 'Không còn phản hồi nào trong 3 ngày qua.',
            'Category' => 'TECHNICAL',
            'Status' => 'RESOLVED',
            'ResolvedAt' => now()->subDays(5),
            'IsDeleted' => false,
        ]);
        TicketResponse::create([
            'TicketId' => $staleOldChat->TicketId,
            'RespondedByUserId' => $resident->UserId,
            'Content' => 'Cảm ơn kỹ thuật.',
            'CreatedAt' => now()->subDays(4),
        ]);

        // 4. Mới xử lý 2 ngày trước -> chưa đủ 3 ngày -> KHÔNG tự đóng
        $recentResolved = Ticket::create([
            'CreatedByUserId' => $resident->UserId,
            'Subject' => 'Ticket mới xử lý 2 ngày',
            'Description' => 'Chưa đến hạn tự đóng.',
            'Category' => 'TECHNICAL',
            'Status' => 'RESOLVED',
            'ResolvedAt' => now()->subDays(2),
            'IsDeleted' => false,
        ]);

        $this->artisan('tickets:auto-close')
            ->assertSuccessful();

        $this->assertDatabaseHas('Ticket', [
            'TicketId' => $staleNoChat->TicketId,
            'Status' => 'CLOSED',
        ]);
        $this->assertDatabaseHas('Ticket', [
            'TicketId' => $staleOldChat->TicketId,
            'Status' => 'CLOSED',
        ]);
        $this->assertDatabaseHas('Ticket', [
            'TicketId' => $staleWithRecentChat->TicketId,
            'Status' => 'RESOLVED',
        ]);
        $this->assertDatabaseHas('Ticket', [
            'TicketId' => $recentResolved->TicketId,
            'Status' => 'RESOLVED',
        ]);

        $this->assertDatabaseHas('TicketResponse', [
            'TicketId' => $staleNoChat->TicketId,
            'Content' => '[Tự động đóng] Hệ thống tự động đóng yêu cầu sau 3 ngày đã xử lý và không có phản hồi mới.',
        ]);

        // Truy cập trang /tickets cũng tự động kích hoạt đóng phiếu quá hạn (khi hết throttle)
        $webStaleTicket = Ticket::create([
            'CreatedByUserId' => $resident->UserId,
            'Subject' => 'Ticket tự đóng khi mở trang tickets',
            'Description' => 'Kiểm tra lazy trigger.',
            'Category' => 'TECHNICAL',
            'Status' => 'RESOLVED',
            'ResolvedAt' => now()->subDays(4),
            'IsDeleted' => false,
        ]);

        Cache::forget('tickets_auto_close_checked');

        $this->actingAs($this->user)->get(route('tickets.index'))
            ->assertStatus(200);

        $this->assertDatabaseHas('Ticket', [
            'TicketId' => $webStaleTicket->TicketId,
            'Status' => 'CLOSED',
        ]);
    }
}
