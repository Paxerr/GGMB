# Báo cáo khắc phục các vấn đề còn lại sau Audit (sau commit `7850dc1`)

## 1. Validate `ApartmentId` khi đồng bộ cư trú

- **Nguyên nhân**: `UpdateResidentRequest` và `StoreResidentRequest` chỉ khai báo `'ApartmentId' => ['nullable']`, chưa validate các ID gửi lên (dạng chuỗi phân tách dấu phẩy hoặc mảng) có tồn tại, chưa bị xóa (`IsDeleted = false`), và không ở trạng thái ngừng hoạt động (`SUSPENDED`, `INACTIVE`).
- **Cách xử lý**: Bổ sung `withValidator()` trong `UpdateResidentRequest` và `StoreResidentRequest` để kiểm tra từng token số nguyên dương, đối chiếu `Apartment` (`IsDeleted = false`) và chặn căn hộ `SUSPENDED`/`INACTIVE`, đồng thời vẫn giữ trường hợp gửi rỗng (`''`/`[]`) khi người dùng chủ động bỏ chọn toàn bộ căn hộ khi cập nhật.
- **File đã sửa**: `app/Http/Requests/Resident/UpdateResidentRequest.php`, `app/Http/Requests/Resident/StoreResidentRequest.php`.

## 2. Ngăn tạo trùng `ApartmentResident` khi cư dân quay lại căn hộ cũ

- **Nguyên nhân**: `ResidentService::updateResident()` chỉ đối chiếu danh sách căn hộ đang `ACTIVE`, nên khi cư dân quay lại căn hộ từng ở (`Status = 'INACTIVE'`, `IsDeleted = false`), hệ thống tạo bản ghi `ApartmentResident` mới thay vì tái kích hoạt liên kết cũ.
- **Cách xử lý**: Thống nhất với `updateResidentStatus()`, trong `ResidentService::updateResident()` tìm bản ghi `ApartmentResident` chưa bị xóa (`IsDeleted = false`) mới nhất theo `(UserId, ApartmentId)` (bất kể `ACTIVE` hay `INACTIVE`), tái kích hoạt nếu là `INACTIVE` (giữ `StartDate` ban đầu nếu có, xóa `EndDate`), chỉ `create` mới khi chưa từng tồn tại, và giữ nguyên trạng thái `LOCKED` của tài khoản.
- **File đã sửa**: `app/Services/ResidentService.php`.

## 3. Bảo đảm duy nhất hóa đơn theo `(ApartmentId, BillingPeriod)` & xử lý dữ liệu cũ

- **Nguyên nhân**: Dù request mới đã chuẩn hóa về `MM/YYYY`, các bản ghi cũ lưu dạng `YYYY-MM` trong `Invoice`/`MeterReading` chưa được chuẩn hóa ở tầng DB để unique constraint `UQ_Invoice_Apartment_BillingPeriod` phát huy đồng nhất; đồng thời `catch (QueryException)` ở `InvoiceService::createInvoice()` bắt mọi lỗi SQLSTATE `23000` thay vì chỉ đúng lỗi unique constraint của `Invoice`.
- **Cách xử lý**:
  - Tạo migration `database/migrations/2026_12_15_000001_normalize_billing_period_format.php` chuẩn hóa an toàn các dòng `YYYY-MM` cũ trong `Invoice` và `MeterReading` sang `MM/YYYY` (tránh đụng bản ghi đã chuẩn hóa sẵn).
  - Trong `InvoiceService::createInvoice()`, chỉ chuyển `QueryException` thuộc `UQ_Invoice_Apartment_BillingPeriod` / `Invoice.ApartmentId, Invoice.BillingPeriod` thành `BusinessException`, các lỗi DB khác được ném lại nguyên vẹn.
- **File đã thêm/sửa**: `database/migrations/2026_12_15_000001_normalize_billing_period_format.php`, `app/Services/InvoiceService.php`.

## 4. Sắp xếp danh sách hóa đơn theo năm và tháng thực tế trước khi phân trang

- **Nguyên nhân**: `InvoiceService::getIndexData()` dùng `orderByDesc('BillingPeriod')` theo chuỗi khiến `'12/2025'` xếp sai thứ tự so với `'01/2026'`.
- **Cách xử lý**: Thay bằng `orderByRaw` tách năm và tháng chuẩn SQL-92 (hỗ trợ cả `MM/YYYY` và `YYYY-MM`) ngay trên query DB trước `paginate(10)`.
- **File đã sửa**: `app/Services/InvoiceService.php`.

## 5. Kiểm thử & Kết quả

- **Test đã thêm**:
  - `tests/Feature/ResidentTest.php`: `test_validate_apartment_id_va_khong_tao_trung_ban_ghi_khi_cu_dan_quay_lai_can_ho_cu` (kiểm tra ID không hợp lệ/không tồn tại/SUSPENDED trả `422`, rời căn rồi quay lại chỉ giữ 1 bản ghi `ApartmentResident`, tài khoản `LOCKED` không bị mở khóa).
  - `tests/Feature/UtilityAndInvoiceTest.php`: `test_sap_xep_danh_sach_hoa_don_theo_nam_thang_thuc_te_va_chuan_hoa_du_lieu_cu` (kiểm tra migration chuẩn hóa `2026-01` -> `01/2026` và thứ tự `['02/2026', '01/2026', '12/2025']` trên `/invoices`).
- **Kết quả chạy thực tế**:
  - `vendor/bin/pint --dirty --format agent`: sạch.
  - `php artisan test --compact`: **70 passed, 70 tests, 341 assertions** (4.07s, 0 failed).
- **Vấn đề còn tồn tại**:
  - Tình huống hai request HTTP chạy song song thật sự (multi-process concurrency) trên SQLite `:memory:` của PHPUnit không mô phỏng được lock đa tiến trình như MySQL; ràng buộc duy nhất ở tầng DB `UQ_Invoice_Apartment_BillingPeriod` + bắt đúng `QueryException` đảm bảo an toàn khi triển khai MySQL production.
