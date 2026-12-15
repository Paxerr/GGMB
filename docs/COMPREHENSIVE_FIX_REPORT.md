# Báo cáo rà soát và sửa lỗi toàn diện dự án GGMB

## 1. Tổng quan các vấn đề được kiểm tra

Đợt rà soát và khắc phục tập trung vào 10 nhóm nghiệp vụ, bảo mật, dữ liệu và hạ tầng triển khai trên hệ thống quản lý chung cư **GGMB** (Laravel 13 + PHP 8.5 + Blade/Tailwind + Docker):

- **Nhóm A**: Quản lý tài khoản & bảo vệ Quản lý cuối cùng.
- **Nhóm B**: Quản lý Ticket, phân quyền nghiệm thu & Portal cư dân đa căn hộ.
- **Nhóm C**: Chỉ số điện nước, cấu hình loại phí đo đếm & chuẩn hóa `BillingPeriod`.
- **Nhóm D**: Quy tắc sinh mã căn hộ theo tòa nhà.
- **Nhóm E**: Phân biệt trạng thái tài khoản (`User.Status`) với trạng thái cư trú (`ApartmentResident.Status`) & đồng bộ phương tiện.
- **Nhóm F**: Lập hóa đơn, chặn thiếu `MeterReading`, chặn tạo lại hóa đơn `CANCELLED`, bỏ hardcode `FeeTypeId` và đồng bộ công nợ.
- **Nhóm G**: Đồng bộ `FeeType` ↔ `VehicleType`, đơn vị & trạng thái `FeeRate`, chống chồng lấn và áp dụng đơn giá theo `BillingPeriod`.
- **Nhóm H**: Phạm vi người nhận thông báo `ALL`.
- **Nhóm I**: Quên mật khẩu OTP qua Email (loại bỏ kênh SMS chưa có provider) & cấu hình Mail production.
- **Nhóm J**: Bảo mật triển khai Docker (`DB_PASSWORD`, `MYSQL_ROOT_PASSWORD`, bind port MySQL, `APP_URL`).

---

## 2. Những vấn đề xác nhận còn tồn tại trước khi sửa

1. **A1**: `AccountService::updateAccount()` chưa chặn hạ quyền Manager cuối cùng; `AccountDTO::fromUpdateRequest()` mặc định `'SUPPORT'` nếu thiếu `Role`; `edit-modal.blade.php` và `detail-modal.blade.php` tự điền `CitizenId` / `Department` giả.
2. **B1–B5**: Route `/tickets/{id}/verify` nằm trong `role:MANAGER,SUPPORT`; `moveTicket()` cho phép chuyển thẳng sang `CLOSED`; Portal `ticketCreate()`/`ticketStore()` chỉ lấy căn hộ đầu tiên, `Description` là `nullable`, `Subject` điền sẵn text mẫu, `ticketStore()` tách rời việc tạo ticket và lưu attachment.
3. **C1–C4**: `utilitiesStore()` tìm chỉ số trước theo `RecordedAt` thay vì thứ tự thời gian `BillingPeriod`; `StoreTechUtilityRequest`, `StoreFirstTimeReadingRequest`, `TechPortalController::utilities()` cho phép fallback sang `FeeType` không phải điện/nước; `BillingPeriod` thiếu validate tháng `01..12`; sắp xếp `BillingPeriod` theo chuỗi dẫn đến sai thứ tự qua năm mới (`12/2025` vs `01/2026`).
4. **D1**: `BuildingService::createFloor()` sinh `0101` cho mọi tòa nhà thay vì theo tiền tố tòa (`B0101` cho Tòa B như Seeder).
5. **E1**: `ResidentService::updateResidentStatus()` có thể tự đổi `User.Status` từ `LOCKED` thành `ACTIVE`; các luồng gỡ cư dân (`ResidentService::updateResident()`, `ApartmentService::removeResident()`, `evict`) xử lý phương tiện và `User.Status` không đồng nhất.
6. **F1–F4**: `InvoiceService` loại `CANCELLED` khi check trùng kỳ dù DB có unique index `(ApartmentId, BillingPeriod)`; thiếu `MeterReading` trả về `0.0` thay vì từ chối; `INTERNET` và loại phí mới dùng fallback quantity từ client; `getIndexData()` fallback `FeeTypeId` `1..6`; UI hóa đơn (`invoices/index.blade.php`, `portal/invoices.blade.php`, `detail-drawer.blade.php`) thiếu trạng thái ở filter, hiện nút Thu/Hủy cho `CANCELLED`, hoặc thiếu `RECONCILING`/`PENDING` khi tính công nợ.
7. **G1–G2**: Preview xe máy tính bằng `tổng - ô tô` (gộp cả xe điện/xe đạp), FormRequest thiếu whitelist `VehicleType`, test cũ dùng `'PARKING_MOTO'` làm `VehicleType`; `FeeRateService` sai mapping đơn vị `ELECTRIC`/`MANAGEMENT`/`PARKING_*`, badge `Áp dụng` bị hardcode, `addRate()` chưa kiểm tra chồng lấn hiệu lực, `createInvoice()` lọc `FeeRate` theo `$today` thay vì `BillingPeriod`.
8. **H1**: `NotificationService::resolveRecipientUserIds()` nhánh `ALL` lấy mọi `User` role `RESIDENT` kể cả `LOCKED`/`INACTIVE` hoặc không còn cư trú.
9. **I1–I2 & J1–J3**: Quên mật khẩu vẫn cho phép `channel=phone` dù chưa có SMS provider; `docker-compose.yml` dùng mật khẩu DB mặc định yếu, public `3306:3306`, mặc định `APP_URL=http://localhost:8000` và thiếu truyền biến `MAIL_*`.

