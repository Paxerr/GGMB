# Hướng Dẫn & Tài Liệu Bộ Kiểm Thử (Test Suite) — Dự án GGMB

> Tài liệu này viết cho người **mới bắt đầu làm quen với Unit Test / Integration Test**, giải thích từ khái niệm cơ bản, cách bộ test hoạt động, quy trình tự tạo file test mới, cho đến chi tiết từng file test đang có trong dự án **GGMB**.

---

## 1. Hiểu đơn giản: Test tự động là gì?

Bình thường khi code xong một chức năng (ví dụ: *lập hóa đơn*, *chuyển trạng thái cư dân*), bạn phải mở trình duyệt, đăng nhập, bấm nút, điền form để kiểm tra xem nó có chạy đúng không. Làm tay như vậy rất chậm và dễ sót khi sửa code cũ.

**Test tự động** là việc viết sẵn một đoạn code PHP thay bạn làm các bước đó trong vài giây. Mỗi khi sửa code, bạn chỉ cần chạy 1 lệnh `php artisan test --compact` là biết ngay toàn bộ tính năng cũ lẫn mới còn chạy đúng hay bị hỏng chỗ nào.

### Phân biệt 2 loại test trong dự án GGMB

| Loại test | Thư mục | Kiểm tra cái gì? | Tốc độ | Ví dụ dễ hiểu |
| :--- | :--- | :--- | :--- | :--- |
| **Unit Test** | `tests/Unit/` | Kiểm tra **1 hàm / 1 class nhỏ lẻ** (tính toán, chuẩn hóa chữ), **không đụng Database thật, không gọi HTTP**. | Rất nhanh (vài mili-giây) | Đưa chữ `"Kỹ thuật"` vào hàm `normalizeCategory()` xem có trả về `"TECHNICAL"` không. |
| **Feature Test** *(Integration Test)* | `tests/Feature/` | Kiểm tra **1 luồng hoàn chỉnh qua HTTP** (gửi request `GET/POST/PUT/PATCH`, đi qua route, middleware phân quyền, validate dữ liệu, ghi/đọc Database). | Nhanh (~1-2 giây cả bộ) | Giả lập tài khoản Quản lý gửi `POST /invoices`, kiểm tra trả về `200` và trong DB có hóa đơn mới. |

### Cấu trúc chuẩn 3 bước của MỌI hàm test (Mẫu AAA)

Bất kỳ hàm test nào cũng viết theo đúng 3 bước:
1. **Arrange (Chuẩn bị):** Tạo dữ liệu mẫu cần thiết (tạo user, tòa nhà, căn hộ, hóa đơn...).
2. **Act (Hành động):** Gọi hàm cần kiểm tra (Unit Test) hoặc gửi request HTTP `get()` / `postJson()` (Feature Test).
3. **Assert (Kiểm chứng):** Kiểm tra kết quả trả về có đúng như mong đợi không (đúng HTTP status `200/422/403`, đúng chữ trả về, đúng dữ liệu đã lưu trong DB).

---

## 2. Bộ test của GGMB chạy như thế nào? (Có làm hỏng DB thật không?)

**Không bao giờ ảnh hưởng DB MySQL thật trên máy bạn.**

