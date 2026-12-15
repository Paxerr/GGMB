# GGMB – Hệ thống quản lý chung cư

<p align="center">
  <strong>GGMB Residence Management System</strong>
  <br>
  Hệ thống quản lý và vận hành chung cư trên nền tảng Web
</p>

<p align="center">
  <a href="https://github.com/Paxerr/GGMB/actions/workflows/ci.yml">
    <img src="https://github.com/Paxerr/GGMB/actions/workflows/ci.yml/badge.svg" alt="CI Status">
  </a>
  <img src="https://img.shields.io/badge/PHP-8.5-777BB4?logo=php&logoColor=white" alt="PHP 8.5">
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/badge/Database-MySQL%208-4479A1?logo=mysql&logoColor=white" alt="MySQL 8">
  <img src="https://img.shields.io/badge/Frontend-Blade%20%7C%20Tailwind-06B6D4?logo=tailwindcss&logoColor=white" alt="Blade and Tailwind">
  <img src="https://img.shields.io/badge/Docker-Supported-2496ED?logo=docker&logoColor=white" alt="Docker">
</p>

## 1. Giới thiệu

**GGMB (GGMB Residence Management System)** là hệ thống quản lý chung cư được xây dựng nhằm hỗ trợ Ban quản lý, nhân viên hỗ trợ, nhân viên kỹ thuật và cư dân trong việc quản lý, vận hành và theo dõi các hoạt động của chung cư.

Hệ thống tập trung số hóa các nghiệp vụ thường ngày như:
- Quản lý tòa nhà, tầng và căn hộ.
- Quản lý cư dân và phương tiện.
- Quản lý điện, nước và chỉ số tiêu thụ.
- Quản lý biểu phí và lập hóa đơn.
- Theo dõi thanh toán và công nợ.
- Tiếp nhận, phân công và xử lý yêu cầu hỗ trợ.
- Gửi thông báo đến các nhóm cư dân.
- Cung cấp cổng thao tác riêng cho cư dân và nhân viên kỹ thuật.

GGMB được phát triển theo hướng tập trung vào tính nhất quán của dữ liệu, kiểm soát quyền truy cập và liên kết nghiệp vụ giữa các phân hệ.

**Repository:** https://github.com/Paxerr/GGMB

## 2. Chức năng hệ thống

### 2.1. Quản lý tòa nhà và tầng

- Quản lý danh sách tòa nhà.
- Quản lý tầng thuộc từng tòa nhà.
- Tạo nhanh nhiều căn hộ khi thêm tầng.
- Sinh mã căn hộ theo tiền tố của tòa nhà.
- Lọc và chuyển đổi tòa nhà để xem danh sách tầng.
- Bảo vệ dữ liệu tầng khi vẫn còn căn hộ đang hoạt động.

### 2.2. Quản lý căn hộ

- Thêm, sửa và theo dõi thông tin căn hộ.
- Quản lý diện tích căn hộ.
- Quản lý trạng thái căn hộ.
- Liên kết căn hộ với cư dân.
- Theo dõi phương tiện thuộc căn hộ.
- Xem thông tin chi tiết thông qua Drawer.
- Kiểm soát việc chuyển trạng thái căn hộ theo tình trạng cư trú và công nợ.

Các trạng thái căn hộ được sử dụng trong nghiệp vụ gồm:
- `VACANT`: Trống.
- `OCCUPIED`: Đang ở.
- `SUSPENDED`: Ngừng hoạt động.

Việc chuyển trạng thái được kiểm tra ở cả hai chiều. Ví dụ, căn hộ không thể chuyển sang `OCCUPIED` nếu chưa có cư dân đang cư trú hợp lệ; không thể chuyển sang trạng thái trống khi vẫn còn cư dân `ACTIVE`.

### 2.3. Quản lý cư dân

- Quản lý thông tin cư dân.
- Thêm cư dân vào căn hộ.
- Chuyển hoặc gỡ cư dân khỏi căn hộ.
- Cập nhật trạng thái cư trú.
- Đồng bộ dữ liệu cư trú với phương tiện thuộc căn hộ.
- Bảo toàn trạng thái khóa tài khoản khi thay đổi thông tin cư trú.

