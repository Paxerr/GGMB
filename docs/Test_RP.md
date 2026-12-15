# TESTS_DOCUMENTATION.md

## 1. Mục đích

Thư mục `tests/` chứa các bài kiểm thử tự động của GGMB. Mục tiêu là kiểm tra những hành vi quan trọng của hệ thống, đặc biệt là:

- Đăng nhập, xác thực và phân quyền.
- Quản lý tài khoản, cư dân, tòa nhà và căn hộ.
- Quản lý phương tiện và biểu phí.
- Ghi chỉ số điện, nước và lập hóa đơn.
- Tiếp nhận, xử lý và nghiệm thu yêu cầu.
- Gửi thông báo và kiểm soát phạm vi người nhận.
- Các quy tắc xử lý dữ liệu trong DTO và Service.

Test giúp phát hiện lỗi khi thay đổi nghiệp vụ, hạn chế việc một chức năng sửa xong nhưng làm hỏng chức năng khác.

## 2. Cấu trúc thư mục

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

### 2.1. Feature Test

Feature Test kiểm tra một chức năng hoặc luồng nghiệp vụ thông qua ứng dụng Laravel.

Ví dụ:

1. Tạo người dùng có vai trò MANAGER.
2. Đăng nhập bằng người dùng đó.
3. Gửi HTTP request đến `/residents`.
4. Kiểm tra response.
5. Kiểm tra dữ liệu trong database.

Feature Test thường kiểm tra sự phối hợp giữa nhiều thành phần:

- Route.
- Middleware.
- Controller.
- Form Request.
- Service.
- Model.
- Database.
- Response trả về cho giao diện.

Đây là nhóm test quan trọng để xác nhận nghiệp vụ thực tế.

### 2.2. Unit Test

Unit Test kiểm tra một thành phần nhỏ, độc lập, chẳng hạn:

- Hàm tính toán.
- Hàm chuẩn hóa dữ liệu.
- Hàm chuyển mã trạng thái thành nhãn hiển thị.
- Hàm tạo DTO từ dữ liệu đầu vào.

Unit Test thường không cần chạy toàn bộ HTTP request hoặc truy cập database thật.

### 2.3. TestCase.php

`tests/TestCase.php` kế thừa TestCase mặc định của Laravel.

Đây là lớp cơ sở để các Feature Test sử dụng môi trường kiểm thử của ứng dụng.

Hiện tại file này không bổ sung logic riêng.

## 3. Giải thích từng file Feature Test

### 3.1. AuthAndAccountTest.php

Kiểm tra xác thực và quản lý tài khoản nhân sự.

Các nhóm nghiệp vụ:

- Người chưa đăng nhập bị chuyển đến trang đăng nhập khi truy cập trang cần bảo vệ.
- Đăng nhập đúng mật khẩu thành công.
- Sai mật khẩu hoặc tài khoản bị khóa không thể đăng nhập.
- RESIDENT và TECHNICIAN không được truy cập trang quản lý tài khoản.
- MANAGER không được truy cập nhầm vào cổng cư dân hoặc cổng kỹ thuật.
- MANAGER tạo và cập nhật tài khoản SUPPORT, TECHNICIAN.
- Không cho phép tạo hoặc chuyển tài khoản nhân sự thành RESIDENT thông qua chức năng quản lý tài khoản.
- Đặt lại mật khẩu qua Email.
- Không để lộ OTP demo trong môi trường production.
- Không cho phép hạ quyền hoặc khóa MANAGER cuối cùng đang hoạt động.

Ý nghĩa: kiểm tra cả khả năng sử dụng chức năng lẫn giới hạn quyền truy cập.

### 3.2. BuildingAndApartmentTest.php

Kiểm tra quản lý cơ sở vật chất.

Các nhóm nghiệp vụ:

- Tạo tòa nhà.
- Tạo tầng thuộc tòa nhà.
- Tạo căn hộ thuộc tầng.
- Hiển thị cư dân đang sinh sống tại căn hộ.
- Không hiển thị cư dân đã rời căn hộ trong danh sách cư dân hiện tại.
- Sinh mã căn hộ theo tiền tố của tòa nhà.

Ý nghĩa: đảm bảo quan hệ Tòa nhà → Tầng → Căn hộ được tạo và hiển thị đúng.

### 3.3. PortalTest.php

Kiểm tra cổng thông tin dành cho cư dân và một số giới hạn truy cập liên quan đến cổng kỹ thuật.

Các nhóm nghiệp vụ được kiểm tra:

