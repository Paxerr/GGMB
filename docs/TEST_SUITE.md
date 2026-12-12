# Tài liệu Bộ Kiểm Thử (Test Suite) — Dự án GGMB

Tài liệu mô tả cấu trúc, nguyên tắc thiết kế, phạm vi kiểm thử và cách chạy bộ test tự động của hệ thống quản lý chung cư **GGMB** (Laravel 13 · PHP 8.5 · PHPUnit 12).

---

## 1. Kiến trúc & Nguyên tắc thiết kế

Bộ test được xây dựng theo mô hình **Testing Pyramid** và nguyên tắc **F.I.R.S.T** / **AAA (Arrange – Act – Assert)**:

| Tầng kiểm thử | Thư mục | Mục tiêu | Cách thực thi |
| :--- | :--- | :--- | :--- |
| **Unit Test** | `tests/Unit/` | Kiểm thử logic nghiệp vụ cô lập (Service, DTO, chuẩn hóa dữ liệu), không phụ thuộc DB thật. Dùng `#[DataProvider]` và Test Double (Mock/Stub). | `php artisan test --testsuite=Unit` |
| **Feature / Integration Test** | `tests/Feature/` | Kiểm thử luồng HTTP end-to-end qua Routing, Middleware, RBAC, FormRequest Validation, Eloquent/DB Transaction trên SQLite `:memory:` (`RefreshDatabase`). | `php artisan test --testsuite=Feature` |

