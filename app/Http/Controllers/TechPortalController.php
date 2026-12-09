<?php

namespace App\Http\Controllers;

use App\DTOs\TechTaskDTO;
use App\DTOs\TechUtilityDTO;
use App\Http\Requests\Tech\CompleteTaskRequest;
use App\Http\Requests\Tech\StoreTechUtilityRequest;
use App\Models\Apartment;
use App\Models\Building;
use App\Models\FeeType;
use App\Models\Floor;
use App\Models\MeterReading;
use App\Models\Ticket;
use App\Models\TicketResponse;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class TechPortalController extends Controller
{
    /**
     * Lấy thông tin tài khoản kỹ thuật viên hiện tại.
     */
    protected function getCurrentTech(): User
    {
        /** @var User|null $user */
        $user = auth()->user();

        if ($user && $user->Role === 'TECHNICIAN') {
            return $user;
        }

        return User::where('Role', 'TECHNICIAN')->where('IsDeleted', false)->first()
            ?? User::firstOrFail();
    }

    /**
     * Bàn việc hiện trường (SCR-TECH-01).
     */
    public function tasks(): View
    {
        $tech = $this->getCurrentTech();

        $query = Ticket::whereHas('assignment', function ($q) use ($tech): void {
            $q->where('AssignedToUserId', $tech->UserId);
        })
            ->with(['creator', 'apartment.floor.building', 'assignment.assignedTo'])
            ->where('IsDeleted', false);

        $tasks = $query->orderByDesc('TicketId')->get();

        $processingCount = $tasks->where('Status', 'PROCESSING')->count();
        $assignedCount = $tasks->where('Status', 'ASSIGNED')->count();
        $resolvedCount = $tasks->whereIn('Status', ['RESOLVED', 'CLOSED'])->count();

        return view('tech.tasks.index', [
            'tasks' => $tasks,
            'processingCount' => $processingCount,
            'assignedCount' => $assignedCount,
            'resolvedCount' => $resolvedCount,
            'tech' => $tech,
        ]);
    }

    /**
     * Chi tiết công việc được giao (SCR-TECH-02).
     */
    public function taskShow(string|int $id): View
    {
        $task = Ticket::with(['creator', 'apartment.floor.building', 'assignment.assignedTo', 'responses.respondedBy', 'attachments'])
            ->where('IsDeleted', false)
            ->findOrFail((int) $id);

        return view('tech.tasks.show', [
            'id' => $id,
            'task' => $task,
        ]);
    }

    /**
     * Gửi kết quả xử lý công việc kỹ thuật.
     */
    public function taskComplete(CompleteTaskRequest $request, string|int $id, TicketService $ticketService): RedirectResponse|JsonResponse
    {
        $tech = $this->getCurrentTech();
        $ticket = Ticket::where('IsDeleted', false)->findOrFail((int) $id);

        $dto = TechTaskDTO::fromRequest($request, $ticket->TicketId, $tech->UserId);

        $ticket->update([
            'Status' => $dto->status,
            'ResolvedAt' => $dto->status === 'RESOLVED' ? now() : null,
        ]);

        if (! empty($dto->content)) {
            TicketResponse::create([
                'TicketId' => $ticket->TicketId,
                'RespondedByUserId' => $tech->UserId,
                'Content' => $dto->content,
                'CreatedAt' => now(),
            ]);
        }

        if ($request->hasFile('result_image')) {
            $ticketService->storeAttachment($ticket, $request->file('result_image'), $tech->UserId);
        }

        Cache::forget('dashboard_stats');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Đã cập nhật kết quả xử lý yêu cầu #{$ticket->TicketId} thành công!",
                'data' => $ticket,
            ]);
        }

        return redirect()->route('tech.tasks')
            ->with('success', "Đã cập nhật kết quả xử lý yêu cầu #{$ticket->TicketId} thành công!");
    }

    /**
     * Ghi điện nước hiện trường (SCR-TECH-03).
     */
    public function utilities(Request $request): View
    {
        // Lấy danh sách loại phí đo đồng hồ (Điện & Nước)
        $utilityFeeTypes = FeeType::where('IsActive', true)
            ->where(function ($q): void {
                $q->where('Code', 'like', '%ELEC%')
                    ->orWhere('Code', 'like', '%WATER%')
                    ->orWhere('Code', 'like', '%DIEN%')
                    ->orWhere('Code', 'like', '%NUOC%')
                    ->orWhere('Name', 'like', '%Điện%')
                    ->orWhere('Name', 'like', '%Nước%');
            })
            ->orderBy('FeeTypeId')
            ->get();

        if ($utilityFeeTypes->isEmpty()) {
            $utilityFeeTypes = FeeType::where('IsActive', true)->orderBy('FeeTypeId')->get();
        }

        // Xác định loại phí đang chọn (Điện hoặc Nước)
        $requestedFeeId = $request->query('fee_type_id');
        $requestedType = strtolower(trim((string) $request->query('type', '')));

        $feeType = null;
        if ($requestedFeeId) {
            $feeType = $utilityFeeTypes->firstWhere('FeeTypeId', (int) $requestedFeeId);
        } elseif (in_array($requestedType, ['water', 'nuoc', 'nước'], true)) {
            $feeType = $utilityFeeTypes->first(fn (FeeType $ft) => str_contains(strtolower($ft->Name), 'nước') || str_contains(strtoupper($ft->Code), 'WATER'));
        } elseif (in_array($requestedType, ['electric', 'elec', 'dien', 'điện'], true)) {
            $feeType = $utilityFeeTypes->first(fn (FeeType $ft) => str_contains(strtolower($ft->Name), 'điện') || str_contains(strtoupper($ft->Code), 'ELEC'));
        }

        if (! $feeType) {
            $feeType = $utilityFeeTypes->first(fn (FeeType $ft) => str_contains(strtolower($ft->Name), 'điện') || str_contains(strtoupper($ft->Code), 'ELEC'))
                ?? $utilityFeeTypes->first();
        }

        $isWater = $feeType && (str_contains(strtolower($feeType->Name), 'nước') || str_contains(strtoupper($feeType->Code), 'WATER') || str_contains(strtoupper($feeType->Code), 'NUOC'));
        $unit = $isWater ? 'm³' : 'kWh';

        // Lọc theo Tòa nhà & Tầng (hỗ trợ chọn nhanh hiện trường)
        $buildings = Building::where('IsDeleted', false)->orderBy('BuildingId')->get();
        $selectedBuildingId = $request->filled('building_id') ? (int) $request->query('building_id') : null;
        $selectedBuilding = $selectedBuildingId ? $buildings->firstWhere('BuildingId', $selectedBuildingId) : null;

        $floorsQuery = Floor::with('building')->where('IsDeleted', false)->orderBy('BuildingId')->orderBy('FloorNumber');
        if ($selectedBuilding) {
            $floorsQuery->where('BuildingId', $selectedBuilding->BuildingId);
        }
        $floors = $floorsQuery->get();
        $selectedFloorId = $request->filled('floor_id') ? (int) $request->query('floor_id') : null;
        $selectedFloor = $selectedFloorId ? $floors->firstWhere('FloorId', $selectedFloorId) : null;

        $previousPeriod = now()->subMonth()->format('m/Y');
        $currentPeriod = $request->filled('period')
            ? trim((string) $request->query('period'))
            : now()->format('m/Y');

        $apartmentsQuery = Apartment::where('IsDeleted', false)
            ->with(['floor.building', 'meterReadings' => function ($q) use ($feeType): void {
                if ($feeType) {
                    $q->where('FeeTypeId', $feeType->FeeTypeId);
                }
                $q->orderByDesc('BillingPeriod')->orderByDesc('MeterReadingId');
            }]);

        if ($selectedFloor) {
            $apartmentsQuery->where('FloorId', $selectedFloor->FloorId);
        } elseif ($selectedBuilding) {
            $apartmentsQuery->whereHas('floor', function ($q) use ($selectedBuilding): void {
                $q->where('BuildingId', $selectedBuilding->BuildingId);
            });
        }

        $apartments = $apartmentsQuery->orderBy('ApartmentNumber')->get();

        $defaultPrevFallback = $isWater ? 20.0 : 100.0;

        $apartmentsList = $apartments->map(function (Apartment $apt) use ($currentPeriod, $defaultPrevFallback) {
            $currentPeriodReading = $apt->meterReadings->firstWhere('BillingPeriod', $currentPeriod);
            $previousReadingRecord = $apt->meterReadings->first(fn (MeterReading $mr) => $mr->BillingPeriod !== $currentPeriod);

            if ($currentPeriodReading) {
                $prev = (float) $currentPeriodReading->PreviousReading;
                $currentVal = (float) $currentPeriodReading->CurrentReading;
            } else {
                $latest = $previousReadingRecord ?? $apt->meterReadings->first();
                $prev = $latest ? (float) $latest->CurrentReading : $defaultPrevFallback;
                $currentVal = null;
            }

            return [
                'id' => $apt->ApartmentId,
                'code' => $apt->ApartmentNumber,
                'building_name' => $apt->floor?->building?->BuildingName ?? 'Tòa A',
                'floor_number' => $apt->floor?->FloorNumber ?? 1,
                'prev' => $prev,
                'current' => $currentVal,
            ];
        })->toArray();

        return view('tech.utilities.index', [
            'apartments' => $apartmentsList,
            'utilityFeeTypes' => $utilityFeeTypes,
            'feeType' => $feeType,
            'unit' => $unit,
            'isWater' => $isWater,
            'buildings' => $buildings,
            'selectedBuilding' => $selectedBuilding,
            'floors' => $floors,
            'selectedFloor' => $selectedFloor,
            'previousPeriod' => $previousPeriod,
            'currentPeriod' => $currentPeriod,
        ]);
    }

    /**
     * Lưu chỉ số điện nước đã ghi nhận.
     */
    public function utilitiesStore(StoreTechUtilityRequest $request): RedirectResponse|JsonResponse
    {
        $tech = $this->getCurrentTech();
        $dto = TechUtilityDTO::fromRequest($request, $tech->UserId);

        foreach ($dto->readings as $r) {
            MeterReading::updateOrCreate(
                [
                    'ApartmentId' => $r['apartment_id'],
                    'FeeTypeId' => $r['fee_type_id'],
                    'BillingPeriod' => $r['billing_period'],
                ],
                [
                    'RecordedByUserId' => $dto->recordedByUserId,
                    'PreviousReading' => $r['previous_reading'],
                    'CurrentReading' => $r['current_reading'],
                    'Consumption' => $r['consumption'],
                    'RecordedAt' => now(),
                ]
            );
        }

        $feeTypeId = (int) ($request->input('fee_type_id') ?? ($dto->readings[0]['fee_type_id'] ?? 1));
        $feeType = FeeType::find($feeTypeId);
        $label = $feeType ? strtolower($feeType->Name) : 'điện nước';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Đã lưu thành công các chỉ số {$label} ghi nhận!",
            ]);
        }

        $redirectParams = array_filter([
            'fee_type_id' => $request->input('fee_type_id'),
            'building_id' => $request->input('building_id'),
            'floor_id' => $request->input('floor_id'),
        ]);

        return redirect()->route('tech.utilities', $redirectParams)
            ->with('success', "Đã lưu thành công các chỉ số {$label} ghi nhận!");
    }
}
