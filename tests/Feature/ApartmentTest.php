<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\ApartmentResident;
use App\Models\Building;
use App\Models\FeeType;
use App\Models\Floor;
use App\Models\Invoice;
use App\Models\MeterReading;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApartmentTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create([
            'Role' => 'MANAGER',
            'Status' => 'ACTIVE',
        ]);
        $this->actingAs($this->adminUser);
    }

    /**
     * Kiểm tra hiển thị màn hình Quản lý căn hộ (SCR-APT-01).
     */
    public function test_apartment_screen_can_be_rendered(): void
    {
        $response = $this->get('/apartments');

        $response->assertStatus(200);

        // Sidebar active state
        $response->assertSee('Căn hộ');

        // Header & Breadcrumb
        $response->assertSee('GGMB');
        $response->assertSee('Danh sách căn hộ');
        $response->assertSee('Tra cứu, tạo và cập nhật căn hộ');

        // Filters
        $response->assertSee('Tòa · BuildingId');
        $response->assertSee('Tầng · FloorId');
        $response->assertSee('Trạng thái · Status');
        $response->assertSee('＋ Thêm căn hộ');

        // Table headers
        $response->assertSee('ID');
        $response->assertSee('Số căn hộ');
        $response->assertSee('Tầng');
        $response->assertSee('Trạng thái');
        $response->assertSee('Mô tả');
        $response->assertSee('Thao tác');

        // Footer note
        $response->assertSee('Chọn bản ghi để mở drawer');
    }

    /**
     * Kiểm tra danh sách hiển thị căn hộ từ cơ sở dữ liệu.
     */
    public function test_apartment_list_displays_records_and_filters(): void
    {
        $building = Building::factory()->create(['BuildingName' => 'GGMB Residence · Tòa A']);
        $floor = Floor::factory()->create(['BuildingId' => $building->BuildingId, 'FloorNumber' => 1]);

        $apt = Apartment::factory()->create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0101',
            'Status' => 'OCCUPIED',
            'Description' => 'Căn hộ tầng 1, số 01',
            'IsDeleted' => false,
        ]);

        $response = $this->get('/apartments?status=OCCUPIED');

        $response->assertStatus(200);
        $response->assertSee('0101');
        $response->assertSee('OCCUPIED');
        $response->assertSee('Căn hộ tầng 1, số 01');
        $response->assertSee('Xem');
        $response->assertSee('Sửa');
    }

    /**
     * Kiểm tra Drawer chi tiết căn hộ (SCR-APT-03).
     */
    public function test_apartment_detail_drawer_renders_with_relations(): void
    {
        $building = Building::factory()->create(['BuildingName' => 'GGMB Residence · Tòa A']);
        $floor = Floor::factory()->create(['BuildingId' => $building->BuildingId, 'FloorNumber' => 1]);

        $apt = Apartment::factory()->create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0101',
            'Status' => 'OCCUPIED',
            'Description' => 'Căn hộ tầng 1, số 01',
            'IsDeleted' => false,
        ]);

        $user = User::factory()->create([
            'FullName' => 'Nguyễn An',
            'Role' => 'RESIDENT',
        ]);

        ApartmentResident::factory()->create([
            'ApartmentId' => $apt->ApartmentId,
            'UserId' => $user->UserId,
            'StartDate' => '2024-01-01',
            'Status' => 'ACTIVE',
        ]);

        Vehicle::factory()->create([
            'ApartmentId' => $apt->ApartmentId,
            'LicensePlate' => '29A-10001',
            'VehicleType' => 'MOTORBIKE',
        ]);

        $response = $this->get('/apartments?selected_id='.$apt->ApartmentId);

        $response->assertStatus(200);
        $response->assertSee('CHI TIẾT / DRAWER');
        $response->assertSee('Căn hộ 0101');
        $response->assertSee('ApartmentId = '.$apt->ApartmentId);
        $response->assertSee('OCCUPIED');
        $response->assertSee('Số căn · ApartmentNumber');
        $response->assertSee('Mô tả · Description');
        $response->assertSee('CƯ DÂN · ApartmentResident → User');
        $response->assertSee('Nguyễn An');
        $response->assertSee('XE THUỘC CĂN HỘ · Vehicle');
        $response->assertSee('29A-10001');
        $response->assertSee('Xe máy');
        $response->assertSee('ĐIỆN / NƯỚC');
        $response->assertSee('Đóng');
        $response->assertSee('Chỉnh sửa');
    }

    /**
     * Kiểm tra route chi tiết căn hộ trực tiếp (/apartments/{apartment}).
     */
    public function test_apartment_show_route(): void
    {
        $building = Building::factory()->create(['BuildingName' => 'GGMB Residence · Tòa A']);
        $floor = Floor::factory()->create(['BuildingId' => $building->BuildingId, 'FloorNumber' => 1]);

        $apt = Apartment::factory()->create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0102',
            'Status' => 'OCCUPIED',
            'Description' => 'Căn hộ tầng 1, số 02',
        ]);

        // HTML response
        $htmlResponse = $this->get('/apartments/'.$apt->ApartmentId);
        $htmlResponse->assertStatus(200);
        $htmlResponse->assertSee('Căn hộ 0102');

        // JSON response
        $jsonResponse = $this->getJson('/apartments/'.$apt->ApartmentId);
        $jsonResponse->assertStatus(200);
        $jsonResponse->assertJsonFragment([
            'ApartmentNumber' => '0102',
        ]);
    }

    /**
     * Kiểm tra màn hình thêm căn hộ (SCR-APT-04).
     */
    public function test_create_apartment_screen_can_be_rendered(): void
    {
        $building = Building::factory()->create(['BuildingName' => 'GGMB Residence · Tòa A']);
        Floor::factory()->create(['BuildingId' => $building->BuildingId, 'FloorNumber' => 1]);

        $response = $this->get('/apartments/create');

        $response->assertStatus(200);
        $response->assertSee('Thêm căn hộ');
        $response->assertSee('BIỂU MẪU / MODAL');
        $response->assertSee('Các trường có dấu * là bắt buộc');
        $response->assertSee('Tòa · qua Floor.BuildingId');
        $response->assertSee('Tầng · FloorId');
        $response->assertSee('Số căn hộ · ApartmentNumber');
        $response->assertSee('Trạng thái · Status');
        $response->assertSee('Mô tả · Description');
        $response->assertSee('Tạo căn hộ');
        $response->assertSee('Đóng / Hủy');
    }

    /**
     * Kiểm tra tạo căn hộ thành công qua POST /apartments.
     */
    public function test_apartment_can_be_created_successfully(): void
    {
        $building = Building::factory()->create();
        $floor = Floor::factory()->create(['BuildingId' => $building->BuildingId, 'FloorNumber' => 2]);

        $postData = [
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0208',
            'Status' => 'VACANT',
            'Description' => 'Căn hộ mới tạo',
        ];

        $response = $this->post('/apartments', $postData);

        $response->assertRedirect('/apartments');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('Apartment', [
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0208',
            'Status' => 'VACANT',
            'Description' => 'Căn hộ mới tạo',
            'IsDeleted' => false,
        ]);
    }

    /**
     * Kiểm tra validate số căn hộ trùng trên cùng một tầng.
     */
    public function test_apartment_creation_validates_uniqueness_on_same_floor(): void
    {
        $building = Building::factory()->create();
        $floor = Floor::factory()->create(['BuildingId' => $building->BuildingId, 'FloorNumber' => 1]);

        Apartment::factory()->create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0101',
            'IsDeleted' => false,
        ]);

        $response = $this->post('/apartments', [
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0101',
            'Status' => 'VACANT',
        ]);

        $response->assertSessionHasErrors(['ApartmentNumber']);
    }

    /**
     * Kiểm tra màn hình chỉnh sửa căn hộ (SCR-APT-05).
     */
    public function test_edit_apartment_screen_can_be_rendered(): void
    {
        $building = Building::factory()->create(['BuildingName' => 'GGMB Residence · Tòa A']);
        $floor = Floor::factory()->create(['BuildingId' => $building->BuildingId, 'FloorNumber' => 1]);

        $apt = Apartment::factory()->create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0105',
            'Status' => 'OCCUPIED',
            'Description' => 'Mô tả gốc',
        ]);

        $response = $this->get('/apartments/'.$apt->ApartmentId.'/edit');

        $response->assertStatus(200);
        $response->assertSee('Chỉnh sửa căn hộ');
        $response->assertSee('0105');
        $response->assertSee('OCCUPIED');
        $response->assertSee('Mô tả gốc');
        $response->assertSee('Lưu thay đổi');
        $response->assertSee('Đóng / Hủy');
    }

    /**
     * Kiểm tra cập nhật căn hộ thành công qua PUT /apartments/{apartment}.
     */
    public function test_apartment_can_be_updated_successfully(): void
    {
        $building = Building::factory()->create();
        $floor = Floor::factory()->create(['BuildingId' => $building->BuildingId, 'FloorNumber' => 1]);

        $apt = Apartment::factory()->create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0106',
            'Status' => 'OCCUPIED',
            'Description' => 'Mô tả ban đầu',
        ]);

        $response = $this->put('/apartments/'.$apt->ApartmentId, [
            'ApartmentNumber' => '0106-EDIT',
            'Status' => 'VACANT',
            'Description' => 'Mô tả đã sửa',
        ]);

        $response->assertRedirect('/apartments');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('Apartment', [
            'ApartmentId' => $apt->ApartmentId,
            'ApartmentNumber' => '0106-EDIT',
            'Status' => 'VACANT',
            'Description' => 'Mô tả đã sửa',
        ]);
    }

    /**
     * Kiểm tra cập nhật không cho phép trùng với căn hộ khác cùng tầng.
     */
    public function test_apartment_update_validates_uniqueness_against_other_apartments(): void
    {
        $building = Building::factory()->create();
        $floor = Floor::factory()->create(['BuildingId' => $building->BuildingId, 'FloorNumber' => 1]);

        Apartment::factory()->create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0101',
        ]);

        $apt2 = Apartment::factory()->create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0102',
        ]);

        $response = $this->put('/apartments/'.$apt2->ApartmentId, [
            'ApartmentNumber' => '0101', // Duplicate of apt1
            'Status' => 'VACANT',
        ]);

        $response->assertSessionHasErrors(['ApartmentNumber']);
    }

    /**
     * Kiểm tra cập nhật trạng thái căn hộ (SCR-APT-06).
     */
    public function test_apartment_status_can_be_updated(): void
    {
        $building = Building::factory()->create();
        $floor = Floor::factory()->create(['BuildingId' => $building->BuildingId, 'FloorNumber' => 1]);

        $apt = Apartment::factory()->create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0505',
            'Status' => 'VACANT',
        ]);

        $response = $this->patch('/apartments/'.$apt->ApartmentId.'/status', [
            'Status' => 'SUSPENDED',
        ]);

        $response->assertRedirect('/apartments');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('Apartment', [
            'ApartmentId' => $apt->ApartmentId,
            'Status' => 'SUSPENDED',
        ]);
    }

    /**
     * Kiểm tra hiển thị popup thay đổi trạng thái căn hộ khi có status_id.
     */
    public function test_status_apartment_modal_can_be_rendered(): void
    {
        $building = Building::factory()->create();
        $floor = Floor::factory()->create(['BuildingId' => $building->BuildingId, 'FloorNumber' => 5]);

        $apt = Apartment::factory()->create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0505',
            'Status' => 'VACANT',
        ]);

        $response = $this->get('/apartments?status_id='.$apt->ApartmentId);

        $response->assertStatus(200);
        $response->assertSee('Ngừng hoạt động căn hộ');
        $response->assertSee('Trạng thái hiện tại');
        $response->assertSee('Trạng thái dự kiến');
        $response->assertSee('Xác nhận ngừng');
    }

    /**
     * Kiểm tra bộ lọc tầng không bị lặp số tầng giữa nhiều tòa và lọc đúng theo floor_number.
     */
    public function test_floor_filter_deduplicates_floor_numbers_and_filters_by_floor_number(): void
    {
        $buildingA = Building::factory()->create(['BuildingName' => 'Tòa A']);
        $buildingB = Building::factory()->create(['BuildingName' => 'Tòa B']);

        $floorA1 = Floor::factory()->create(['BuildingId' => $buildingA->BuildingId, 'FloorNumber' => 1]);
        $floorB1 = Floor::factory()->create(['BuildingId' => $buildingB->BuildingId, 'FloorNumber' => 1]);
        $floorA2 = Floor::factory()->create(['BuildingId' => $buildingA->BuildingId, 'FloorNumber' => 2]);

        Apartment::factory()->create(['FloorId' => $floorA1->FloorId, 'ApartmentNumber' => 'A101']);
        Apartment::factory()->create(['FloorId' => $floorB1->FloorId, 'ApartmentNumber' => 'B101']);
        Apartment::factory()->create(['FloorId' => $floorA2->FloorId, 'ApartmentNumber' => 'A201']);

        // Dropdown bộ lọc tầng chỉ hiển thị "Tầng 1" 1 lần duy nhất
        $indexResponse = $this->get('/apartments');
        $indexResponse->assertStatus(200);
        preg_match('/<select[^>]*id="floorIdSelect"[^>]*>.*?<\/select>/s', $indexResponse->getContent(), $matches);
        $this->assertNotEmpty($matches[0] ?? null);
        $this->assertSame(1, substr_count($matches[0], 'Tầng 1'));

        // Lọc theo floor_number=1 trả về cả A101 và B101, không trả về A201
        $filteredResponse = $this->get('/apartments?floor_number=1');
        $filteredResponse->assertStatus(200);
        $filteredResponse->assertSee('A101');
        $filteredResponse->assertSee('B101');
        $filteredResponse->assertDontSee('A201');

        // Kết hợp lọc theo building_id và floor_number=1 chỉ trả về A101
        $combinedResponse = $this->get('/apartments?building_id='.$buildingA->BuildingId.'&floor_number=1');
        $combinedResponse->assertStatus(200);
        $combinedResponse->assertSee('A101');
        $combinedResponse->assertDontSee('B101');
    }

    /**
     * Kiểm tra Drawer của căn hộ trống không hiển thị dữ liệu giả.
     */
    public function test_empty_apartment_drawer_does_not_show_fake_data(): void
    {
        $building = Building::factory()->create(['BuildingName' => 'Tòa A']);
        $floor = Floor::factory()->create(['BuildingId' => $building->BuildingId, 'FloorNumber' => 1]);
        $apt = Apartment::factory()->create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0199',
            'Status' => 'VACANT',
        ]);

        $response = $this->get('/apartments?selected_id='.$apt->ApartmentId);

        $response->assertStatus(200);
        $response->assertSee('Chưa có cư dân liên kết');
        $response->assertSee('Không có phương tiện đăng ký');
        $response->assertSee('Chưa có chỉ số điện/nước.');
        $response->assertSee('Không có nợ phí phát sinh.');
        $response->assertDontSee('1.685.000 đ');
        $response->assertDontSee('29A-10001');
    }

    /**
     * Kiểm tra khai trừ cư dân/xe khỏi căn hộ và ràng buộc chuyển trạng thái SUSPENDED.
     */
    public function test_can_remove_resident_and_vehicle_and_enforce_suspend_rules(): void
    {
        $building = Building::factory()->create();
        $floor = Floor::factory()->create(['BuildingId' => $building->BuildingId, 'FloorNumber' => 1]);
        $apt = Apartment::factory()->create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0108',
            'Status' => 'OCCUPIED',
        ]);
        $residentUser = User::factory()->create(['FullName' => 'Trần Test', 'Role' => 'RESIDENT']);
        $ar = ApartmentResident::factory()->create([
            'ApartmentId' => $apt->ApartmentId,
            'UserId' => $residentUser->UserId,
            'Status' => 'ACTIVE',
        ]);
        $vehicle = Vehicle::factory()->create([
            'ApartmentId' => $apt->ApartmentId,
            'LicensePlate' => '30A-99999',
            'VehicleType' => 'CAR',
        ]);
        $invoice = Invoice::factory()->create([
            'ApartmentId' => $apt->ApartmentId,
            'TotalAmount' => 500000,
            'Status' => 'UNPAID',
        ]);

        // Còn cư dân ACTIVE -> không thể ngừng hoạt động
        $this->patchJson('/apartments/'.$apt->ApartmentId.'/status', ['Status' => 'SUSPENDED'])
            ->assertStatus(400);

        // Khai trừ cư dân & phương tiện
        $this->deleteJson('/apartments/'.$apt->ApartmentId.'/residents/'.$ar->ApartmentResidentId)
            ->assertStatus(200)
            ->assertJsonPath('success', true);
        $this->assertSoftDeleted('ApartmentResident', ['ApartmentResidentId' => $ar->ApartmentResidentId]);

        $this->deleteJson('/apartments/'.$apt->ApartmentId.'/vehicles/'.$vehicle->VehicleId)
            ->assertStatus(200)
            ->assertJsonPath('success', true);
        $this->assertSoftDeleted('Vehicle', ['VehicleId' => $vehicle->VehicleId]);

        // Còn hóa đơn UNPAID -> vẫn chặn SUSPENDED
        $this->patchJson('/apartments/'.$apt->ApartmentId.'/status', ['Status' => 'SUSPENDED'])
            ->assertStatus(400);

        // Đã tất toán hóa đơn -> cho phép SUSPENDED
        $invoice->update(['Status' => 'PAID']);
        $this->patchJson('/apartments/'.$apt->ApartmentId.'/status', ['Status' => 'SUSPENDED'])
            ->assertStatus(200)
            ->assertJsonPath('success', true);
        $this->assertDatabaseHas('Apartment', [
            'ApartmentId' => $apt->ApartmentId,
            'Status' => 'SUSPENDED',
        ]);
    }

    /**
     * Kiểm tra tạo lại số căn hộ đã từng bị xóa mềm trên cùng một tầng.
     */
    public function test_can_recreate_soft_deleted_apartment_on_same_floor(): void
    {
        $building = Building::factory()->create();
        $floor = Floor::factory()->create(['BuildingId' => $building->BuildingId, 'FloorNumber' => 1]);
        $apt = Apartment::factory()->create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0110',
            'Status' => 'VACANT',
        ]);
        $apt->delete();

        $res = $this->postJson('/apartments', [
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0110',
            'Status' => 'VACANT',
            'Description' => 'Khôi phục căn hộ',
        ]);

        $res->assertStatus(200)->assertJsonPath('success', true);
        $this->assertDatabaseHas('Apartment', [
            'ApartmentId' => $apt->ApartmentId,
            'ApartmentNumber' => '0110',
            'IsDeleted' => false,
            'Description' => 'Khôi phục căn hộ',
        ]);
    }

    /**
     * Không cho phép chuyển phòng trống sang Đang ở (OCCUPIED) khi chưa có cư dân đang cư trú.
     */
    public function test_cannot_switch_vacant_apartment_to_occupied_without_active_resident(): void
    {
        $building = Building::factory()->create();
        $floor = Floor::factory()->create(['BuildingId' => $building->BuildingId, 'FloorNumber' => 1]);
        $apt = Apartment::factory()->create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0111',
            'Status' => 'VACANT',
        ]);

        $this->patchJson('/apartments/'.$apt->ApartmentId.'/status', ['Status' => 'OCCUPIED'])
            ->assertStatus(400)
            ->assertJsonPath('success', false);

        $this->putJson('/apartments/'.$apt->ApartmentId, [
            'ApartmentNumber' => '0111',
            'Status' => 'OCCUPIED',
            'Description' => 'Thử chuyển sang đang ở',
        ])->assertStatus(400)->assertJsonPath('success', false);

        $this->assertDatabaseHas('Apartment', [
            'ApartmentId' => $apt->ApartmentId,
            'Status' => 'VACANT',
        ]);
    }

    /**
     * Cho phép vừa thêm cư dân vừa chuyển trạng thái sang Đang ở (OCCUPIED) trong cùng 1 lần chỉnh sửa.
     */
    public function test_can_add_resident_and_switch_to_occupied_in_single_edit(): void
    {
        $building = Building::factory()->create();
        $floor = Floor::factory()->create(['BuildingId' => $building->BuildingId, 'FloorNumber' => 1]);
        $apt = Apartment::factory()->create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0112',
            'Status' => 'VACANT',
        ]);
        $residentUser = User::factory()->resident()->create([
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
        ]);

        $this->putJson('/apartments/'.$apt->ApartmentId, [
            'ApartmentNumber' => '0112',
            'Status' => 'OCCUPIED',
            'Description' => 'Đã có cư dân nhận phòng',
            'AddResidentUserId' => $residentUser->UserId,
        ])->assertStatus(200)->assertJsonPath('success', true);

        $this->assertDatabaseHas('Apartment', [
            'ApartmentId' => $apt->ApartmentId,
            'Status' => 'OCCUPIED',
        ]);
        $this->assertDatabaseHas('ApartmentResident', [
            'ApartmentId' => $apt->ApartmentId,
            'UserId' => $residentUser->UserId,
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
        ]);

        // Thêm cư dân vào căn hộ trống mà không đổi tay Status -> tự động chuyển sang OCCUPIED và lưu thành công
        $vacantApt = Apartment::factory()->create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0113',
            'Status' => 'VACANT',
        ]);
        $secondResident = User::factory()->resident()->create([
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
        ]);

        $this->putJson('/apartments/'.$vacantApt->ApartmentId, [
            'ApartmentNumber' => '0113',
            'Status' => 'VACANT',
            'AddResidentUserId' => $secondResident->UserId,
        ])->assertStatus(200)->assertJsonPath('success', true);

        $this->assertDatabaseHas('Apartment', [
            'ApartmentId' => $vacantApt->ApartmentId,
            'Status' => 'OCCUPIED',
        ]);
        $this->assertDatabaseHas('ApartmentResident', [
            'ApartmentId' => $vacantApt->ApartmentId,
            'UserId' => $secondResident->UserId,
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
        ]);
    }

    /**
     * Kiểm tra các quy tắc nghiệp vụ: bảo toàn Area, chặn tạo OCCUPIED/tầng đã xóa,
     * lọc gộp VACANT/AVAILABLE, tự chuyển VACANT khi khai trừ cư dân cuối, soft-delete xe khi confirm_evict,
     * và chọn đúng kỳ chỉ số điện/nước mới nhất theo MM/YYYY.
     */
    public function test_apartment_business_rules_area_preservation_status_aliases_and_latest_meter_period(): void
    {
        $building = Building::factory()->create();
        $floor = Floor::factory()->create(['BuildingId' => $building->BuildingId, 'FloorNumber' => 2]);
        $deletedFloor = Floor::factory()->create(['BuildingId' => $building->BuildingId, 'FloorNumber' => 9, 'IsDeleted' => true]);

        // 1. Không cho tạo căn hộ mới với Status = OCCUPIED hoặc vào tầng đã xóa mềm
        $this->postJson('/apartments', [
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0201',
            'Status' => 'OCCUPIED',
        ])->assertStatus(422)->assertJsonValidationErrors(['Status']);

        $this->postJson('/apartments', [
            'FloorId' => $deletedFloor->FloorId,
            'ApartmentNumber' => '0901',
            'Status' => 'VACANT',
        ])->assertStatus(422)->assertJsonValidationErrors(['FloorId']);

        // 2. Bảo toàn Area nếu request update không gửi trường Area; chặn gắn nhân sự không phải RESIDENT
        $apt = Apartment::factory()->create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0202',
            'Area' => 75.5,
            'Status' => 'AVAILABLE',
        ]);

        $this->putJson('/apartments/'.$apt->ApartmentId, [
            'ApartmentNumber' => '0202',
            'Status' => 'VACANT',
            'Description' => 'Cập nhật không gửi Area',
        ])->assertStatus(200);

        $this->assertEquals(75.5, (float) $apt->fresh()->Area);

        $this->putJson('/apartments/'.$apt->ApartmentId, [
            'ApartmentNumber' => '0202',
            'Status' => 'VACANT',
            'AddResidentUserId' => $this->adminUser->UserId,
        ])->assertStatus(422)->assertJsonValidationErrors(['AddResidentUserId']);

        // 3. Lọc VACANT trả về cả AVAILABLE, lọc SUSPENDED trả về cả INACTIVE
        $aptAvailable = Apartment::factory()->create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0203',
            'Status' => 'AVAILABLE',
        ]);
        $aptInactive = Apartment::factory()->create([
            'FloorId' => $floor->FloorId,
            'ApartmentNumber' => '0204',
            'Status' => 'INACTIVE',
        ]);

        $this->get('/apartments?status=VACANT')
            ->assertStatus(200)
            ->assertSee($aptAvailable->ApartmentNumber)
            ->assertDontSee($aptInactive->ApartmentNumber);

        $this->get('/apartments?status=SUSPENDED')
            ->assertStatus(200)
            ->assertSee($aptInactive->ApartmentNumber)
            ->assertDontSee($aptAvailable->ApartmentNumber);

        // 4. Khai trừ cư dân cuối cùng tự chuyển căn hộ OCCUPIED -> VACANT
        $residentUser = User::factory()->resident()->create(['Status' => 'ACTIVE', 'IsDeleted' => false]);
        $apt->update(['Status' => 'OCCUPIED']);
        $ar = ApartmentResident::factory()->create([
            'ApartmentId' => $apt->ApartmentId,
            'UserId' => $residentUser->UserId,
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
        ]);

        $this->deleteJson('/apartments/'.$apt->ApartmentId.'/residents/'.$ar->ApartmentResidentId)
            ->assertStatus(200);
        $this->assertSame('VACANT', $apt->fresh()->Status);

        // 5. confirm_evict đặt đồng bộ cả IsDeleted = true và DeletedAt cho Vehicle
        $apt->update(['Status' => 'OCCUPIED']);
        ApartmentResident::factory()->create([
            'ApartmentId' => $apt->ApartmentId,
            'UserId' => $residentUser->UserId,
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
        ]);
        $veh = Vehicle::factory()->create([
            'ApartmentId' => $apt->ApartmentId,
            'LicensePlate' => '51G-88888',
            'VehicleType' => 'CAR',
            'IsDeleted' => false,
        ]);

        $this->patchJson('/apartments/'.$apt->ApartmentId.'/status', [
            'Status' => 'VACANT',
            'confirm_evict' => true,
        ])->assertStatus(200);

        $this->assertSoftDeleted('Vehicle', ['VehicleId' => $veh->VehicleId]);
        $this->assertDatabaseHas('Vehicle', [
            'VehicleId' => $veh->VehicleId,
            'IsDeleted' => 1,
        ]);

        // 6. Drawer chọn đúng kỳ chỉ số mới nhất theo MM/YYYY (02/2026 thay vì 12/2025)
        $elecFee = FeeType::factory()->create(['Name' => 'Tiền điện', 'Code' => 'ELECTRIC']);
        MeterReading::create([
            'ApartmentId' => $apt->ApartmentId,
            'FeeTypeId' => $elecFee->FeeTypeId,
            'BillingPeriod' => '12/2025',
            'PreviousReading' => 100,
            'CurrentReading' => 150,
            'Consumption' => 50,
            'RecordedByUserId' => $this->adminUser->UserId,
            'RecordedAt' => now()->subMonths(2),
        ]);
        MeterReading::create([
            'ApartmentId' => $apt->ApartmentId,
            'FeeTypeId' => $elecFee->FeeTypeId,
            'BillingPeriod' => '02/2026',
            'PreviousReading' => 200,
            'CurrentReading' => 275,
            'Consumption' => 75,
            'RecordedByUserId' => $this->adminUser->UserId,
            'RecordedAt' => now(),
        ]);

        $this->get('/apartments?selected_id='.$apt->ApartmentId)
            ->assertStatus(200)
            ->assertSee('Kỳ 02/2026')
            ->assertSee('+75 kWh');
    }
}
