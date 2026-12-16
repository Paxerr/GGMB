# BÁO CÁO CHUẨN HÓA DỮ LIỆU SINH MẪU (SEEDER & FACTORY) – GGMB

Ngày thực hiện: 2026-12-16  
Nhánh làm việc: `quyet` -> `main`

---

## 1. Danh sách file đã chỉnh sửa / tạo mới

- `database/seeders/GgmbSeeder.php`
- `database/factories/UserFactory.php`
- `database/factories/ApartmentFactory.php`
- `database/factories/ApartmentResidentFactory.php`
- `database/factories/VehicleFactory.php`
- `database/factories/InvoiceFactory.php`
- `database/factories/InvoiceItemFactory.php`
- `database/factories/MeterReadingFactory.php`
- `database/factories/TicketFactory.php`
- `database/factories/TicketAssignmentFactory.php`
- `database/factories/NotificationRecipientFactory.php`
- `tests/Feature/SeederAndFactoryInvariantTest.php`
- `docs/SEEDER_AND_FACTORY_REPORT.md`

---

## 2. Tài khoản demo chuẩn (Mật khẩu chung: `password123`)

| Tên đăng nhập | Vai trò | Phòng ban | Trạng thái | Ghi chú |
|---|---|---|---|---|
| `manager` / `manager01` | `MANAGER` | Ban quản lý | `ACTIVE` | Toàn quyền quản trị vận hành |
| `support01` .. `support04` | `SUPPORT` | Chăm sóc cư dân | `ACTIVE` | Tiếp nhận, phân công và xử lý yêu cầu |
| `tech` / `tech01` .. `tech04` | `TECHNICIAN` | Kỹ thuật | `ACTIVE` | Ghi chỉ số điện nước & xử lý ticket kỹ thuật |
| `resident` | `RESIDENT` | `null` | `ACTIVE` | Cư trú tại căn `0101` (cùng hộ gia đình với `resident01`) |
| `resident01` .. `resident29` | `RESIDENT` | `null` | `ACTIVE` (trừ `resident19`: `LOCKED`) | Cư trú Tòa A (`0101` .. `0405`); `resident19` bị khóa tài khoản nhưng vẫn cư trú `ACTIVE` |
| `resident30` | `RESIDENT` | `null` | `INACTIVE` | Đã rời căn `0406` (`ApartmentResident.Status = INACTIVE`, có `EndDate`) |
| `resident31` .. `resident40` | `RESIDENT` | `null` | `ACTIVE` | Cư trú Tòa B (`B0101` .. `B0202`) |
| `resident41` | `RESIDENT` | `null` | `ACTIVE` | Thành viên hộ gia đình thứ 2 tại căn `0102` |

---

## 3. Các lỗi dữ liệu mẫu cũ đã khắc phục

1. **Tài khoản & Cư trú:**
   - Loại bỏ tài khoản `admin` với role `ADMIN` không được hệ thống phân quyền hỗ trợ.
   - Sửa các số điện thoại và CCCD bị trùng lặp giữa các cư dân (`resident02`/`21`, `resident06`/`26`, `resident07`/`27`, `resident29`/`38`).
   - Đồng bộ căn hộ `0406` (ID 30) sang `VACANT` khi `resident30` đã chuyển đi (`INACTIVE` + có `EndDate`).
2. **Căn hộ (`Apartment.Status`):**
   - Thay trạng thái `MAINTENANCE` / `INACTIVE` cũ không khớp validation sang bộ trạng thái chuẩn `OCCUPIED`, `VACANT`, `SUSPENDED`.
   - Đảm bảo 100% căn `OCCUPIED` có cư dân `ACTIVE` và 100% căn `VACANT`/`SUSPENDED` không có cư dân `ACTIVE`.
3. **Phương tiện (`Vehicle`):**
   - Chỉ gắn phương tiện vào các căn hộ `OCCUPIED`, không trùng biển số, chuẩn loại `MOTORBIKE` / `CAR`.
4. **Chỉ số điện nước & Hóa đơn (`MeterReading`, `Invoice`, `InvoiceItem`):**
   - Bỏ mảng tổng tiền hardcode (`$amounts1`) và dòng hóa đơn giả (`60m²`, thiếu nước/xe/internet).
   - Tính `InvoiceItem` theo đúng quy tắc `InvoiceService::resolveServerQuantity()`: `ELECTRIC` & `WATER` lấy từ `MeterReading.Consumption`, `MANAGEMENT` lấy từ `Apartment.Area`, `PARKING_MOTO`/`PARKING_CAR` đếm từ `Vehicle`, `INTERNET` = `1`.
   - Đảm bảo `Invoice.TotalAmount == sum(InvoiceItem.Amount)` và `FeeRate.FeeTypeId == InvoiceItem.FeeTypeId`.
   - Thay `PaymentType` cũ (`OFFLINE`, `ONLINE_MOCK`) bằng `CASH` và `TRANSFER`; bổ sung hóa đơn `RECONCILING` (`PaymentType = TRANSFER`, `PaidAt = null`).
   - Dùng các kỳ `MM/YYYY` tương đối với `now()` (2 tháng trước, tháng trước, tháng hiện tại) thay cho mốc cứng `01-02/2026`.
5. **Ticket (`Ticket`, `TicketAssignment`, `TicketResponse`):**
   - Đủ 6 trạng thái chuẩn (`WAITING`, `ASSIGNED`, `PROCESSING`, `RESOLVED`, `CLOSED`, `CANCELLED`).
   - Sửa lệch pha giữa trạng thái với phân công/phản hồi: `WAITING` không có assignment/phản hồi; `ASSIGNED`/`PROCESSING`/`RESOLVED`/`CLOSED` có đúng 1 assignment hợp lệ và mốc `ResolvedAt >= CreatedAt`.
6. **Notification (`NotificationTarget`, `NotificationRecipient`):**
   - Không gắn `BuildingId` cho `TargetType = ALL`.
   - Sinh `NotificationRecipient` khớp logic `NotificationService::resolveRecipientUserIds()`: loại trừ tài khoản `LOCKED`/`INACTIVE`, bao gồm đầy đủ thành viên gia đình (`0101`, `0102`) và cư dân Tòa B.
7. **An toàn Seeder & Factory:**
   - Bọc `Schema::disableForeignKeyConstraints()` trong `try ... finally { Schema::enableForeignKeyConstraints(); }`.
   - Chuẩn hóa toàn bộ Factory (`TicketFactory`, `InvoiceFactory`, `InvoiceItemFactory`, `ApartmentFactory`, `ApartmentResidentFactory`, `VehicleFactory`, `UserFactory`, `MeterReadingFactory`, `TicketAssignmentFactory`, `NotificationRecipientFactory`).

---

## 4. Kết quả kiểm thử

- `php -l database/seeders/GgmbSeeder.php`: `No syntax errors detected`
- `php vendor/bin/pint --dirty --format agent`: `passed`
- `php artisan test --compact`: `76 passed` (`76 tests`, `2333 assertions`, `3564ms` trên SQLite `:memory:`, gồm `SeederAndFactoryInvariantTest` chạy `GgmbSeeder` 2 lần liên tiếp và kiểm tra toàn bộ bất biến).
- `php artisan migrate:fresh --seed` trên MySQL (`127.0.0.1:3306`): chưa kết nối được do dịch vụ MySQL (XAMPP) trên máy local đang tắt (`SQLSTATE[HY000] [2002]`). Cần bật MySQL trước khi chạy `php artisan migrate:fresh --seed` trên DB thật.