Trong file cấu hình [phpunit.xml](file:///d:/xampp/htdocs/GGMB/phpunit.xml#L20-L35), dự án đã cấu hình riêng cho môi trường `testing`:
- `DB_CONNECTION=sqlite` và `DB_DATABASE=:memory:`: mỗi lần chạy test, Laravel tạo một **Database SQLite tạm trên RAM**, chạy hết bộ test xong là tự hủy, không đụng vào MySQL/XAMPP của bạn.
- Trait `use RefreshDatabase;` trong các file Feature Test giúp **chạy lại migration sạch sẽ** và rollback dữ liệu sau mỗi hàm test, đảm bảo test trước không làm bẩn dữ liệu của test sau.

---

## 3. Quy trình chi tiết tạo một file test mới (Cho người mới)

### Bước 1: Tạo file bằng lệnh Artisan
Mở terminal ở thư mục dự án (`d:\xampp\htdocs\GGMB`) và chạy:

```powershell
# Nếu viết Unit Test (nằm trong tests/Unit/)
php artisan make:test --phpunit --unit TenServiceTest

# Nếu viết Feature Test (nằm trong tests/Feature/)
php artisan make:test --phpunit TenChucNangTest
```

### Bước 2: Viết code test theo khung chuẩn

#### Mẫu 1 — Viết Unit Test (`tests/Unit/ViDuUnitTest.php`)
- Kế thừa `PHPUnit\Framework\TestCase` (không cần boot Laravel/DB).
- Nếu hàm cần kiểm thử nhận nhiều bộ dữ liệu giống nhau, dùng `#[DataProvider('...')]` để viết 1 hàm test nhưng chạy được nhiều case (giống `[Theory]` + `[InlineData]` trong C#).
- Nếu class đang test phụ thuộc vào class khác (ví dụ `TicketService` cần `NotificationService`), dùng **Mock** (`$this->createMock(...)`) hoặc **Stub** để giả lập class phụ thuộc đó.

```php
<?php

namespace Tests\Unit;

use App\Services\NotificationService;
use App\Services\TicketService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ViDuUnitTest extends TestCase
{
    #[DataProvider('duLieuMau')]
    public function test_chuan_hoa_nhom_yeu_cau(?string $dauVao, string $ketQuaMongDoi): void
    {
        // 1. Arrange: Khởi tạo service với mock phụ thuộc
        $mockNotif = $this->createMock(NotificationService::class);
        $service = new TicketService($mockNotif);

        // 2. Act: Gọi hàm cần kiểm tra
        $ketQuaThucTe = $service->normalizeCategory($dauVao);

        // 3. Assert: So sánh kết quả thực tế với kỳ vọng
        $this->assertSame($ketQuaMongDoi, $ketQuaThucTe);
    }

    public static function duLieuMau(): array
    {
        return [
            ['Kỹ thuật', 'TECHNICAL'],
            ['Hóa đơn', 'BILLING'],
            [null, 'OTHER'],
        ];
    }
}
```

#### Mẫu 2 — Viết Feature Test (`tests/Feature/ViDuFeatureTest.php`)
- Kế thừa `Tests\TestCase` và bật `use RefreshDatabase;`.
- Tên hàm bắt buộc bắt đầu bằng `test_` và mô tả rõ: **ai làm + hành động gì + kết quả gì**.
- Luôn test đủ cả **trường hợp thành công (Happy Path)** lẫn **trường hợp bị chặn/lỗi (Negative Case: 422, 403, 400)**.

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ViDuFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_cu_dan_khong_duoc_vao_trang_quan_tri_tai_khoan(): void
    {
        // 1. Arrange: Tạo 1 user vai trò RESIDENT
        $resident = User::factory()->create([
            'Role' => 'RESIDENT',
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
        ]);

        // 2. Act: Giả lập đăng nhập user đó và gọi GET /accounts
        $response = $this->actingAs($resident)->get('/accounts');

        // 3. Assert: Phải bị chặn với mã 403 Forbidden
        $response->assertStatus(403);
    }
}
```

### Bước 3: Các hàm `assert` hay dùng nhất
- `$response->assertStatus(200)` / `assertStatus(422)` / `assertStatus(403)` / `assertStatus(400)`: kiểm tra HTTP status code.
- `$response->assertRedirect('/login')`: kiểm tra chuyển hướng.
- `$response->assertJson(['success' => true])`: kiểm tra JSON trả về có chứa key/value mong muốn.
- `$response->assertJsonValidationErrors(['Role'])`: kiểm tra lỗi validate đúng trường `Role`.
- `$response->assertSee('Chữ cần thấy')` / `assertDontSee('Chữ không được hiện')`: kiểm tra HTML trả về.
- `$this->assertDatabaseHas('Bang', ['Cot' => 'GiaTri'])`: kiểm tra dữ liệu đã được lưu vào DB.
- `$this->assertSame($expected, $actual)` / `$this->assertEquals(...)`: so sánh giá trị biến.

### Bước 4: Chạy thử và kiểm tra lỗi
```powershell
php artisan test --compact tests/Feature/ViDuFeatureTest.php
```

---

## 4. Chi tiết từng file test hiện có trong dự án (9 files · 41 tests · 164 assertions)

### 4.1. `tests/Unit/TicketServiceTest.php`
- **Test cái gì:** Logic thuần trong `App\Services\TicketService` (không đụng DB).
- **Cách chạy & các case:**
  1. `test_normalize_category_maps_codes_and_aliases` *(chạy 11 bộ dữ liệu qua `DataProvider`)*: Mock `NotificationService`, truyền các chuỗi như `'TECHNICAL'`, `'technical'`, `'Kỹ thuật'`, `'BILLING'`, `'Hóa đơn'`, `'VEHICLE'`, `'Phương tiện'`, `'ACCOUNT'`, `''`, `null`, `'KhongTonTai'` vào `normalizeCategory()` và kiểm tra trả về đúng mã chuẩn (`TECHNICAL`, `BILLING`, `VEHICLE`, `ACCOUNT`, `OTHER`).
  2. `test_get_status_label_returns_expected_vietnamese_label` *(chạy 7 bộ dữ liệu)*: kiểm tra `getStatusLabel()` dịch đúng `WAITING` → `'Chờ xử lý'`, `ASSIGNED` → `'Đã giao'`, `PROCESSING` → `'Đang xử lý'`, `RESOLVED` → `'Đã xử lý'`, `CLOSED` → `'Đã đóng'`, `CANCELLED` → `'Đã hủy'`, và giữ nguyên nếu gặp mã lạ.
  3. `test_get_category_label_returns_vietnamese_label`: kiểm tra `getCategoryLabel('TECHNICAL')` ra `'Kỹ thuật'` và rỗng ra `'Khác'`.

### 4.2. `tests/Unit/MeterReadingDtoTest.php`
- **Test cái gì:** Logic đóng gói & tính toán sản lượng tiêu thụ trong `App\DTOs\MeterReadingDTO`.
- **Cách chạy & các case:**
  1. `test_from_first_time_request_calculates_consumption` *(chạy 3 bộ dữ liệu biên)*: Tạo Stub cho `StoreFirstTimeReadingRequest`, truyền `(100, 155)`, `(50, 50)`, `(0, 24.5)` vào `MeterReadingDTO::fromFirstTimeRequest()`, kiểm tra `toModelArray()` tính đúng `Consumption` lần lượt là `55.0`, `0.0`, `24.5` và gán đúng `RecordedByUserId`.

### 4.3. `tests/Feature/AuthAndAccountTest.php`
- **Test cái gì:** Đăng nhập, phân quyền RBAC giữa các vai trò, và quy tắc quản lý tài khoản nhân sự.
- **Các hàm test:**
  1. `test_guest_is_redirected_to_login_when_accessing_protected_routes`: Người chưa đăng nhập vào `/accounts`, `/portal`, `/tech/tasks` đều bị đẩy về `/login`.
  2. `test_active_user_can_login_and_inactive_or_wrong_password_fails`: Thử `POST /login` sai mật khẩu → fail; tài khoản `LOCKED` → fail; tài khoản `ACTIVE` đúng mật khẩu → đăng nhập thành công (`assertAuthenticatedAs`).
  3. `test_rbac_blocks_resident_and_technician_from_account_management`: `RESIDENT` và `TECHNICIAN` gọi `GET /accounts` đều bị chặn `403`.
  4. `test_manager_can_create_and_update_staff_account_but_cannot_set_role_to_resident`:
     - Tạo mới nhân viên với `Role = RESIDENT` → bị chặn `422` (lỗi ở `Role`).
     - Tạo nhân viên `SUPPORT` → thành công `200`.
     - Sửa nhân viên đó xuống `RESIDENT` → bị chặn `422`, DB vẫn giữ `SUPPORT`.
     - Sửa sang `TECHNICIAN` → thành công `200`.

### 4.4. `tests/Feature/BuildingAndApartmentTest.php`
- **Test cái gì:** CRUD Tòa nhà, Tầng, Căn hộ và hiển thị cư dân trong căn hộ.
- **Các hàm test:**
  1. `test_manager_can_create_building_and_floor`: Tạo tòa nhà `Tòa S1` (`POST /buildings`), sau đó tạo tầng 1 (`POST /buildings/{id}/floors`), kiểm tra `Floor` tồn tại trong DB.
  2. `test_manager_can_create_apartment_and_show_only_active_residents`: Tạo căn hộ `0101`, gắn 1 cư dân `ACTIVE` (`Cư Dân Đang Ở`) và 1 cư dân `INACTIVE` (`Cư Dân Đã Rời`). Mở `GET /apartments?selected_id=...` và `GET /apartments/{id}/edit`, kiểm tra chỉ thấy `Cư Dân Đang Ở`, **không thấy** `Cư Dân Đã Rời`.

### 4.5. `tests/Feature/ResidentTest.php`
- **Test cái gì:** Nghiệp vụ cư dân ở nhiều căn hộ cùng lúc (tiếp nhận, rời từng căn, chuyển lại trạng thái).
- **Các hàm test:**
  1. `test_manager_can_create_resident_with_multiple_apartments`: Tạo cư dân mới kèm `apartment_id = "1,2"`, kiểm tra tạo đủ 2 bản ghi `ACTIVE` trong `ApartmentResident` và cả 2 căn hộ chuyển sang `OCCUPIED`.
  2. `test_resident_can_leave_specific_apartment_and_stay_active_in_remaining_apartment`: Cư dân đang ở 2 căn (`apt1`, `apt2`), gửi `PATCH /residents/{id}/status` rời `apt1` (`leave_apartment_ids = [apt1]`) → `apt1` thành `VACANT`, cư dân **vẫn `ACTIVE`** vì còn ở `apt2`. Gửi tiếp rời `apt2` → lúc này cư dân mới thành `INACTIVE` và `apt2` thành `VACANT`.
  3. `test_reactivating_resident_requires_at_least_one_apartment_and_supports_multi_select`: Chuyển cư dân `INACTIVE` sang `ACTIVE` mà không chọn căn → lỗi `422`; chọn 2 căn → thành công `200` và cả 2 căn thành `OCCUPIED`.

### 4.6. `tests/Feature/UtilityAndInvoiceTest.php`
- **Test cái gì:** Liên kết giữa cập nhật/đính chính chỉ số điện nước và hóa đơn.
- **Các hàm test:**
  1. `test_correcting_meter_reading_updates_unpaid_invoice_and_blocks_paid_invoice`:
     - Tạo chỉ số điện kỳ `02/2026` (`100 -> 150`, tiêu thụ `50`) và hóa đơn `UNPAID` tổng `175.000`.
     - Đính chính chỉ số thành `100 -> 170` (`POST /utilities/correct`) → `Consumption` lên `70` và `TotalAmount` hóa đơn tự đồng bộ lên `245.000`.
     - Đổi hóa đơn sang `PAID` rồi thử đính chính tiếp → bị chặn `400`, chỉ số trong DB không đổi.
  2. `test_manager_can_create_collect_and_reject_invoice_payment`:
     - Lập hóa đơn kỳ `03/2026` (`POST /invoices`) → `200`.
     - Lập trùng lại kỳ `03/2026` cho cùng căn hộ → bị chặn `400`.
     - Thu tiền hóa đơn (`POST /invoices/{id}/collect` với `TRANSFER`) → hóa đơn chuyển sang `PAID`.

### 4.7. `tests/Feature/TicketAndNotificationTest.php`
- **Test cái gì:** Luồng xử lý ticket và gửi thông báo theo phạm vi.
- **Các hàm test:**
  1. `test_ticket_assign_move_reply_and_verify_guards`:
     - Chặn kéo ticket chưa có người phụ trách sang `ASSIGNED` (`422`).
     - Chặn phân công cho kỹ thuật viên đang bị khóa `LOCKED` (`422`).
     - Phân công kỹ thuật viên `ACTIVE` → `ASSIGNED`.
     - Gửi phản hồi (`POST /tickets/{id}/reply`) → trả về `responses_count: 1`.
     - Nghiệm thu đóng (`action = CLOSE`) → chuyển `CLOSED`; thử nghiệm thu lại phiếu đã đóng → bị chặn `400`.
  2. `test_notifications_target_exact_scope_and_return_recipients_count`:
     - Gửi thông báo cho căn trống → `recipients_count = 0` (không gửi nhầm sang căn khác).
     - Gửi thông báo cho căn có 1 cư dân → `recipients_count = 1`.

### 4.8. `tests/Feature/PortalTest.php`
- **Test cái gì:** Nghiệp vụ cổng cư dân khi 1 cư dân ở nhiều căn hộ.
- **Các hàm test:**
  1. `test_resident_portal_supports_multi_apartment_dashboard_invoices_and_reconciliation`:
     - Đăng nhập cư dân ở 2 căn (`0101`, `0102`), mở `GET /portal` thấy `HỒ SƠ CĂN HỘ (2 CĂN)` và `0101, 0102`.
     - Gửi yêu cầu đối chiếu thanh toán (`POST /portal/invoices/{id}/confirm-payment`) cho hóa đơn thuộc căn thứ 2 (`0102`) → thành công `200`, hóa đơn sang `RECONCILING`.
  2. `test_resident_portal_notifications_tab_deduplicates_floor_notices_and_labels_apartment_notices`:
     - Mở `GET /portal/notifications` thấy thông báo tầng (`Tầng 1`) và thông báo riêng căn (`Căn 0101`).
  3. `test_resident_portal_tickets_shows_all_active_apartment_tickets_and_supports_filters`:
     - Cư dân ở 2 căn thấy cả ticket của `0101` lẫn ticket của `0102` (kể cả do bạn cùng phòng tạo), và lọc `?apartment_id=...` chỉ hiển thị đúng ticket của căn được chọn.
  4. `test_tech_portal_enforces_assignment_scope_and_blocks_closed_task_completion`:
     - Kỹ thuật viên xem được phiếu giao cho mình (`200`), bị chặn `403` khi mở phiếu của kỹ thuật viên khác, và bị chặn `422` khi cập nhật phiếu đã `CLOSED`.

### 4.9. `tests/Feature/VehicleAndFeeRateTest.php`
- **Test cái gì:** Đăng ký/hủy phương tiện và quản lý biểu phí.
- **Các hàm test:**
  1. `test_manager_can_register_update_and_cancel_vehicle`: Đăng ký xe mới gắn với căn hộ (`POST /vehicles`), sau đó hủy đăng ký xe (`POST /vehicles/{id}/cancel`), kiểm tra `IsDeleted = true`.
  2. `test_manager_can_create_fee_type_and_toggle_active_status`: Tạo loại phí mới kèm đơn giá (`POST /fee-rates`), tắt kích hoạt (`deactivate` -> `IsActive = false`) và bật lại (`activate` -> `IsActive = true`).

---

## 5. Các lệnh chạy test thường dùng

```powershell
# Chạy toàn bộ bộ test (Unit + Feature)
php artisan test --compact

# Chạy riêng Unit Test hoặc Feature Test
php artisan test --compact --testsuite=Unit
php artisan test --compact --testsuite=Feature

# Chạy 1 file cụ thể
php artisan test --compact tests/Feature/UtilityAndInvoiceTest.php

# Chạy 1 hàm test cụ thể
php artisan test --compact --filter=test_resident_can_leave_specific_apartment_and_stay_active_in_remaining_apartment

# Kiểm tra cú pháp PHP trước khi commit/merge
php -l app/Services/UtilityService.php
```
