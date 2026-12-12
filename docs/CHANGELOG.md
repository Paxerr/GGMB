
## Backlog / Dự kiến phát triển tiếp
- **Luồng đối soát thanh toán hóa đơn (`PENDING_RECONCILIATION` / `Chờ đối soát`):**
  - Hiện tại cổng cư dân (`/portal/invoices`) khi bấm **Gửi yêu cầu đối chiếu** -> **Đã gửi thanh toán / Xác nhận** chỉ mới hiện toast thông báo trên giao diện, chưa lưu trạng thái vào DB.
  - Hướng xử lý đề xuất khi làm tiếp:
    1. Thêm trạng thái `PENDING_RECONCILIATION` (**Chờ đối soát**) cho bảng `Invoice` (cùng `UNPAID`, `OVERDUE`, `PAID`).
    2. Khi cư dân bấm **Đã gửi thanh toán / Xác nhận** trên `#paymentModal`, gọi API `POST /portal/invoices/{id}/confirm-payment` chuyển hóa đơn từ `UNPAID`/`OVERDUE` sang `PENDING_RECONCILIATION` (tùy chọn đính kèm ảnh bill chuyển khoản).
    3. Bên **Manage → Hóa đơn**, hiển thị badge **Chờ đối soát** (màu xanh dương/vàng) kèm nút **Xác nhận đã thu (`PAID`)** hoặc **Từ chối (trả về `UNPAID`)** để kế toán/BQL duyệt nhanh, thay vì phải tìm thủ công.
    4. Sau này tích hợp cổng thanh toán online (VietQR/VNPay/MoMo) có thể dùng webhook tự động chuyển thẳng sang `PAID`.


## Thiết kế đồng bộ Biểu phí Phương tiện (FeeType PARKING_*)
- **Nguồn chuẩn duy nhất (`FeeType`):** Quy ước mọi loại phí gửi xe đều có prefix `PARKING_` ở cột `Code` (ví dụ: `PARKING_MOTO`, `PARKING_CAR`, `PARKING_ELECTRIC_BIKE`, `PARKING_BICYCLE`).
- **Thêm loại phí (`/fee-rates`):** Khi thêm loại phí mới thuộc nhóm **Phương tiện (Gửi xe)**, tự động gắn prefix `PARKING_` cho `Code`.
- **Quản lý xe (`/vehicles`) & Cổng cư dân (`/portal/tickets`):** Lấy danh sách loại phương tiện động từ `FeeType` (`IsActive = 1` và `Code LIKE 'PARKING_%'`) thay vì hardcode.
- **Lập hóa đơn (`/invoices`):** Đếm số lượng xe theo từng loại `PARKING_*` của căn hộ và nhân đúng `UnitPrice` từ `FeeRate`.