- Một cư dân có thể liên kết với nhiều căn hộ.
- Hiển thị thông tin các căn hộ cư dân đang sinh sống.
- Cư dân gửi xác nhận thanh toán hóa đơn.
- Hiển thị thông báo theo tầng và theo căn hộ.
- Hiển thị yêu cầu của các căn hộ mà cư dân có quyền truy cập.
- Lọc yêu cầu theo căn hộ.
- Kiểm soát quyền truy cập của người dùng thuộc vai trò khác.

Ý nghĩa: đảm bảo dữ liệu trên cổng cư dân được giới hạn theo quan hệ cư trú, không chỉ dựa vào việc người dùng đã đăng nhập.

### 3.4. ResidentTest.php

Kiểm tra nghiệp vụ quản lý cư dân.

Các nhóm nghiệp vụ:

- Tiếp nhận cư dân vào nhiều căn hộ.
- Cư dân rời một căn hộ nhưng vẫn còn quan hệ cư trú tại căn hộ khác.
- Chuyển trạng thái cư trú phải chọn ít nhất một căn hộ phù hợp.
- Không cho phép tạo cư dân khi thiếu mật khẩu bắt buộc.
- Tài khoản bị khóa không tự động được mở khóa khi xử lý trạng thái cư trú.
- Đồng bộ phương tiện khi căn hộ không còn cư dân phù hợp.
- Bỏ chọn toàn bộ căn hộ khi cập nhật cư dân.
- Kiểm tra ApartmentId đầu vào.
- Không tạo bản ghi liên kết cư trú trùng khi cư dân quay lại căn hộ cũ.

Ý nghĩa: đây là nhóm test quan trọng vì dữ liệu cư dân liên quan trực tiếp đến căn hộ, phương tiện, hóa đơn, yêu cầu và quyền truy cập cổng cư dân.

### 3.5. TicketAndNotificationTest.php

Kiểm tra yêu cầu hỗ trợ và thông báo.

**Nhóm yêu cầu:**

- Phân công nhân viên xử lý.
- Chuyển trạng thái yêu cầu.
- Phản hồi trong quá trình xử lý.
- Nghiệm thu và đóng yêu cầu.
- Không cho SUPPORT tự nghiệm thu.
- Không cho chuyển thẳng yêu cầu sang CLOSED khi chưa qua bước nghiệm thu theo quy tắc.
- Cư dân chỉ tạo yêu cầu cho căn hộ có quyền truy cập.
- Tệp đính kèm được lưu ở vùng private.
- Ngăn người không có quyền tải tệp.
- Ngăn tải tệp khi cư dân đã ngừng cư trú hoặc tài khoản bị khóa.

**Nhóm thông báo:**

- Gửi thông báo theo phạm vi được chọn.
- Tính đúng số lượng người nhận.
- Thông báo ALL chỉ gửi đến nhóm cư dân đang cư trú ACTIVE theo quy tắc hiện tại.
- Không tạo người nhận trùng lặp.

Ý nghĩa: kiểm tra cả vòng đời yêu cầu và việc phân phối dữ liệu đến đúng người dùng.

### 3.6. UtilityAndInvoiceTest.php

Kiểm tra điện nước và hóa đơn. Đây là nhóm test có nhiều quy tắc nghiệp vụ quan trọng.

**Nhóm chỉ số điện nước:**

- Nhập chỉ số mới.
- Nhập bổ sung kỳ trước.
- Kiểm tra chỉ số mới không nhỏ hơn chỉ số cũ.
- Sắp xếp chỉ số đúng thứ tự thời gian, kể cả khi qua năm mới.
- Không cho kỹ thuật viên tự sửa các giá trị chỉ số cũ thông qua request.
- Chỉ cho phép loại phí điện/nước hợp lệ.
- Không cho phép cập nhật chỉ số khi hóa đơn đã thanh toán hoặc đang đối soát.

**Nhóm đồng bộ hóa đơn:**

- Khi chỉ số thay đổi, hóa đơn chưa thanh toán được cập nhật theo dữ liệu mới.
- Không thay đổi hóa đơn đã thanh toán.
- Không tính các khoản phí không được chọn.
- Không tin số lượng và đơn giá do client gửi lên.
- Lấy số lượng và đơn giá phù hợp từ database và biểu phí.
- Kiểm tra phí cố định theo tháng.
- Cho phép mức tiêu thụ bằng 0 trong trường hợp phù hợp.
- Ngăn lập lại hóa đơn đã bị hủy theo quy tắc hiện tại.

**Nhóm kỳ hóa đơn:**

- Chuẩn hóa định dạng kỳ `MM/YYYY` và `YYYY-MM`.
- Sắp xếp hóa đơn theo năm/tháng thực tế.
- Phát hiện dữ liệu trùng kỳ trong migration.
- Kiểm tra ràng buộc chống tạo hóa đơn trùng.

