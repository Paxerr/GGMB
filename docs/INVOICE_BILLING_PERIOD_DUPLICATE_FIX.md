# Báo cáo xử lý dữ liệu hóa đơn & chỉ số trùng kỳ trong Migration — GGMB

## 1. Phân tích cấu trúc bảng & ràng buộc hiện có

- **Bảng `Invoice`**:
  - Khóa chính: `InvoiceId` (`increments`).
  - Unique index: `UQ_Invoice_Apartment_BillingPeriod` trên `['ApartmentId', 'BillingPeriod']`.
  - Thông tin thanh toán nằm trực tiếp trên `Invoice` (`Status`: `UNPAID`/`PENDING`/`OVERDUE`/`RECONCILING`/`PAID`/`CANCELLED`, `PaymentType`, `PaidAt`), không có bảng `Payment` tách riêng.
  - Khóa ngoại phụ thuộc: `InvoiceItem.InvoiceId` tham chiếu `Invoice.InvoiceId` với `onDelete('cascade')`.
- **Bảng `MeterReading`**:
  - Khóa chính: `MeterReadingId` (`increments`).
  - Unique index: `UQ_MeterReading_Apartment_FeeType_Period` trên `['ApartmentId', 'FeeTypeId', 'BillingPeriod']`.

## 2. Nguyên nhân gốc rễ

Trong migration `2026_12_15_000001_normalize_billing_period_format.php` phiên bản trước:
- Khi gặp bản ghi `YYYY-MM` (ví dụ `2026-01`) nhưng đã tồn tại bản ghi `MM/YYYY` (`01/2026`) cho cùng `ApartmentId` (hoặc cùng `(ApartmentId, FeeTypeId)` ở `MeterReading`), migration chỉ bỏ qua dòng đó (`if (! $duplicateExists)`), khiến cả hai bản ghi cùng kỳ vẫn tồn tại song song trong DB mà không có cảnh báo hoặc báo cáo ID cần xử lý.

## 3. Chiến lược xử lý an toàn & bảo toàn dữ liệu

- Tạo `App\Services\BillingPeriodNormalizationService` với 2 phương thức:
  1. `inspect()`: Quét toàn bộ `Invoice` và `MeterReading`, gom nhóm theo kỳ sau chuẩn hóa (`ApartmentId | MM/YYYY` và `ApartmentId | FeeTypeId | MM/YYYY`), phát hiện các nhóm `count > 1`, kiểm tra thông tin thanh toán (`PAID`/`RECONCILING`, `PaidAt`, `PaymentType`) và sự khác biệt về `TotalAmount` / `InvoiceItem` / `Consumption`, trả về danh sách xung đột kèm đầy đủ ID và lý do.
  2. `normalizeOrFail()`:
     - Nếu phát hiện bất kỳ nhóm trùng nào: **không xóa, không tự ý gộp**, ghi `Log::error(...)` đầy đủ thông tin xung đột và ném `RuntimeException` liệt kê rõ bảng, `ApartmentId`, kỳ, danh sách ID và lý do để ngăn migration chạy tiếp mù quáng.
     - Nếu không có xung đột: chuẩn hóa toàn bộ bản ghi `YYYY-MM` về `MM/YYYY` trong `DB::transaction()`.
- Cập nhật `database/migrations/2026_12_15_000001_normalize_billing_period_format.php` gọi `BillingPeriodNormalizationService::normalizeOrFail()`, tương thích cả SQLite và MySQL (chỉ dùng Query Builder chuẩn).
- Đồng bộ hiển thị `BillingPeriod::normalize()` trên `DashboardService` (gom nhóm doanh thu theo kỳ đã chuẩn hóa) và `InvoiceService` (`period` chuẩn `MM/YYYY`).

## 4. Danh sách file đã sửa / tạo mới

- `app/Services/BillingPeriodNormalizationService.php` *(mới)*
- `database/migrations/2026_12_15_000001_normalize_billing_period_format.php`
- `app/Services/DashboardService.php`
- `app/Services/InvoiceService.php`
- `tests/Feature/UtilityAndInvoiceTest.php`
- `docs/INVOICE_BILLING_PERIOD_DUPLICATE_FIX.md` *(mới)*

## 5. Kiểm thử & Kết quả

- Bổ sung `test_migration_chuan_hoa_billing_period_va_phat_hien_du_lieu_trung_ky_an_toan` và `test_chan_hai_request_tao_cung_hoa_don_dong_thoi_bang_unique_constraint` trong `tests/Feature/UtilityAndInvoiceTest.php` bao phủ đủ 8 kịch bản yêu cầu (chỉ có `2026-01`, chỉ có `01/2026`, trùng `2026-01` & `01/2026`, khác căn hộ cùng kỳ, cùng căn hộ khác kỳ, hóa đơn đã thanh toán kèm `InvoiceItem`, `MeterReading` trùng kỳ, và chặn tạo trùng hóa đơn).
- `vendor/bin/pint --dirty --format agent`: sạch.
- `php artisan test --compact`: **72 passed, 72 tests, 359 assertions** (4.85s, 0 failed).
- `php -l`: không có lỗi cú pháp trên toàn bộ file PHP đã sửa/tạo mới trên cả `quyet` và `main`.
