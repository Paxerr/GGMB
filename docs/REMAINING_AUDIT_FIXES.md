# Báo cáo xử lý các vấn đề còn sót sau Comprehensive Audit — GGMB

## 1. Chuẩn hóa `BillingPeriod` xuyên suốt hệ thống (`MM/YYYY`)

- **Nguyên nhân**: Hệ thống hỗ trợ đọc cả `MM/YYYY` và `YYYY-MM`, nhưng `InvoiceDTO`, `MeterReadingDTO`, FormRequest, `InvoiceService`, `UtilityService`, `UtilityController` và `TechPortalController` vẫn truy vấn/lưu trực tiếp theo chuỗi thô mà không chuẩn hóa về một định dạng duy nhất và không truy vấn chéo 2 biến thể; `InvoiceService::createInvoice()` cũng chưa bắt lỗi race condition khi 2 request tạo hóa đơn đồng thời chạm unique index `UQ_Invoice_Apartment_BillingPeriod`.
- **Cách xử lý**:
  - Thêm `BillingPeriod::variants(string $period): array` trong `app/Support/BillingPeriod.php` trả về cả hai biến thể `MM/YYYY` và `YYYY-MM`.
  - Chuẩn hóa input về `MM/YYYY` ngay tại `prepareForValidation()` của `StoreInvoiceRequest`, `StoreFirstTimeReadingRequest`, `StoreTechUtilityRequest` và trong `InvoiceDTO`, `MeterReadingDTO`.
  - Cập nhật `InvoiceService::createInvoice()` (kiểm tra trùng `whereIn('BillingPeriod', ...)` + `lockForUpdate()` bên trong `DB::transaction()` và bắt `QueryException` SQLSTATE `23000` / `UQ_Invoice_Apartment_BillingPeriod`), `InvoiceService::getIndexData()`, `InvoiceService::resolveServerQuantity()`, `UtilityService`, `UtilityController` và `TechPortalController` dùng `BillingPeriod::variants()` khi đọc/kiểm tra dữ liệu cũ và `BillingPeriod::normalize()` khi chuẩn hóa key hiển thị.
- **File đã sửa**: `app/Support/BillingPeriod.php`, `app/DTOs/InvoiceDTO.php`, `app/DTOs/MeterReadingDTO.php`, `app/Http/Requests/Invoice/StoreInvoiceRequest.php`, `app/Http/Requests/Utility/StoreFirstTimeReadingRequest.php`, `app/Http/Requests/Tech/StoreTechUtilityRequest.php`, `app/Services/InvoiceService.php`, `app/Services/UtilityService.php`, `app/Http/Controllers/UtilityController.php`, `app/Http/Controllers/TechPortalController.php`.

## 2. Bổ sung kiểm tra quyền tải file đính kèm ticket

- **Nguyên nhân**: `TicketController::downloadAttachment()` chưa kiểm tra trạng thái tài khoản (`Status = 'ACTIVE'`, `IsDeleted = false`), chưa lọc `IsDeleted = false` cho `ApartmentResident` và `TicketAssignment`, và vẫn cho cư dân đã rời căn hộ tải file của căn hộ nếu từng là `CreatedByUserId`.
- **Cách xử lý**:
  - Chặn tài khoản bị khóa/xóa (`$user->IsDeleted || $user->Status !== 'ACTIVE'`).
  - Với `TECHNICIAN`: yêu cầu `assignment` tồn tại, chưa bị xóa (`!IsDeleted`) và đúng `AssignedToUserId`.
  - Với `RESIDENT`: khi ticket gắn với `ApartmentId`, bắt buộc có `ApartmentResident` đang `Status = 'ACTIVE'` và `IsDeleted = false`; chỉ cho phép theo `CreatedByUserId` nếu ticket không gắn căn hộ.
  - Giữ nguyên quyền tải hợp lệ của `MANAGER`, `SUPPORT` và `ADMIN` khi tài khoản còn `ACTIVE`.
- **File đã sửa**: `app/Http/Controllers/TicketController.php`.

## 3. Đồng bộ cư trú khi danh sách căn hộ rỗng và lọc `IsDeleted = false`

- **Nguyên nhân**: `ResidentService::updateResident()` dùng `if (! empty($selectedApartmentIds))` nên khi người dùng chủ động bỏ chọn toàn bộ căn hộ (`apartment_id = ''`), liên kết cũ không bị ngừng; đồng thời `UpdateResidentRequest::prepareForValidation()` luôn merge `'ApartmentId' => null` kể cả khi request không gửi field này; các truy vấn `apartmentResidents` ở `getIndexData()`, `getResidentDetail()`, `getEditFormData()` chưa lọc `IsDeleted = false`.
- **Cách xử lý**:
  - `UpdateResidentRequest::prepareForValidation()` chỉ merge `ApartmentId` khi request thực sự có `ApartmentId` hoặc `apartment_id`.
  - `ResidentController::update()` truyền `$syncApartments = $hasApartmentInput` sang `ResidentService::updateResident()`.
  - Khi `$syncApartments = true` (kể cả rỗng), ngừng toàn bộ liên kết `ACTIVE` không nằm trong danh sách mới (`Status = 'INACTIVE'`, `EndDate = today`, giữ `IsDeleted = false` để bảo toàn lịch sử), gọi `syncApartmentVacancy(..., true)` để cập nhật căn hộ `VACANT` và soft-delete phương tiện, đồng thời đồng bộ `User.Status` (giữ nguyên `LOCKED` nếu tài khoản đang bị khóa).
  - Bổ sung lọc `IsDeleted = false` cho `apartmentResidents` trong `getIndexData()`, `getResidentDetail()` và `getEditFormData()`.