Hệ thống phân biệt hai khái niệm:

| Trường dữ liệu | Ý nghĩa |
|---|---|
| `User.Status` | Trạng thái tài khoản đăng nhập |
| `ApartmentResident.Status` | Trạng thái cư trú tại căn hộ |

Việc cư dân rời căn hộ không đồng nghĩa với việc tài khoản bị mở khóa hoặc thay đổi trạng thái tùy tiện.

### 2.4. Quản lý phương tiện

- Đăng ký phương tiện cho căn hộ.
- Chỉnh sửa thông tin phương tiện.
- Xem chi tiết phương tiện.
- Hủy đăng ký phương tiện.
- Tìm kiếm theo biển số.
- Lọc theo loại phương tiện và căn hộ.
- Thống kê số lượng phương tiện.

Các loại phương tiện chuẩn:
- `MOTORBIKE`: Xe máy.
- `CAR`: Ô tô.
- `ELECTRIC_BIKE`: Xe máy điện.
- `BICYCLE`: Xe đạp.

Danh mục phương tiện có thể mở rộng thông qua cấu hình loại phí gửi xe `FeeType` với mã `PARKING_*`.

Hệ thống phân biệt mã loại phương tiện (`VehicleType`) với mã loại phí (`FeeType.Code`), đồng thời có cơ chế ánh xạ giữa hai loại mã này.

### 2.5. Quản lý điện, nước

- Quản lý danh mục phí điện và nước.
- Ghi chỉ số tiêu thụ theo căn hộ và kỳ thanh toán.
- Hỗ trợ nhân viên kỹ thuật ghi chỉ số tại hiện trường.
- Theo dõi chỉ số trước, chỉ số hiện tại và lượng tiêu thụ.
- Kiểm tra chỉ số mới không thấp hơn chỉ số cũ.
- Chỉnh sửa chỉ số khi được phép.
- Kiểm soát việc điều chỉnh chỉ số khi hóa đơn đã thanh toán.
- Hỗ trợ sắp xếp và so sánh kỳ theo thời gian thực tế.

Các loại phí đo đếm được giới hạn theo danh mục điện/nước đang hoạt động, tránh sử dụng nhầm loại phí không phù hợp.

### 2.6. Quản lý biểu phí

- Quản lý loại phí.
- Cấu hình đơn vị tính và phương pháp tính.
- Quản lý đơn giá theo thời gian hiệu lực.
- Kích hoạt hoặc ngừng áp dụng loại phí.
- Kiểm tra khoảng thời gian hiệu lực để tránh chồng lấn.
- Áp dụng đúng đơn giá theo kỳ thanh toán.

Biểu phí là nguồn dữ liệu quan trọng cho quá trình lập hóa đơn.

Đối với phí gửi xe, các loại phí có tiền tố `PARKING_` được liên kết với danh mục phương tiện.

### 2.7. Quản lý hóa đơn và thanh toán

- Lập hóa đơn theo căn hộ và kỳ thanh toán.
- Tự động tính số lượng và thành tiền dựa trên dữ liệu nghiệp vụ.
- Áp dụng đơn giá theo kỳ thanh toán.
- Tổng hợp phí sinh hoạt và các khoản phí liên quan.
- Theo dõi trạng thái hóa đơn.
- Xác nhận thu tiền.
- Từ chối xác nhận thanh toán.
- Hủy hóa đơn theo quy tắc nghiệp vụ.
- Đồng bộ công nợ khi có thay đổi hợp lệ về chỉ số.

Các trạng thái hóa đơn được sử dụng trong hệ thống gồm:

| Mã trạng thái | Ý nghĩa |
|---|---|
| `PENDING` | Chờ xử lý |
| `UNPAID` | Chưa thanh toán |
| `OVERDUE` | Quá hạn |
| `RECONCILING` | Đang đối soát |
| `PAID` | Đã thanh toán |
| `CANCELLED` | Đã hủy |

Một số quy tắc dữ liệu quan trọng:
- Mỗi căn hộ chỉ có một hóa đơn trong một kỳ thanh toán.
- Hóa đơn đã hủy vẫn được tính là bản ghi đã tồn tại trong kỳ.
- Không tự tạo hóa đơn với chỉ số điện/nước bị thiếu.
- Không tin tưởng số lượng hoặc đơn giá do trình duyệt gửi lên; backend tự xác định dữ liệu tính tiền.
- Không cho phép chỉnh sửa chỉ số làm thay đổi hóa đơn đã thanh toán.

