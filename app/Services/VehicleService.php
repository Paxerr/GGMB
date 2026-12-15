<?php

namespace App\Services;

use App\DTOs\VehicleDTO;
use App\Exceptions\BusinessException;
use App\Models\Apartment;
use App\Models\FeeType;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class VehicleService
{
    /**
     * Lấy danh sách phương tiện đã lọc, phân trang kèm bản đồ JS và thống kê KPI.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getIndexData(array $filters): array
    {
        $apartments = Apartment::where('IsDeleted', false)
            ->orderBy('ApartmentNumber')
            ->get();

        $query = Vehicle::with(['apartment.floor.building'])
            ->where('IsDeleted', false);

        $licensePlate = trim((string) ($filters['license_plate'] ?? ''));
        if ($licensePlate !== '') {
            $lowerPlate = mb_strtolower($licensePlate);
            $query->whereRaw('LOWER(LicensePlate) LIKE ?', ["%{$lowerPlate}%"]);
        }

        $vehicleType = trim((string) ($filters['vehicle_type'] ?? ''));
        if ($vehicleType !== '') {
            $query->where('VehicleType', $vehicleType);
        }

        if (! empty($filters['apartment_id'])) {
            $query->where('ApartmentId', (int) $filters['apartment_id']);
        }

        $vehicles = $query->orderBy('VehicleId')->paginate(10)->withQueryString();
        $vehicleTypes = FeeType::vehicleTypeLabels();

        $vehiclesMap = $vehicles->getCollection()->mapWithKeys(function (Vehicle $v) use ($vehicleTypes): array {
            $typeName = $vehicleTypes[$v->VehicleType ?? ''] ?? match ($v->VehicleType ?? '') {
                'CAR' => 'Ô tô',
                'ELECTRIC_BIKE' => 'Xe máy điện',
                'BICYCLE' => 'Xe đạp',
                default => 'Xe máy',
            };

            return [$v->VehicleId => [
                'vehicleId' => $v->VehicleId,
                'licensePlate' => $v->LicensePlate,
                'vehicleType' => $v->VehicleType,
                'typeName' => $typeName,
                'apartmentId' => $v->ApartmentId,
                'apartmentNumber' => $v->apartment?->ApartmentNumber ?? '—',
                'buildingName' => $v->apartment?->floor?->building?->BuildingName ?? 'Tòa A',
                'floorNumber' => $v->apartment?->floor?->FloorNumber ?? 1,
            ]];
        })->toArray();

        $totalVehicles = Vehicle::where('IsDeleted', false)->count();
        $motorbikesCount = Vehicle::where('IsDeleted', false)->where('VehicleType', 'MOTORBIKE')->count();
        $carsCount = Vehicle::where('IsDeleted', false)->where('VehicleType', 'CAR')->count();
        $otherVehiclesCount = max(0, $totalVehicles - $motorbikesCount - $carsCount);

        return [
            'vehicles' => $vehicles,
            'vehiclesMap' => $vehiclesMap,
            'vehicleTypes' => $vehicleTypes,
            'apartments' => $apartments,
            'totalVehicles' => $totalVehicles,
            'motorbikesCount' => $motorbikesCount,
            'carsCount' => $carsCount,
            'otherVehiclesCount' => $otherVehiclesCount,
        ];
    }

    /**
     * Lấy chi tiết phương tiện phục vụ màn hình xem chi tiết và hủy đăng ký.
     *
     * @return array<string, mixed>
     */
    public function getVehicleDisplayData(int $id): array
    {
        $vehicle = Vehicle::with(['apartment.floor.building'])
            ->where('IsDeleted', false)
            ->findOrFail($id);

        $typeName = match ($vehicle->VehicleType ?? '') {
            'CAR' => 'Xe ô tô',
            'ELECTRIC_BIKE' => 'Xe máy điện',
            'BICYCLE' => 'Xe đạp',
            default => 'Xe máy',
        };

        $aptNum = $vehicle->apartment?->ApartmentNumber ?? ('010'.($vehicle->ApartmentId ?? '1'));
        $floorNum = $vehicle->apartment?->floor?->FloorNumber ?? '1';
        $bldgName = $vehicle->apartment?->floor?->building?->BuildingName ?? 'Tòa A';
        $buildingText = "{$bldgName} · Tầng {$floorNum} · {$aptNum}";

        return [
            'vehicle' => $vehicle,
            'typeName' => $typeName,
            'buildingText' => $buildingText,
            'apartmentNumber' => $aptNum,
        ];
    }

    /**
     * Lấy dữ liệu cho màn hình chỉnh sửa phương tiện.
     *
     * @return array<string, mixed>
     */
    public function getEditFormData(int $id): array
    {
        $vehicle = Vehicle::with(['apartment.floor.building'])
            ->where('IsDeleted', false)
            ->findOrFail($id);

        $apartments = Apartment::where('IsDeleted', false)
            ->orderBy('ApartmentNumber')
            ->get();

        return [
            'vehicle' => $vehicle,
            'apartments' => $apartments,
        ];
    }

    /**
     * Đăng ký phương tiện mới (kiểm tra trùng biển số).
     */
    public function createVehicle(VehicleDTO $dto): Vehicle
    {
        $vehicle = DB::transaction(function () use ($dto): Vehicle {
            $exists = Vehicle::whereRaw('LOWER(LicensePlate) = ?', [mb_strtolower($dto->licensePlate)])
                ->where('IsDeleted', false)
                ->lockForUpdate()
                ->exists();

            if ($exists) {
                throw new BusinessException("Biển số xe '{$dto->licensePlate}' đã tồn tại trong danh sách đăng ký của tòa nhà.");
            }

            return Vehicle::create($dto->toModelArray());
        });

        Cache::forget('dashboard_stats');

        return $vehicle->load('apartment.floor.building');
    }

    /**
     * Cập nhật thông tin phương tiện (kiểm tra trùng biển số với xe khác).
     */
    public function updateVehicle(Vehicle $vehicle, VehicleDTO $dto): Vehicle
    {
        $updated = DB::transaction(function () use ($vehicle, $dto): Vehicle {
            $exists = Vehicle::whereRaw('LOWER(LicensePlate) = ?', [mb_strtolower($dto->licensePlate)])
                ->where('IsDeleted', false)
                ->where('VehicleId', '!=', $vehicle->VehicleId)
                ->lockForUpdate()
                ->exists();

            if ($exists) {
                throw new BusinessException("Biển số xe '{$dto->licensePlate}' đã được đăng ký cho một phương tiện khác.");
            }

            $vehicle->update($dto->toModelArray());

            return $vehicle;
        });

        Cache::forget('dashboard_stats');

        return $updated->load('apartment.floor.building');
    }

    /**
     * Hủy đăng ký phương tiện (soft delete).
     */
    public function cancelVehicle(Vehicle $vehicle): void
    {
        $vehicle->delete();
        Cache::forget('dashboard_stats');
    }
}