Ý nghĩa: bảo vệ tính chính xác của dữ liệu tài chính, tránh sai tiền hoặc thay đổi dữ liệu đã thanh toán.

### 3.7. VehicleAndFeeRateTest.php

Kiểm tra phương tiện và biểu phí.

**Nhóm phương tiện:**

- Đăng ký phương tiện.
- Hủy phương tiện.
- Từ chối loại phương tiện không hợp lệ.
- Kiểm tra loại phí tương ứng với phương tiện.
- Tính phí gửi xe ở giao diện preview phải khớp với backend.
- Không gộp nhầm xe điện, xe đạp và xe máy.

**Nhóm biểu phí:**

- Tạo loại phí.
- Bật/tắt trạng thái loại phí.
- Hiển thị đúng đơn vị và trạng thái.
- Kiểm tra khoảng thời gian hiệu lực.
- Ngăn các mức giá bị chồng lấn thời gian hiệu lực.

Ý nghĩa: đảm bảo phí phương tiện được xác định thống nhất giữa giao diện và server.

## 4. Giải thích từng file Unit Test

### 4.1. MeterReadingDtoTest.php

Kiểm tra `MeterReadingDTO`.

Nội dung chính:

- Tạo dữ liệu đầu vào giả lập cho Form Request.
- Gọi `MeterReadingDTO::fromFirstTimeRequest()`.
- Kiểm tra ApartmentId, FeeTypeId, BillingPeriod.
- Kiểm tra PreviousReading và CurrentReading.
- Kiểm tra Consumption được tính đúng.
- Kiểm tra RecordedByUserId.

Ví dụ:

```php
$consumption = $currentReading - $previousReading;
```

Nếu chỉ số cũ là 100 và chỉ số mới là 155 thì tiêu thụ là 55.

Test sử dụng Data Provider để kiểm tra nhiều bộ dữ liệu khác nhau mà không phải viết nhiều test giống nhau.

### 4.2. TicketServiceTest.php

Kiểm tra một số hàm độc lập trong `TicketService`.

Các nội dung:

- Chuẩn hóa danh mục yêu cầu.
- Chuyển các cách viết tiếng Việt hoặc chữ thường về mã chuẩn.
- Giá trị không hợp lệ được đưa về OTHER.
- Chuyển mã trạng thái sang nhãn tiếng Việt.
- Chuyển mã danh mục sang nhãn hiển thị.

Test sử dụng Mock cho `NotificationService` để không cần chạy logic gửi thông báo thật.

## 5. Các thành phần quan trọng trong cú pháp test

### 5.1. RefreshDatabase

```php
use Illuminate\Foundation\Testing\RefreshDatabase;

class ResidentTest extends TestCase
{
    use RefreshDatabase;
}
```

Laravel làm mới database phục vụ test để các bài kiểm thử không làm bẩn dữ liệu của nhau.

Trong cấu hình hiện tại, PHPUnit sử dụng SQLite in-memory.

### 5.2. Factory

```php
$manager = User::factory()->create([
    'Role' => 'MANAGER',
    'Status' => 'ACTIVE',
    'IsDeleted' => false,
]);
```

Factory tạo dữ liệu mẫu phục vụ kiểm thử.

Dự án có các Factory trong `database/factories/`, ví dụ UserFactory, ApartmentFactory, TicketFactory, InvoiceFactory.

Lưu ý: UserFactory mặc định tạo tài khoản MANAGER. Khi viết test cho vai trò khác, cần khai báo Role rõ ràng hoặc sử dụng state tương ứng.

### 5.3. actingAs()

```php
$this->actingAs($manager)->get('/accounts');
```

Giả lập người dùng đã đăng nhập để kiểm tra quyền truy cập.

### 5.4. HTTP Request

Một số phương thức thường dùng:

```php
$this->get('/residents');

$this->post('/residents', $data);

$this->put('/residents/1', $data);

$this->patch('/residents/1/status', $data);

$this->delete('/apartments/1');
```

Các phương thức này mô phỏng request từ trình duyệt hoặc client đến ứng dụng.

### 5.5. Các assertion quan trọng

```php
$response->assertStatus(200);
```

Kiểm tra HTTP status code.

```php
$response->assertRedirect('/login');
```

Kiểm tra chuyển hướng.

```php
$response->assertSee('Thông tin cư dân');
```

Kiểm tra nội dung xuất hiện trong response.

```php
$response->assertDontSee('Cư dân đã rời');
```

Kiểm tra nội dung không được xuất hiện.

```php
$response->assertSessionHasErrors(['Role']);
```

Kiểm tra lỗi validation trong session.

```php
$response->assertJson(['success' => true]);
```