Cấu hình môi trường kiểm thử nằm tại [phpunit.xml](file:///d:/xampp/htdocs/GGMB/phpunit.xml):
- `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:` (cô lập hoàn toàn khỏi MySQL local).
- `CACHE_STORE=array`, `SESSION_DRIVER=array`, `QUEUE_CONNECTION=sync`, `MAIL_MAILER=array`.

---

## 2. Danh mục Test Files

### 2.1. Unit Tests (`tests/Unit/`)

1. **[TicketServiceTest.php](file:///d:/xampp/htdocs/GGMB/tests/Unit/TicketServiceTest.php)**
   - Mock `NotificationService` bằng `$this->createMock(...)`.
   - Kiểm thử chuẩn hóa danh mục `normalizeCategory()` (tiếng Việt, mã tiếng Anh, rỗng/null/không hợp lệ -> `OTHER`) với `#[DataProvider]`.
   - Kiểm thử ánh xạ nhãn trạng thái `getStatusLabel()` (`WAITING`, `ASSIGNED`, `PROCESSING`, `RESOLVED`, `CLOSED`, `CANCELLED`) và nhãn danh mục `getCategoryLabel()`.
2. **[MeterReadingDtoTest.php](file:///d:/xampp/htdocs/GGMB/tests/Unit/MeterReadingDtoTest.php)**
   - Dùng Stub cho `StoreFirstTimeReadingRequest`.
   - Kiểm thử `MeterReadingDTO::fromFirstTimeRequest()` tính chính xác `Consumption = CurrentReading - PreviousReading` qua nhiều bộ dữ liệu biên (`0`, số dương, số thập phân).

### 2.2. Feature / Integration Tests (`tests/Feature/`)

1. **[AuthAndAccountTest.php](file:///d:/xampp/htdocs/GGMB/tests/Feature/AuthAndAccountTest.php)**
   - Chặn guest truy cập route bảo vệ (`/accounts`, `/portal`, `/tech/tasks` -> redirect `/login`).
   - Đăng nhập hợp lệ, sai mật khẩu, tài khoản bị khóa (`LOCKED`).
   - Kiểm thử phân quyền RBAC (`403 Forbidden` khi `RESIDENT` hoặc `TECHNICIAN` vào `/accounts`).
   - Tạo & cập nhật tài khoản nhân sự; chặn tạo hoặc chuyển vai trò nhân sự xuống `RESIDENT` (`422`).
2. **[BuildingAndApartmentTest.php](file:///d:/xampp/htdocs/GGMB/tests/Feature/BuildingAndApartmentTest.php)**
   - Tạo tòa nhà & tầng (`/buildings`, `/buildings/{id}/floors`).
   - Tạo căn hộ và xác minh màn hình chi tiết (`/apartments?selected_id=...`) + chỉnh sửa (`/apartments/{id}/edit`) chỉ hiển thị cư dân đang cư trú (`ACTIVE`), ẩn cư dân đã rời đi (`INACTIVE`).
3. **[ResidentTest.php](file:///d:/xampp/htdocs/GGMB/tests/Feature/ResidentTest.php)**
   - Tiếp nhận cư dân ở nhiều căn hộ cùng lúc (`apartment_id` dạng danh sách) và cập nhật căn hộ thành `OCCUPIED`.
   - Nghiệp vụ rời đi chọn từng căn: rời 1 căn vẫn giữ `ACTIVE` ở căn còn lại; rời hết các căn mới chuyển `User.Status = 'INACTIVE'` và căn trống thành `VACANT`.
   - Nghiệp vụ chuyển lại sang `ACTIVE`: bắt buộc chọn ít nhất 1 căn (`422`), hỗ trợ chọn nhiều căn.
4. **[UtilityAndInvoiceTest.php](file:///d:/xampp/htdocs/GGMB/tests/Feature/UtilityAndInvoiceTest.php)**
   - Đính chính chỉ số điện nước tự động cập nhật lại `InvoiceItem` & `TotalAmount` của hóa đơn chưa thanh toán cùng kỳ.
   - Chặn sửa chỉ số nếu kỳ hóa đơn của căn hộ đã thanh toán (`PAID` -> `400 BusinessException`).
   - Lập hóa đơn mới, chặn trùng kỳ thanh toán (`400`), thu tiền (`collect` -> `PAID`).
5. **[TicketAndNotificationTest.php](file:///d:/xampp/htdocs/GGMB/tests/Feature/TicketAndNotificationTest.php)**
   - Chặn chuyển ticket chưa phân công sang `ASSIGNED` (`422`), chặn phân công kỹ thuật viên bị khóa (`422`).
   - Phân công, gửi phản hồi (`responses_count` + lưu `TicketResponse`), nghiệm thu đóng (`CLOSE` -> `CLOSED`), chặn nghiệm thu lại phiếu đã đóng (`400`).
   - Gửi thông báo kiểm tra đúng số lượng người nhận (`recipients_count = 0` với căn trống, `1` với căn có người ở).
6. **[PortalTest.php](file:///d:/xampp/htdocs/GGMB/tests/Feature/PortalTest.php)**
   - Cổng cư dân đa căn hộ: dashboard hiển thị tổng hợp nhiều căn (`HỒ SƠ CĂN HỘ (2 CĂN)`), gửi yêu cầu đối chiếu thanh toán cho hóa đơn ở bất kỳ căn nào đang ở.
   - Tab **Thông báo** (`/portal/notifications`): gộp thông báo tầng/tòa chỉ hiện 1 lần, giữ nhãn phòng (`Căn 0101`) cho thông báo riêng căn.
   - Trang **Yêu cầu hỗ trợ** (`/portal/tickets`): hiển thị ticket thuộc các căn hộ đang ở và lọc theo `apartment_id`.

---

## 3. Hướng dẫn chạy kiểm thử

```powershell
# Chạy toàn bộ bộ test (Unit + Feature)
php artisan test --compact

# Chạy riêng Unit Test hoặc Feature Test
php artisan test --compact --testsuite=Unit
php artisan test --compact --testsuite=Feature

# Chạy một file test cụ thể
php artisan test --compact tests/Feature/UtilityAndInvoiceTest.php

# Lọc theo tên test case
php artisan test --compact --filter=test_resident_can_leave_specific_apartment_and_stay_active_in_remaining_apartment

# Kiểm tra cú pháp PHP trước khi merge/push
php -l app/Services/UtilityService.php
```

---

## 4. Tích hợp CI/CD (Gợi ý bước tiếp theo)

Bộ test chạy độc lập trên SQLite `:memory:` nên có thể đưa thẳng vào workflow GitHub Actions (`.github/workflows/ci.yml`):
1. `actions/checkout@v4`
2. Cài PHP 8.5 + Composer (`composer install --no-interaction --prefer-dist`)
3. Chạy `php artisan test --compact`
4. Chỉ cho phép bước build & push Docker image (`cd.yml` với `needs: test`) chạy khi toàn bộ test PASS.