- **File đã sửa**: `app/Http/Requests/Resident/UpdateResidentRequest.php`, `app/Http/Controllers/ResidentController.php`, `app/Services/ResidentService.php`.

## 4. Tối ưu truy vấn lịch sử chỉ số trên Dashboard cư dân

- **Nguyên nhân**: `ResidentPortalController::dashboard()` tải toàn bộ `MeterReading` của căn hộ rồi sắp xếp bằng `sortByDesc()` trên Collection, gây tốn bộ nhớ khi lịch sử chỉ số lớn.
- **Cách xử lý**: Chuyển sắp xếp `BillingPeriod` về database (`orderByRaw` tách năm/tháng cho cả `MM/YYYY` và `YYYY-MM`, kèm `orderByDesc('MeterReadingId')`) và giới hạn `take(12)` trước khi nhóm 4 kỳ gần nhất.
- **File đã sửa**: `app/Http/Controllers/ResidentPortalController.php`.

## 5. Rà soát và siết cấu hình SMTP Production

- **Nguyên nhân**: `docker-compose.yml` vẫn cho phép `MAIL_HOST` rỗng và fallback `MAIL_FROM_ADDRESS` sang `noreply@ggmb.local`; `AuthService::initiatePasswordReset()` chưa kiểm tra `MAIL_HOST` rỗng/`localhost`/`127.0.0.1` và địa chỉ `.local` khi `app()->isProduction()`.
- **Cách xử lý**:
  - Cập nhật `docker-compose.yml` bắt buộc `MAIL_HOST:?Set MAIL_HOST in .env` và `MAIL_FROM_ADDRESS:?Set MAIL_FROM_ADDRESS in .env` cho cả `app` và `scheduler`.
  - Bổ sung kiểm tra `MAIL_MAILER`, `MAIL_HOST`, `MAIL_FROM_ADDRESS` trong `AuthService::initiatePasswordReset()` khi chạy production; nếu thiếu cấu hình hợp lệ sẽ ghi log trạng thái cấu hình (không lộ OTP hay mật khẩu SMTP) và trả thông báo lỗi rõ ràng.
- **File đã sửa**: `docker-compose.yml`, `app/Services/AuthService.php`.

## 6. Màn hình liên quan đã kiểm tra

- Lập hóa đơn & danh sách hóa đơn (`invoices/index.blade.php`, `invoices/partials/create-modal.blade.php`)
- Sổ chỉ số điện nước & kỹ thuật viên (`utilities/index.blade.php`, `tech/utilities/index.blade.php`)
- Quản lý cư dân & modal sửa cư dân (`residents/partials/edit-modal.blade.php`)
- Cổng cư dân & chi tiết ticket (`portal/dashboard.blade.php`, `portal/tickets/create.blade.php`)

## 7. Test đã thêm và kết quả kiểm tra

- `tests/Feature/UtilityAndInvoiceTest.php`: `test_chuan_hoa_billing_period_01_2026_va_2026_01_duoc_coi_la_cung_ky` (chứng minh `2026-01` và `01/2026` được chuẩn hóa thành `01/2026`, tìm đúng `MeterReading` cũ và chặn trùng kỳ).
- `tests/Feature/TicketAndNotificationTest.php`: `test_chan_tai_file_ticket_khi_cu_dan_ngung_cu_tru_hoac_lien_ket_da_xoa_va_tai_khoan_khoa` (kiểm tra Support/Tech hợp lệ vs Tech khác, liên kết `ApartmentResident` `IsDeleted = true`, tài khoản `LOCKED`).
- `tests/Feature/ResidentTest.php`: `test_bo_chon_toan_bo_can_ho_khi_sua_cu_dan_ngung_cu_tru_va_dong_bo_xe` (phân biệt không gửi `apartment_id` vs gửi `apartment_id = ''`, giữ lịch sử `IsDeleted = false`, chuyển căn hộ `VACANT`, soft-delete xe).
- `tests/Feature/AuthAndAccountTest.php`: cập nhật kiểm tra `MAIL_HOST` hợp lệ vs rỗng/`.local` trên production.
- **Kết quả chạy thực tế**:
  - `vendor/bin/pint --dirty --format agent`: sạch.
  - `php artisan test --compact`: **68 passed, 68 tests, 321 assertions** (2.85s, 0 failed).
  - `php -l`: 0 lỗi cú pháp trên toàn bộ file PHP thay đổi.

## 8. Các vấn đề chưa thể xử lý trong phạm vi hiện tại

- Chưa chạy kiểm thử trình duyệt end-to-end (Playwright/Dusk) trực tiếp với SMTP server thật bên ngoài; phần gửi email production được kiểm chứng bằng unit/feature test với `Mail::fake()` và kiểm tra cấu hình trong `AuthService`.
