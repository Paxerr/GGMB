<?php

namespace App\Http\Controllers;

use App\DTOs\ResidentDTO;
use App\Http\Requests\Resident\StoreResidentRequest;
use App\Http\Requests\Resident\UpdateResidentRequest;
use App\Http\Requests\Resident\UpdateResidentStatusRequest;
use App\Models\User;
use App\Services\ResidentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResidentController extends Controller
{
    public function __construct(
        private readonly ResidentService $residentService
    ) {}

    /**
     * Hiển thị danh bạ cư dân (SCR-RES-01).
     */
    public function index(Request $request): View
    {
        $data = $this->residentService->getIndexData(
            $request->only(['keyword', 'building_id', 'apartment_id', 'status'])
        );

        return view('residents.index', $data);
    }

    /**
     * Chi tiết cư dân (SCR-RES-02).
     */
    public function show(int $id): JsonResponse|View
    {
        $detail = $this->residentService->getResidentDetail($id);

        if (request()->wantsJson()) {
            return response()->json($detail['json']);
        }

        return view('residents.show', [
            'resident' => $detail['resident'],
            'activeResidency' => $detail['activeResidency'],
        ]);
    }

    /**
     * Màn hình tạo cư dân mới (SCR-RES-03).
     */
    public function create(): View
    {
        return view('residents.create', $this->residentService->getCreateFormData());
    }

    /**
     * Tiếp nhận cư dân mới vào hệ thống (SCR-RES-03).
     */
    public function store(StoreResidentRequest $request): RedirectResponse|JsonResponse
    {
        $dto = ResidentDTO::fromStoreRequest($request);
        $selectedAptIds = $this->residentService->parseApartmentIds((string) ($request->input('ApartmentId') ?? ''));
        $user = $this->residentService->createResident($dto, $selectedAptIds);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Tiếp nhận cư dân thành công!',
                'resident' => $user,
            ]);
        }

        return redirect()->route('residents.index')
            ->with('success', "Tiếp nhận cư dân {$user->FullName} thành công!");
    }

    /**
     * Màn hình chỉnh sửa thông tin cư dân (SCR-RES-04).
     */
    public function edit(int $id): View
    {
        return view('residents.edit', $this->residentService->getEditFormData($id));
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
        $hasApartmentInput = $request->has('ApartmentId')
            || $request->has('apartment_id')
            || $request->has('apartment_ids');
        $rawAptInput = $request->input('apartment_ids')
            ?? $request->input('ApartmentId')
            ?? $request->input('apartment_id');
        $selectedAptIds = is_array($rawAptInput)
            ? collect($rawAptInput)->map(fn ($v): int => (int) $v)->filter(fn (int $v): bool => $v > 0)->unique()->values()->all()
            : $this->residentService->parseApartmentIds((string) ($rawAptInput ?? ''));

        $this->residentService->updateResident($resident, $dto, $selectedAptIds, $hasApartmentInput);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Cập nhật thông tin cư dân thành công!',
                'data' => $resident,
            ]);
        }

        return redirect()->route('residents.show', $resident->UserId)
            ->with('success', 'Cập nhật thông tin cư dân thành công!');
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
            ->map(fn ($v): int => (int) $v)
            ->filter()
            ->unique()
            ->values()
            ->all();
        if (empty($apartmentIds) && $request->validated('apartment_id')) {
            $apartmentIds = [(int) $request->validated('apartment_id')];
        }

        $leaveApartmentIds = collect($request->validated('leave_apartment_ids', []))
            ->map(fn ($v): int => (int) $v)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $this->residentService->updateResidentStatus($resident, $newStatus, $apartmentIds, $leaveApartmentIds);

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
