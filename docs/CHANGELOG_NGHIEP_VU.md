# Nhật Ký Thay Đổi Nghiệp Vụ & Hệ Thống (GGMB Residence)

Tài liệu này ghi lại toàn bộ các điểm nâng cấp, điều chỉnh nghiệp vụ và tối ưu kỹ thuật đã thực hiện so với bản thiết kế nghiệp vụ ban đầu.

---

## 1. Quản lý Tòa nhà & Tầng (`BuildingController` / `BuildingService`)

- **Chuyển đổi Tòa nhà tức thì (Zero-F5):**
  - Loại bỏ nút `Áp dụng` và `Đặt lại` ở màn hình Quản lý tòa và tầng; khi chọn tòa nhà từ dropdown, hệ thống tự động tải và hiển thị danh sách tầng ngay lập tức qua AJAX.
- **Bảo toàn dữ liệu khi sửa Tầng:**
  - Bổ sung ràng buộc nghiệp vụ trong `updateFloor`: **Không cho phép chỉnh sửa tầng** nếu trên tầng đó vẫn còn căn hộ đang hoạt động (trạng thái khác `SUSPENDED` / `INACTIVE`).
- **Tạo nhanh căn hộ khi thêm Tầng:**
  - Hỗ trợ nhập số lượng căn hộ trống cần sinh tự động và mô tả mặc định cho các căn hộ đó ngay khi tạo tầng mới.

---

## 2. Quản lý Căn hộ (`ApartmentController` / `ApartmentService`)

- **Bổ sung trường Diện tích (`Area`) vào CSDL & Giao diện:**
  - Thêm cột `Area` (`DECIMAL(8,2)`, `nullable`) vào bảng `Apartment` thông qua migration `2026_12_08_094254_add_area_to_apartment_table`.
  - Hiển thị và cho phép nhập/chỉnh sửa diện tích ($m^2$) trong Modal Thêm mới, Modal Chỉnh sửa và Drawer Chi tiết căn hộ.
- **Ràng buộc 2 chiều khi chuyển trạng thái `Đang ở (OCCUPIED)`:**
  - **Chiều rời đi:** Không cho phép chuyển sang `Trống (VACANT)` hoặc `Ngừng hoạt động (SUSPENDED)` nếu căn hộ vẫn còn cư dân `ACTIVE` (và còn nợ hóa đơn đối với `SUSPENDED`).
  - **Chiều chuyển vào (Mới):** Phòng trống **bắt buộc phải có ít nhất 1 cư dân `ACTIVE`** mới được phép chuyển sang trạng thái `Đang ở (OCCUPIED)`.
  - **Thao tác gộp trong Modal Chỉnh sửa:** Cho phép chọn thêm cư dân mới vào căn hộ và chuyển trạng thái sang `OCCUPIED` **cùng một lúc** trong 1 lần lưu.
- **Tinh gọn Drawer Chi tiết căn hộ:**
  - Loại bỏ ảnh minh họa mặc định (do CSDL chưa quản lý bảng ảnh phòng riêng) và loại bỏ dòng metadata kỹ thuật (`CreatedAt`, `UpdatedAt`, `IsDeleted`) khỏi giao diện người dùng cuối.

---

## 3. Điều phối Yêu cầu Hỗ trợ Kanban (`TicketController`)

- **Kéo thả Kanban chuẩn Jira (`POST /tickets/{id}/move`):**
  - Cho phép kéo thả thẻ yêu cầu trực tiếp giữa các cột trạng thái với cập nhật Optimistic UI và tự động rollback nếu vi phạm nghiệp vụ.
  - Tự động gán/xóa mốc `ResolvedAt` khi kéo sang `RESOLVED`/`CLOSED` hoặc kéo ngược lại, đồng thời chặn hủy phiếu đã `CLOSED`.

---

## 4. Cổng Kỹ thuật viên (`TechPortalController`)

- **Ghi đồng thời Điện (`kWh`) & Nước (`m³`):**
  - Nâng cấp màn hình Ghi điện nước hiện trường từ chỉ ghi Điện tĩnh sang hỗ trợ chuyển đổi 2 chế độ **Ghi Điện (`kWh`)** và **Ghi Nước (`m³`)**, lọc nhanh theo Tòa nhà và Tầng, tự động đối chiếu chỉ số kỳ trước và hiển thị trạng thái căn hộ đã ghi.

---

## 5. Phân quyền, Trải nghiệm người dùng & Hiệu năng

- **Trang báo lỗi 403 & Cảnh báo phân quyền:**
  - Xây dựng trang `403.blade.php` chuyên nghiệp hiển thị rõ vai trò hiện tại, quyền yêu cầu và nút điều hướng về đúng cổng của người dùng.
  - Bổ sung Popup Alert cảnh báo trực tiếp trên Sidebar/Header khi vai trò bị giới hạn (`SUPPORT`) bấm vào mục chỉ dành cho `MANAGER`.
- **Tương tác AJAX Zero-F5 & Lọc tức thì:**
  - Toàn bộ thao tác thêm/sửa/xóa và bộ lọc trên các màn hình quản trị đều chạy qua AJAX không cần F5, tự động hiển thị Toast thông báo.
- **Tối ưu hiệu năng bằng Cache:**
  - Cấu hình `CACHE_STORE=file`, cache thống kê `dashboard_stats` và danh mục tòa nhà/biểu phí kèm cơ chế **Cache Invalidation** tự động xóa cache khi dữ liệu thay đổi.
- **Landing Page (`/`):**
  - Thiết kế trang chủ giới thiệu dự án theo phong cách **Full-Bleed Editorial Presentation** (chuyển chặng mượt mà kiểu PowerPoint) kết nối trực tiếp tới trang Đăng nhập theo 3 vai trò (`manager`, `resident`, `tech`).