### 2.8. Quản lý yêu cầu hỗ trợ (Ticket)

- Tiếp nhận yêu cầu từ cư dân và nhân viên.
- Phân loại yêu cầu.
- Theo dõi trạng thái xử lý.
- Phân công nhân viên phụ trách.
- Trao đổi phản hồi.
- Đính kèm tệp.
- Hiển thị yêu cầu theo dạng Kanban.
- Kéo thả yêu cầu giữa các trạng thái.
- Xác minh kết quả xử lý theo quyền được cấp.

Các trạng thái Ticket:

| Mã trạng thái | Ý nghĩa |
|---|---|
| `WAITING` | Chờ xử lý |
| `ASSIGNED` | Đã giao |
| `PROCESSING` | Đang xử lý |
| `RESOLVED` | Đã xử lý |
| `CLOSED` | Đã đóng |
| `CANCELLED` | Đã hủy |

Việc chuyển trạng thái được kiểm tra ở backend. Nhân viên không thể bỏ qua bước nghiệm thu để tự ý đóng yêu cầu.

### 2.9. Quản lý thông báo

- Tạo và chỉnh sửa thông báo.
- Xác định nhóm người nhận.
- Theo dõi thông báo của từng người dùng.
- Hỗ trợ phạm vi gửi thông báo `ALL`.
- Loại bỏ người nhận trùng lặp.
- Chỉ gửi thông báo `ALL` đến các tài khoản cư dân đang hoạt động và có quan hệ cư trú `ACTIVE`.

### 2.10. Quản lý tài khoản nhân sự

- Tạo tài khoản nhân viên.
- Chỉnh sửa thông tin.
- Phân quyền.
- Khóa và mở khóa tài khoản.
- Kiểm soát trạng thái tài khoản.
- Bảo vệ tài khoản Quản lý cuối cùng.

Hệ thống sử dụng transaction và khóa dữ liệu phù hợp để ngăn việc hạ quyền hoặc khóa tài khoản `MANAGER` cuối cùng còn hoạt động.

### 2.11. Cổng cư dân (Resident Portal)

Cư dân đăng nhập vào cổng riêng để:
- Xem thông tin tổng quan.
- Theo dõi hóa đơn.
- Theo dõi tình trạng thanh toán.
- Gửi và theo dõi yêu cầu hỗ trợ.
- Phản hồi yêu cầu hỗ trợ.
- Xem thông báo.
- Cập nhật hồ sơ cá nhân.
- Thực hiện các thao tác liên quan đến căn hộ đang có quyền cư trú.

Các thao tác dữ liệu đều được kiểm tra quyền sở hữu và quan hệ cư trú ở phía server.

### 2.12. Cổng kỹ thuật viên (Technician Portal)

Nhân viên kỹ thuật có thể:
- Xem danh sách công việc.
- Xem chi tiết yêu cầu được giao.
- Phản hồi yêu cầu.
- Cập nhật tiến độ.
- Hoàn thành công việc.
- Gửi minh chứng khi cần.
- Ghi chỉ số điện và nước.
- Lọc theo tòa nhà, tầng và loại chỉ số.
- Theo dõi trạng thái ghi chỉ số.

## 3. Vai trò và phân quyền

GGMB tổ chức các khu vực chức năng dựa trên vai trò tài khoản.

| Vai trò | Mã | Phạm vi chính |
|---|---|---|
| Quản lý | `MANAGER` | Quản trị và giám sát các phân hệ |
| Nhân viên hỗ trợ | `SUPPORT` | Nghiệp vụ quản trị được cấp quyền, xử lý yêu cầu và hỗ trợ |
| Nhân viên kỹ thuật | `TECHNICIAN` | Công việc kỹ thuật và ghi chỉ số |
| Cư dân | `RESIDENT` | Cổng cư dân và các dữ liệu thuộc phạm vi cư trú |

