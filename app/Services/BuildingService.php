<?php

namespace App\Services;

use App\DTOs\BuildingDTO;
use App\Exceptions\BusinessException;
use App\Models\Apartment;
use App\Models\Building;
use App\Models\Floor;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class BuildingService
{
    /**
     * Lấy danh sách tòa nhà, tòa đang chọn và danh sách tầng tương ứng (kèm căn hộ thật).
     *
     * @return array{
     *     buildings: Collection<int, Building>,
     *     selectedBuilding: ?Building,
     *     floors: LengthAwarePaginator,
     *     nextFloorNumber: int,
     *     selectedBuildingApartmentCount: int
     * }
     */
    public function getBuildingsWithFloors(?int $buildingId = null): array
    {
        $buildings = Building::where('IsDeleted', false)->orderBy('BuildingId')->get();
        $targetBuildingId = $buildingId ?? $buildings->first()?->BuildingId;

        $selectedBuilding = $targetBuildingId
            ? ($buildings->firstWhere('BuildingId', $targetBuildingId) ?? $buildings->first())
            : null;

        if ($selectedBuilding) {
            $floors = Floor::with([
                'building',
                'apartments' => fn ($q) => $q->where('IsDeleted', false)->orderBy('ApartmentNumber'),
            ])
                ->withCount(['apartments' => fn ($q) => $q->where('IsDeleted', false)])
                ->where('BuildingId', $selectedBuilding->BuildingId)
                ->where('IsDeleted', false)
                ->orderBy('FloorNumber')
                ->paginate(10)
                ->withQueryString();

            $maxFloor = Floor::where('BuildingId', $selectedBuilding->BuildingId)
                ->where('IsDeleted', false)
                ->max('FloorNumber');
            $nextFloorNumber = ((int) $maxFloor) + 1;

            $selectedBuildingApartmentCount = Apartment::whereHas('floor', function ($q) use ($selectedBuilding): void {
                $q->where('BuildingId', $selectedBuilding->BuildingId)->where('IsDeleted', false);
            })->where('IsDeleted', false)->count();
        } else {
            $floors = new LengthAwarePaginator([], 0, 10);
            $nextFloorNumber = 1;
            $selectedBuildingApartmentCount = 0;
        }

        return [
            'buildings' => $buildings,
            'selectedBuilding' => $selectedBuilding,
            'floors' => $floors,
            'nextFloorNumber' => $nextFloorNumber,
            'selectedBuildingApartmentCount' => $selectedBuildingApartmentCount,
        ];
    }

    /**
     * Tạo mới tòa nhà và xóa cache thống kê tổng quan.
     */
    public function createBuilding(BuildingDTO $dto): Building
    {
        $building = Building::create($dto->toModelArray());
        Cache::forget('dashboard_stats');

        return $building;
    }

    /**
     * Cập nhật thông tin tòa nhà.
     */
    public function updateBuilding(Building $building, BuildingDTO $dto): Building
    {
        $building->update($dto->toModelArray());
        Cache::forget('dashboard_stats');

        return $building;
    }

    /**
     * Xóa mềm tòa nhà (cùng các tầng trống trực thuộc) sau khi kiểm tra ràng buộc căn hộ.
     */
    public function deleteBuilding(Building $building): string
    {
        $hasApartments = Apartment::whereHas('floor', function ($q) use ($building): void {
            $q->where('BuildingId', $building->BuildingId)->where('IsDeleted', false);
        })->where('IsDeleted', false)->exists();

        if ($hasApartments) {
            throw new BusinessException("Không thể xóa tòa nhà '{$building->BuildingName}': Vẫn còn căn hộ trực thuộc.");
        }

        $name = $building->BuildingName;

        DB::transaction(function () use ($building): void {
            Floor::where('BuildingId', $building->BuildingId)
                ->where('IsDeleted', false)
                ->get()
                ->each
                ->delete();

            $building->delete();
        });

        Cache::forget('dashboard_stats');

        return $name;
    }

    /**
     * Thêm tầng mới vào tòa nhà (tự động khôi phục nếu số tầng từng bị xóa mềm, và tạo căn hộ mẫu nếu có).
     */
    public function createFloor(Building $building, int $floorNumber, int $unitCount = 0, ?string $note = null): Floor
    {
        if ($floorNumber <= 0) {
            throw new BusinessException('Số tầng không hợp lệ.');
        }

        $activeExists = Floor::where('BuildingId', $building->BuildingId)
            ->where('FloorNumber', $floorNumber)
            ->where('IsDeleted', false)
            ->exists();

        if ($activeExists) {
            throw new BusinessException("Tầng {$floorNumber} đã tồn tại trong tòa {$building->BuildingName}.");
        }

        return DB::transaction(function () use ($building, $floorNumber, $unitCount, $note): Floor {
            $trashedFloor = Floor::withTrashed()
                ->where('BuildingId', $building->BuildingId)
                ->where('FloorNumber', $floorNumber)
                ->first();

            if ($trashedFloor) {
                $trashedFloor->restore();
                $floor = $trashedFloor;
            } else {
                $floor = Floor::create([
                    'BuildingId' => $building->BuildingId,
                    'FloorNumber' => $floorNumber,
                    'IsDeleted' => false,
                ]);
            }

            if ($unitCount > 0) {
                $cleanNote = $note !== null && trim($note) !== '' ? trim($note) : null;
                $prefix = $this->resolveBuildingApartmentPrefix($building);

                for ($i = 1; $i <= $unitCount; $i++) {
                    $aptNumber = sprintf('%s%02d%02d', $prefix, $floorNumber, $i);
                    $existingApt = Apartment::withTrashed()
                        ->where('FloorId', $floor->FloorId)
                        ->where('ApartmentNumber', $aptNumber)
                        ->first();

                    if ($existingApt) {
                        if ($existingApt->trashed()) {
                            $existingApt->restore();
                            $existingApt->update([
                                'Status' => 'VACANT',
                                'Description' => $cleanNote ?? $existingApt->Description,
                            ]);
                        }

                        continue;
                    }

                    Apartment::create([
                        'FloorId' => $floor->FloorId,
                        'ApartmentNumber' => $aptNumber,
                        'Status' => 'VACANT',
                        'Description' => $cleanNote ?? "Căn hộ {$building->BuildingName}, Tầng {$floorNumber}, Số {$aptNumber}",
                        'IsDeleted' => false,
                    ]);
                }

                Cache::forget('dashboard_stats');
            }

            return $floor;
        });
    }

    /**
     * Xác định tiền tố mã căn hộ theo tòa nhà (Tòa A -> rỗng như 0101; Tòa B -> B0101; Tòa C -> C0101...).
     */
    private function resolveBuildingApartmentPrefix(Building $building): string
    {
        $existingNumber = Apartment::whereHas('floor', function ($q) use ($building): void {
            $q->where('BuildingId', $building->BuildingId);
        })->where('IsDeleted', false)->value('ApartmentNumber');

        if (is_string($existingNumber) && preg_match('/^([A-Za-z]+)\d+$/', trim($existingNumber), $m) === 1) {
            return strtoupper($m[1]);
        }

        if (preg_match('/(?:tòa|toa|block|tháp|thap)\s+([A-Za-z0-9]+)/iu', (string) $building->BuildingName, $m) === 1) {
            $code = strtoupper($m[1]);

            return $code === 'A' ? '' : $code;
        }

        return '';
    }

    /**
     * Cập nhật số tầng (xử lý an toàn ràng buộc unique nếu số tầng đích từng bị xóa mềm).
     */
    public function updateFloor(Floor $floor, int $floorNumber): Floor
    {
        $hasActiveApartments = Apartment::where('FloorId', $floor->FloorId)
            ->where('IsDeleted', false)
            ->whereNotIn('Status', ['SUSPENDED', 'INACTIVE'])
            ->exists();

        if ($hasActiveApartments) {
            throw new BusinessException("Không thể chỉnh sửa Tầng {$floor->FloorNumber}: Vẫn còn căn hộ đang hoạt động trên tầng này.");
        }

        if ($floorNumber <= 0) {
            throw new BusinessException('Số tầng không hợp lệ.');
        }

        $activeExists = Floor::where('BuildingId', $floor->BuildingId)
            ->where('FloorNumber', $floorNumber)
            ->where('FloorId', '!=', $floor->FloorId)
            ->where('IsDeleted', false)
            ->exists();

        if ($activeExists) {
            throw new BusinessException("Tầng {$floorNumber} đã tồn tại trong tòa nhà này.");
        }

        $trashedConflict = Floor::onlyTrashed()
            ->where('BuildingId', $floor->BuildingId)
            ->where('FloorNumber', $floorNumber)
            ->where('FloorId', '!=', $floor->FloorId)
            ->first();

        if ($trashedConflict) {
            if ($trashedConflict->apartments()->withTrashed()->exists()) {
                throw new BusinessException("Số tầng {$floorNumber} đã từng được sử dụng và còn dữ liệu lịch sử căn hộ.");
            }

            $trashedConflict->forceDelete();
        }

        $floor->update(['FloorNumber' => $floorNumber]);

        return $floor;
    }

    /**
     * Xóa tầng sau khi kiểm tra ràng buộc căn hộ trên tầng.
     */
    public function deleteFloor(Floor $floor): int
    {
        $hasApartments = Apartment::where('FloorId', $floor->FloorId)
            ->where('IsDeleted', false)
            ->exists();

        if ($hasApartments) {
            throw new BusinessException("Không thể xóa Tầng {$floor->FloorNumber}: Vẫn còn căn hộ trên tầng này.");
        }

        $floorNumber = (int) $floor->FloorNumber;
        $floor->delete();

        return $floorNumber;
    }
}
