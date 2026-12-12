<?php

namespace Tests\Unit;

use App\DTOs\MeterReadingDTO;
use App\Http\Requests\Utility\StoreFirstTimeReadingRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MeterReadingDtoTest extends TestCase
{
    #[DataProvider('readingValuesProvider')]
    public function test_from_first_time_request_calculates_consumption(float $previous, float $current, float $expectedConsumption): void
    {
        // Arrange: Test Double (Stub) cho FormRequest
        $payload = [
            'ApartmentId' => 1,
            'FeeTypeId' => 2,
            'BillingPeriod' => '02/2026',
            'PreviousReading' => $previous,
            'CurrentReading' => $current,
        ];
        $request = new class($payload) extends StoreFirstTimeReadingRequest
        {
            /** @param array<string, mixed> $stubData */
            public function __construct(private readonly array $stubData) {}

            public function validated($key = null, $default = null): mixed
            {
                return $key === null ? $this->stubData : ($this->stubData[$key] ?? $default);
            }
        };

        // Act
        $dto = MeterReadingDTO::fromFirstTimeRequest($request, 5);
        $data = $dto->toModelArray();

        // Assert
        $this->assertSame(1, $data['ApartmentId']);
        $this->assertSame(2, $data['FeeTypeId']);
        $this->assertSame('02/2026', $data['BillingPeriod']);
        $this->assertSame($previous, $data['PreviousReading']);
        $this->assertSame($current, $data['CurrentReading']);
        $this->assertSame($expectedConsumption, $data['Consumption']);
        $this->assertSame(5, $data['RecordedByUserId']);
    }

    /**
     * @return array<int, array{0: float, 1: float, 2: float}>
     */
    public static function readingValuesProvider(): array
    {
        return [
            [100.0, 155.0, 55.0],
            [50.0, 50.0, 0.0],
            [0.0, 24.5, 24.5],
        ];
    }
}
