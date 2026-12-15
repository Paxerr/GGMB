<?php

namespace App\Services;

use App\DTOs\FeeRateDTO;
use App\DTOs\FeeTypeDTO;
use App\Exceptions\BusinessException;
use App\Models\FeeRate;
use App\Models\FeeType;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class FeeRateService
{
    /**
     * Lấy danh sách loại phí kèm đơn giá mới nhất theo bộ lọc.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, object>
     */
    public function getFilteredFeeRates(array $filters): Collection
    {
        $query = FeeType::with(['rates' => function ($q): void {
            $q->orderByDesc('EffectiveFrom')->orderByDesc('FeeRateId');
        }])->orderBy('FeeTypeId');

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '' && $status !== 'ALL') {
            $query->where('IsActive', $status === 'ACTIVE');
        }

        $keyword = trim((string) ($filters['keyword'] ?? ''));
        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword): void {
                $q->where('Name', 'like', "%{$keyword}%")
                    ->orWhere('Code', 'like', "%{$keyword}%");
            });
        }

        $today = now()->toDateString();

        return $query->get()->map(function (FeeType $ft) use ($today): object {
            $activeRate = $ft->rates->first(function (FeeRate $r) use ($today): bool {
                $from = $r->EffectiveFrom ? Carbon::parse($r->EffectiveFrom)->toDateString() : '1900-01-01';
                $to = $r->EffectiveTo ? Carbon::parse($r->EffectiveTo)->toDateString() : null;

                return $from <= $today && ($to === null || $to >= $today);
            });

            $latestRate = $activeRate ?? $ft->rates->first();
            $code = strtoupper((string) $ft->Code);

            $unit = match (true) {
                in_array($code, ['ELECTRIC', 'ELEC', 'DIEN'], true) => 'kWh',
                in_array($code, ['WATER', 'NUOC'], true) => 'm³',
                in_array($code, ['MANAGEMENT', 'MGMT', 'QL'], true) => 'm²/tháng',
                str_starts_with($code, 'PARKING_') || in_array($code, ['PARK', 'XE'], true) => 'xe/tháng',
                default => 'tháng',
            };

            return (object) [
                'id' => $ft->FeeTypeId,
                'rate_id' => $latestRate?->FeeRateId ?? $ft->FeeTypeId,
                'unit' => $unit,
                'name' => $ft->Name,
                'code' => $ft->Code,
                'description' => $ft->Description ?? 'Biểu phí dịch vụ',
                'status' => $ft->IsActive ? 'ACTIVE' : 'INACTIVE',
                'status_label' => $ft->IsActive ? 'Áp dụng' : 'Tạm dừng',
                'price' => $activeRate?->UnitPrice ?? 0,
                'has_active_rate' => $activeRate !== null,
                'effective_from' => $latestRate?->EffectiveFrom ? Carbon::parse($latestRate->EffectiveFrom)->format('d/m/Y') : '—',
                'effective_to' => $latestRate?->EffectiveTo ? Carbon::parse($latestRate->EffectiveTo)->format('d/m/Y') : null,
            ];
        });
    }

    /**
     * Lấy chi tiết loại phí và lịch sử đơn giá.
     */
    public function getFeeTypeDetail(int $id): object
    {
        $feeType = FeeType::with(['rates' => function ($q): void {
            $q->orderByDesc('EffectiveFrom')->orderByDesc('FeeRateId');
        }])->findOrFail($id);

        $latestRate = $feeType->rates->first();

        return (object) [
            'id' => $feeType->FeeTypeId,
            'name' => $feeType->Name,
            'code' => $feeType->Code,
            'description' => $feeType->Description ?? '',
            'status' => $feeType->IsActive ? 'ACTIVE' : 'INACTIVE',
            'status_label' => $feeType->IsActive ? 'Đang sử dụng' : 'Đã ngừng sử dụng',
            'price' => $latestRate?->UnitPrice ?? 0,
            'effective_from' => $latestRate?->EffectiveFrom ? Carbon::parse($latestRate->EffectiveFrom)->format('d/m/Y') : '01/01/2025',
            'effective_to' => $latestRate?->EffectiveTo ? Carbon::parse($latestRate->EffectiveTo)->format('d/m/Y') : null,
            'history' => $feeType->rates,
        ];
    }

    /**
     * Lấy thông tin tóm tắt loại phí phục vụ các màn hình sửa / bật / tắt.
     */
    public function getFeeTypeSummary(int $id): object
    {
        $feeType = FeeType::findOrFail($id);

        return (object) [
            'id' => $feeType->FeeTypeId,
            'name' => $feeType->Name,
            'code' => $feeType->Code,
            'description' => $feeType->Description ?? '',
            'status' => $feeType->IsActive ? 'ACTIVE' : 'INACTIVE',
            'status_label' => $feeType->IsActive ? 'Đang sử dụng' : 'Đã ngừng',
        ];
    }

    /**
     * Tạo loại phí mới cùng đơn giá khởi tạo (nếu có).
     */
    public function createFeeType(FeeTypeDTO $dto, ?string $feeGroup = null): FeeType
    {
        $feeType = DB::transaction(function () use ($dto, $feeGroup): FeeType {
            $modelData = $dto->toModelArray();

            if ($feeGroup === 'VEHICLE' && ! str_starts_with(strtoupper((string) $modelData['Code']), 'PARKING_')) {
                $modelData['Code'] = 'PARKING_'.strtoupper((string) $modelData['Code']);
            }

            $feeType = FeeType::create($modelData);

            if ($dto->initialPrice !== null) {
                FeeRate::create([
                    'FeeTypeId' => $feeType->FeeTypeId,
                    'UnitPrice' => $dto->initialPrice,
                    'EffectiveFrom' => now()->toDateString(),
                    'EffectiveTo' => null,
                    'CreatedAt' => now(),
                ]);
            }

            return $feeType;
        });

        Cache::forget('cache_lookup_fee_types');

        return $feeType;
    }

    /**
     * Cập nhật thông tin loại phí.
     */
    public function updateFeeType(FeeType $feeType, FeeTypeDTO $dto): FeeType
    {
        $feeType->update($dto->toModelArray());
        Cache::forget('cache_lookup_fee_types');

        return $feeType;
    }

    /**
     * Bật hoặc ngừng áp dụng loại phí.
     */
    public function setActiveStatus(FeeType $feeType, bool $isActive): FeeType
    {
        $feeType->update(['IsActive' => $isActive]);
        Cache::forget('cache_lookup_fee_types');

        return $feeType;
    }

    /**
     * Thêm đơn giá mới cho loại phí (kiểm tra chồng lấn và bảo toàn lịch sử).
     */
    public function addRate(FeeRateDTO $dto): FeeRate
    {
        $rate = DB::transaction(function () use ($dto): FeeRate {
            $newFrom = Carbon::parse($dto->effectiveFrom)->toDateString();
            $newTo = $dto->effectiveTo ? Carbon::parse($dto->effectiveTo)->toDateString() : null;

            if ($newTo !== null && $newTo < $newFrom) {
                throw new BusinessException('Ngày kết thúc hiệu lực không được nhỏ hơn ngày bắt đầu.');
            }

            // Tự động đóng đơn giá đang mở (EffectiveTo = null) trước ngày hiệu lực mới
            $openPrevious = FeeRate::where('FeeTypeId', $dto->feeTypeId)
                ->whereNull('EffectiveTo')
                ->where('EffectiveFrom', '<', $newFrom)
                ->get();

            foreach ($openPrevious as $prev) {
                $prev->update([
                    'EffectiveTo' => Carbon::parse($newFrom)->subDay()->toDateString(),
                ]);
            }

            // Kiểm tra chồng lấn khoảng ngày hiệu lực với các biểu phí còn lại
            $overlapExists = FeeRate::where('FeeTypeId', $dto->feeTypeId)
                ->when($newTo !== null, fn ($q) => $q->where('EffectiveFrom', '<=', $newTo))
                ->where(function ($q) use ($newFrom): void {
                    $q->whereNull('EffectiveTo')
                        ->orWhere('EffectiveTo', '>=', $newFrom);
                })
                ->exists();

            if ($overlapExists) {
                throw new BusinessException('Khoảng ngày hiệu lực bị chồng lấn với đơn giá hiện có.');
            }

            return FeeRate::create($dto->toModelArray());
        });

        Cache::forget('cache_lookup_fee_types');

        return $rate;
    }
}