Một số nguyên tắc phân quyền:
- Các route được bảo vệ bằng middleware `auth` và `role`.
- Quản lý tài khoản nhân sự chỉ dành cho `MANAGER`.
- Nghiệm thu Ticket được giới hạn cho `MANAGER`.
- Kỹ thuật viên chỉ truy cập cổng kỹ thuật.
- Cư dân chỉ truy cập cổng cư dân.
- Backend tiếp tục kiểm tra quyền và dữ liệu ngay cả khi giao diện đã ẩn thao tác.

## 4. Kiến trúc và tổ chức source code

GGMB sử dụng kiến trúc Laravel theo hướng tách biệt trách nhiệm giữa giao diện, xử lý HTTP, nghiệp vụ và dữ liệu.

### 4.1. Luồng xử lý tổng quát

```text
Browser
   |
   v
Routes (routes/web.php)
   |
   v
Authentication / Role Middleware
   |
   v
Controller
   |
   +------ Form Request (Validation / Authorization)
   |
   v
Service (Business Logic)
   |
   +------ DTO (Data Transfer Object)
   |
   v
Eloquent Model
   |
   v
Database
   |
   v
Response (Blade / JSON / Redirect)
```

### 4.2. Cấu trúc thư mục

```text
GGMB/
├── app/
│   ├── Console/
│   │   └── Commands/
│   ├── DTOs/
│   ├── Exceptions/
│   ├── Http/
│   │   ├── Controllers/
│   │   ├── Middleware/
│   │   └── Requests/
│   ├── Models/
│   ├── Providers/
│   ├── Services/
│   └── Support/
│
├── bootstrap/
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
│
├── docs/
├── public/
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
│       ├── accounts/
│       ├── apartments/
│       ├── auth/
│       ├── buildings/
│       ├── fee-rates/
│       ├── invoices/
│       ├── notifications/
│       ├── portal/
│       ├── residents/
│       ├── tech/
│       ├── tickets/
│       ├── utilities/
│       └── vehicles/
│
├── routes/
│   └── web.php
│
├── tests/
│   ├── Feature/
│   └── Unit/
│
├── .github/
│   └── workflows/
│       ├── ci.yml
│       └── cd.yml
│
├── Dockerfile
├── docker-compose.yml
├── composer.json
├── package.json
└── README.md
```

### 4.3. Trách nhiệm các thành phần chính

| Thành phần | Trách nhiệm |
|---|---|
| `Controllers` | Nhận HTTP request, điều phối xử lý và trả response |
| `Requests` | Validate dữ liệu và kiểm tra quyền ở cấp request |
| `Services` | Xử lý nghiệp vụ, quy tắc dữ liệu và transaction |
| `DTOs` | Chuẩn hóa dữ liệu truyền giữa các tầng |
| `Models` | Đại diện dữ liệu và quan hệ Eloquent |
| `Middleware` | Xác thực và kiểm soát quyền truy cập |
| `Support` | Các lớp hỗ trợ dùng chung, ví dụ chuẩn hóa kỳ thanh toán |
| `Views` | Giao diện Blade, HTML và JavaScript tương tác |
| `Migrations` | Quản lý cấu trúc database |
| `Seeders` | Khởi tạo dữ liệu mẫu |
| `Tests` | Kiểm thử nghiệp vụ và các thành phần riêng lẻ |

## 5. Công nghệ sử dụng

### Backend
- PHP 8.5 (môi trường Docker và CI).
- Laravel 13.
- Laravel Eloquent ORM.
- Laravel Form Request.
- Laravel Middleware.
- PHPUnit 12.
- Laravel Pint.

### Frontend
- Blade Template Engine.
- Tailwind CSS 4.
- Vite 8.
- JavaScript.
- AJAX / Fetch API cho các tương tác cần cập nhật một phần giao diện.

### Database
- MySQL 8.0 cho môi trường Docker.
- SQLite được sử dụng trong cấu hình kiểm thử.

### Infrastructure & CI/CD
- Docker.
- Docker Compose.
- GitHub Actions.
- GitHub Container Registry (GHCR).

## 6. Cơ sở dữ liệu và quy tắc dữ liệu

Dự án sử dụng các nhóm dữ liệu chính:

