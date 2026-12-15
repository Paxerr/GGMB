<?php

namespace App\Services;

use App\DTOs\ResidentDTO;
use App\Models\Apartment;
use App\Models\ApartmentResident;
use App\Models\Building;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ResidentService
{
    /**
     * Lấy danh sách cư dân đã lọc, phân trang cùng dữ liệu tòa nhà và căn hộ cho bộ lọc.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getIndexData(array $filters): array
    {
        $buildings = Building::where('IsDeleted', false)
            ->orderBy('BuildingId')
            ->get();

        $apartmentsQuery = Apartment::with('floor.building')
            ->where('IsDeleted', false)
            ->orderBy('ApartmentNumber');

        $buildingId = ! empty($filters['building_id']) ? (int) $filters['building_id'] : null;
        if ($buildingId !== null) {
            $apartmentsQuery->whereHas('floor', function ($q) use ($buildingId): void {
                $q->where('BuildingId', $buildingId);
            });
        }

        $apartments = $apartmentsQuery->get();

        $query = User::with(['apartmentResidents' => function ($q): void {
            $q->where('IsDeleted', false)->with('apartment.floor.building');
        }])
            ->where('IsDeleted', false)
            ->where(function ($q): void {
                $q->where('Role', 'RESIDENT')
                    ->orWhereHas('apartmentResidents', function ($sub): void {
                        $sub->where('IsDeleted', false);
                    });
            });

        $keyword = trim((string) ($filters['keyword'] ?? ''));
        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword): void {
                $q->where('FullName', 'like', "%{$keyword}%")
                    ->orWhere('CitizenId', 'like', "%{$keyword}%")
                    ->orWhere('Phone', 'like', "%{$keyword}%")
                    ->orWhere('Email', 'like', "%{$keyword}%");
            });
        }

        if ($buildingId !== null) {
            $query->whereHas('apartmentResidents', function ($q) use ($buildingId): void {
                $q->where('IsDeleted', false)
                    ->where('Status', 'ACTIVE')
                    ->whereHas('apartment.floor', function ($fq) use ($buildingId): void {
                        $fq->where('BuildingId', $buildingId);
                    });
            });
        }

        if (! empty($filters['apartment_id'])) {
            $aptId = (int) $filters['apartment_id'];
            $query->whereHas('apartmentResidents', function ($q) use ($aptId): void {
                $q->where('ApartmentId', $aptId)
                    ->where('Status', 'ACTIVE')
                    ->where('IsDeleted', false);
            });
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status === 'ACTIVE') {
            $query->whereHas('apartmentResidents', function ($q): void {
                $q->where('Status', 'ACTIVE')->where('IsDeleted', false);
            });
        } elseif ($status === 'INACTIVE') {
            $query->where(function ($q): void {
                $q->whereDoesntHave('apartmentResidents', function ($sub): void {
                    $sub->where('Status', 'ACTIVE')->where('IsDeleted', false);
                })->orWhere('Status', 'INACTIVE');
            });
        }

        $residents = $query->orderBy('UserId')->paginate(10)->withQueryString();

        return [
            'residents' => $residents,
            'buildings' => $buildings,
            'apartments' => $apartments,
        ];
    }

    /**
     * Lấy thông tin chi tiết cư dân kèm payload chuẩn hóa cho popup JSON.
     *
     * @return array{resident: User, activeResidency: ?ApartmentResident, json: array<string, mixed>}
     */
    public function getResidentDetail(int $id): array
    {
        $resident = User::with(['apartmentResidents' => function ($q): void {
            $q->where('IsDeleted', false)->with('apartment.floor.building');
        }])
            ->where('UserId', $id)
            ->where('IsDeleted', false)
            ->firstOrFail();

        $activeResidencies = $resident->apartmentResidents instanceof Collection
            ? $resident->apartmentResidents->where('Status', 'ACTIVE')->where('IsDeleted', false)->values()
            : collect();
        $activeResidency = $activeResidencies->first();
        $activeApartments = $activeResidencies
            ->map(fn ($r) => $r->apartment?->ApartmentNumber)
            ->filter()
            ->unique()
            ->implode(', ');

        return [
            'resident' => $resident,
            'activeResidency' => $activeResidency,
            'json' => [
                'user_id' => $resident->UserId,
                'full_name' => $resident->FullName,
                'citizen_id' => $resident->CitizenId,
                'phone' => $resident->Phone,
                'email' => $resident->Email,
                'apartment_number' => $activeApartments !== '' ? $activeApartments : '—',
                'building_name' => $activeResidency?->apartment?->floor?->building?->BuildingName ?? '—',
                'floor_number' => $activeResidency?->apartment?->floor?->FloorNumber ?? '—',
                'start_date' => $activeResidency?->StartDate ? Carbon::parse($activeResidency->StartDate)->format('d/m/Y') : '—',
                'residence_status' => $activeResidency?->Status ?? 'INACTIVE',
            ],
        ];
    }

    /**
     * Dữ liệu form tạo mới cư dân.
     *
     * @return array<string, mixed>
     */
    public function getCreateFormData(): array
    {
        $apartments = Apartment::with('floor.building')
            ->where('IsDeleted', false)
            ->orderBy('ApartmentNumber')
            ->get();

        $residents = User::with(['apartmentResidents.apartment'])
            ->where('Role', 'RESIDENT')
            ->where('IsDeleted', false)
            ->orderByDesc('UserId')
            ->paginate(10);

        return [
            'apartments' => $apartments,
            'residents' => $residents,
        ];
    }

    /**
     * Tiếp nhận cư dân mới và gán vào danh sách căn hộ (nếu có).
     *
     * @param  array<int, int>  $apartmentIds
     */
    public function createResident(ResidentDTO $dto, array $apartmentIds): User
    {
        $user = DB::transaction(function () use ($dto, $apartmentIds): User {
            $userData = $dto->toUserArray();

            if (empty($userData['UserName'])) {
                $userData['UserName'] = 'resident_'.Str::random(6);
            }
            if (empty($userData['PasswordHash'])) {
                $userData['PasswordHash'] = bcrypt('password123');
            }

            $user = User::create($userData);

            foreach ($apartmentIds as $aptId) {
                ApartmentResident::create([
                    'ApartmentId' => $aptId,
                    'UserId' => $user->UserId,
                    'StartDate' => $dto->startDate ?? now()->toDateString(),
                    'EndDate' => $dto->endDate,
                    'Status' => $dto->status ?? 'ACTIVE',
                    'IsDeleted' => false,
                ]);

                Apartment::where('ApartmentId', $aptId)->update([
                    'Status' => 'OCCUPIED',
                ]);
            }

            return $user;
        });

        Cache::forget('dashboard_stats');

        return $user;
    }

    /**
     * Dữ liệu form chỉnh sửa thông tin cư dân.
     *
     * @return array<string, mixed>
     */
    public function getEditFormData(int $id): array
    {
        $resident = User::with(['apartmentResidents' => function ($q): void {
            $q->where('IsDeleted', false)->with('apartment.floor.building');
        }])
            ->where('UserId', $id)
            ->where('IsDeleted', false)
            ->firstOrFail();

        $apartments = Apartment::with('floor.building')
            ->where('IsDeleted', false)
            ->orderBy('ApartmentNumber')
            ->get();

        $activeResidency = $resident->apartmentResidents instanceof Collection
            ? $resident->apartmentResidents->where('IsDeleted', false)->firstWhere('Status', 'ACTIVE')
            : null;

        return [
            'resident' => $resident,
            'apartments' => $apartments,
            'activeResidency' => $activeResidency,
        ];
    }

    /**
     * Cập nhật thông tin hồ sơ và đồng bộ căn hộ cư trú của cư dân.
     *
     * @param  array<int, int>  $selectedApartmentIds
     */
    public function updateResident(User $resident, ResidentDTO $dto, array $selectedApartmentIds, bool $syncApartments = false): User
    {
        DB::transaction(function () use ($resident, $dto, $selectedApartmentIds, $syncApartments): void {
            $updateData = [
                'FullName' => $dto->fullName,
                'CitizenId' => $dto->citizenId ?? $resident->CitizenId,
                'Phone' => $dto->phone ?? $resident->Phone,
                'Email' => $dto->email ?? $resident->Email,
            ];

            if ($dto->password !== null && $dto->password !== '') {
                $updateData['PasswordHash'] = bcrypt($dto->password);
            }

            $resident->update($updateData);

            if ($syncApartments || ! empty($selectedApartmentIds)) {
                $selectedCollection = collect($selectedApartmentIds);

                $currentActives = ApartmentResident::where('UserId', $resident->UserId)
                    ->where('Status', 'ACTIVE')
                    ->where('IsDeleted', false)
                    ->get();

                $currentIds = $currentActives->pluck('ApartmentId')->map(fn ($v): int => (int) $v)->values();

                foreach ($currentActives as $act) {
                    if (! $selectedCollection->contains((int) $act->ApartmentId)) {
                        $act->update([
                            'Status' => 'INACTIVE',
                            'EndDate' => now()->toDateString(),
                        ]);

                        $this->syncApartmentVacancy((int) $act->ApartmentId, true);
                    }
                }

                foreach ($selectedCollection as $aptId) {
                    $existing = ApartmentResident::where('UserId', $resident->UserId)
                        ->where('ApartmentId', $aptId)
                        ->where('IsDeleted', false)
                        ->orderByDesc('ApartmentResidentId')
                        ->first();

                    if ($existing) {
                        if ($existing->Status !== 'ACTIVE') {
                            $existing->update([
                                'Status' => 'ACTIVE',
                                'StartDate' => $dto->startDate ?? $existing->StartDate ?? now()->toDateString(),
                                'EndDate' => null,
                            ]);
                        }
                    } else {
                        ApartmentResident::create([
                            'ApartmentId' => $aptId,
                            'UserId' => $resident->UserId,
                            'StartDate' => $dto->startDate ?? now()->toDateString(),
                            'EndDate' => $dto->endDate,
                            'Status' => 'ACTIVE',
                            'IsDeleted' => false,
                        ]);
                    }

                    Apartment::where('ApartmentId', $aptId)->update([
                        'Status' => 'OCCUPIED',
                    ]);
                }

                $hasRemainingActive = ApartmentResident::where('UserId', $resident->UserId)
                    ->where('Status', 'ACTIVE')
                    ->where('IsDeleted', false)
                    ->exists();

                if ($resident->Status !== 'LOCKED') {
                    $resident->update(['Status' => $hasRemainingActive ? 'ACTIVE' : 'INACTIVE']);
                }
            }
        });

        Cache::forget('dashboard_stats');

        return $resident;
    }

    /**
     * Cập nhật trạng thái cư trú (vào căn hộ hoặc rời khỏi căn hộ chỉ định).
     *
     * @param  array<int, int>  $apartmentIds
     * @param  array<int, int>  $leaveApartmentIds
     */
    public function updateResidentStatus(
        User $resident,
        string $newStatus,
        array $apartmentIds,
        array $leaveApartmentIds
    ): User {
        DB::transaction(function () use ($resident, $newStatus, $apartmentIds, $leaveApartmentIds): void {
            if ($newStatus === 'INACTIVE') {
                $activeQuery = ApartmentResident::where('UserId', $resident->UserId)
                    ->where('Status', 'ACTIVE')
                    ->where('IsDeleted', false);

                if (! empty($leaveApartmentIds)) {
                    $activeQuery->whereIn('ApartmentId', $leaveApartmentIds);
                }

                $activeResidencies = $activeQuery->get();

                foreach ($activeResidencies as $residency) {
                    $residency->update([
                        'Status' => 'INACTIVE',
                        'EndDate' => now()->toDateString(),
                    ]);

                    $this->syncApartmentVacancy((int) $residency->ApartmentId, removeVehiclesWhenVacant: true);
                }

                $hasRemainingActive = ApartmentResident::where('UserId', $resident->UserId)
                    ->where('Status', 'ACTIVE')
                    ->where('IsDeleted', false)
                    ->exists();

                // Không bao giờ tự mở khóa tài khoản đang bị LOCKED khi cập nhật quan hệ cư trú
                if ($resident->Status !== 'LOCKED') {
                    $resident->update(['Status' => $hasRemainingActive ? 'ACTIVE' : 'INACTIVE']);
                }
            } elseif (! empty($apartmentIds)) {
                if ($resident->Status !== 'LOCKED') {
                    $resident->update(['Status' => $newStatus]);
                }
                $oldActiveResidencies = ApartmentResident::where('UserId', $resident->UserId)
                    ->where('Status', 'ACTIVE')
                    ->where('IsDeleted', false)
                    ->whereNotIn('ApartmentId', $apartmentIds)
                    ->get();

                foreach ($oldActiveResidencies as $oldResidency) {
                    $oldResidency->update([
                        'Status' => 'INACTIVE',
                        'EndDate' => now()->toDateString(),
                    ]);

                    $this->syncApartmentVacancy((int) $oldResidency->ApartmentId, true);
                }

                foreach ($apartmentIds as $aptId) {
                    $existing = ApartmentResident::where('UserId', $resident->UserId)
                        ->where('ApartmentId', $aptId)
                        ->where('IsDeleted', false)
                        ->first();

                    if ($existing) {
                        $existing->update([
                            'Status' => 'ACTIVE',
                            'StartDate' => $existing->StartDate ?? now()->toDateString(),
                            'EndDate' => null,
                        ]);
                    } else {
                        ApartmentResident::create([
                            'UserId' => $resident->UserId,
                            'ApartmentId' => $aptId,
                            'StartDate' => now()->toDateString(),
                            'Status' => 'ACTIVE',
                            'IsDeleted' => false,
                        ]);
                    }

                    Apartment::where('ApartmentId', $aptId)->update(['Status' => 'OCCUPIED']);
                }
            }
        });

        Cache::forget('dashboard_stats');

        return $resident;
    }

    /**
     * Tách chuỗi ID căn hộ phân tách bởi dấu phẩy thành mảng số nguyên duy nhất.
     *
     * @return array<int, int>
     */
    public function parseApartmentIds(?string $raw): array
    {
        return collect(explode(',', (string) ($raw ?? '')))
            ->map(fn ($v): int => (int) trim($v))
            ->filter(fn (int $v): bool => $v > 0)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Đồng bộ trạng thái VACANT cho căn hộ nếu không còn cư dân ACTIVE nào.
     */
    private function syncApartmentVacancy(int $apartmentId, bool $removeVehiclesWhenVacant = false): void
    {
        $stillOccupied = ApartmentResident::where('ApartmentId', $apartmentId)
            ->where('Status', 'ACTIVE')
            ->where('IsDeleted', false)
            ->exists();

        if (! $stillOccupied) {
            Apartment::where('ApartmentId', $apartmentId)
                ->where('Status', 'OCCUPIED')
                ->update(['Status' => 'VACANT']);

            if ($removeVehiclesWhenVacant) {
                Vehicle::where('ApartmentId', $apartmentId)
                    ->where('IsDeleted', false)
                    ->get()
                    ->each(fn (Vehicle $vehicle) => $vehicle->delete());
            }
        }
    }
}
