<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Invoice;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create([
            'Role' => 'MANAGER',
            'Status' => 'ACTIVE',
        ]);
        $this->actingAs($this->adminUser);
    }

    /**
     * Kiểm tra màn hình Dashboard (Tổng quan vận hành) hiển thị đúng cấu trúc và các phần riêng biệt.
     */
    public function test_dashboard_screen_can_be_rendered(): void
    {
        $response = $this->get('/dashboard');

        $response->assertStatus(200);

        // Sidebar
        $response->assertSee('GGMB');
        $response->assertSee('QUẢN LÝ CHUNG CƯ');
        $response->assertSee('Tổng quan');
        $response->assertSee('Tòa & tầng');
        $response->assertSee('Căn hộ');
        $response->assertSee('Cư dân');
        $response->assertSee('Xe & đăng ký');
        $response->assertSee('Điện & nước');
        $response->assertSee('Hóa đơn');
        $response->assertSee('Yêu cầu hỗ trợ');
        $response->assertSee('Thông báo');
        $response->assertSee('Biểu phí');
        $response->assertSee('Tài khoản');

        // Header
        $response->assertSee('Thông báo');
        $response->assertSee('Tài khoản');

        // Main content
        $response->assertSee('Tổng quan vận hành');
        $response->assertSee('Theo dõi căn hộ, cư dân, công nợ và yêu cầu hỗ trợ trong phạm vi quản lý.');
        $response->assertSee('CĂN HỘ');
        $response->assertSee('CƯ DÂN');
        $response->assertSee('PHƯƠNG TIỆN');
        $response->assertSee('YÊU CẦU');
        $response->assertSee('Doanh Thu');
        $response->assertSee('Nợ phí:');

        // Footer
        $response->assertSee('GGMB · [Tên doanh nghiệp vận hành]');
        $response->assertSee('© 2026 [Tên doanh nghiệp] · Hệ thống quản lý chung cư');
    }

    /**
     * Kiểm tra Dashboard hiển thị số liệu doanh thu, công nợ và tiến độ hỗ trợ thật từ DB (không hardcode giả).
     */
    public function test_dashboard_renders_real_revenue_debt_and_ticket_stats(): void
    {
        $building = Building::factory()->create();
        $floor = Floor::factory()->create(['BuildingId' => $building->BuildingId, 'FloorNumber' => 1]);
        $apt = Apartment::factory()->create(['FloorId' => $floor->FloorId, 'ApartmentNumber' => '0101']);

        Invoice::factory()->create([
            'ApartmentId' => $apt->ApartmentId,
            'BillingPeriod' => '12/2025',
            'TotalAmount' => 400000,
            'Status' => 'PAID',
        ]);
        Invoice::factory()->create([
            'ApartmentId' => $apt->ApartmentId,
            'BillingPeriod' => '01/2026',
            'TotalAmount' => 1250000,
            'Status' => 'PAID',
        ]);
        Invoice::factory()->create([
            'ApartmentId' => $apt->ApartmentId,
            'BillingPeriod' => '02/2026',
            'TotalAmount' => 500000,
            'Status' => 'OVERDUE',
        ]);
        Invoice::factory()->create([
            'ApartmentId' => $apt->ApartmentId,
            'BillingPeriod' => '03/2026',
            'TotalAmount' => 300000,
            'Status' => 'UNPAID',
        ]);

        Vehicle::create([
            'ApartmentId' => $apt->ApartmentId,
            'LicensePlate' => '59X1-111.11',
            'VehicleType' => 'MOTORBIKE',
            'IsDeleted' => false,
        ]);
        Vehicle::create([
            'ApartmentId' => $apt->ApartmentId,
            'LicensePlate' => 'XE-DAP-01',
            'VehicleType' => 'BICYCLE',
            'IsDeleted' => false,
        ]);

        Ticket::factory()->create(['ApartmentId' => $apt->ApartmentId, 'Status' => 'WAITING', 'IsDeleted' => false]);
        Ticket::factory()->create(['ApartmentId' => $apt->ApartmentId, 'Status' => 'PROCESSING', 'IsDeleted' => false]);
        Ticket::factory()->create(['ApartmentId' => $apt->ApartmentId, 'Status' => 'RESOLVED', 'ResolvedAt' => now(), 'IsDeleted' => false]);
        Ticket::factory()->create(['ApartmentId' => $apt->ApartmentId, 'Status' => 'CLOSED', 'ResolvedAt' => now(), 'IsDeleted' => false]);
        Ticket::factory()->create(['ApartmentId' => $apt->ApartmentId, 'Status' => 'CANCELLED', 'IsDeleted' => false]);

        $response = $this->get('/dashboard?refresh=1');

        $response->assertStatus(200);
        $response->assertSee('1.650.000 đ');
        $response->assertSee('800.000 đ');
        $response->assertSee('1 hóa đơn quá hạn · 500.000 đ');
        $response->assertSee('Tổng công nợ · 2 hóa đơn chưa thanh toán');
        $response->assertSee('1 xe máy · 0 ô tô · 1 khác');
        $response->assertSee('2 yêu cầu chưa hoàn tất');
        $response->assertSee('Chờ xử lý');
        $response->assertSee('Đang xử lý');
        $response->assertSee('Đã xử lý');
        $response->assertSee('Đã đóng');
        $response->assertSee('Đã hủy');
        $response->assertSee('Đóng trong tháng này: 1');
        $response->assertSeeInOrder(['Kỳ 12/2025', 'Kỳ 01/2026', 'Kỳ 02/2026', 'Kỳ 03/2026']);
        $response->assertSee('Kỳ thanh toán gần nhất: <strong class="text-[#111827] font-mono">03/2026</strong>', false);
        $response->assertDontSee('6.880.000 đ');
        $response->assertDontSee('4.457.500 đ');
    }
}
