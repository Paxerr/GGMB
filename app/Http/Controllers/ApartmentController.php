<?php

namespace App\Http\Controllers;

use App\DTOs\ApartmentDTO;
use App\Http\Requests\Apartment\StoreApartmentRequest;
use App\Http\Requests\Apartment\UpdateApartmentRequest;
use App\Http\Requests\Apartment\UpdateApartmentStatusRequest;
use App\Models\Apartment;
use App\Models\ApartmentResident;
use App\Models\Vehicle;
use App\Services\ApartmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApartmentController extends Controller
{
    public function __construct(
        private readonly ApartmentService $apartmentService
    ) {}

    /**
     * Hiển thị danh sách Căn hộ (SCR-APT-01) kèm Drawer chi tiết và Modal thao tác.
     */
    public function index(Request $request): View
    {
        $buildingId = $request->filled('building_id') ? (int) $request->query('building_id') : null;
        $options = $this->apartmentService->getFilterOptions($buildingId);
        $apartments = $this->apartmentService->getFilteredApartments($request->only([
            'building_id',
            'floor_id',
            'floor_number',
            'status',
            'keyword',
        ]));

        $selectedApartment = $this->apartmentService->findWithRelations(
            $request->filled('selected_id') ? (int) $request->query('selected_id') : null,
            [
                'floor.building',
                'residents' => fn ($q) => $q->where('IsDeleted', false)->where('Status', 'ACTIVE')->with('user'),
                'vehicles' => fn ($q) => $q->where('IsDeleted', false),
                'meterReadings.feeType',
                'invoices',
            ]
        );

        $editApartment = $this->apartmentService->findWithRelations(
            $request->filled('edit_id') ? (int) $request->query('edit_id') : null,
            [
                'floor.building',
                'residents' => fn ($q) => $q->where('IsDeleted', false)->where('Status', 'ACTIVE')->with('user'),
                'vehicles' => fn ($q) => $q->where('IsDeleted', false),
            ]
        );

        $statusApartment = $this->apartmentService->findWithRelations(
            $request->filled('status_id') ? (int) $request->query('status_id') : null,
            ['floor.building', 'residents', 'vehicles', 'invoices']
        );

        return view('apartments.index', [
            'apartments' => $apartments,
            'buildings' => $options['buildings'],
            'floors' => $options['floors'],
            'floorNumbers' => $options['floorNumbers'],
            'availableResidents' => $options['availableResidents'],
            'selectedApartment' => $selectedApartment,
            'editApartment' => $editApartment,
            'statusApartment' => $statusApartment,
        ]);
    }

    /**
     * Màn hình Thêm căn hộ dạng trang độc lập (SCR-APT-04).
     */
    public function create(): View
    {
        return view('apartments.create', $this->apartmentService->getFilterOptions());
    }

    /**
     * Lưu căn hộ mới vào cơ sở dữ liệu (SCR-APT-04).
     */
    public function store(StoreApartmentRequest $request): RedirectResponse|JsonResponse
    {
        $apartment = $this->apartmentService->createApartment(ApartmentDTO::fromStoreRequest($request));
        $message = "Đã tạo căn hộ {$apartment->ApartmentNumber} thành công.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $apartment,
            ]);
        }

        return redirect()->route('apartments.index')
            ->with('success', $message);
    }

    /**
     * Chi tiết Căn hộ (SCR-APT-03).
     */
    public function show(Request $request, Apartment $apartment): View|JsonResponse
    {
        $apartment->loadMissing([
            'floor.building',
            'residents' => fn ($q) => $q->where('IsDeleted', false)->where('Status', 'ACTIVE')->with('user'),
            'vehicles',
            'meterReadings.feeType',
            'invoices',
        ]);

        if ($request->wantsJson()) {
            return response()->json($apartment);
        }

        $request->merge(['selected_id' => $apartment->ApartmentId]);

        return $this->index($request);
    }

    /**
     * Màn hình Chỉnh sửa căn hộ dạng trang độc lập (SCR-APT-05).
     */
    public function edit(Apartment $apartment): View
    {
        $apartment->loadMissing([
            'floor.building',
            'residents' => fn ($q) => $q->where('IsDeleted', false)->where('Status', 'ACTIVE')->with('user'),
            'vehicles' => fn ($q) => $q->where('IsDeleted', false),
        ]);

        return view('apartments.edit', [
            'apartment' => $apartment,
        ]);
    }

    /**
     * Cập nhật thông tin căn hộ (SCR-APT-05).
     */
    public function update(UpdateApartmentRequest $request, Apartment $apartment): RedirectResponse|JsonResponse
    {
        $addResidentUserId = $request->filled('AddResidentUserId')
            ? (int) $request->validated('AddResidentUserId')
            : null;

        $apartment = $this->apartmentService->updateApartment(
            $apartment,
            ApartmentDTO::fromUpdateRequest(
                $request,
                $apartment->FloorId,
                $apartment->Area !== null ? (float) $apartment->Area : null
            ),
            $addResidentUserId
        );
        $message = "Đã cập nhật căn hộ {$apartment->ApartmentNumber} thành công.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $apartment,
            ]);
        }

        return redirect()->route('apartments.index')
            ->with('success', $message);
    }

    /**
     * Thay đổi trạng thái căn hộ (SCR-APT-06).
     */
    public function updateStatus(UpdateApartmentStatusRequest $request, Apartment $apartment): RedirectResponse|JsonResponse
    {
        $newStatus = (string) $request->validated('Status');
        $confirmEvict = $request->boolean('confirm_evict');
        $apartment = $this->apartmentService->updateApartmentStatus($apartment, $newStatus, $confirmEvict);
        $message = "Đã thay đổi trạng thái căn hộ {$apartment->ApartmentNumber} thành {$newStatus}.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $apartment,
            ]);
        }

        return redirect()->route('apartments.index')
            ->with('success', $message);
    }

    /**
     * Khai trừ cư dân khỏi căn hộ.
     */
    public function removeResident(Request $request, Apartment $apartment, ApartmentResident $resident): RedirectResponse|JsonResponse
    {
        $residentName = $this->apartmentService->removeResident($apartment, $resident);
        $message = "Đã khai trừ cư dân '{$residentName}' khỏi căn hộ {$apartment->ApartmentNumber}.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Khai trừ phương tiện khỏi căn hộ.
     */
    public function removeVehicle(Request $request, Apartment $apartment, Vehicle $vehicle): RedirectResponse|JsonResponse
    {
        $plate = $this->apartmentService->removeVehicle($apartment, $vehicle);
        $message = "Đã khai trừ phương tiện '{$plate}' khỏi căn hộ {$apartment->ApartmentNumber}.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }
}