| Nhóm | Các thực thể tiêu biểu |
|---|---|
| Tài khoản | `User` |
| Cấu trúc chung cư | `Building`, `Floor`, `Apartment` |
| Quan hệ cư trú | `ApartmentResident` |
| Phương tiện | `Vehicle` |
| Biểu phí | `FeeType`, `FeeRate` |
| Điện nước | `MeterReading` |
| Hóa đơn | `Invoice`, `InvoiceItem` |
| Yêu cầu hỗ trợ | `Ticket`, `TicketAssignment`, `TicketResponse`, `TicketAttachment` |
| Thông báo | `Notification`, `NotificationTarget`, `NotificationRecipient` |

Một số nguyên tắc dữ liệu quan trọng:

- Dữ liệu cư trú được quản lý qua quan hệ giữa người dùng và căn hộ.
- Trạng thái tài khoản không đồng nhất với trạng thái cư trú.
- Mã phương tiện không đồng nhất với mã loại phí gửi xe.
- Kỳ thanh toán được chuẩn hóa để so sánh và sắp xếp theo thời gian.
- Số lượng và đơn giá lập hóa đơn được xác định từ dữ liệu phía server.
- Một căn hộ không được tạo nhiều hóa đơn cùng kỳ, kể cả khi hóa đơn cũ đã bị hủy.
- Dữ liệu tài chính không bị tự động xóa hoặc gộp khi phát hiện trùng kỳ chuẩn hóa.

Tài liệu phân tích và thiết kế cơ sở dữ liệu được lưu trong thư mục `docs/`.

## 7. Cài đặt và chạy dự án

### 7.1. Yêu cầu môi trường

- PHP >= 8.3.
- Composer.
- Node.js 20 trở lên.
- NPM.
- Database SQLite hoặc MySQL 8.
- Git.

Nếu chạy bằng Docker:
- Docker Engine / Docker Desktop.
- Docker Compose.

### 7.2. Clone repository

```bash
git clone https://github.com/Paxerr/GGMB.git

cd GGMB
```

### 7.3. Cài đặt dependencies

```bash
composer install

npm install
```

### 7.4. Cấu hình môi trường

Tạo file `.env` từ `.env.example`:

```bash
cp .env.example .env
```

Trên Windows CMD có thể dùng:

```cmd
copy .env.example .env
```

Tạo application key:

```bash
php artisan key:generate
```

### 7.5. Cấu hình database

**Phương án A – SQLite**

Có thể sử dụng SQLite cho môi trường phát triển:

```env
DB_CONNECTION=sqlite
```

Tạo file database nếu chưa tồn tại:

```bash
touch database/database.sqlite
```

Trên Windows có thể tự tạo file `database/database.sqlite` trong thư mục dự án.

**Phương án B – MySQL**

Cấu hình các biến trong `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ggmb
DB_USERNAME=root
DB_PASSWORD=your_password
```

Tạo database `ggmb` trước khi chạy migration.

### 7.6. Khởi tạo database

Chạy migration:

```bash
php artisan migrate
```

Nếu muốn khởi tạo thêm dữ liệu mẫu:

```bash
php artisan db:seed
```

Hoặc chạy migration và seeder cùng lúc:

```bash
php artisan migrate --seed
```

**Lưu ý:** Seeder chỉ phục vụ khởi tạo dữ liệu. Không cần chạy `--seed` mỗi lần khởi động dự án hoặc mỗi lần cập nhật source. Không sử dụng seeder một cách tùy tiện trên database production đang chứa dữ liệu thật.

### 7.7. Build frontend

Chạy môi trường phát triển:

```bash
npm run dev
```

Hoặc build tài nguyên frontend:

```bash
npm run build
```

### 7.8. Khởi động Laravel

```bash
php artisan serve
```

Truy cập:

```text
http://127.0.0.1:8000
```

## 8. Chạy bằng Docker

Dự án cung cấp `Dockerfile` và `docker-compose.yml`.

### 8.1. Cấu hình biến môi trường

Tạo `.env` và thiết lập các giá trị cần thiết:

```env
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:your-generated-key
APP_URL=https://your-domain.example

DB_PASSWORD=your_strong_database_password
MYSQL_ROOT_PASSWORD=your_strong_root_password

MAIL_MAILER=smtp
MAIL_HOST=your_smtp_host
MAIL_PORT=587
MAIL_USERNAME=your_mail_username
MAIL_PASSWORD=your_mail_password
MAIL_FROM_ADDRESS=noreply@example.com
MAIL_FROM_NAME=GGMB
```