---

## 3. Những vấn đề đã được sửa

Toàn bộ các mục **A1, B1–B5, C1–C4, D1, E1, F1–F4, G1–G2, H1, I1–I2, J1–J3** đã được xử lý đồng bộ ở backend, validation, UI Blade/JS và Docker config.

---

## 4. Những vấn đề không cần sửa và lý do

- **Schema Database / Migration**: Không cần chạy migration destructive hay xóa `UQ_Invoice_Apartment_BillingPeriod`, vì chính sách nghiệp vụ đã thống nhất: mỗi căn hộ chỉ có 1 hóa đơn trên mỗi kỳ (bao gồm hóa đơn đã hủy), nên giữ nguyên unique index và chặn từ backend trước khi insert.
- **CI/CD Workflow**: Workflow `.github/workflows` hiện hữu giữ nguyên cơ chế chạy PHP lint, Vite build, PHPUnit và build/push Docker image (tách biệt rõ bước build image với bước deploy thực tế trên VPS).

---

## 5. Danh sách file đã chỉnh sửa

### Backend & Support
- `app/Support/BillingPeriod.php` *(mới)*
- `app/Models/FeeType.php`
- `app/DTOs/AccountDTO.php`
- `app/DTOs/VehicleDTO.php`
- `app/Http/Requests/Account/UpdateAccountRequest.php`
- `app/Http/Requests/Vehicle/StoreVehicleRequest.php`
- `app/Http/Requests/Vehicle/UpdateVehicleRequest.php`
- `app/Http/Requests/Ticket/VerifyTicketRequest.php`
- `app/Http/Requests/Portal/StorePortalTicketRequest.php`
- `app/Http/Requests/Tech/StoreTechUtilityRequest.php`
- `app/Http/Requests/Utility/StoreFirstTimeReadingRequest.php`
- `app/Http/Requests/Invoice/StoreInvoiceRequest.php`
- `app/Http/Controllers/AccountController.php`
- `app/Http/Controllers/AuthController.php`
- `app/Http/Controllers/ResidentPortalController.php`
- `app/Http/Controllers/TechPortalController.php`
- `app/Http/Controllers/UtilityController.php`
- `app/Services/AccountService.php`
- `app/Services/ApartmentService.php`
- `app/Services/AuthService.php`
- `app/Services/BuildingService.php`
- `app/Services/FeeRateService.php`
- `app/Services/InvoiceService.php`
- `app/Services/NotificationService.php`
- `app/Services/ResidentService.php`
- `app/Services/TicketService.php`
- `app/Services/VehicleService.php`
- `routes/web.php`

### Giao diện Blade / JS
- `resources/views/accounts/partials/edit-modal.blade.php`
- `resources/views/accounts/partials/detail-modal.blade.php`
- `resources/views/auth/forgot-password.blade.php`
- `resources/views/portal/tickets/create.blade.php`
- `resources/views/portal/invoices.blade.php`
- `resources/views/tech/utilities/index.blade.php`
- `resources/views/utilities/partials/first-time-modal.blade.php`
- `resources/views/vehicles/index.blade.php`
- `resources/views/apartments/partials/detail-drawer.blade.php`
- `resources/views/invoices/index.blade.php`
- `resources/views/invoices/partials/create-modal.blade.php`
- `resources/views/fee-rates/index.blade.php`