Kiểm tra dữ liệu JSON.

```php
$this->assertDatabaseHas('User', [
    'Role' => 'RESIDENT',
]);
```

Kiểm tra bản ghi tồn tại trong database.

```php
$this->assertDatabaseMissing('Invoice', [
    'InvoiceId' => 100,
]);
```

Kiểm tra bản ghi không tồn tại.

```php
$this->assertSame('ACTIVE', $user->fresh()->Status);
```

`fresh()` lấy lại dữ liệu mới nhất từ database trước khi so sánh.

### 5.6. Arrange – Act – Assert

Nên chia test thành ba bước:

- Arrange: chuẩn bị dữ liệu và trạng thái ban đầu.
- Act: thực hiện hành động cần kiểm tra.
- Assert: xác nhận kết quả.

Ví dụ:

```php
public function test_manager_can_create_building(): void
{
    // Arrange
    $manager = User::factory()->create([
        'Role' => 'MANAGER',
        'Status' => 'ACTIVE',
        'IsDeleted' => false,
    ]);

    // Act
    $response = $this->actingAs($manager)
        ->postJson('/buildings', [
            'BuildingName' => 'Tòa A',
            'Address' => 'Hà Nội',
        ]);

    // Assert
    $response->assertStatus(200)
        ->assertJson(['success' => true]);

    $this->assertDatabaseHas('Building', [
        'BuildingName' => 'Tòa A',
    ]);
}
```

## 6. Cách chạy test

Chạy toàn bộ test:

```bash
php artisan test
```

Chạy gọn:

```bash
php artisan test --compact
```

Chạy riêng Feature:

```bash
php artisan test tests/Feature
```

Chạy riêng Unit:

```bash
php artisan test tests/Unit
```

Chạy một file:

```bash
php artisan test tests/Feature/ResidentTest.php
```

Chạy một test cụ thể:

```bash
php artisan test --filter=test_quan_ly_tiep_nhan_cu_dan_o_nhieu_can_ho_cung_luc
```

Kiểm tra định dạng PHP sau khi sửa code:

```bash
vendor/bin/pint --dirty --format agent
```

## 7. Quy trình viết thêm test khi sửa chức năng

Khi sửa một nghiệp vụ, nên thực hiện:

1. Xác định chức năng và các module liên quan.
2. Xác định dữ liệu đầu vào và điều kiện hợp lệ.
3. Xác định vai trò nào được phép thực hiện.
4. Kiểm tra trường hợp thành công.
5. Kiểm tra trường hợp bị từ chối.
6. Kiểm tra dữ liệu database sau thao tác.
7. Kiểm tra tác động đến các module liên quan.
8. Chạy test của file liên quan.
9. Chạy toàn bộ test trước khi hoàn thành.

Ví dụ: sửa chức năng cư dân rời căn hộ thì không chỉ kiểm tra trạng thái cư dân. Cần xem xét thêm:

- Quan hệ ApartmentResident.
- Trạng thái căn hộ.
- Phương tiện gắn với căn hộ.
- Quyền truy cập Portal.
- Yêu cầu và hóa đơn liên quan.
- Các trang danh sách, chi tiết và chỉnh sửa cư dân.

## 8. Phạm vi và giới hạn hiện tại

Các test hiện tại đã bao phủ nhiều quy tắc nghiệp vụ quan trọng. Tuy nhiên, không nên hiểu rằng toàn bộ hệ thống đã được kiểm thử tuyệt đối.

Một số lưu ý:

- Test chạy trên SQLite in-memory, không thay thế việc kiểm tra tương thích với database thực tế đang triển khai.
- Feature Test kiểm tra response và database nhưng không thay thế kiểm thử trực tiếp toàn bộ giao diện trình duyệt.
- Test hiện có chưa chứng minh mọi tình huống đồng thời trong production đều an toàn. Ví dụ, test chống tạo hóa đơn trùng cần được phân biệt giữa hai request tuần tự và tình huống cạnh tranh thực sự.
- Cần kiểm tra thủ công các luồng tích hợp với Email, lưu trữ file, Docker và cấu hình môi trường thực tế.

## 9. Kết luận

Thư mục `tests/` của GGMB được chia thành hai nhóm:

- Feature: kiểm tra chức năng và luồng nghiệp vụ xuyên suốt ứng dụng.
- Unit: kiểm tra logic độc lập trong DTO và Service.

Khi phát triển tiếp, nên ưu tiên bổ sung test cho các quy tắc ảnh hưởng đến dữ liệu quan trọng, phân quyền, trạng thái và tài chính. Không cần tạo test cho mọi dòng code nếu không đem lại giá trị kiểm tra thực tế.