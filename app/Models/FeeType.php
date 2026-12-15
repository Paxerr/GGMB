<?php

namespace App\Models;

use Database\Factories\FeeTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Log;

class FeeType extends Model
{
    /** @use HasFactory<FeeTypeFactory> */
    use HasFactory;

    protected $table = 'FeeType';

    protected $primaryKey = 'FeeTypeId';

    const CREATED_AT = 'CreatedAt';

    const UPDATED_AT = 'UpdatedAt';

    protected $fillable = [
        'Code',
        'Name',
        'Description',
        'IsActive',
    ];

    protected function casts(): array
    {
        return [
            'IsActive' => 'boolean',
        ];
    }

    public function rates(): HasMany
    {
        return $this->hasMany(FeeRate::class, 'FeeTypeId', 'FeeTypeId');
    }

    public function meterReadings(): HasMany
    {
        return $this->hasMany(MeterReading::class, 'FeeTypeId', 'FeeTypeId');
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class, 'FeeTypeId', 'FeeTypeId');
    }

    public const array UTILITY_CODES = [
        'ELECTRIC',
        'ELEC',
        'WATER',
    ];

    public const array VEHICLE_TYPES = [
        'MOTORBIKE' => 'Xe máy',
        'CAR' => 'Ô tô',
        'ELECTRIC_BIKE' => 'Xe máy điện',
        'BICYCLE' => 'Xe đạp',
    ];

    public const array PARKING_CODE_TO_VEHICLE_TYPE = [
        'PARKING_MOTO' => 'MOTORBIKE',
        'PARKING' => 'MOTORBIKE',
        'MOTORBIKE' => 'MOTORBIKE',
        'PARKING_CAR' => 'CAR',
        'PARKING_EBIKE' => 'ELECTRIC_BIKE',
        'PARKING_ELECTRIC_BIKE' => 'ELECTRIC_BIKE',
        'PARKING_BICYCLE' => 'BICYCLE',
    ];

    /**
     * Quy đổi mã FeeType gửi xe (PARKING_*) sang mã VehicleType chuẩn.
     */
    public static function feeCodeToVehicleType(string $code): ?string
    {
        $normalized = strtoupper(trim($code));
        if ($normalized === '') {
            return null;
        }

        if (isset(self::PARKING_CODE_TO_VEHICLE_TYPE[$normalized])) {
            return self::PARKING_CODE_TO_VEHICLE_TYPE[$normalized];
        }

        if (str_starts_with($normalized, 'PARKING_')) {
            $suffix = substr($normalized, strlen('PARKING_'));

            return $suffix !== '' ? $suffix : null;
        }

        return null;
    }

    /**
     * Danh sách mã VehicleType hợp lệ (whitelist cho validation đăng ký/cập nhật xe).
     *
     * @return array<int, string>
     */
    public static function allowedVehicleTypes(): array
    {
        return array_keys(self::vehicleTypeLabels());
    }

    /**
     * Bản đồ đầy đủ các loại phương tiện chuẩn kèm loại động từ FeeType PARKING_*.
     *
     * @return array<string, string>
     */
    public static function vehicleTypeLabels(): array
    {
        return self::VEHICLE_TYPES + self::parkingTypes();
    }

    /**
     * Tra cứu nhãn hiển thị cho mã VehicleType từ nguồn mapping dùng chung.
     *
     * @param  array<string, string>|null  $labels
     */
    public static function resolveVehicleTypeLabel(?string $vehicleType, ?array $labels = null): string
    {
        $normalized = strtoupper(trim((string) ($vehicleType ?? '')));
        if ($normalized === '') {
            return 'Không xác định';
        }

        $catalog = $labels ?? self::vehicleTypeLabels();
        if (isset($catalog[$normalized])) {
            return $catalog[$normalized];
        }

        Log::warning('Không tìm thấy nhãn cho VehicleType trong FeeType::vehicleTypeLabels()', [
            'vehicle_type' => $vehicleType,
        ]);

        return 'Không xác định';
    }

    /**
     * Danh sách loại phương tiện động lấy từ các FeeType có Code bắt đầu bằng PARKING_.
     *
     * @return array<string, string>
     */
    public static function parkingTypes(): array
    {
        $rows = static::where('IsActive', true)
            ->where('Code', 'like', 'PARKING_%')
            ->orderBy('FeeTypeId')
            ->get(['Code', 'Name'])
            ->filter(fn (self $row): bool => str_starts_with(strtoupper((string) $row->Code), 'PARKING_'));

        if ($rows->isEmpty()) {
            return [
                'MOTORBIKE' => 'Xe máy',
                'CAR' => 'Ô tô',
            ];
        }

        $types = [];
        foreach ($rows as $row) {
            $vehicleKey = self::feeCodeToVehicleType((string) $row->Code) ?? strtoupper((string) $row->Code);

            $label = preg_replace('/^Gửi\s+/iu', '', trim((string) $row->Name)) ?? $row->Name;
            $label = mb_strtoupper(mb_substr($label, 0, 1)).mb_substr($label, 1);
            $types[$vehicleKey] = $label;
        }

        return $types;
    }
}