### Hạ tầng & Kiểm thử
- `docker-compose.yml`
- `tests/Feature/AuthAndAccountTest.php`
- `tests/Feature/BuildingAndApartmentTest.php`
- `tests/Feature/ResidentTest.php`
- `tests/Feature/TicketAndNotificationTest.php`
- `tests/Feature/UtilityAndInvoiceTest.php`
- `tests/Feature/VehicleAndFeeRateTest.php`

---

## 6. Mô tả nguyên nhân và cách khắc phục từng nhóm lỗi

- **Nhóm A (Quản lý tài khoản)**: Dùng `DB::transaction()` kèm `lockForUpdate()` trong `AccountService::updateAccount()` và `lockAccount()` để chặn hạ quyền hoặc khóa Manager cuối cùng còn `ACTIVE`. `AccountDTO::fromUpdateRequest()` giữ nguyên `Role`, `CitizenId`, `Department`, `Phone`, `Email` nếu không gửi field, và ghi `null` khi xóa trống. Xóa dữ liệu giả khỏi `edit-modal.blade.php` và `detail-modal.blade.php`.
- **Nhóm B (Ticket & Nghiệm thu)**: Gắn `middleware('role:MANAGER')` vào `tickets.verify`, kiểm tra `Role === 'MANAGER'` trong `VerifyTicketRequest::authorize()` và `TicketService::verifyTicket()`. Chặn `moveTicket()` chuyển thẳng sang `CLOSED`. Cập nhật Portal hỗ trợ chọn căn hộ trong `ApartmentResident ACTIVE`, bắt buộc `Description`, dùng `placeholder` cho `Subject`, và dùng `persistTicketWithAttachment()` trong transaction có rollback file vật lý khi lỗi.
- **Nhóm C (Chỉ số điện nước & Kỳ thanh toán)**: Tạo `BillingPeriod` chuẩn hóa `MM/YYYY` (hỗ trợ parse cả `YYYY-MM`), validate tháng `01..12`. Sửa `TechPortalController::utilitiesStore()` tìm chỉ số kỳ trước theo `BillingPeriod::toSortKey() < $targetSortKey`. Giới hạn `FeeType::UTILITY_CODES` (`ELECTRIC`, `ELEC`, `WATER`) đang `IsActive` ở `StoreTechUtilityRequest`, `StoreFirstTimeReadingRequest`, `TechPortalController::utilities()`, và `first-time-modal.blade.php`.
- **Nhóm D & E (Tòa nhà, Cư dân & Phương tiện)**: `BuildingService::createFloor()` sinh `ApartmentNumber` theo tiền tố tòa nhà (`0101` cho Tòa A, `B0101` cho Tòa B...). `ResidentService` và `ApartmentService` bảo toàn trạng thái `LOCKED` khi thay đổi cư trú và đồng bộ soft-delete phương tiện khi căn hộ chuyển sang `VACANT` ở mọi luồng (`updateResident`, `updateResidentStatus`, `removeResident`, `updateApartmentStatus`).
- **Nhóm F & G (Hóa đơn, Biểu phí & Phương tiện)**: Thống nhất mapping `FeeType::feeCodeToVehicleType()` và whitelist `FeeType::allowedVehicleTypes()`; tách riêng từng loại phương tiện ở preview và backend. Chặn tạo hóa đơn khi thiếu `MeterReading` (trừ trường hợp bản ghi tồn tại với `Consumption = 0`), cố định `INTERNET = 1`, bỏ fallback `FeeTypeId` `1..6`, chặn tạo lại hóa đơn khi đã tồn tại bản ghi (kể cả `CANCELLED`), chọn `FeeRate` theo `BillingPeriod`, chống chồng lấn `FeeRate` trong `FeeRateService::addRate()`, sửa mapping đơn vị và badge trạng thái thực trên `fee-rates/index.blade.php`, và đồng bộ trạng thái `PENDING`/`UNPAID`/`OVERDUE`/`RECONCILING`/`PAID`/`CANCELLED` trên toàn bộ UI.
- **Nhóm H, I & J (Thông báo, OTP/Mail & Docker)**: Nhánh `ALL` chỉ gửi cho cư dân có `User.Status = 'ACTIVE'`, `IsDeleted = false` và có ít nhất 1 `ApartmentResident ACTIVE` (lọc trùng `UserId`). Loại bỏ kênh `phone` khi chưa có SMS provider; chặn `MAIL_MAILER=log` ở production; cấu hình `docker-compose.yml` bắt buộc `APP_URL`, `DB_PASSWORD`, `MYSQL_ROOT_PASSWORD`, truyền đầy đủ `MAIL_*` và bind MySQL vào `127.0.0.1:3306:3306`.

---

## 7. Những thay đổi database/migration

