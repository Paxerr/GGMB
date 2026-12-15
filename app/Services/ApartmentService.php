<?php

namespace App\Services;

use App\DTOs\ApartmentDTO;
use App\Exceptions\BusinessException;
use App\Models\Apartment;
use App\Models\ApartmentResident;
use App\Models\Building;
use App\Models\Floor;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ApartmentService
{
    /**
     * Lấy danh sách Tòa nhà, Tầng và danh sách số tầng duy nhất phục vụ bộ lọc / form tạo căn hộ.
     *
     * @return array{buildings: Collection<int, Building>, floors: Collection<int, Floor>, floorNumbers: BaseCollection<int, int>}
     */
    public function getFilterOptions(?int $buildingId = null): array
    {
        $floors = Floor::with('building')->where('IsDeleted', false)->orderBy('FloorNumber')->get();
        $floorNumbers = $floors
            ->when($buildingId !== null, fn ($collection) => $collection->where('BuildingId', $buildingId))
            ->pluck('FloorNumber')
            ->unique()
            ->sort()
            ->values();

        return [
            'buildings' => Building::where('IsDeleted', false)->orderBy('BuildingId')->get(),
            'floors' => $floors,
            'floorNumbers' => $floorNumbers,
            'availableResidents' => User::where('Role', 'RESIDENT')
                ->where('Status', 'ACTIVE')
                ->where('IsDeleted', false)
                ->orderBy('FullName')
                ->get(['UserId', 'FullName', 'Phone']),
        ];
    }

    /**
     * Lọc và phân trang danh sách căn hộ.
     *
     * @param  array<string, mixed>  $filters
     */
    public function getFilteredApartments(array $filters): LengthAwarePaginator
    {
        $query = Apartment::with([
            'floor.building',
            'residents' => fn ($q) => $q->where('IsDeleted', false)->with('user'),
            'vehicles' => fn ($q) => $q->where('IsDeleted', false),
            'meterReadings.feeType',
            'invoices',
        ])->where('IsDeleted', false);

        if (! empty($filters['building_id']) || ! empty($filters['floor_number'])) {
            $buildingId = ! empty($filters['building_id']) ? (int) $filters['building_id'] : null;
            $floorNumber = ! empty($filters['floor_number']) ? (int) $filters['floor_number'] : null;

            $query->whereHas('floor', function ($q) use ($buildingId, $floorNumber): void {
                if ($buildingId !== null) {
                    $q->where('BuildingId', $buildingId);
                }
                if ($floorNumber !== null) {
                    $q->where('FloorNumber', $floorNumber);
                }
            });
        }

        if (! empty($filters['floor_id'])) {
            $query->where('FloorId', (int) $filters['floor_id']);
        }

        if (! empty($filters['status'])) {
            $status = strtoupper(trim((string) $filters['status']));
            if (in_array($status, ['VACANT', 'AVAILABLE'], true)) {
                $query->whereIn('Status', ['VACANT', 'AVAILABLE']);
            } elseif (in_array($status, ['SUSPENDED', 'INACTIVE'], true)) {
                $query->whereIn('Status', ['SUSPENDED', 'INACTIVE']);
            } else {
                $query->where('Status', $status);
            }
        }

        if (! empty($filters['keyword'])) {
            $kw = trim((string) $filters['keyword']);
            $query->where(function ($q) use ($kw): void {
                $q->where('ApartmentNumber', 'like', "%{$kw}%")
                    ->orWhere('Description', 'like', "%{$kw}%");
            });
        }

        return $query->orderBy('ApartmentNumber')->paginate(10)->withQueryString();
    }

    /**
     * Tìm căn hộ kèm các quan hệ cần thiết để mở Drawer hoặc Modal.
     *
     * @param  array<int|string, mixed>  $relations
     */
    public function findWithRelations(?int $apartmentId, array $relations): ?Apartment
    {
        if (! $apartmentId) {
            return null;
        }

        return Apartment::with($relations)
            ->where('IsDeleted', false)
            ->find($apartmentId);
    }

    /**
     * Tạo căn hộ mới (tự động khôi phục nếu số căn hộ đó trên cùng tầng từng bị xóa mềm).
     */
    public function createApartment(ApartmentDTO $dto): Apartment
    {
        if ($dto->status === 'OCCUPIED') {
            throw new BusinessException('Căn hộ mới tạo chưa có cư dân đang cư trú, không thể đặt trạng thái Đang ở.');
        }

        $trashed = Apartment::onlyTrashed()
            ->where('FloorId', $dto->floorId)
            ->where('ApartmentNumber', $dto->apartmentNumber)
            ->first();

        if ($trashed) {
            $trashed->restore();
            $trashed->update($dto->toModelArray());
            $apartment = $trashed;
        } else {
            $apartment = Apartment::create($dto->toModelArray());
        }

        Cache::forget('dashboard_stats');

        return $apartment;
    }

    /**
     * Cập nhật thông tin căn hộ (hỗ trợ gắn thêm cư dân và kiểm tra điều kiện trạng thái cùng lúc).
     */
    public function updateApartment(Apartment $apartment, ApartmentDTO $dto, ?int $addResidentUserId = null): Apartment
    {
        return DB::transaction(function () use ($apartment, $dto, $addResidentUserId): Apartment {
            if ($addResidentUserId) {
                $alreadyInApartment = ApartmentResident::where('ApartmentId', $apartment->ApartmentId)
                    ->where('UserId', $addResidentUserId)
                    ->where('Status', 'ACTIVE')
                    ->where('IsDeleted', false)
                    ->exists();

                if (! $alreadyInApartment) {
                    ApartmentResident::create([
                        'ApartmentId' => $apartment->ApartmentId,
                        'UserId' => $addResidentUserId,
                        'StartDate' => now()->toDateString(),
                        'EndDate' => null,
                        'Status' => 'ACTIVE',
                        'IsDeleted' => false,
                    ]);
                }
            }

            $targetStatus = $dto->status;
            if ($addResidentUserId && in_array($targetStatus, ['VACANT', 'AVAILABLE'], true)) {
                $targetStatus = 'OCCUPIED';
            }

            $this->ensureCanLeaveOccupiedStatus($apartment, $targetStatus);
            $this->ensureCanEnterOccupiedStatus($apartment, $targetStatus);

            $data = $dto->toModelArray();
            $data['Status'] = $targetStatus;
            $apartment->update($data);
            Cache::forget('dashboard_stats');

            return $apartment;
        });
    }

    /**
     * Thay đổi trạng thái căn hộ.
     */
    public function updateApartmentStatus(Apartment $apartment, string $newStatus, bool $confirmEvict = false): Apartment
    {
        if ($confirmEvict && $newStatus !== 'OCCUPIED') {
            DB::transaction(function () use ($apartment, $newStatus): void {
                $affectedUserIds = $apartment->residents()
                    ->where('Status', 'ACTIVE')
                    ->where('IsDeleted', false)
                    ->pluck('UserId')
                    ->unique()
                    ->values();

                $apartment->residents()
                    ->where('Status', 'ACTIVE')
                    ->where('IsDeleted', false)
                    ->update([
                        'Status' => 'INACTIVE',
                        'EndDate' => now()->toDateString(),
                    ]);

                $apartment->vehicles()
                    ->where('IsDeleted', false)
                    ->get()
                    ->each(fn (Vehicle $vehicle) => $vehicle->delete());

                foreach ($affectedUserIds as $uid) {
                    $this->syncResidentAccountStatusAfterLeaving((int) $uid);
                }

                $this->ensureCanLeaveOccupiedStatus($apartment, $newStatus);
                $apartment->update(['Status' => $newStatus]);
            });
        } else {
            $this->ensureCanLeaveOccupiedStatus($apartment, $newStatus);
            $this->ensureCanEnterOccupiedStatus($apartment, $newStatus);

            $apartment->update(['Status' => $newStatus]);
        }

        Cache::forget('dashboard_stats');

        return $apartment;
    }

    /**
     * Khai trừ (gỡ) cư dân khỏi căn hộ.
     */
    public function removeResident(Apartment $apartment, ApartmentResident $resident): string
    {
        if ((int) $resident->ApartmentId !== (int) $apartment->ApartmentId) {
            throw new BusinessException('Cư dân không thuộc căn hộ này.', 404);
        }

        $residentName = $resident->user?->FullName ?? "Cư dân #{$resident->UserId}";

        DB::transaction(function () use ($apartment, $resident): void {
            $residentUserId = (int) $resident->UserId;

            $resident->update([
                'Status' => 'INACTIVE',
                'EndDate' => now()->toDateString(),
            ]);
            $resident->delete();

            $this->syncResidentAccountStatusAfterLeaving($residentUserId);

            if ($apartment->Status === 'OCCUPIED') {
                $hasRemainingActiveResidents = $apartment->residents()
                    ->where('Status', 'ACTIVE')
                    ->where('IsDeleted', false)
                    ->exists();

                if (! $hasRemainingActiveResidents) {
                    $apartment->update(['Status' => 'VACANT']);
                    $apartment->vehicles()
                        ->where('IsDeleted', false)
                        ->get()
                        ->each(fn (Vehicle $vehicle) => $vehicle->delete());
                }
            }
        });

        Cache::forget('dashboard_stats');

        return $residentName;
    }

    /**
     * Đồng bộ trạng thái INACTIVE cho cư dân nếu không còn căn hộ ACTIVE nào (giữ nguyên LOCKED).
     */
    private function syncResidentAccountStatusAfterLeaving(int $userId): void
    {
        $user = User::where('UserId', $userId)->where('IsDeleted', false)->first();
        if (! $user || $user->Status === 'LOCKED') {
            return;
        }

        $hasOtherActive = ApartmentResident::where('UserId', $userId)
            ->where('Status', 'ACTIVE')
            ->where('IsDeleted', false)
            ->exists();

        if (! $hasOtherActive) {
            $user->update(['Status' => 'INACTIVE']);
        }
    }

    /**
     * Khai trừ (hủy liên kết) phương tiện khỏi căn hộ.
     */
    public function removeVehicle(Apartment $apartment, Vehicle $vehicle): string
    {
        if ((int) $vehicle->ApartmentId !== (int) $apartment->ApartmentId) {
            throw new BusinessException('Phương tiện không thuộc căn hộ này.', 404);
        }

        $plate = $vehicle->LicensePlate;
        $vehicle->delete();

        Cache::forget('dashboard_stats');

        return $plate;
    }

    /**
     * Kiểm tra quy tắc nghiệp vụ trước khi chuyển căn hộ sang trạng thái Trống hoặc Ngừng hoạt động.
     */
    private function ensureCanLeaveOccupiedStatus(Apartment $apartment, string $targetStatus): void
    {
        if (! in_array($targetStatus, ['AVAILABLE', 'VACANT', 'SUSPENDED', 'INACTIVE'], true)) {
            return;
        }

        $hasActiveResidents = $apartment->residents()
            ->where('Status', 'ACTIVE')
            ->where('IsDeleted', false)
            ->exists();

        if ($hasActiveResidents) {
            $actionLabel = in_array($targetStatus, ['SUSPENDED', 'INACTIVE'], true)
                ? 'ngừng hoạt động'
                : 'chuyển sang trạng thái trống';

            throw new BusinessException("Căn hộ {$apartment->ApartmentNumber} hiện có cư dân đang cư trú, không thể {$actionLabel}.");
        }

        if (in_array($targetStatus, ['SUSPENDED', 'INACTIVE'], true)) {
            $hasUnpaidInvoices = $apartment->invoices()
                ->whereIn('Status', ['PENDING', 'UNPAID', 'OVERDUE', 'RECONCILING'])
                ->exists();

            if ($hasUnpaidInvoices) {
                throw new BusinessException("Căn hộ {$apartment->ApartmentNumber} vẫn còn hóa đơn chưa thanh toán hoặc quá hạn, không thể ngừng hoạt động.");
            }
        }
    }

    /**
     * Kiểm tra quy tắc nghiệp vụ trước khi chuyển căn hộ sang trạng thái Đang ở (OCCUPIED).
     */
    private function ensureCanEnterOccupiedStatus(Apartment $apartment, string $targetStatus): void
    {
        if ($targetStatus !== 'OCCUPIED') {
            return;
        }

        $hasActiveResidents = $apartment->residents()
            ->where('Status', 'ACTIVE')
            ->where('IsDeleted', false)
            ->exists();

        if (! $hasActiveResidents) {
            throw new BusinessException("Căn hộ {$apartment->ApartmentNumber} chưa có cư dân đang cư trú, không thể chuyển sang trạng thái Đang ở.");
        }
    }

    /**
     * Chuyển kỳ chỉ số MM/YYYY (hoặc YYYY-MM) sang khóa số YYYYMM để tìm kỳ mới nhất chính xác.
     */
    public static function billingPeriodSortKey(?string $period): int
    {
        $raw = trim((string) $period);
        if (preg_match('/^(\d{1,2})\/(\d{4})$/', $raw, $m) === 1) {
            return ((int) $m[2] * 100) + (int) $m[1];
        }
        if (preg_match('/^(\d{4})-(\d{1,2})$/', $raw, $m) === 1) {
            return ((int) $m[1] * 100) + (int) $m[2];
        }

        return 0;
    }
}
