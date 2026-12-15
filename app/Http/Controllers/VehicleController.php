<?php

namespace App\Http\Controllers;

use App\DTOs\VehicleDTO;
use App\Http\Requests\Vehicle\StoreVehicleRequest;
use App\Http\Requests\Vehicle\UpdateVehicleRequest;
use App\Models\Vehicle;
use App\Services\VehicleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehicleController extends Controller
{
    public function __construct(
        private readonly VehicleService $vehicleService
    ) {}

    /**
     * Danh sách phương tiện & thẻ xe (SCR-VEH-01).
     */
    public function index(Request $request): View
    {
        $data = $this->vehicleService->getIndexData(
            $request->only(['license_plate', 'vehicle_type', 'apartment_id'])
        );

        return view('vehicles.index', $data);
    }

    /**
     * Đăng ký phương tiện mới (SCR-VEH-03).
     */
    public function store(StoreVehicleRequest $request): RedirectResponse|JsonResponse
    {
        $dto = VehicleDTO::fromStoreRequest($request);
        $vehicle = $this->vehicleService->createVehicle($dto);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Đăng ký phương tiện biển số {$vehicle->LicensePlate} thành công.",
                'data' => $vehicle,
            ]);
        }

        return redirect()->route('vehicles.index')
            ->with('success', "Đăng ký phương tiện biển số {$vehicle->LicensePlate} thành công.");
    }

    /**
     * Xem chi tiết phương tiện (SCR-VEH-02).
     */
    public function show(int $id): View
    {
        return view('vehicles.show', $this->vehicleService->getVehicleDisplayData($id));
    }

    /**
     * Chỉnh sửa phương tiện (SCR-VEH-04).
     */
    public function edit(int $id): View
    {
        return view('vehicles.edit', $this->vehicleService->getEditFormData($id));
    }

    /**
     * Cập nhật thông tin phương tiện (SCR-VEH-04).
     */
    public function update(UpdateVehicleRequest $request, int $id): RedirectResponse|JsonResponse
    {
        $vehicle = Vehicle::where('IsDeleted', false)->findOrFail($id);
        $dto = VehicleDTO::fromUpdateRequest($request);
        $vehicle = $this->vehicleService->updateVehicle($vehicle, $dto);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Cập nhật thông tin phương tiện biển số {$vehicle->LicensePlate} thành công.",
                'data' => $vehicle,
            ]);
        }

        return redirect()->route('vehicles.index')
            ->with('success', "Cập nhật thông tin phương tiện biển số {$vehicle->LicensePlate} thành công.");
    }

    /**
     * Màn hình xác nhận hủy đăng ký phương tiện (SCR-VEH-05).
     */
    public function cancel(int $id): View
    {
        return view('vehicles.cancel', $this->vehicleService->getVehicleDisplayData($id));
    }

    /**
     * Thực hiện hủy đăng ký phương tiện (Soft delete).
     */
    public function confirmCancel(int $id, Request $request): RedirectResponse|JsonResponse
    {
        $vehicle = Vehicle::where('IsDeleted', false)->findOrFail($id);
        $plate = $vehicle->LicensePlate;

        $this->vehicleService->cancelVehicle($vehicle);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Đã hủy đăng ký phương tiện biển số {$plate} thành công.",
                'data' => $vehicle,
            ]);
        }

        return redirect()->route('vehicles.index')
            ->with('success', "Đã hủy đăng ký phương tiện biển số {$plate} thành công.");
    }
}
