<?php

namespace App\Models;

use Database\Factories\FeeTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    /**
     * Danh sách loại phương tiện động lấy từ các FeeType có Code bắt đầu bằng PARKING_.
     *
     * @return array<string, string>
     */
    public static function parkingTypes(): array
    {
        $rows = static::where('IsActive', true)
            ->where('Code', 'like', 'PARKING\_%')
            ->orderBy('FeeTypeId')
            ->get(['Code', 'Name']);

        if ($rows->isEmpty()) {
            return [
                'MOTORBIKE' => 'Xe máy',
                'CAR' => 'Ô tô',
            ];
        }

        $types = [];
        foreach ($rows as $row) {
            $code = strtoupper((string) $row->Code);
            $vehicleKey = match ($code) {
                'PARKING_MOTO' => 'MOTORBIKE',
                'PARKING_CAR' => 'CAR',
                default => $code,
            };

            $label = preg_replace('/^Gửi\s+/iu', '', trim((string) $row->Name)) ?? $row->Name;
            $label = mb_strtoupper(mb_substr($label, 0, 1)) . mb_substr($label, 1);
            $types[$vehicleKey] = $label;
        }

        return $types;
    }
}
