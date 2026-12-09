<?php

namespace App\Http\Controllers;

use App\DTOs\BuildingDTO;
use App\Http\Requests\Building\StoreBuildingRequest;
use App\Http\Requests\Building\StoreFloorRequest;
use App\Http\Requests\Building\UpdateBuildingRequest;
use App\Http\Requests\Building\UpdateFloorRequest;
use App\Models\Building;
use App\Models\Floor;
use App\Services\BuildingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BuildingController extends Controller
{
    public function __construct(
        private readonly BuildingService $buildingService
    ) {}

    /**
     * Hiển thị danh sách Tòa & tầng (SCR-BLD-01).
     */
    public function index(Request $request): View
    {
        $buildingId = $request->filled('building_id') ? (int) $request->query('building_id') : null;

        return view('buildings.index', $this->buildingService->getBuildingsWithFloors($buildingId));
    }

    /**
     * Hiển thị giao diện Thêm tòa nhà (SCR-BLD-02).
     */
    public function create(): View
    {
        return view('buildings.create');
    }

    /**
     * Xử lý lưu thông tin tòa nhà mới vào cơ sở dữ liệu.
     */
    public function store(StoreBuildingRequest $request): RedirectResponse|JsonResponse
    {
        $building = $this->buildingService->createBuilding(BuildingDTO::fromRequest($request));
        $message = "Tòa nhà '{$building->BuildingName}' đã được tạo thành công.";
        $redirectUrl = route('buildings.index', ['building_id' => $building->BuildingId]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $building,
                'redirect' => $redirectUrl,
            ]);
        }

        return redirect($redirectUrl)
            ->with('status', $message);
    }

    /**
     * Hiển thị giao diện Chỉnh sửa tòa nhà (SCR-BLD-03).
     */
    public function edit(Building $building): View
    {
        return view('buildings.edit', [
            'building' => $building,
        ]);
    }

    /**
     * Cập nhật thông tin tòa nhà.
     */
    public function update(UpdateBuildingRequest $request, Building $building): RedirectResponse|JsonResponse
    {
        $building = $this->buildingService->updateBuilding($building, BuildingDTO::fromRequest($request));
        $message = "Tòa nhà '{$building->BuildingName}' đã được cập nhật thành công.";
        $redirectUrl = route('buildings.index', ['building_id' => $building->BuildingId]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $building,
            ]);
        }

        return redirect($redirectUrl)
            ->with('status', $message);
    }

    /**
     * Xóa tòa nhà (SCR-BLD-04).
     */
    public function destroy(Building $building): RedirectResponse|JsonResponse
    {
        $name = $this->buildingService->deleteBuilding($building);
        $message = "Đã xóa tòa nhà '{$name}' thành công.";

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'redirect' => route('buildings.index'),
            ]);
        }

        return redirect()->route('buildings.index')
            ->with('status', $message);
    }

    /**
     * Thêm tầng mới cho tòa nhà.
     */
    public function storeFloor(StoreFloorRequest $request, Building $building): RedirectResponse|JsonResponse
    {
        $floorNumber = (int) $request->validated('floor_number');
        $unitCount = (int) ($request->validated('unit_count') ?? 0);
        $note = $request->validated('note');

        $floor = $this->buildingService->createFloor($building, $floorNumber, $unitCount, $note);
        $message = $unitCount > 0
            ? "Đã thêm Tầng {$floorNumber} và {$unitCount} căn hộ trống vào tòa {$building->BuildingName} thành công."
            : "Đã thêm Tầng {$floorNumber} vào tòa {$building->BuildingName} thành công.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $floor,
            ]);
        }

        return redirect()->route('buildings.index', ['building_id' => $building->BuildingId])
            ->with('status', $message);
    }

    /**
     * Cập nhật thông tin tầng.
     */
    public function updateFloor(UpdateFloorRequest $request, Floor $floor): RedirectResponse|JsonResponse
    {
        $floorNumber = (int) $request->validated('floor_number');
        $floor = $this->buildingService->updateFloor($floor, $floorNumber);
        $message = "Đã cập nhật Tầng {$floorNumber} thành công.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $floor,
            ]);
        }

        return redirect()->route('buildings.index', ['building_id' => $floor->BuildingId])
            ->with('status', $message);
    }

    /**
     * Xóa tầng.
     */
    public function destroyFloor(Floor $floor): RedirectResponse|JsonResponse
    {
        $bldId = $floor->BuildingId;
        $num = $this->buildingService->deleteFloor($floor);
        $message = "Đã xóa Tầng {$num} thành công.";

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        return redirect()->route('buildings.index', ['building_id' => $bldId])
            ->with('status', $message);
    }
}
