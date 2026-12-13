<?php

namespace Tests\Unit;

use App\Services\NotificationService;
use App\Services\TicketService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TicketServiceTest extends TestCase
{
    private TicketService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $notificationService = $this->createMock(NotificationService::class);
        $this->service = new TicketService($notificationService);
    }

    #[DataProvider('categoryNormalizationProvider')]
    public function test_chuan_hoa_danh_muc_tra_ve_dung_ma(?string $input, string $expected): void
    {
        // Act
        $actual = $this->service->normalizeCategory($input);

        // Assert
        $this->assertSame($expected, $actual);
    }

    /**
     * @return array<int, array{0: ?string, 1: string}>
     */
    public static function categoryNormalizationProvider(): array
    {
        return [
            ['TECHNICAL', 'TECHNICAL'],
            ['technical', 'TECHNICAL'],
            ['Kỹ thuật', 'TECHNICAL'],
            ['BILLING', 'BILLING'],
            ['Hóa đơn', 'BILLING'],
            ['VEHICLE', 'VEHICLE'],
            ['Phương tiện', 'VEHICLE'],
            ['ACCOUNT', 'ACCOUNT'],
            ['', 'OTHER'],
            [null, 'OTHER'],
            ['KhongTonTai', 'OTHER'],
        ];
    }

    #[DataProvider('statusLabelProvider')]
    public function test_lay_nhan_trang_thai_tra_ve_tieng_viet(string $status, string $expected): void
    {
        // Act
        $actual = $this->service->getStatusLabel($status);

        // Assert
        $this->assertSame($expected, $actual);
    }

    /**
     * @return array<int, array{0: string, 1: string}>
     */
    public static function statusLabelProvider(): array
    {
        return [
            ['WAITING', 'Chờ xử lý'],
            ['ASSIGNED', 'Đã giao'],
            ['PROCESSING', 'Đang xử lý'],
            ['RESOLVED', 'Đã xử lý'],
            ['CLOSED', 'Đã đóng'],
            ['CANCELLED', 'Đã hủy'],
            ['UNKNOWN_STATUS', 'UNKNOWN_STATUS'],
        ];
    }

    public function test_lay_nhan_danh_muc_tra_ve_tieng_viet(): void
    {
        // Act & Assert
        $this->assertSame('Kỹ thuật', $this->service->getCategoryLabel('TECHNICAL'));
        $this->assertSame('Khác', $this->service->getCategoryLabel(''));
    }
}