Không commit file `.env` hoặc thông tin bí mật lên GitHub.

### 8.2. Build và khởi động

```bash
docker compose up -d --build
```

Kiểm tra trạng thái:

```bash
docker compose ps
```

Theo dõi log:

```bash
docker compose logs -f app
```

### 8.3. Chạy migration

Sau khi database đã sẵn sàng:

```bash
docker compose exec app php artisan migrate --force
```

Các service hiện có:
- `app`: Laravel chạy trên Apache.
- `db`: MySQL 8.0.
- `scheduler`: Laravel Scheduler.

Database được bind vào `127.0.0.1:3306` thay vì công khai trên mọi interface. Dữ liệu database và storage được lưu bằng Docker volumes.

## 9. Kiểm thử

Dự án sử dụng PHPUnit và Laravel Testing Framework.

Thư mục kiểm thử:

```text
tests/
├── Feature/
│   ├── AuthAndAccountTest.php
│   ├── BuildingAndApartmentTest.php
│   ├── PortalTest.php
│   ├── ResidentTest.php
│   ├── TicketAndNotificationTest.php
│   ├── UtilityAndInvoiceTest.php
│   └── VehicleAndFeeRateTest.php
│
├── Unit/
│   ├── MeterReadingDtoTest.php
│   └── TicketServiceTest.php
│
└── TestCase.php
```

### 9.1. Feature Tests

Kiểm tra các luồng nghiệp vụ thông qua HTTP request và tương tác database:

- Xác thực và quản lý tài khoản.
- Phân quyền.
- Quản lý tòa nhà và căn hộ.
- Quản lý cư dân.
- Cổng cư dân và cổng kỹ thuật.
- Yêu cầu hỗ trợ và thông báo.
- Ghi chỉ số điện nước.
- Lập hóa đơn và thanh toán.
- Quản lý phương tiện và biểu phí.

### 9.2. Unit Tests

Kiểm tra các thành phần độc lập:

- Tính toán dữ liệu chỉ số điện nước trong `MeterReadingDTO`.
- Chuẩn hóa danh mục và trạng thái Ticket trong `TicketService`.

### 9.3. Chạy test

Chạy toàn bộ:

```bash
php artisan test
```

Chế độ output gọn:

```bash
php artisan test --compact
```

Chỉ chạy Feature Tests:

```bash
php artisan test tests/Feature
```

Chỉ chạy Unit Tests:

```bash
php artisan test tests/Unit
```

Chạy một file cụ thể:

```bash
php artisan test tests/Feature/VehicleAndFeeRateTest.php
```

Chạy một test theo tên:

```bash
php artisan test --filter=test_quan_ly_dang_ky_va_huy_phuong_tien_thanh_cong
```

Format PHP:

```bash
vendor/bin/pint --dirty --format agent
```

**Lưu ý:** Test hiện sử dụng SQLite `:memory:` theo cấu hình PHPUnit. Kết quả test không thay thế việc kiểm thử trên MySQL production, kiểm thử trình duyệt thực tế hoặc kiểm tra tích hợp SMTP và Docker.

Theo báo cáo UI/HTTP ngày 15/12/2026, lần kiểm thử được ghi nhận đạt **73 tests passed, 395 assertions**. Đây là kết quả tại thời điểm báo cáo, không phải cam kết rằng mọi commit mới đều có cùng kết quả.

## 10. CI/CD với GitHub Actions

Dự án sử dụng hai workflow riêng:

### 10.1. CI – Kiểm tra chất lượng code

File:

```text
.github/workflows/ci.yml
```

Workflow được kích hoạt khi:
- Push lên `main`.
- Push lên `quyet`.
- Tạo Pull Request vào `main`.

Các bước chính:
1. Checkout source code.
2. Thiết lập PHP 8.5.
3. Cài dependencies Composer.
4. Thiết lập Node.js 20.
5. Chạy `npm ci`.
6. Build frontend bằng Vite.
7. Chuẩn bị môi trường test.
8. Kiểm tra cú pháp PHP.
9. Chạy Unit Tests và Feature Tests.

