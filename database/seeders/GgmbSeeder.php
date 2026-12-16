<?php

namespace Database\Seeders;

use App\Models\Apartment;
use App\Models\ApartmentResident;
use App\Models\Building;
use App\Models\FeeRate;
use App\Models\FeeType;
use App\Models\Floor;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\MeterReading;
use App\Models\Notification;
use App\Models\NotificationRecipient;
use App\Models\NotificationTarget;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketAttachment;
use App\Models\TicketResponse;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class GgmbSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new \RuntimeException('Không được phép chạy GgmbSeeder (truncate dữ liệu mẫu) trên môi trường production.');
        }

        Schema::disableForeignKeyConstraints();

        try {
            $this->truncateAllTables();
            $this->seedAll();
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    private function truncateAllTables(): void
    {
        NotificationRecipient::truncate();
        NotificationTarget::truncate();
        Notification::truncate();
        TicketAttachment::truncate();
        TicketResponse::truncate();
        TicketAssignment::truncate();
        Ticket::truncate();
        InvoiceItem::truncate();
        Invoice::truncate();
        MeterReading::truncate();
        FeeRate::truncate();
        FeeType::truncate();
        Vehicle::truncate();
        ApartmentResident::truncate();
        User::truncate();
        Apartment::truncate();
        Floor::truncate();
        Building::truncate();
    }

    private function seedAll(): void
    {
        $now = now();
        $defaultPassword = Hash::make('password123');

        // ==========================================
        // 1. TÒA NHÀ (Building) - 2 Tòa
        // ==========================================
        Building::insert([
            [
                'BuildingId' => 1,
                'BuildingName' => 'GGMB Residence · Tòa A',
                'IsDeleted' => false,
                'CreatedAt' => $now->copy()->subYears(2),
            ],
            [
                'BuildingId' => 2,
                'BuildingName' => 'GGMB Residence · Tòa B',
                'IsDeleted' => false,
                'CreatedAt' => $now->copy()->subYears(2),
            ],
        ]);

        // ==========================================
        // 2. TẦNG (Floor) - Mỗi Tòa 5 Tầng
        // ==========================================
        $floors = [];
        $floorId = 1;
        for ($b = 1; $b <= 2; $b++) {
            for ($f = 1; $f <= 5; $f++) {
                $floors[] = [
                    'FloorId' => $floorId++,
                    'BuildingId' => $b,
                    'FloorNumber' => $f,
                    'IsDeleted' => false,
                    'CreatedAt' => $now->copy()->subYears(2),
                ];
            }
        }
        Floor::insert($floors);

        // ==========================================
        // 3. CĂN HỘ (Apartment) - 80 Căn Hộ (Status chuẩn: OCCUPIED, VACANT, SUSPENDED)
        // ==========================================
        $apartments = [];
        $apartmentById = [];
        $aptId = 1;

        // Tòa A: 40 căn (ID 1..40, FloorId 1..5)
        for ($f = 1; $f <= 5; $f++) {
            for ($num = 1; $num <= 8; $num++) {
                $aptNum = sprintf('%02d%02d', $f, $num);
                $status = 'OCCUPIED';
                if (in_array($aptId, [30, 31, 32, 35, 36, 37, 38], true)) {
                    $status = 'VACANT';
                } elseif (in_array($aptId, [33, 34, 39, 40], true)) {
                    $status = 'SUSPENDED';
                }

                $areaValue = match ($num) {
                    1, 2 => 68.5,
                    3, 4 => 85.0,
                    5, 6 => 105.2,
                    7 => 48.0,
                    8 => 120.0,
                };
                $layoutDesc = match ($num) {
                    1, 2 => '68.5m² · 2PN 2WC · Ban công Đông Nam',
                    3, 4 => '85.0m² · 2PN+1 2WC · Hướng Nam thoáng mát',
                    5, 6 => '105.2m² · 3PN 2WC · Căn góc view hồ',
                    7 => '48.0m² · 1PN 1WC · Studio cao cấp',
                    8 => '120.0m² · 3PN 3WC · Căn góc view nội khu',
                };

                $row = [
                    'ApartmentId' => $aptId,
                    'FloorId' => $f,
                    'ApartmentNumber' => $aptNum,
                    'Area' => $areaValue,
                    'Status' => $status,
                    'Description' => "Căn hộ Tòa A, Tầng $f, Số $aptNum ({$layoutDesc})",
                    'IsDeleted' => false,
                    'CreatedAt' => $now->copy()->subYears(2),
                ];
                $apartments[] = $row;
                $apartmentById[$aptId] = $row;
                $aptId++;
            }
        }

        // Tòa B: 40 căn (ID 41..80, FloorId 6..10)
        for ($f = 1; $f <= 5; $f++) {
            for ($num = 1; $num <= 8; $num++) {
                $floorDbId = 5 + $f;
                $aptNum = sprintf('B%02d%02d', $f, $num);
                $status = ($aptId >= 41 && $aptId <= 50) ? 'OCCUPIED' : 'VACANT';
                if ($f === 5 && $num >= 6) {
                    $status = 'SUSPENDED';
                }

                $areaValue = match ($num) {
                    1, 2 => 72.0,
                    3, 4 => 90.5,
                    5, 6 => 65.0,
                    default => 52.0,
                };
                $layoutDesc = match ($num) {
                    1, 2 => '72.0m² · 2PN 2WC · Ban công hướng mát',
                    3, 4 => '90.5m² · 3PN 2WC · Căn sáng tự nhiên',
                    5, 6 => '65.0m² · 2PN 1WC · Thiết kế hiện đại',
                    default => '52.0m² · 1PN+1 1WC · Tối ưu công năng',
                };

                $row = [
                    'ApartmentId' => $aptId,
                    'FloorId' => $floorDbId,
                    'ApartmentNumber' => $aptNum,
                    'Area' => $areaValue,
                    'Status' => $status,
                    'Description' => "Căn hộ Tòa B, Tầng $f, Số $aptNum ({$layoutDesc})",
                    'IsDeleted' => false,
                    'CreatedAt' => $now->copy()->subYears(2),
                ];
                $apartments[] = $row;
                $apartmentById[$aptId] = $row;
                $aptId++;
            }
        }
        Apartment::insert($apartments);

        // ==========================================
        // 4. NGƯỜI DÙNG & NHÂN SỰ (User) - Duy nhất Phone/Email/CCCD/UserName
        // ==========================================
        $users = [
            ['UserId' => 1, 'UserName' => 'manager01', 'FullName' => 'Nguyễn Minh Quản lý', 'Phone' => '0901000001', 'Email' => 'manager01@ggmb.example', 'CitizenId' => '001085001111', 'Role' => 'MANAGER', 'Department' => 'Ban quản lý', 'Status' => 'ACTIVE'],
            ['UserId' => 2, 'UserName' => 'support01', 'FullName' => 'Trần Thu Hỗ trợ', 'Phone' => '0902000002', 'Email' => 'support01@ggmb.example', 'CitizenId' => '001088002222', 'Role' => 'SUPPORT', 'Department' => 'Chăm sóc cư dân', 'Status' => 'ACTIVE'],
            ['UserId' => 3, 'UserName' => 'support02', 'FullName' => 'Lê Anh Hỗ trợ', 'Phone' => '0903000003', 'Email' => 'support02@ggmb.example', 'CitizenId' => '001090003333', 'Role' => 'SUPPORT', 'Department' => 'Chăm sóc cư dân', 'Status' => 'ACTIVE'],
            ['UserId' => 4, 'UserName' => 'support03', 'FullName' => 'Phạm Hà Hỗ trợ', 'Phone' => '0904000004', 'Email' => 'support03@ggmb.example', 'CitizenId' => '001092004444', 'Role' => 'SUPPORT', 'Department' => 'Chăm sóc cư dân', 'Status' => 'ACTIVE'],
            ['UserId' => 5, 'UserName' => 'tech01', 'FullName' => 'Nguyễn Văn Kỹ thuật', 'Phone' => '0905000005', 'Email' => 'tech01@ggmb.example', 'CitizenId' => '001083005555', 'Role' => 'TECHNICIAN', 'Department' => 'Kỹ thuật', 'Status' => 'ACTIVE'],
            ['UserId' => 6, 'UserName' => 'tech02', 'FullName' => 'Đỗ Quốc Kỹ thuật', 'Phone' => '0906000006', 'Email' => 'tech02@ggmb.example', 'CitizenId' => '001086006666', 'Role' => 'TECHNICIAN', 'Department' => 'Kỹ thuật', 'Status' => 'ACTIVE'],
            ['UserId' => 7, 'UserName' => 'tech03', 'FullName' => 'Vũ Hoàng Kỹ thuật', 'Phone' => '0907000007', 'Email' => 'tech03@ggmb.example', 'CitizenId' => '001089007777', 'Role' => 'TECHNICIAN', 'Department' => 'Kỹ thuật', 'Status' => 'ACTIVE'],
            ['UserId' => 8, 'UserName' => 'support04', 'FullName' => 'Bùi Đức Hỗ trợ', 'Phone' => '0908000008', 'Email' => 'support04@ggmb.example', 'CitizenId' => '001091008888', 'Role' => 'SUPPORT', 'Department' => 'Chăm sóc cư dân', 'Status' => 'ACTIVE'],
            ['UserId' => 9, 'UserName' => 'tech04', 'FullName' => 'Phan Nam Kỹ thuật', 'Phone' => '0909000009', 'Email' => 'tech04@ggmb.example', 'CitizenId' => '001093009999', 'Role' => 'TECHNICIAN', 'Department' => 'Kỹ thuật', 'Status' => 'ACTIVE'],
        ];

        $residentProfiles = [
            ['name' => 'Nguyễn An', 'phone' => '0910000010', 'email' => 'nguyenan123@ggmb.example', 'cccd' => '079000000010', 'status' => 'ACTIVE'],
            ['name' => 'Trần Thái Bình', 'phone' => '0912111222', 'email' => 'binh.tran@ggmb.example', 'cccd' => '001090112233', 'status' => 'ACTIVE'],
            ['name' => 'Lê Khánh Chi', 'phone' => '0983222333', 'email' => 'khanhchi.le@ggmb.example', 'cccd' => '031192334455', 'status' => 'ACTIVE'],
            ['name' => 'Phạm Tiến Dũng', 'phone' => '0974333444', 'email' => 'tiendung.pham@ggmb.example', 'cccd' => '001088445566', 'status' => 'ACTIVE'],
            ['name' => 'Hoàng Trường Giang', 'phone' => '0965444555', 'email' => 'giang.hoang@ggmb.example', 'cccd' => '038094556677', 'status' => 'ACTIVE'],
            ['name' => 'Vũ Thị Thanh Hà', 'phone' => '0906555666', 'email' => 'thanhha.vu@ggmb.example', 'cccd' => '001195667788', 'status' => 'ACTIVE'],
            ['name' => 'Đặng Quang Huy', 'phone' => '0937666777', 'email' => 'quanghuy.dang@ggmb.example', 'cccd' => '079089778899', 'status' => 'ACTIVE'],
            ['name' => 'Bùi Mai Lan', 'phone' => '0988777888', 'email' => 'mailan.bui@ggmb.example', 'cccd' => '001193889900', 'status' => 'ACTIVE'],
            ['name' => 'Đỗ Nhật Minh', 'phone' => '0919888999', 'email' => 'nhatminh.do@ggmb.example', 'cccd' => '024091990011', 'status' => 'ACTIVE'],
            ['name' => 'Phan Hoài Nam', 'phone' => '0901999000', 'email' => 'hoainam.phan@ggmb.example', 'cccd' => '048087001122', 'status' => 'ACTIVE'],
            ['name' => 'Nguyễn Hoàng Oanh', 'phone' => '0982000111', 'email' => 'hoangoanh.nguyen@ggmb.example', 'cccd' => '001196112233', 'status' => 'ACTIVE'],
            ['name' => 'Trần Hồng Phúc', 'phone' => '0973111222', 'email' => 'hongphuc.tran@ggmb.example', 'cccd' => '036092223344', 'status' => 'ACTIVE'],
            ['name' => 'Lê Minh Quân', 'phone' => '0964222333', 'email' => 'minhquan.le@ggmb.example', 'cccd' => '001089334455', 'status' => 'ACTIVE'],
            ['name' => 'Phạm Thu Trang', 'phone' => '0905333444', 'email' => 'thutrang.pham@ggmb.example', 'cccd' => '001197445566', 'status' => 'ACTIVE'],
            ['name' => 'Hoàng Anh Tú', 'phone' => '0936444555', 'email' => 'anhtu.hoang@ggmb.example', 'cccd' => '079093556677', 'status' => 'ACTIVE'],
            ['name' => 'Vũ Hải An', 'phone' => '0987555666', 'email' => 'haian.vu@ggmb.example', 'cccd' => '001094667788', 'status' => 'ACTIVE'],
            ['name' => 'Đặng Trọng Bình', 'phone' => '0918666777', 'email' => 'trongbinh.dang@ggmb.example', 'cccd' => '048086778899', 'status' => 'ACTIVE'],
            ['name' => 'Bùi Quỳnh Chi', 'phone' => '0909777888', 'email' => 'quynhchi.bui@ggmb.example', 'cccd' => '001198889900', 'status' => 'ACTIVE'],
            ['name' => 'Đỗ Việt Dũng', 'phone' => '0981888999', 'email' => 'vietdung.do@ggmb.example', 'cccd' => '001085990011', 'status' => 'LOCKED'], // Khóa do nợ phí quá hạn, vẫn cư trú ACTIVE
            ['name' => 'Phan Hương Giang', 'phone' => '0972999000', 'email' => 'huonggiang.phan@ggmb.example', 'cccd' => '031194001122', 'status' => 'ACTIVE'],
            ['name' => 'Nguyễn Mạnh Hà', 'phone' => '0963000111', 'email' => 'manhha.nguyen@ggmb.example', 'cccd' => '001090112244', 'status' => 'ACTIVE'],
            ['name' => 'Trần Gia Huy', 'phone' => '0904111222', 'email' => 'giahuy.tran@ggmb.example', 'cccd' => '079095223344', 'status' => 'ACTIVE'],
            ['name' => 'Lê Phương Lan', 'phone' => '0935222333', 'email' => 'phuonglan.le@ggmb.example', 'cccd' => '001191334455', 'status' => 'ACTIVE'],
            ['name' => 'Phạm Quang Minh', 'phone' => '0986333444', 'email' => 'quangminh.pham@ggmb.example', 'cccd' => '038088445566', 'status' => 'ACTIVE'],
            ['name' => 'Hoàng Phương Nam', 'phone' => '0917444555', 'email' => 'phuongnam.hoang@ggmb.example', 'cccd' => '001092556677', 'status' => 'ACTIVE'],
            ['name' => 'Vũ Kiều Oanh', 'phone' => '0908555666', 'email' => 'kieuoanh.vu@ggmb.example', 'cccd' => '001195667799', 'status' => 'ACTIVE'],
            ['name' => 'Đặng Vĩnh Phúc', 'phone' => '0979666777', 'email' => 'vinhphuc.dang@ggmb.example', 'cccd' => '079089778800', 'status' => 'ACTIVE'],
            ['name' => 'Bùi Minh Quân', 'phone' => '0961777888', 'email' => 'minhquan.bui@ggmb.example', 'cccd' => '001093889900', 'status' => 'ACTIVE'],
            ['name' => 'Đỗ Huyền Trang', 'phone' => '0902888991', 'email' => 'huyentrang.do@ggmb.example', 'cccd' => '001197990011', 'status' => 'ACTIVE'],
            ['name' => 'Phan Cẩm Tú', 'phone' => '0933999000', 'email' => 'camtu.phan@ggmb.example', 'cccd' => '048196001122', 'status' => 'INACTIVE'], // Đã chuyển đi
            // 10 cư dân Tòa B (UserId 40..49 -> ApartmentId 41..50)
            ['name' => 'Ngô Bảo Châu', 'phone' => '0984111222', 'email' => 'baochau.ngo@ggmb.example', 'cccd' => '001092113355', 'status' => 'ACTIVE'],
            ['name' => 'Dương Thùy Linh', 'phone' => '0975222333', 'email' => 'thuylinh.duong@ggmb.example', 'cccd' => '001194224466', 'status' => 'ACTIVE'],
            ['name' => 'Lý Quốc Tuấn', 'phone' => '0966333444', 'email' => 'quoctuan.ly@ggmb.example', 'cccd' => '079090335577', 'status' => 'ACTIVE'],
            ['name' => 'Hồ Ngọc Mai', 'phone' => '0907444555', 'email' => 'ngocmai.ho@ggmb.example', 'cccd' => '001198446688', 'status' => 'ACTIVE'],
            ['name' => 'Tạ Quang Khải', 'phone' => '0938555666', 'email' => 'quangkhai.ta@ggmb.example', 'cccd' => '031087557799', 'status' => 'ACTIVE'],
            ['name' => 'Đoàn Thị Thơm', 'phone' => '0989666777', 'email' => 'thithom.doan@ggmb.example', 'cccd' => '036195668800', 'status' => 'ACTIVE'],
            ['name' => 'Vương Đình Huệ', 'phone' => '0911777888', 'email' => 'dinhhue.vuong@ggmb.example', 'cccd' => '001089779911', 'status' => 'ACTIVE'],
            ['name' => 'Đinh Tiến Đạt', 'phone' => '0902888999', 'email' => 'tiendat.dinh@ggmb.example', 'cccd' => '079093880022', 'status' => 'ACTIVE'],
            ['name' => 'Lưu Thị Bích', 'phone' => '0973999000', 'email' => 'thibich.luu@ggmb.example', 'cccd' => '001192991133', 'status' => 'ACTIVE'],
            ['name' => 'Chu Văn An', 'phone' => '0964000111', 'email' => 'vanan.chu@ggmb.example', 'cccd' => '001084002244', 'status' => 'ACTIVE'],
            // Thành viên gia đình căn hộ 0102
            ['name' => 'Hoàng Minh Đức', 'phone' => '0968112233', 'email' => 'minhduc.hoang@ggmb.example', 'cccd' => '001095112299', 'status' => 'ACTIVE'],
        ];

        foreach ($residentProfiles as $idx => $profile) {
            $num = $idx + 1;
            $users[] = [
                'UserId' => 10 + $idx,
                'UserName' => sprintf('resident%02d', $num),
                'FullName' => $profile['name'],
                'Phone' => $profile['phone'],
                'Email' => $profile['email'],
                'CitizenId' => $profile['cccd'],
                'Role' => 'RESIDENT',
                'Department' => null,
                'Status' => $profile['status'],
            ];
        }

        // Tài khoản demo ngắn gọn để đăng nhập nhanh
        $users[] = [
            'UserId' => 90,
            'UserName' => 'manager',
            'FullName' => 'Nguyễn Văn Quản Lý',
            'Phone' => '0901234567',
            'Email' => 'manager@ggmb.example',
            'CitizenId' => '001080123456',
            'Role' => 'MANAGER',
            'Department' => 'Ban quản lý',
            'Status' => 'ACTIVE',
        ];
        $users[] = [
            'UserId' => 91,
            'UserName' => 'resident',
            'FullName' => 'Trần Thị Cư Dân',
            'Phone' => '0912345678',
            'Email' => 'resident@ggmb.example',
            'CitizenId' => '079090123456',
            'Role' => 'RESIDENT',
            'Department' => null,
            'Status' => 'ACTIVE',
        ];
        $users[] = [
            'UserId' => 92,
            'UserName' => 'tech',
            'FullName' => 'Lê Kỹ Thuật Viên',
            'Phone' => '0923456789',
            'Email' => 'tech@ggmb.example',
            'CitizenId' => '001085654321',
            'Role' => 'TECHNICIAN',
            'Department' => 'Kỹ thuật',
            'Status' => 'ACTIVE',
        ];

        foreach ($users as &$u) {
            $u['PasswordHash'] = $defaultPassword;
            $u['IsDeleted'] = false;
            $u['CreatedAt'] = $now->copy()->subYear();
        }
        unset($u);
        User::insert($users);

        // ==========================================
        // 5. CƯ TRÚ (ApartmentResident) - Nhất quán với Apartment.Status & User.Status
        // ==========================================
        $residents = [];
        $resId = 1;

        // Căn hộ 0101 (ApartmentId 1): Nguyễn An (10) + Trần Thị Cư Dân (91) cùng hộ gia đình
        $residents[] = [
            'ApartmentResidentId' => $resId++,
            'ApartmentId' => 1,
            'UserId' => 10,
            'StartDate' => $now->copy()->subMonths(18)->toDateString(),
            'EndDate' => null,
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
            'CreatedAt' => $now->copy()->subMonths(18),
        ];
        $residents[] = [
            'ApartmentResidentId' => $resId++,
            'ApartmentId' => 1,
            'UserId' => 91,
            'StartDate' => $now->copy()->subMonths(12)->toDateString(),
            'EndDate' => null,
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
            'CreatedAt' => $now->copy()->subMonths(12),
        ];

        // Căn hộ 0102 (ApartmentId 2): Trần Thái Bình (11) + Hoàng Minh Đức (50) cùng hộ gia đình
        $residents[] = [
            'ApartmentResidentId' => $resId++,
            'ApartmentId' => 2,
            'UserId' => 11,
            'StartDate' => $now->copy()->subMonths(15)->toDateString(),
            'EndDate' => null,
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
            'CreatedAt' => $now->copy()->subMonths(15),
        ];
        $residents[] = [
            'ApartmentResidentId' => $resId++,
            'ApartmentId' => 2,
            'UserId' => 50,
            'StartDate' => $now->copy()->subMonths(10)->toDateString(),
            'EndDate' => null,
            'Status' => 'ACTIVE',
            'IsDeleted' => false,
            'CreatedAt' => $now->copy()->subMonths(10),
        ];

        // Căn hộ 3..29 (OCCUPIED) và căn hộ 30 (VACANT, resident30 đã rời đi INACTIVE)
        for ($i = 3; $i <= 30; $i++) {
            $userId = 9 + $i; // resident03 (12) -> resident30 (39)
            $isLeft = ($i === 30);
            $monthsAgo = 6 + ($i % 12);

            $residents[] = [
                'ApartmentResidentId' => $resId++,
                'ApartmentId' => $i,
                'UserId' => $userId,
                'StartDate' => $now->copy()->subMonths($monthsAgo)->toDateString(),
                'EndDate' => $isLeft ? $now->copy()->subDays(15)->toDateString() : null,
                'Status' => $isLeft ? 'INACTIVE' : 'ACTIVE',
                'IsDeleted' => false,
                'CreatedAt' => $now->copy()->subMonths($monthsAgo),
            ];
        }

        // Căn hộ Tòa B 41..50 (OCCUPIED) -> UserId 40..49
        for ($k = 0; $k < 10; $k++) {
            $residents[] = [
                'ApartmentResidentId' => $resId++,
                'ApartmentId' => 41 + $k,
                'UserId' => 40 + $k,
                'StartDate' => $now->copy()->subMonths(9)->toDateString(),
                'EndDate' => null,
                'Status' => 'ACTIVE',
                'IsDeleted' => false,
                'CreatedAt' => $now->copy()->subMonths(9),
            ];
        }
        ApartmentResident::insert($residents);

        // ==========================================
        // 6. PHƯƠNG TIỆN (Vehicle) - Chỉ gắn với căn hộ OCCUPIED
        // ==========================================
        $vehiclesList = [
            ['apt' => 1, 'plate' => '29A-10001', 'type' => 'MOTORBIKE'],
            ['apt' => 1, 'plate' => '30H-888.68', 'type' => 'CAR'],
            ['apt' => 2, 'plate' => '29-E1 123.45', 'type' => 'MOTORBIKE'],
            ['apt' => 2, 'plate' => '30F-567.89', 'type' => 'CAR'],
            ['apt' => 3, 'plate' => '29-G1 456.78', 'type' => 'MOTORBIKE'],
            ['apt' => 4, 'plate' => '51K-999.28', 'type' => 'CAR'],
            ['apt' => 4, 'plate' => '29-M1 888.88', 'type' => 'MOTORBIKE'],
            ['apt' => 5, 'plate' => '29-B1 789.01', 'type' => 'MOTORBIKE'],
            ['apt' => 6, 'plate' => '30A-666.88', 'type' => 'CAR'],
            ['apt' => 7, 'plate' => '29-P1 345.67', 'type' => 'MOTORBIKE'],
            ['apt' => 8, 'plate' => '15A-345.67', 'type' => 'CAR'],
            ['apt' => 9, 'plate' => '29-H2 567.89', 'type' => 'MOTORBIKE'],
            ['apt' => 10, 'plate' => '29-M2 222.33', 'type' => 'MOTORBIKE'],
            ['apt' => 11, 'plate' => '30E-456.78', 'type' => 'CAR'],
            ['apt' => 12, 'plate' => '29-K1 890.12', 'type' => 'MOTORBIKE'],
            ['apt' => 13, 'plate' => '43A-678.90', 'type' => 'CAR'],
            ['apt' => 14, 'plate' => '29-D1 234.56', 'type' => 'MOTORBIKE'],
            ['apt' => 15, 'plate' => '29-L5 678.90', 'type' => 'MOTORBIKE'],
            ['apt' => 16, 'plate' => '30G-789.01', 'type' => 'CAR'],
            ['apt' => 17, 'plate' => '29-M3 777.99', 'type' => 'MOTORBIKE'],
            ['apt' => 18, 'plate' => '29-S1 112.23', 'type' => 'MOTORBIKE'],
            ['apt' => 19, 'plate' => '29-T1 334.45', 'type' => 'MOTORBIKE'],
            ['apt' => 20, 'plate' => '51H-123.45', 'type' => 'CAR'],
            ['apt' => 21, 'plate' => '29-X1 556.67', 'type' => 'MOTORBIKE'],
            ['apt' => 22, 'plate' => '29-Y1 778.89', 'type' => 'MOTORBIKE'],
            ['apt' => 23, 'plate' => '30H-999.00', 'type' => 'CAR'],
            ['apt' => 24, 'plate' => '14A-567.89', 'type' => 'CAR'],
            ['apt' => 25, 'plate' => '29-Z1 990.01', 'type' => 'MOTORBIKE'],
            ['apt' => 26, 'plate' => '29-C1 445.56', 'type' => 'MOTORBIKE'],
            ['apt' => 27, 'plate' => '30K-111.22', 'type' => 'CAR'],
            ['apt' => 28, 'plate' => '29-F1 667.78', 'type' => 'MOTORBIKE'],
            ['apt' => 41, 'plate' => '29A-998.89', 'type' => 'CAR'],
            ['apt' => 41, 'plate' => '29-V1 889.90', 'type' => 'MOTORBIKE'],
            ['apt' => 42, 'plate' => '29-N1 112.34', 'type' => 'MOTORBIKE'],
            ['apt' => 43, 'plate' => '30H-444.55', 'type' => 'CAR'],
        ];

        $vehicleCounts = [];
        $vehicles = [];
        foreach ($vehiclesList as $vId => $v) {
            $vehicles[] = [
                'VehicleId' => $vId + 1,
                'ApartmentId' => $v['apt'],
                'LicensePlate' => $v['plate'],
                'VehicleType' => $v['type'],
                'IsDeleted' => false,
                'CreatedAt' => $now->copy()->subMonths(6),
            ];
            $vehicleCounts[$v['apt']][$v['type']] = ($vehicleCounts[$v['apt']][$v['type']] ?? 0) + 1;
        }
        Vehicle::insert($vehicles);

        // ==========================================
        // 7. LOẠI PHÍ (FeeType) & ĐƠN GIÁ (FeeRate)
        // ==========================================
        FeeType::insert([
            ['FeeTypeId' => 1, 'Code' => 'ELECTRIC', 'Name' => 'Điện', 'Description' => 'Điện năng tiêu thụ sinh hoạt theo chỉ số công tơ', 'IsActive' => true],
            ['FeeTypeId' => 2, 'Code' => 'WATER', 'Name' => 'Nước', 'Description' => 'Nước sạch sinh hoạt theo chỉ số đồng hồ', 'IsActive' => true],
            ['FeeTypeId' => 3, 'Code' => 'MANAGEMENT', 'Name' => 'Phí quản lý', 'Description' => 'Phí quản lý vận hành tòa nhà và tiện ích chung', 'IsActive' => true],
            ['FeeTypeId' => 4, 'Code' => 'PARKING_MOTO', 'Name' => 'Gửi xe máy', 'Description' => 'Phí trông giữ phương tiện xe máy theo tháng', 'IsActive' => true],
            ['FeeTypeId' => 5, 'Code' => 'PARKING_CAR', 'Name' => 'Gửi ô tô', 'Description' => 'Phí trông giữ ô tô theo vị trí đỗ cố định hàng tháng', 'IsActive' => true],
            ['FeeTypeId' => 6, 'Code' => 'INTERNET', 'Name' => 'Internet', 'Description' => 'Dịch vụ mạng cáp quang băng thông rộng tòa nhà', 'IsActive' => true],
        ]);

        $effectiveFrom = $now->copy()->subYear()->startOfYear()->toDateString();
        $unitPrices = [
            1 => 3500.00,
            2 => 18000.00,
            3 => 12000.00,
            4 => 100000.00,
            5 => 1200000.00,
            6 => 220000.00,
        ];
        $feeRates = [];
        foreach ($unitPrices as $feeTypeId => $price) {
            $feeRates[] = [
                'FeeRateId' => $feeTypeId,
                'FeeTypeId' => $feeTypeId,
                'UnitPrice' => $price,
                'EffectiveFrom' => $effectiveFrom,
                'EffectiveTo' => null,
                'CreatedAt' => $now->copy()->subYear(),
            ];
        }
        FeeRate::insert($feeRates);

        // ==========================================
        // 8. CHỈ SỐ ĐIỆN NƯỚC (MeterReading) - 3 Kỳ Liên Tiếp (MM/YYYY tương đối với now())
        // ==========================================
        $periodDates = [
            $now->copy()->subMonthsNoOverflow(2)->startOfMonth(),
            $now->copy()->subMonthNoOverflow()->startOfMonth(),
            $now->copy()->startOfMonth(),
        ];
        $periodStrings = array_map(fn ($d): string => $d->format('m/Y'), $periodDates);

        $occupiedAptIds = array_merge(range(1, 29), range(41, 50));
        $techUserIds = [5, 6, 7, 9, 92];
        $readings = [];
        $readingMap = [];
        $readingId = 1;

        foreach ($occupiedAptIds as $idx => $aId) {
            $elecBase = 100 + ($idx * 15);
            $waterBase = 35 + ($idx * 3);

            foreach ($periodDates as $pIdx => $pDate) {
                $pStr = $pDate->format('m/Y');
                $techId = $techUserIds[($idx + $pIdx) % count($techUserIds)];
                $recordedDay = $pDate->copy()->addDays(min(25, 20 + ($idx % 6)));

                $eCons = 38 + (($idx * 7 + $pIdx * 11) % 65);
                $ePrev = $elecBase;
                $eCurr = $ePrev + $eCons;
                $elecBase = $eCurr;

                $wCons = 7 + (($idx * 3 + $pIdx * 2) % 14);
                $wPrev = $waterBase;
                $wCurr = $wPrev + $wCons;
                $waterBase = $wCurr;

                $readings[] = [
                    'MeterReadingId' => $readingId++,
                    'ApartmentId' => $aId,
                    'FeeTypeId' => 1,
                    'RecordedByUserId' => $techId,
                    'BillingPeriod' => $pStr,
                    'PreviousReading' => $ePrev,
                    'CurrentReading' => $eCurr,
                    'Consumption' => $eCons,
                    'RecordedAt' => $recordedDay->copy()->setTime(8, 30),
                ];
                $readingMap[$aId][$pStr][1] = (float) $eCons;

                $readings[] = [
                    'MeterReadingId' => $readingId++,
                    'ApartmentId' => $aId,
                    'FeeTypeId' => 2,
                    'RecordedByUserId' => $techId,
                    'BillingPeriod' => $pStr,
                    'PreviousReading' => $wPrev,
                    'CurrentReading' => $wCurr,
                    'Consumption' => $wCons,
                    'RecordedAt' => $recordedDay->copy()->setTime(8, 35),
                ];
                $readingMap[$aId][$pStr][2] = (float) $wCons;
            }
        }
        MeterReading::insert($readings);

        // ==========================================
        // 9. HÓA ĐƠN & CHI TIẾT (Invoice & InvoiceItem) - Khớp 100% quy tắc server
        // ==========================================
        $invoices = [];
        $invoiceItems = [];
        $invoiceId = 1;
        $itemId = 1;

        // Sinh hóa đơn cho 20 căn hộ (1..20) ở kỳ trước ($periodDates[1]) và kỳ hiện tại ($periodDates[2])
        $prevStatuses = [
            'PAID', 'PAID', 'OVERDUE', 'PAID', 'UNPAID',
            'OVERDUE', 'PAID', 'RECONCILING', 'OVERDUE', 'CANCELLED',
            'PAID', 'PAID', 'UNPAID', 'RECONCILING', 'OVERDUE',
            'PAID', 'PAID', 'OVERDUE', 'UNPAID', 'CANCELLED',
        ];
        $currStatuses = [
            'UNPAID', 'PAID', 'UNPAID', 'RECONCILING', 'UNPAID',
            'PAID', 'UNPAID', 'UNPAID', 'RECONCILING', 'CANCELLED',
            'PAID', 'UNPAID', 'UNPAID', 'PAID', 'UNPAID',
            'PAID', 'UNPAID', 'RECONCILING', 'UNPAID', 'CANCELLED',
        ];

        $invoiceConfigs = [
            ['date' => $periodDates[1], 'statuses' => $prevStatuses],
            ['date' => $periodDates[2], 'statuses' => $currStatuses],
        ];

        foreach ($invoiceConfigs as $cfg) {
            $pDate = $cfg['date'];
            $pStr = $pDate->format('m/Y');
            $createdAt = $pDate->copy()->endOfMonth()->setTime(9, 0);
            if ($createdAt->greaterThan($now)) {
                $createdAt = $pDate->copy()->addDays(2)->setTime(9, 0);
            }

            for ($i = 0; $i < 20; $i++) {
                $aId = $i + 1;
                $status = $cfg['statuses'][$i];
                $aptArea = (float) $apartmentById[$aId]['Area'];
                $motoCount = (float) ($vehicleCounts[$aId]['MOTORBIKE'] ?? 0);
                $carCount = (float) ($vehicleCounts[$aId]['CAR'] ?? 0);

                $lineSpecs = [
                    ['feeTypeId' => 1, 'qty' => $readingMap[$aId][$pStr][1]],
                    ['feeTypeId' => 2, 'qty' => $readingMap[$aId][$pStr][2]],
                    ['feeTypeId' => 3, 'qty' => $aptArea],
                ];
                if ($motoCount > 0) {
                    $lineSpecs[] = ['feeTypeId' => 4, 'qty' => $motoCount];
                }
                if ($carCount > 0) {
                    $lineSpecs[] = ['feeTypeId' => 5, 'qty' => $carCount];
                }
                $lineSpecs[] = ['feeTypeId' => 6, 'qty' => 1.0];

                $totalAmount = 0.0;
                foreach ($lineSpecs as $spec) {
                    $ftId = $spec['feeTypeId'];
                    $qty = $spec['qty'];
                    $price = $unitPrices[$ftId];
                    $amount = round($qty * $price, 2);
                    $totalAmount += $amount;

                    $invoiceItems[] = [
                        'InvoiceItemId' => $itemId++,
                        'InvoiceId' => $invoiceId,
                        'FeeTypeId' => $ftId,
                        'FeeRateId' => $ftId,
                        'Quantity' => $qty,
                        'UnitPrice' => $price,
                        'Amount' => $amount,
                    ];
                }

                $dueDate = $status === 'OVERDUE'
                    ? $now->copy()->subDays(5 + ($i % 10))->toDateString()
                    : $now->copy()->addDays(10 + ($i % 5))->toDateString();

                $paymentType = null;
                $paidAt = null;
                if ($status === 'PAID') {
                    $paymentType = ($i % 2 === 0) ? 'CASH' : 'TRANSFER';
                    $paidAt = $createdAt->copy()->addDays(2);
                } elseif ($status === 'RECONCILING') {
                    $paymentType = 'TRANSFER';
                }

                $invoices[] = [
                    'InvoiceId' => $invoiceId,
                    'ApartmentId' => $aId,
                    'BillingPeriod' => $pStr,
                    'TotalAmount' => round($totalAmount, 2),
                    'DueDate' => $dueDate,
                    'Status' => $status,
                    'PaymentType' => $paymentType,
                    'PaidAt' => $paidAt,
                    'CreatedByUserId' => 1,
                    'CreatedAt' => $createdAt,
                    'UpdatedAt' => $paidAt,
                ];
                $invoiceId++;
            }
        }
        Invoice::insert($invoices);
        InvoiceItem::insert($invoiceItems);

        // ==========================================
        // 10. PHIẾU YÊU CẦU HỖ TRỢ (Ticket, Assignment, Response, Attachment)
        // ==========================================
        $subjectMap = [
            'ACCOUNT' => [
                'Không xem được thông báo phí trên ứng dụng',
                'Quên mật khẩu cổng cư dân xin hỗ trợ reset',
                'Cập nhật số điện thoại nhận thông báo biến động phí',
                'Yêu cầu cấp lại mã QR thanh toán cá nhân',
                'Đăng nhập báo tài khoản đang bị khóa cần kiểm tra',
            ],
            'VEHICLE' => [
                'Đăng ký thẻ xe máy mới cho người nhà',
                'Báo mất thẻ từ gửi xe máy xin cấp lại thẻ mới',
                'Đăng ký vị trí đỗ ô tô cố định tầng hầm B1',
                'Biển số xe trên hệ thống hiển thị sai 1 ký tự',
                'Xe lạ đỗ chắn lối ra vào khu vực gửi xe',
            ],
            'TECHNICAL' => [
                'Đèn hành lang tầng 1 không sáng',
                'Vòi nước khu vực bếp bị rò rỉ nước liên tục',
                'Áp lực nước sinh hoạt yếu vào khung giờ cao điểm',
                'Cửa kính ban công bị kẹt khó đóng mở',
                'Thang máy số 2 phát ra tiếng kêu lạ ở tầng 4',
            ],
            'BILLING' => [
                'Đối chiếu tiền điện kỳ '.$periodStrings[1],
                'Thắc mắc khoản phí dịch vụ quản lý căn hộ tháng trước',
                'Đã chuyển khoản ngân hàng nhưng hóa đơn chưa cập nhật',
                'Yêu cầu xuất hóa đơn VAT điện tử cho công ty',
                'Chỉ số nước chênh lệch nhiều so với thực tế sử dụng',
            ],
            'COMPLAINT' => [
                'Phản ánh tiếng ồn sau 22 giờ từ căn hộ tầng trên',
                'Hành lang có rác sinh hoạt để ngoài cửa gây mất vệ sinh',
                'Khói thuốc lá bay qua khe cửa ảnh hưởng trẻ nhỏ',
                'Nuôi thú cưng không rọ mõm ở khu vực thang máy',
                'Nhà hàng xóm khoan đục tường trong giờ nghỉ trưa',
            ],
            'OTHER' => [
                'Đăng ký mượn sảnh sinh hoạt cộng đồng để họp nhóm',
                'Xin cấp phép thi công sửa chữa nội thất căn hộ',
                'Nhờ bảo vệ nhận bưu phẩm kích thước lớn',
                'Hỏi lịch phun thuốc diệt muỗi định kỳ toàn tòa nhà',
                'Ý kiến đóng góp cải tạo khu vui chơi trẻ em ngoài trời',
            ],
        ];

        $categories = ['ACCOUNT', 'VEHICLE', 'TECHNICAL', 'BILLING', 'COMPLAINT', 'OTHER'];
        $ticketStatuses = ['WAITING', 'ASSIGNED', 'PROCESSING', 'RESOLVED', 'CLOSED', 'CANCELLED'];
        $techStaff = [5, 6, 7, 9];
        $supportStaff = [2, 3, 4, 8];

        $tickets = [];
        $assignments = [];
        $responses = [];
        $attachments = [];
        $assignId = 1;
        $respId = 1;
        $attId = 1;

        for ($i = 1; $i <= 60; $i++) {
            $aptId = (($i - 1) % 29) + 1;
            $userNum = 9 + $aptId; // cư dân đang ở căn $aptId (10..38)
            $cat = $categories[($i - 1) % count($categories)];
            $st = $ticketStatuses[($i - 1) % count($ticketStatuses)];

            if ($i === 1) {
                $cat = 'ACCOUNT';
                $st = 'WAITING';
                $subject = 'Không xem được thông báo phí';
                $desc = 'Tôi đăng nhập cổng cư dân nhưng không thấy bảng thông báo phí tháng này hiển thị, nhờ BQL kiểm tra giúp.';
            } elseif ($i === 2) {
                $cat = 'BILLING';
                $st = 'ASSIGNED';
                $subject = 'Đối chiếu tiền điện kỳ '.$periodStrings[1];
                $desc = 'Nhờ ban quản lý gửi bảng chi tiết đo chỉ số công tơ điện kỳ '.$periodStrings[1].' để đối chiếu lại.';
            } elseif ($i === 3) {
                $cat = 'TECHNICAL';
                $st = 'PROCESSING';
                $subject = 'Đèn hành lang tầng 1 không sáng';
                $desc = 'Bóng đèn chiếu sáng hành lang trước cửa căn hộ 0103 bị chập chờn rồi tắt, hành lang rất tối.';
            } else {
                $list = $subjectMap[$cat];
                $subject = $list[($i - 1) % count($list)]." (#$i)";
                $desc = "Cư dân gửi yêu cầu phản ánh #$i liên quan đến $cat. Đề nghị bộ phận chuyên trách kiểm tra và phản hồi.";
            }

            if (in_array($cat, ['ACCOUNT', 'OTHER'], true) && $i % 12 === 0) {
                $aptId = null;
            }

            $createdAt = $now->copy()->subDays(15 - ($i % 12))->setTime(8, 30);
            $resolvedAt = null;
            if ($st === 'RESOLVED') {
                $resolvedAt = $now->copy()->subHours(6 + ($i % 18));
                if ($createdAt->greaterThanOrEqualTo($resolvedAt)) {
                    $createdAt = $resolvedAt->copy()->subHours(4);
                }
            } elseif ($st === 'CLOSED') {
                $resolvedAt = $now->copy()->subDays(4 + ($i % 5))->setTime(16, 0);
                $createdAt = $resolvedAt->copy()->subDays(2)->setTime(9, 0);
            }

            $tickets[] = [
                'TicketId' => $i,
                'CreatedByUserId' => $userNum,
                'ApartmentId' => $aptId,
                'Subject' => $subject,
                'Description' => $desc,
                'Status' => $st,
                'Category' => $cat,
                'CreatedAt' => $createdAt,
                'UpdatedAt' => $resolvedAt ?? $createdAt,
                'ResolvedAt' => $resolvedAt,
                'IsDeleted' => false,
                'DeletedAt' => null,
            ];

            if (in_array($st, ['ASSIGNED', 'PROCESSING', 'RESOLVED', 'CLOSED'], true)) {
                $assigneeId = ($i === 3)
                    ? 7
                    : ($cat === 'TECHNICAL'
                        ? $techStaff[$i % count($techStaff)]
                        : $supportStaff[$i % count($supportStaff)]);

                $assignedAt = $createdAt->copy()->addMinutes(45);
                $assignments[] = [
                    'TicketAssignmentId' => $assignId++,
                    'TicketId' => $i,
                    'AssignedToUserId' => $assigneeId,
                    'AssignedAt' => $assignedAt,
                ];

                if (in_array($st, ['PROCESSING', 'RESOLVED', 'CLOSED'], true)) {
                    $responses[] = [
                        'TicketResponseId' => $respId++,
                        'TicketId' => $i,
                        'RespondedByUserId' => $assigneeId,
                        'Content' => ($i === 3)
                            ? 'Kỹ thuật viên đã kiểm tra hiện trường, xác nhận hỏng tăng phô đèn LED. Đang tiến hành thay bóng mới.'
                            : "Nhân sự phụ trách đã tiếp nhận yêu cầu #$i và cập nhật tiến độ xử lý.",
                        'CreatedAt' => $assignedAt->copy()->addMinutes(30),
                    ];
                }

                if (in_array($st, ['RESOLVED', 'CLOSED'], true)) {
                    $responses[] = [
                        'TicketResponseId' => $respId++,
                        'TicketId' => $i,
                        'RespondedByUserId' => $st === 'CLOSED' ? 1 : $assigneeId,
                        'Content' => $st === 'CLOSED'
                            ? 'Ban quản lý đã nghiệm thu kết quả xử lý và đóng yêu cầu.'
                            : 'Đã hoàn tất xử lý yêu cầu tại hiện trường, mời cư dân kiểm tra lại.',
                        'CreatedAt' => $resolvedAt,
                    ];
                }
            }

            if ($i % 10 === 0) {
                $attachments[] = [
                    'TicketAttachmentId' => $attId++,
                    'TicketId' => $i,
                    'FileName' => "minh-chung-$i.jpg",
                    'FilePath' => "/demo/tickets/$i/minh-chung-$i.jpg",
                    'ContentType' => 'image/jpeg',
                    'FileSize' => 125000 + ($i * 512),
                    'UploadedByUserId' => $userNum,
                    'UploadedAt' => $createdAt->copy()->addMinutes(5),
                    'IsDeleted' => false,
                    'DeletedAt' => null,
                ];
            }
        }
        Ticket::insert($tickets);
        TicketAssignment::insert($assignments);
        TicketResponse::insert($responses);
        TicketAttachment::insert($attachments);

        // ==========================================
        // 11. THÔNG BÁO (Notification, Target, Recipient) - Đúng 100% phạm vi thực tế
        // ==========================================
        $notifications = [
            [
                'NotificationId' => 1,
                'CreatedByUserId' => 1,
                'Title' => 'Thông báo lịch bảo trì thang máy Tòa A',
                'Content' => 'Ban quản lý xin thông báo lịch bảo trì kỹ thuật định kỳ hệ thống thang máy Tòa A vào Chủ nhật, từ 08:00 đến 11:30.',
                'TargetType' => 'BUILDING',
                'CreatedAt' => $now->copy()->subDays(12),
                'IsDeleted' => false,
                'DeletedAt' => null,
            ],
            [
                'NotificationId' => 2,
                'CreatedByUserId' => 1,
                'Title' => 'Nhắc thanh toán phí kỳ '.$periodStrings[2],
                'Content' => 'Kính gửi Quý cư dân, thông báo phí dịch vụ và điện nước kỳ '.$periodStrings[2].' đã được phát hành trên cổng cư dân.',
                'TargetType' => 'ALL',
                'CreatedAt' => $now->copy()->subDays(5),
                'IsDeleted' => false,
                'DeletedAt' => null,
            ],
            [
                'NotificationId' => 3,
                'CreatedByUserId' => 2,
                'Title' => 'Cập nhật xử lý kỹ thuật tầng 2 Tòa A',
                'Content' => 'Đội kỹ thuật đang kiểm tra áp lực nước và bảo dưỡng hộp gen kỹ thuật tại Tầng 2 Tòa A.',
                'TargetType' => 'FLOOR',
                'CreatedAt' => $now->copy()->subDays(3),
                'IsDeleted' => false,
                'DeletedAt' => null,
            ],
            [
                'NotificationId' => 4,
                'CreatedByUserId' => 1,
                'Title' => 'Thông báo riêng căn hộ 0101',
                'Content' => 'Vui lòng kiểm tra thông tin thẻ gửi xe định kỳ của căn hộ 0101 tại sảnh lễ tân.',
                'TargetType' => 'APARTMENT',
                'CreatedAt' => $now->copy()->subDays(2),
                'IsDeleted' => false,
                'DeletedAt' => null,
            ],
            [
                'NotificationId' => 5,
                'CreatedByUserId' => 1,
                'Title' => 'Kế hoạch diễn tập Phòng cháy chữa cháy toàn khu',
                'Content' => 'Ban quản lý phối hợp cùng Công an PCCC tổ chức buổi diễn tập thực tế vào sáng thứ 7 tuần này.',
                'TargetType' => 'ALL',
                'CreatedAt' => $now->copy()->subDay(),
                'IsDeleted' => false,
                'DeletedAt' => null,
            ],
        ];
        Notification::insert($notifications);

        // ALL không gắn BuildingId/FloorId/ApartmentId sai phạm vi
        NotificationTarget::insert([
            ['NotificationTargetId' => 1, 'NotificationId' => 1, 'BuildingId' => 1, 'FloorId' => null, 'ApartmentId' => null, 'IsDeleted' => false, 'DeletedAt' => null],
            ['NotificationTargetId' => 2, 'NotificationId' => 3, 'BuildingId' => null, 'FloorId' => 2, 'ApartmentId' => null, 'IsDeleted' => false, 'DeletedAt' => null],
            ['NotificationTargetId' => 3, 'NotificationId' => 4, 'BuildingId' => null, 'FloorId' => null, 'ApartmentId' => 1, 'IsDeleted' => false, 'DeletedAt' => null],
        ]);

        // Tính người nhận chuẩn theo logic NotificationService::resolveRecipientUserIds()
        $activeResidentUsersAll = ApartmentResident::whereHas('user', function ($q): void {
            $q->where('Role', 'RESIDENT')->where('Status', 'ACTIVE')->where('IsDeleted', false);
        })
            ->where('Status', 'ACTIVE')
            ->where('IsDeleted', false)
            ->pluck('UserId')
            ->unique()
            ->values()
            ->all();

        $activeBuilding1Users = ApartmentResident::whereHas('apartment.floor', function ($q): void {
            $q->where('BuildingId', 1);
        })
            ->whereHas('user', function ($q): void {
                $q->where('Role', 'RESIDENT')->where('Status', 'ACTIVE')->where('IsDeleted', false);
            })
            ->where('Status', 'ACTIVE')
            ->where('IsDeleted', false)
            ->pluck('UserId')
            ->unique()
            ->values()
            ->all();

        $activeFloor2Users = ApartmentResident::whereHas('apartment', function ($q): void {
            $q->where('FloorId', 2);
        })
            ->whereHas('user', function ($q): void {
                $q->where('Role', 'RESIDENT')->where('Status', 'ACTIVE')->where('IsDeleted', false);
            })
            ->where('Status', 'ACTIVE')
            ->where('IsDeleted', false)
            ->pluck('UserId')
            ->unique()
            ->values()
            ->all();

        $activeApt1Users = ApartmentResident::where('ApartmentId', 1)
            ->whereHas('user', function ($q): void {
                $q->where('Role', 'RESIDENT')->where('Status', 'ACTIVE')->where('IsDeleted', false);
            })
            ->where('Status', 'ACTIVE')
            ->where('IsDeleted', false)
            ->pluck('UserId')
            ->unique()
            ->values()
            ->all();

        $recipients = [];
        $recipId = 1;
        $targetMap = [
            1 => $activeBuilding1Users,
            2 => $activeResidentUsersAll,
            3 => $activeFloor2Users,
            4 => $activeApt1Users,
            5 => $activeResidentUsersAll,
        ];

        foreach ($targetMap as $ntfId => $uidList) {
            foreach ($uidList as $idx => $uid) {
                $recipients[] = [
                    'NotificationRecipientId' => $recipId++,
                    'NotificationId' => $ntfId,
                    'UserId' => (int) $uid,
                    'IsRead' => (($idx + $ntfId) % 3 === 0),
                    'IsDeleted' => false,
                    'DeletedAt' => null,
                ];
            }
        }
        NotificationRecipient::insert($recipients);
    }
}