- Không thay đổi schema hoặc chạy migration mới; giữ nguyên cấu trúc bảng và các ràng buộc unique hiện có (`UQ_Invoice_Apartment_BillingPeriod`).

---

## 8. Các màn hình và module UI/UX đã kiểm tra

- Quản trị tài khoản (`accounts/partials/edit-modal.blade.php`, `detail-modal.blade.php`)
- Đăng nhập & Quên mật khẩu (`auth/forgot-password.blade.php`, `auth/reset-password.blade.php`)
- Quản trị Hóa đơn & Lập hóa đơn (`invoices/index.blade.php`, `invoices/partials/create-modal.blade.php`)
- Biểu phí (`fee-rates/index.blade.php`)
- Phương tiện (`vehicles/index.blade.php`, `vehicles/partials/create-modal.blade.php`, `edit-modal.blade.php`)
- Chi tiết Căn hộ (`apartments/partials/detail-drawer.blade.php`)
- Sổ chỉ số & Kỹ thuật viên (`utilities/partials/first-time-modal.blade.php`, `tech/utilities/index.blade.php`)
- Portal Cư dân (`portal/tickets/create.blade.php`, `portal/invoices.blade.php`)

---

## 9. Danh sách test đã thêm hoặc cập nhật

- `AuthAndAccountTest.php`: bảo vệ Manager cuối cùng, giữ nguyên Role khi không gửi, không điền dữ liệu giả, từ chối kênh `phone` và `log` mailer ở production.
- `TicketAndNotificationTest.php`: chặn `SUPPORT` verify, cấm `moveTicket` thẳng sang `CLOSED`, đa căn hộ portal ticket + validation `Description`, thông báo `ALL` chỉ gửi cư dân đang cư trú `ACTIVE` không trùng lặp.
- `UtilityAndInvoiceTest.php`: nhập bổ sung kỳ cũ lấy đúng chỉ số kỳ trước theo `BillingPeriod`, chặn `FeeType` không phải điện/nước, chặn `BillingPeriod` sai tháng, sắp xếp qua năm `12/2025` vs `01/2026`, chặn thiếu `MeterReading` (vẫn cho phép `Consumption = 0`), chặn tạo lại hóa đơn `CANCELLED`, cố định `INTERNET = 1`, áp dụng `FeeRate` theo `BillingPeriod`.
- `VehicleAndFeeRateTest.php`: sửa test cũ từ `PARKING_MOTO` sang `MOTORBIKE`, kiểm tra whitelist `VehicleType`, preview khớp backend không gộp xe điện/xe đạp vào xe máy, kiểm tra đơn vị & trạng thái `FeeRate` và chặn chồng lấn hiệu lực.
- `BuildingAndApartmentTest.php`: sinh mã căn hộ theo tiền tố tòa nhà (`0101` Tòa A, `B0101` Tòa B).
- `ResidentTest.php`: tài khoản `LOCKED` không bị tự mở khóa khi rời căn, đồng bộ soft-delete phương tiện khi căn hộ trống ở cả `ResidentService` và `ApartmentService`.

---

## 10. Kết quả chạy test và CI

- `vendor/bin/pint --dirty --format agent`: đã format sạch theo chuẩn Laravel Pint.
- `php artisan test --compact`: **65 passed, 65 tests, 300 assertions** (5.08s, 0 failed).
- `php -l`: không phát hiện lỗi cú pháp trên toàn bộ file PHP đã sửa/tạo mới trên cả `quyet` và `main`.

---

## 11. Những vấn đề còn tồn tại hoặc chưa thể xác minh

- Chưa chạy kiểm thử trình duyệt end-to-end (Playwright/Dusk) trực tiếp trên toàn bộ các trang sau lần chỉnh sửa cuối cùng; mới xác minh logic HTTP, Blade rendering, validation và service qua PHPUnit.
- Chức năng quên mật khẩu qua SMS (`channel=phone`) tạm thời bị vô hiệu hóa cho đến khi tích hợp nhà cung cấp SMS thực tế.

---

## 12. Các bước cần thực hiện khi triển khai production

1. Thiết lập file `.env` trên server với giá trị thực tế cho:
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, `APP_URL=https://<domain-thuc-te>`
   - `DB_PASSWORD`, `MYSQL_ROOT_PASSWORD` (mật khẩu mạnh, không dùng giá trị mặc định)
   - `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`
2. Chạy `docker compose up -d --build` (bao gồm `app`, `scheduler`, `db`).
3. Chạy `php artisan migrate --force` và kiểm tra kết nối SMTP thực tế bằng tính năng quên mật khẩu.