### 10.2. CD – Build và Push Docker Image

File:

```text
.github/workflows/cd.yml
```

Workflow chạy khi:
- Push lên `main`.
- Chạy thủ công bằng `workflow_dispatch`.

Các bước:
1. Cài đặt môi trường PHP.
2. Chạy PHPUnit trước khi build.
3. Thiết lập Docker Buildx.
4. Đăng nhập GitHub Container Registry.
5. Build Docker image.
6. Push image lên GHCR.

Image được xuất bản theo hai tag:

```text
ghcr.io/paxerr/ggmb:latest
ghcr.io/paxerr/ggmb:<commit-sha>
```

**Lưu ý quan trọng:** Workflow CD hiện tại thực hiện kiểm thử, build và push Docker image lên GHCR. Workflow này **chưa tự động triển khai ứng dụng lên VPS/server**.

## 11. Tài liệu dự án

Các tài liệu chi tiết được lưu trong thư mục `docs/`.

| Tài liệu | Nội dung |
|---|---|
| `docs/CHANGELOG.md` | Các thay đổi và nội dung dự kiến phát triển |
| `docs/CHANGELOG_NGHIEP_VU.md` | Nhật ký thay đổi nghiệp vụ và hệ thống |
| `docs/COMPREHENSIVE_FIX_REPORT.md` | Báo cáo rà soát và sửa lỗi nghiệp vụ, dữ liệu, bảo mật và hạ tầng |
| `docs/UI_HTTP_AUDIT_REPORT.md` | Báo cáo rà soát UI/UX, dropdown, modal, scroll, HTTP/AJAX và autosave |
| `docs/GGMB_Project_Proposal.docx` | Tài liệu đề xuất dự án |
| `docs/Báo cáo phân tích thiết kế dự án.docx` | Báo cáo phân tích và thiết kế |
| `docs/Bao_Cao_Thiet_Ke_CSDL_GGMB (1).docx` | Báo cáo thiết kế cơ sở dữ liệu |

Ngoài ra:
- `tests/` chứa mã kiểm thử tự động.
- `AGENTS.md` chứa hướng dẫn và quy ước làm việc với source code.

## 12. Định hướng phát triển

Các nội dung cần được xem xét tiếp tục phát triển dựa trên backlog và tình trạng tích hợp thực tế:

- Hoàn thiện luồng đối soát thanh toán và xác nhận thanh toán.
- Tích hợp cổng thanh toán trực tuyến.
- Bổ sung kiểm thử trình duyệt end-to-end cho các luồng UI quan trọng.
- Hoàn thiện giám sát và thông báo lỗi khi vận hành.
- Xem xét tự động triển khai lên VPS sau khi hoàn thiện quy trình bảo mật và kiểm soát release.

Các mục trên là định hướng phát triển, không được hiểu là chức năng đã hoàn thành.

## 13. Nguyên tắc phát triển

Khi mở rộng hoặc sửa đổi GGMB, cần tuân thủ:

1. Ưu tiên xử lý nghiệp vụ trong Service, không đặt toàn bộ logic vào Controller hoặc Blade.
2. Validate dữ liệu ở backend bằng Form Request.
3. Kiểm tra quyền ở server, không chỉ ẩn nút trên giao diện.
4. Dùng transaction cho các thao tác thay đổi nhiều nhóm dữ liệu liên quan.
5. Không tin tưởng dữ liệu tính tiền do client gửi lên.
6. Không dùng fallback giả để thay thế dữ liệu database bị thiếu.
7. Khi sửa một nghiệp vụ, kiểm tra các module có liên quan và các giao diện đang sử dụng dữ liệu đó.
8. Khi sửa UI, kiểm tra responsive, modal, dropdown, scroll, validation và phản hồi HTTP.
9. Viết hoặc cập nhật Feature Test cho các thay đổi nghiệp vụ quan trọng.
10. Không đưa secret, mật khẩu hoặc dữ liệu cá nhân thật vào repository.

## 14. License

Thông tin giấy phép của dự án cần được xác nhận theo chính sách phát hành của repository trước khi sử dụng hoặc phân phối lại.