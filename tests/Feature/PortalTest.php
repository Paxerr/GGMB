<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\ApartmentResident;
use App\Models\FeeType;
use App\Models\Notification;
use App\Models\NotificationRecipient;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketResponse;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    private User $resident;

    private User $tech;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->resident = User::where('UserName', 'resident01')->firstOrFail();
        $this->tech = User::where('UserName', 'tech03')->firstOrFail();
    }

    public function test_resident_portal_dashboard_loads(): void
    {
        $response = $this->actingAs($this->resident)->get('/portal');
        $response->assertStatus(200);
        $response->assertSee('Xin chào, Nguyễn An');
        $response->assertSee('HÓA ĐƠN CHỜ THANH TOÁN');
        $response->assertSee('1.685.000 đ');
        $response->assertSee('HỒ SƠ CĂN HỘ 0101');
        $response->assertSee('YÊU CẦU ĐANG MỞ');
    }

    public function test_resident_portal_invoices_loads(): void
    {
        $response = $this->actingAs($this->resident)->get('/portal/invoices');
        $response->assertStatus(200);
        $response->assertSee('Hóa đơn & thanh toán');
        $response->assertSee('THÔNG BÁO PHÍ · 01/2026');
        $response->assertSee('842.500 đ');
        $response->assertSee('Thanh toán trực tiếp');
    }

    public function test_resident_portal_tickets_create_loads(): void
    {
        $response = $this->actingAs($this->resident)->get('/portal/tickets');
        $response->assertStatus(200);
        $response->assertSee('Yêu cầu hỗ trợ');
        $response->assertSee('Danh sách yêu cầu của tôi');
        $response->assertSee('Gửi yêu cầu mới');

        $assignedTicket = Ticket::create([
            'CreatedByUserId' => $this->resident->UserId,
            'ApartmentId' => 1,
            'Subject' => 'Phiếu đã giao đang xử lý',
            'Description' => 'Kiểm tra gom nhóm ASSIGNED vào PROCESSING.',
            'Category' => 'TECHNICAL',
            'Status' => 'ASSIGNED',
            'CreatedAt' => now(),
            'IsDeleted' => false,
        ]);

        $this->actingAs($this->resident)->get('/portal/tickets?status=WAITING')
            ->assertStatus(200)
            ->assertDontSee($assignedTicket->Subject);

        $this->actingAs($this->resident)->get('/portal/tickets?status=PROCESSING')
            ->assertStatus(200)
            ->assertSee($assignedTicket->Subject);
    }

    public function test_resident_portal_ticket_store(): void
    {
        $response = $this->actingAs($this->resident)->post('/portal/tickets', [
            'title' => 'Đèn phòng ngủ không sáng',
            'category' => 'TECHNICAL',
            'description' => 'Bóng đèn trần phòng ngủ chập chờn rồi tắt hẳn.',
        ]);

        $response->assertRedirect('/portal/tickets');
        $response->assertSessionHas('success');
    }

    public function test_resident_portal_ticket_store_with_attachment_and_base64_fallback(): void
    {
        Storage::fake('public');

        $pngBinary = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
        );

        $response = $this->actingAs($this->resident)->postJson('/portal/tickets', [
            'title' => 'Đăng ký xe máy mới có đính kèm ảnh',
            'category' => 'VEHICLE',
            'description' => 'Đính kèm ảnh chụp giấy tờ xe.',
            '_ggmb_b64_files' => [
                'attachment' => json_encode([
                    'name' => 'Anh chup man hinh (257).png',
                    'type' => 'image/png',
                    'data' => 'data:image/png;base64,'.base64_encode((string) $pngBinary),
                ]),
            ],
        ]);

        $response->assertOk()->assertJsonPath('success', true);
        $ticketId = (int) $response->json('data.TicketId');
        $this->assertDatabaseHas('TicketAttachment', [
            'TicketId' => $ticketId,
            'FileName' => 'Anh chup man hinh (257).png',
        ]);
    }

    public function test_resident_portal_ticket_show_loads(): void
    {
        $response = $this->actingAs($this->resident)->get('/portal/tickets/1');
        $response->assertStatus(200);
        $response->assertSee('Chi tiết yêu cầu của tôi');
        $response->assertSee('Chờ xử lý · Chưa phân công');
        $response->assertSee('Không xem được thông báo phí');
        $response->assertSee('Gửi phản hồi');
    }

    public function test_resident_portal_ticket_reply(): void
    {
        $response = $this->actingAs($this->resident)->post('/portal/tickets/1/reply', [
            'reply_content' => 'Tôi đã thử đăng nhập lại nhưng vẫn không thấy.',
        ]);

        $response->assertRedirect('/portal/tickets/1');
        $response->assertSessionHas('success');
    }

    public function test_resident_portal_notification_show_loads(): void
    {
        $response = $this->actingAs($this->resident)->get('/portal/notifications/4');
        $response->assertStatus(200);
        $response->assertSee('Thông báo riêng căn hộ 0101');
        $response->assertSee('Nguyễn Minh Quản lý · Ban quản lý');
        $response->assertSee('Vui lòng liên hệ ban quản lý để xác nhận thông tin cư trú.');
    }

    public function test_resident_portal_profile_loads(): void
    {
        $response = $this->actingAs($this->resident)->get('/portal/profile');
        $response->assertStatus(200);
        $response->assertSee('Thông tin cá nhân');
        $response->assertSee('resident01 · Nguyễn An');
        $response->assertSee('079000000010');
        $response->assertSee('0910000010 / nguyenan123@gmail.com');
    }

    public function test_resident_portal_profile_edit_loads(): void
    {
        $response = $this->actingAs($this->resident)->get('/portal/profile/edit');
        $response->assertStatus(200);
        $response->assertSee('Cập nhật liên hệ');
        $response->assertSee('0910000010');
        $response->assertSee('nguyenan123@gmail.com');
    }

    public function test_resident_portal_profile_update(): void
    {
        $response = $this->actingAs($this->resident)->post('/portal/profile', [
            'phone' => '0910000011',
            'email' => 'nguyenan_new@gmail.com',
        ]);

        $response->assertRedirect('/portal/profile');
        $response->assertSessionHas('success');
    }

    public function test_tech_portal_tasks_index_loads(): void
    {
        $response = $this->actingAs($this->tech)->get('/tech/tasks');
        $response->assertStatus(200);
        $response->assertSee('Bàn việc hiện trường');
        $response->assertSee('ĐANG XỬ LÝ');
        $response->assertSee('#3 · Đèn hành lang tầng 1 không sáng');
        $response->assertSee('Vũ Hoàng Kỹ thuật · tech03');
    }

    public function test_tech_portal_task_show_loads(): void
    {
        $response = $this->actingAs($this->tech)->get('/tech/tasks/3');
        $response->assertStatus(200);
        $response->assertSee('Chi tiết công việc được giao');
        $response->assertSee('#3 · Đèn hành lang tầng 1 không sáng');
        $response->assertSee('Nội dung kết quả');
    }

    public function test_tech_portal_task_complete(): void
    {
        $response = $this->actingAs($this->tech)->post('/tech/tasks/3/complete', [
            'result_content' => 'Đã thay mới bóng đèn LED 18W và kiểm tra công tắc hoạt động tốt.',
        ]);

        $response->assertRedirect('/tech/tasks');
        $response->assertSessionHas('success');
    }

    public function test_tech_portal_utilities_index_loads(): void
    {
        $response = $this->actingAs($this->tech)->get('/tech/utilities');
        $response->assertStatus(200);
        $response->assertSee('Ghi điện nước');
        $response->assertSee('Điện (kWh)');
        $response->assertSee('0101');
        $response->assertSee('142');
    }

    public function test_tech_portal_utilities_store(): void
    {
        $response = $this->actingAs($this->tech)->post('/tech/utilities', [
            'meters' => [
                1 => 180,
                2 => 195,
            ],
        ]);

        $response->assertRedirect('/tech/utilities');
        $response->assertSessionHas('success');
    }

    public function test_tech_portal_water_utilities_loads_and_stores(): void
    {
        $waterFee = FeeType::where('Code', 'WATER')->firstOrFail();

        $response = $this->actingAs($this->tech)->get('/tech/utilities?fee_type_id='.$waterFee->FeeTypeId);
        $response->assertStatus(200);
        $response->assertSee('Nước (m³)');
        $response->assertSee('m³');

        $storeResponse = $this->actingAs($this->tech)->postJson('/tech/utilities', [
            'fee_type_id' => $waterFee->FeeTypeId,
            'billing_period' => '03/2026',
            'prev_meters' => [
                1 => 25,
            ],
            'meters' => [
                1 => 34,
            ],
        ]);

        $storeResponse->assertStatus(200);
        $storeResponse->assertJson(['success' => true]);

        $this->assertDatabaseHas('MeterReading', [
            'ApartmentId' => 1,
            'FeeTypeId' => $waterFee->FeeTypeId,
            'BillingPeriod' => '03/2026',
            'PreviousReading' => 25,
            'CurrentReading' => 34,
            'Consumption' => 9,
        ]);
    }

    public function test_tech_portal_loads_real_assigned_tickets_filters_and_enforces_scope(): void
    {
        $otherTech = User::where('UserName', 'tech02')->firstOrFail();

        $myTicket = Ticket::create([
            'CreatedByUserId' => $this->resident->UserId,
            'ApartmentId' => 1,
            'Subject' => 'Sửa chuông cửa căn hộ 0101',
            'Description' => 'Chuông cửa bấm không kêu từ sáng nay.',
            'Category' => 'TECHNICAL',
            'Status' => 'ASSIGNED',
            'CreatedAt' => now(),
            'IsDeleted' => false,
        ]);

        TicketAssignment::create([
            'TicketId' => $myTicket->TicketId,
            'AssignedToUserId' => $this->tech->UserId,
            'AssignedAt' => now(),
        ]);

        TicketResponse::create([
            'TicketId' => $myTicket->TicketId,
            'RespondedByUserId' => $this->tech->UserId,
            'Content' => 'Đã nhận phiếu và chuẩn bị dụng cụ kiểm tra chuông cửa.',
            'CreatedAt' => now(),
        ]);

        $otherTicket = Ticket::create([
            'CreatedByUserId' => $this->resident->UserId,
            'ApartmentId' => 2,
            'Subject' => 'Kiểm tra máy bơm tầng hầm B2',
            'Description' => 'Phiếu riêng của kỹ thuật viên khác.',
            'Category' => 'TECHNICAL',
            'Status' => 'ASSIGNED',
            'CreatedAt' => now(),
            'IsDeleted' => false,
        ]);

        TicketAssignment::create([
            'TicketId' => $otherTicket->TicketId,
            'AssignedToUserId' => $otherTech->UserId,
            'AssignedAt' => now(),
        ]);

        // Trang danh sách chỉ hiển thị phiếu của tech03, không hiển thị phiếu của tech02
        $indexRes = $this->actingAs($this->tech)->get('/tech/tasks?status=ASSIGNED&keyword=chuông+cửa');
        $indexRes->assertStatus(200);
        $indexRes->assertSee("#{$myTicket->TicketId} · Sửa chuông cửa căn hộ 0101");
        $indexRes->assertDontSee('Kiểm tra máy bơm tầng hầm B2');

        // Trang chi tiết hiển thị dữ liệu mô tả & phản hồi thật từ DB
        $showRes = $this->actingAs($this->tech)->get("/tech/tasks/{$myTicket->TicketId}");
        $showRes->assertStatus(200);
        $showRes->assertSee("#{$myTicket->TicketId} · Sửa chuông cửa căn hộ 0101");
        $showRes->assertSee('Chuông cửa bấm không kêu từ sáng nay.');
        $showRes->assertSee('Đã nhận phiếu và chuẩn bị dụng cụ kiểm tra chuông cửa.');

        // Kỹ thuật viên không thể mở, cập nhật, phản hồi hoặc hủy phiếu được giao cho người khác
        $forbiddenRes = $this->actingAs($this->tech)->get("/tech/tasks/{$otherTicket->TicketId}");
        $forbiddenRes->assertStatus(403);

        $this->actingAs($this->tech)->postJson("/tech/tasks/{$otherTicket->TicketId}/complete", [
            'status' => 'RESOLVED',
            'content' => 'Thử hoàn thành phiếu người khác',
        ])->assertStatus(403);

        $this->actingAs($this->tech)->postJson("/tech/tasks/{$otherTicket->TicketId}/reply", [
            'content' => 'Thử phản hồi phiếu người khác',
        ])->assertStatus(403);

        $this->actingAs($this->tech)->postJson("/tech/tasks/{$otherTicket->TicketId}/cancel", [
            'reason' => 'Thử hủy phiếu người khác',
        ])->assertStatus(403);

        $this->assertDatabaseHas('Ticket', [
            'TicketId' => $otherTicket->TicketId,
            'Status' => 'ASSIGNED',
        ]);

        // Kỹ thuật viên không thể cập nhật kết quả hoặc phản hồi cho phiếu đã CLOSED
        $myTicket->update(['Status' => 'CLOSED', 'ResolvedAt' => now()]);

        // Phiếu CLOSED không được hiển thị trong mục Chờ nghiệm thu (RESOLVED), mà chỉ hiển thị ở Đã đóng (CLOSED)
        $this->actingAs($this->tech)->get('/tech/tasks?status=RESOLVED')
            ->assertStatus(200)
            ->assertDontSee("#{$myTicket->TicketId} · Sửa chuông cửa căn hộ 0101");

        $this->actingAs($this->tech)->get('/tech/tasks?status=CLOSED')
            ->assertStatus(200)
            ->assertSee("#{$myTicket->TicketId} · Sửa chuông cửa căn hộ 0101");

        $closedCompleteRes = $this->actingAs($this->tech)->postJson("/tech/tasks/{$myTicket->TicketId}/complete", [
            'status' => 'RESOLVED',
            'content' => 'Thử cập nhật phiếu đã đóng',
        ]);
        $closedCompleteRes->assertStatus(422);

        $this->actingAs($this->tech)->postJson("/tech/tasks/{$myTicket->TicketId}/reply", [
            'content' => 'Thử phản hồi phiếu đã đóng',
        ])->assertStatus(422);
    }

    public function test_resident_ticket_detail_renders_real_data_enforces_ownership_and_normalizes_categories(): void
    {
        $otherResident = User::factory()->create([
            'Role' => 'RESIDENT',
            'Status' => 'ACTIVE',
        ]);

        $ticket = Ticket::create([
            'CreatedByUserId' => $this->resident->UserId,
            'ApartmentId' => 1,
            'Subject' => 'Báo rò rỉ nước phòng tắm',
            'Description' => 'Ống thoát sàn phòng tắm bị rò nước xuống tầng dưới.',
            'Category' => 'TECHNICAL',
            'Status' => 'PROCESSING',
            'CreatedAt' => now(),
            'IsDeleted' => false,
        ]);

        TicketResponse::create([
            'TicketId' => $ticket->TicketId,
            'RespondedByUserId' => $this->tech->UserId,
            'Content' => 'Kỹ thuật đã tới kiểm tra và đang thay gioăng cao su.',
            'CreatedAt' => now(),
        ]);

        // Chủ phiếu xem được tiêu đề, mô tả và lịch sử phản hồi thật từ DB
        $ownRes = $this->actingAs($this->resident)->get("/portal/tickets/{$ticket->TicketId}");
        $ownRes->assertStatus(200);
        $ownRes->assertSee('Báo rò rỉ nước phòng tắm');
        $ownRes->assertSee('Ống thoát sàn phòng tắm bị rò nước xuống tầng dưới.');
        $ownRes->assertSee('Kỹ thuật đã tới kiểm tra và đang thay gioăng cao su.');

        // Trang tạo ticket cư dân render được danh sách $myTickets thật không lỗi 500
        $this->actingAs($this->resident)->get('/portal/tickets/create')
            ->assertStatus(200)
            ->assertSee('Báo rò rỉ nước phòng tắm');

        // Phiếu do BQL tạo cho căn hộ của cư dân vẫn được cư dân căn hộ đó xem, cư dân khác bị 403
        $manager = User::where('Role', 'MANAGER')->firstOrFail();
        $bqlTicket = Ticket::create([
            'CreatedByUserId' => $manager->UserId,
            'ApartmentId' => 1,
            'Subject' => 'Kiểm tra hệ thống báo cháy định kỳ căn 0101',
            'Description' => 'BQL tạo phiếu hỗ trợ kiểm tra đầu báo khói.',
            'Category' => 'TECHNICAL',
            'Status' => 'ASSIGNED',
            'CreatedAt' => now(),
            'IsDeleted' => false,
        ]);

        $this->actingAs($this->resident)->get("/portal/tickets/{$bqlTicket->TicketId}")
            ->assertStatus(200)
            ->assertSee('Kiểm tra hệ thống báo cháy định kỳ căn 0101');
        $this->actingAs($otherResident)->get("/portal/tickets/{$bqlTicket->TicketId}")
            ->assertStatus(403);

        // Không cho cư dân phản hồi vào phiếu đã CLOSED & bộ lọc trạng thái CLOSED tách biệt với RESOLVED
        $ticket->update(['Status' => 'CLOSED']);
        $this->actingAs($this->resident)->get('/portal/tickets?status=CLOSED')
            ->assertStatus(200)
            ->assertSee('Báo rò rỉ nước phòng tắm');
        $this->actingAs($this->resident)->get('/portal/tickets?status=RESOLVED')
            ->assertStatus(200)
            ->assertDontSee('Báo rò rỉ nước phòng tắm');
        $this->actingAs($this->resident)->postJson("/portal/tickets/{$ticket->TicketId}/reply", [
            'reply_content' => 'Thử gửi phản hồi khi đã đóng',
        ])->assertStatus(400);
        $ticket->update(['Status' => 'PROCESSING']);

        // Cư dân khác không được xem hoặc gửi phản hồi vào phiếu này -> 403
        $this->actingAs($otherResident)->get("/portal/tickets/{$ticket->TicketId}")->assertStatus(403);
        $this->actingAs($otherResident)->postJson("/portal/tickets/{$ticket->TicketId}/reply", [
            'reply_content' => 'Thử bình luận trái phép',
        ])->assertStatus(403);

        // Chuẩn hóa INVOICE -> BILLING và FEEDBACK -> COMPLAINT
        $this->actingAs($this->resident)->postJson('/portal/tickets', [
            'title' => 'Thắc mắc hóa đơn nước',
            'category' => 'INVOICE',
            'description' => 'Kiểm tra lại chỉ số nước.',
        ])->assertOk();
        $this->assertDatabaseHas('Ticket', [
            'Subject' => 'Thắc mắc hóa đơn nước',
            'Category' => 'BILLING',
        ]);

        $this->actingAs($this->resident)->postJson('/portal/tickets', [
            'title' => 'Phản ánh tiếng ồn',
            'category' => 'FEEDBACK',
            'description' => 'Tiếng ồn sau 22h.',
        ])->assertOk();
        $this->assertDatabaseHas('Ticket', [
            'Subject' => 'Phản ánh tiếng ồn',
            'Category' => 'COMPLAINT',
        ]);
    }

    public function test_resident_portal_notification_show_renders_real_data_marks_read_and_enforces_scope(): void
    {
        $manager = User::where('Role', 'MANAGER')->firstOrFail();
        $otherResident = User::factory()->create([
            'FullName' => 'Cư dân khác không nhận tin',
            'Role' => 'RESIDENT',
            'Status' => 'ACTIVE',
        ]);

        $notification = Notification::create([
            'CreatedByUserId' => $manager->UserId,
            'Title' => 'Lịch cắt nước bảo trì bể ngầm',
            'Content' => 'Tạm ngưng cấp nước từ 14:00 đến 16:00 ngày mai.',
            'TargetType' => 'USER',
            'CreatedAt' => now(),
            'IsDeleted' => false,
        ]);

        NotificationRecipient::create([
            'NotificationId' => $notification->NotificationId,
            'UserId' => $this->resident->UserId,
            'IsRead' => false,
            'IsDeleted' => false,
        ]);

        // Người nhận thật xem được nội dung thật và được đánh dấu đã đọc
        $res = $this->actingAs($this->resident)->get("/portal/notifications/{$notification->NotificationId}");
        $res->assertStatus(200);
        $res->assertSee('Lịch cắt nước bảo trì bể ngầm');
        $res->assertSee('Tạm ngưng cấp nước từ 14:00 đến 16:00 ngày mai.');
        $res->assertDontSee('Vui lòng liên hệ ban quản lý để xác nhận thông tin cư trú.');

        $this->assertDatabaseHas('NotificationRecipient', [
            'NotificationId' => $notification->NotificationId,
            'UserId' => $this->resident->UserId,
            'IsRead' => 1,
        ]);

        // Cư dân khác không thuộc danh sách nhận -> 403
        $this->actingAs($otherResident)->get("/portal/notifications/{$notification->NotificationId}")
            ->assertStatus(403);
    }

    public function test_resident_portal_displays_all_apartments_floors_and_vehicles_for_multi_apartment_resident(): void
    {
        // Gán thêm căn hộ thứ 2 (thuộc Tòa B, khác tầng) và đăng ký xe riêng cho căn thứ 2
        $secondApartment = Apartment::with('floor.building')
            ->whereHas('floor', fn ($q) => $q->where('BuildingId', 2))
            ->firstOrFail();

        ApartmentResident::create([
            'ApartmentId' => $secondApartment->ApartmentId,
            'UserId' => $this->resident->UserId,
            'StartDate' => now()->toDateString(),
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
        ]);

        Vehicle::create([
            'ApartmentId' => $secondApartment->ApartmentId,
            'LicensePlate' => '51K-777.88',
            'VehicleType' => 'CAR',
            'IsDeleted' => false,
        ]);

        $secondBuilding = $secondApartment->floor->building->BuildingName;
        $secondFloor = $secondApartment->floor->FloorNumber;

        // Trang chủ Cổng cư dân hiển thị tòa, tầng, số căn và xe của cả căn 1 lẫn căn 2
        $dashboardRes = $this->actingAs($this->resident)->get('/portal');
        $dashboardRes->assertStatus(200);
        $dashboardRes->assertSee('0101');
        $dashboardRes->assertSee($secondApartment->ApartmentNumber);
        $dashboardRes->assertSee($secondBuilding);
        $dashboardRes->assertSee("Tầng {$secondFloor}");
        $dashboardRes->assertSee('51K-777.88');

        // Trang Hồ sơ cá nhân hiển thị đầy đủ tòa, tầng, số căn và xe của cả 2 căn
        $profileRes = $this->actingAs($this->resident)->get('/portal/profile');
        $profileRes->assertStatus(200);
        $profileRes->assertSee('Căn 0101');
        $profileRes->assertSee("Tầng {$secondFloor} · Căn {$secondApartment->ApartmentNumber}");
        $profileRes->assertSee($secondBuilding);
        $profileRes->assertSee('51K-777.88');
    }
}
