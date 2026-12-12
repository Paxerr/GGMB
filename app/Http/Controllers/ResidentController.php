<?php

namespace App\Http\Controllers;

use App\DTOs\ResidentDTO;
use App\Http\Requests\Resident\StoreResidentRequest;
use App\Http\Requests\Resident\UpdateResidentRequest;
use App\Http\Requests\Resident\UpdateResidentStatusRequest;
use App\Models\Apartment;
use App\Models\ApartmentResident;
use App\Models\Building;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ResidentController extends Controller
{
    /**
     * Hiển thị danh bạ cư dân (SCR-RES-01).
     */
    public function index(Request $request): View
    {
        $buildings = Building::where('IsDeleted', false)
            ->orderBy('BuildingId')
            ->get();

        $apartmentsQuery = Apartment::with('floor.building')
            ->where('IsDeleted', false)
            ->orderBy('ApartmentNumber');

        if ($request->filled('building_id')) {
            $buildingId = (int) $request->input('building_id');
            $apartmentsQuery->whereHas('floor', function ($q) use ($buildingId): void {
                $q->where('BuildingId', $buildingId);
            });
        }

        $apartments = $apartmentsQuery->get();

        $query = User::with(['apartmentResidents.apartment.floor.building'])
            ->where('IsDeleted', false)
            ->where(function ($q): void {
                $q->where('Role', 'RESIDENT')
                    ->orWhereHas('apartmentResidents');
            });

        // Lọc theo từ khóa: Họ tên / CCCD / SĐT
        if ($request->filled('keyword')) {
            $kw = trim((string) $request->input('keyword'));
            $query->where(function ($q) use ($kw): void {
                $q->where('FullName', 'like', "%{$kw}%")
                    ->orWhere('CitizenId', 'like', "%{$kw}%")
                    ->orWhere('Phone', 'like', "%{$kw}%")
                    ->orWhere('Email', 'like', "%{$kw}%");
            });
        }

        // Lọc theo Tòa nhà (BuildingId)
        if ($request->filled('building_id')) {
            $buildingId = (int) $request->input('building_id');
            $query->whereHas('apartmentResidents', function ($q) use ($buildingId): void {
                $q->where('IsDeleted', false)
                    ->whereHas('apartment.floor', function ($fq) use ($buildingId): void {
                        $fq->where('BuildingId', $buildingId);
                    });
            });
        }

        // Lọc theo Căn hộ (ApartmentId)
        if ($request->filled('apartment_id')) {
            $aptId = (int) $request->input('apartment_id');
            $query->whereHas('apartmentResidents', function ($q) use ($aptId): void {
                $q->where('ApartmentId', $aptId)
                    ->where('Status', 'ACTIVE')
                    ->where('IsDeleted', false);
            });
        }

        // Lọc theo Trạng thái cư trú
        if ($request->filled('status')) {
            $status = (string) $request->input('status');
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
        }

        $residents = $query->orderBy('UserId')->paginate(10)->withQueryString();

        return view('residents.index', [
            'residents' => $residents,
            'buildings' => $buildings,
            'apartments' => $apartments,
        ]);
    }

    /**
     * Chi tiết cư dân (SCR-RES-02).
     */
    public function show(int $id): JsonResponse|View
    {
        $resident = User::with(['apartmentResidents.apartment.floor.building'])
            ->where('UserId', $id)
            ->where('IsDeleted', false)
            ->firstOrFail();

        $activeResidencies = $resident->apartmentResidents instanceof Collection
            ? $resident->apartmentResidents->where('Status', 'ACTIVE')->values()
            : collect();
        $activeResidency = $activeResidencies->first();
        $activeApartments = $activeResidencies
            ->map(fn ($r) => $r->apartment?->ApartmentNumber)
            ->filter()
            ->unique()
            ->implode(', ');

        if (request()->wantsJson()) {
            return response()->json([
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
            ]);
        }

        return view('residents.show', [
            'resident' => $resident,
            'activeResidency' => $activeResidency,
        ]);
    }

    /**
     * Màn hình tạo cư dân mới (SCR-RES-03).
     */
    public function create(): View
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

        return view('residents.create', [
            'apartments' => $apartments,
            'residents' => $residents,
        ]);
    }

    /**
     * Tiếp nhận cư dân mới vào hệ thống (SCR-RES-03).
     */
    public function store(StoreResidentRequest $request): RedirectResponse|JsonResponse
    {
        $dto = ResidentDTO::fromStoreRequest($request);

        return DB::transaction(function () use ($dto, $request) {
            $userData = $dto->toUserArray();

            // Tự tạo UserName nếu chưa có
            if (empty($userData['UserName'])) {
                $userData['UserName'] = 'resident_'.Str::random(6);
            }
            if (empty($userData['PasswordHash'])) {
                $userData['PasswordHash'] = bcrypt('password123');
            }

            $user = User::create($userData);

            // Gắn vào các căn hộ nếu có ApartmentId (hỗ trợ nhiều căn hộ phân tách bởi dấu phẩy)
            $selectedAptIds = collect(explode(',', (string) ($request->input('ApartmentId') ?? '')))
                ->map(fn ($v) => (int) trim($v))
                ->filter(fn ($v) => $v > 0)
                ->unique()
                ->values();

            foreach ($selectedAptIds as $aptId) {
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

            Cache::forget('dashboard_stats');

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Tiếp nhận cư dân thành công!',
                    'resident' => $user,
                ]);
            }

            return redirect()->route('residents.index')
                ->with('success', "Tiếp nhận cư dân {$user->FullName} thành công!");
        });
    }

    /**
     * Màn hình chỉnh sửa thông tin cư dân (SCR-RES-04).
     */
    public function edit(int $id): View
    {
        $resident = User::with(['apartmentResidents.apartment.floor.building'])
            ->where('UserId', $id)
            ->where('IsDeleted', false)
            ->firstOrFail();

        $apartments = Apartment::with('floor.building')
            ->where('IsDeleted', false)
            ->orderBy('ApartmentNumber')
            ->get();

        $activeResidency = $resident->apartmentResidents instanceof Collection
            ? $resident->apartmentResidents->firstWhere('Status', 'ACTIVE')
            : null;

        return view('residents.edit', [
            'resident' => $resident,
            'apartments' => $apartments,
            'activeResidency' => $activeResidency,
        ]);
    }

    /**
     * Cập nhật thông tin cư dân (SCR-RES-04).
     */
    public function update(UpdateResidentRequest $request, int $id): RedirectResponse|JsonResponse
    {
        $resident = User::where('UserId', $id)
            ->where('IsDeleted', false)
            ->firstOrFail();

        $dto = ResidentDTO::fromUpdateRequest($request);

        return DB::transaction(function () use ($resident, $dto, $request) {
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

            $selectedAptIds = collect(explode(',', (string) ($request->input('ApartmentId') ?? '')))
                ->map(fn ($v) => (int) trim($v))
                ->filter(fn ($v) => $v > 0)
                ->unique()
                ->values();

            if ($selectedAptIds->isNotEmpty()) {
                $currentActives = ApartmentResident::where('UserId', $resident->UserId)
                    ->where('Status', 'ACTIVE')
                    ->where('IsDeleted', false)
                    ->get();

                $currentIds = $currentActives->pluck('ApartmentId')->map(fn ($v) => (int) $v)->values();

                // Đóng các căn hộ không còn nằm trong danh sách chọn
                foreach ($currentActives as $act) {
                    if (! $selectedAptIds->contains((int) $act->ApartmentId)) {
                        $act->update([
                            'Status' => 'INACTIVE',
                            'EndDate' => now()->toDateString(),
                        ]);

                        $stillOccupied = ApartmentResident::where('ApartmentId', $act->ApartmentId)
                            ->where('Status', 'ACTIVE')
                            ->where('IsDeleted', false)
                            ->exists();
                        if (! $stillOccupied) {
                            Apartment::where('ApartmentId', $act->ApartmentId)->update(['Status' => 'VACANT']);
                        }
                    }
                }

                // Thêm các căn hộ mới được chọn
                foreach ($selectedAptIds as $aptId) {
                    if (! $currentIds->contains($aptId)) {
                        ApartmentResident::create([
                            'ApartmentId' => $aptId,
                            'UserId' => $resident->UserId,
                            'StartDate' => $dto->startDate ?? now()->toDateString(),
                            'EndDate' => $dto->endDate,
                            'Status' => 'ACTIVE',
                            'IsDeleted' => false,
                        ]);

                        Apartment::where('ApartmentId', $aptId)->update([
                            'Status' => 'OCCUPIED',
                        ]);
                    }
                }
            }

            Cache::forget('dashboard_stats');

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Cập nhật thông tin cư dân thành công!',
                    'data' => $resident,
                ]);
            }

            return redirect()->route('residents.show', $resident->UserId)
                ->with('success', 'Cập nhật thông tin cư dân thành công!');
        });
    }

    /**
     * Cập nhật trạng thái cư trú của cư dân.
     */
    public function updateStatus(UpdateResidentStatusRequest $request, int $id): RedirectResponse|JsonResponse
    {
        $resident = User::where('UserId', $id)
            ->where('IsDeleted', false)
            ->firstOrFail();

        $newStatus = (string) $request->validated('Status');
        $apartmentIds = collect($request->validated('apartment_ids', []))
            ->map(fn ($v) => (int) $v)
            ->filter()
            ->unique()
            ->values()
            ->all();
        if (empty($apartmentIds) && $request->validated('apartment_id')) {
            $apartmentIds = [(int) $request->validated('apartment_id')];
        }

        $leaveApartmentIds = collect($request->validated('leave_apartment_ids', []))
            ->map(fn ($v) => (int) $v)
            ->filter()
            ->unique()
            ->values()
            ->all();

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

                    $stillOccupied = ApartmentResident::where('ApartmentId', $residency->ApartmentId)
                        ->where('Status', 'ACTIVE')
                        ->where('IsDeleted', false)
                        ->exists();

                    if (! $stillOccupied) {
                        Apartment::where('ApartmentId', $residency->ApartmentId)->update(['Status' => 'VACANT']);
                        \App\Models\Vehicle::where('ApartmentId', $residency->ApartmentId)->delete();
                    }
                }

                $hasRemainingActive = ApartmentResident::where('UserId', $resident->UserId)
                    ->where('Status', 'ACTIVE')
                    ->where('IsDeleted', false)
                    ->exists();

                $resident->update(['Status' => $hasRemainingActive ? 'ACTIVE' : 'INACTIVE']);
            } elseif (! empty($apartmentIds)) {
                $resident->update(['Status' => $newStatus]);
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

                    $stillOccupied = ApartmentResident::where('ApartmentId', $oldResidency->ApartmentId)
                        ->where('Status', 'ACTIVE')
                        ->where('IsDeleted', false)
                        ->exists();

                    if (! $stillOccupied) {
                        Apartment::where('ApartmentId', $oldResidency->ApartmentId)->update(['Status' => 'VACANT']);
                    }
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

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Đã cập nhật trạng thái cư trú của {$resident->FullName} thành công.",
                'data' => $resident,
            ]);
        }

        return redirect()->route('residents.index')
            ->with('success', "Đã cập nhật trạng thái cư trú của {$resident->FullName} thành công.");
    }
}
