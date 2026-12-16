# PHÂN CÔNG CÔNG VIỆC DỰ ÁN GGMB

## 1. Nguyễn Hải Đăng

Phụ trách các module và chức năng liên quan đến quản lý cư dân, tòa nhà và hỗ trợ cư dân.

| STT | Module / Chức năng | Phạm vi công việc |
|---|---|---|
| 1 | Ticket | Quản lý yêu cầu hỗ trợ, tạo và xử lý ticket, cập nhật trạng thái, phân công xử lý và các chức năng liên quan. |
| 2 | Notification | Quản lý thông báo, gửi thông báo, đối tượng nhận và hiển thị thông báo. |
| 3 | Building | Quản lý tòa nhà và các thông tin liên quan. |
| 4 | Apartment | Quản lý căn hộ, thông tin căn hộ và mối liên hệ với cư dân. |
| 5 | Resident Dashboard | Dashboard dành cho cư dân, hiển thị thông tin và các chức năng tổng quan. |
| 6 | Resident Account | Quản lý tài khoản cư dân và các chức năng liên quan đến thông tin, trạng thái tài khoản. |
| 7 | Vehicle | Phụ trách các chức năng quản lý phương tiện gắn với cư dân/căn hộ và giao diện liên quan. |

## 2. Nguyễn Văn Quyết

Phụ trách các module xác thực, tài chính, tiện ích và đảm bảo chất lượng, triển khai dự án.

| STT | Module / Chức năng | Phạm vi công việc |
|---|---|---|
| 1 | Authentication (Auth) | Đăng nhập, đăng xuất, xác thực người dùng, phân quyền truy cập và các chức năng xác thực tài khoản. |
| 2 | Vehicle | Phối hợp xử lý logic backend, dữ liệu, validation và các quy tắc nghiệp vụ của module phương tiện. |
| 3 | Utility | Quản lý dịch vụ tiện ích, chỉ số sử dụng và các chức năng liên quan. |
| 4 | Invoice | Quản lý hóa đơn, tạo hóa đơn, trạng thái hóa đơn và các nghiệp vụ liên quan. |
| 5 | Fee Rate | Quản lý mức phí, đơn giá và thời gian áp dụng các loại phí. |
| 6 | Billing | Xử lý nghiệp vụ tính phí, tổng hợp chi phí và quy trình thanh toán/lập hóa đơn. |
| 7 | Testing | Xây dựng, bổ sung và duy trì các bài kiểm thử Unit Test và Feature Test; kiểm tra các luồng nghiệp vụ quan trọng. |
| 8 | CI/CD | Thiết lập và duy trì GitHub Actions, kiểm tra tự động, xây dựng Docker Image và quy trình triển khai liên quan. |

## 3. Quy ước phối hợp

- Mỗi người chịu trách nhiệm chính đối với các module được phân công.
- Khi thay đổi một module, cần kiểm tra các module có liên quan để tránh ảnh hưởng đến nghiệp vụ chung.
- Đối với chức năng có liên kết giữa nhiều module, hai thành viên cần trao đổi trước khi thay đổi cấu trúc dữ liệu, API hoặc quy tắc nghiệp vụ.
- Các thay đổi cần được kiểm tra trước khi merge vào nhánh `main`.
- Các bài kiểm thử và CI cần được duy trì để hạn chế lỗi phát sinh sau khi tích hợp.

### Phối hợp riêng đối với module Vehicle

Do module Vehicle liên quan đến cả quản lý cư dân/căn hộ và xử lý dữ liệu backend, phạm vi được phân chia như sau:

- **Nguyễn Hải Đăng:** Phụ trách các chức năng quản lý phương tiện ở góc độ cư dân, căn hộ và giao diện người dùng.
- **Nguyễn Văn Quyết:** Phụ trách logic backend, validation, dữ liệu và kiểm thử nghiệp vụ liên quan đến phương tiện.

Hai thành viên cần thống nhất trước khi thay đổi các luồng thêm, sửa, xóa phương tiện hoặc liên kết phương tiện với cư dân/căn hộ.

---

## 4. Tổng kết phân công

| Thành viên | Nhóm công việc chính |
|---|---|
| Nguyễn Hải Đăng | Ticket, Notification, Building, Apartment, Resident Dashboard, Resident Account, Vehicle |
| Nguyễn Văn Quyết | Authentication, Vehicle, Utility, Invoice, Fee Rate, Billing, Testing, CI/CD |

**Nguyên tắc chung:** Phân công theo module để xác định người chịu trách nhiệm chính, nhưng vẫn phối hợp khi có thay đổi ảnh hưởng đến các chức năng liên quan.