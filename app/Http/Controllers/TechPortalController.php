<?php

namespace App\Http\Controllers;

use App\DTOs\TechTaskDTO;
use App\DTOs\TechUtilityDTO;
use App\Exceptions\BusinessException;
use App\Http\Requests\Tech\CompleteTaskRequest;
use App\Http\Requests\Tech\StoreTechUtilityRequest;
use App\Models\Apartment;
use App\Models\Building;
use App\Models\FeeType;
use App\Models\Floor;
use App\Models\MeterReading;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use App\Services\UtilityService;
use App\Support\BillingPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TechPortalController extends Controller
{
    /**
     * Lấy thông tin tài khoản kỹ thuật viên hiện tại (chặn nếu không phải tài khoản TECHNICIAN).
     */
    protected function getCurrentTech(): User
    {
        /** @var User|null $user */
        $user = auth()->user();

        if (! $user || $user->Role !== 'TECHNICIAN') {
            abort(403, 'Chỉ tài khoản Kỹ thuật viên mới có quyền truy cập Cổng kỹ thuật.');
        }

        return $user;
    }

    /**
     * Bàn việc hiện trường (SCR-TECH-01).
     */
    public function tasks(): View
    {
        $tech = $this->getCurrentTech();
        $statusFilter = strtoupper(trim((string) request('status', '')));

        $baseQuery = Ticket::whereHas('assignment', function ($q) use ($tech): void {
            $q->where('AssignedToUserId', $tech->UserId);
        })
            ->with(['creator', 'apartment.floor.building', 'assignment.assignedTo'])
            ->where('IsDeleted', false);

        $allTasks = (clone $baseQuery)->get();
        $processingCount = $allTasks->where('Status', 'PROCESSING')->count();
        $assignedCount = $allTasks->where('Status', 'ASSIGNED')->count();
        $resolvedCount = $allTasks->whereIn('Status', ['RESOLVED', 'CLOSED'])->count();

        if ($statusFilter !== '' && in_array($statusFilter, ['WAITING', 'ASSIGNED', 'PROCESSING', 'RESOLVED', 'CLOSED', 'CANCELLED'], true)) {
            $baseQuery->where('Status', $statusFilter);
        }

        $tasks = $baseQuery->orderByDesc('TicketId')->get();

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
        $tech = $this->getCurrentTech();
        $task = Ticket::with(['creator', 'apartment.floor.building', 'assignment.assignedTo', 'responses.respondedBy', 'attachments'])
            ->where('IsDeleted', false)
            ->findOrFail((int) $id);

        if ($tech->Role === 'TECHNICIAN' && (int) ($task->assignment?->AssignedToUserId ?? 0) !== (int) $tech->UserId) {
            abort(403);
        }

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
        $enforceOwnership = auth()->user()?->Role === 'TECHNICIAN';
        $ticket = $ticketService->getTaskDetailForTechnician((int) $id, $tech, $enforceOwnership);

        if (in_array($ticket->Status, ['CLOSED', 'CANCELLED'], true)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể cập nhật kết quả cho phiếu đã đóng hoặc đã hủy.',
                ], 422);
            }

            return back()->with('error', 'Không thể cập nhật kết quả cho phiếu đã đóng hoặc đã hủy.');
        }

        $dto = TechTaskDTO::fromRequest($request, $ticket->TicketId, $tech->UserId);
        $updatedTicket = $ticketService->completeTaskForTechnician($ticket, $tech, $dto, $request->file('result_image'));

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Đã cập nhật kết quả xử lý yêu cầu #{$ticket->TicketId} thành công!",
                'data' => $updatedTicket,
            ]);
        }

        return redirect()->route('tech.tasks')
            ->with('success', "Đã cập nhật kết quả xử lý yêu cầu #{$ticket->TicketId} thành công!");
    }

    /**
     * Kỹ thuật gửi tin nhắn trao đổi / phản hồi trong ticket.
     */
    public function taskReply(Request $request, string|int $id, TicketService $ticketService): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'content' => ['required', 'string', 'max:2000'],
        ]);

        $tech = $this->getCurrentTech();
        $enforceOwnership = auth()->user()?->Role === 'TECHNICIAN';
        $ticket = $ticketService->getTaskDetailForTechnician((int) $id, $tech, $enforceOwnership);

        if (in_array($ticket->Status, ['CLOSED', 'CANCELLED'], true)) {
            $msg = 'Không thể gửi phản hồi cho phiếu đã đóng hoặc đã hủy.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        $ticketService->addResponse($ticket, $tech, $validated['content']);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã gửi phản hồi thành công!',
            ]);
        }

        return redirect()->route('tech.tasks.show', $ticket->TicketId)
            ->with('success', 'Đã gửi phản hồi thành công!');
    }

    /**
     * Kỹ thuật hủy ticket khi không thể xử lý / trùng lặp.
     */
    public function taskCancel(Request $request, string|int $id, TicketService $ticketService): RedirectResponse|JsonResponse
    {
        $tech = $this->getCurrentTech();
        $enforceOwnership = auth()->user()?->Role === 'TECHNICIAN';
        $ticket = $ticketService->getTaskDetailForTechnician((int) $id, $tech, $enforceOwnership);

        $reason = trim((string) $request->input('reason', ''));
        $ticketService->cancelTicket($ticket, $tech, $reason, allowResolved: false);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Đã hủy yêu cầu #{$ticket->TicketId}.",
            ]);
        }

        return redirect()->route('tech.tasks')
            ->with('success', "Đã hủy yêu cầu #{$ticket->TicketId}.");
    }

    /**
     * Ghi điện nước hiện trường (SCR-TECH-03).
     */
    public function utilities(Request $request): View
    {
        // Chỉ lấy loại phí Điện & Nước đang hoạt động (không fallback sang loại phí khác)
        $utilityFeeTypes = FeeType::where('IsActive', true)
            ->whereIn('Code', FeeType::UTILITY_CODES)
            ->orderBy('FeeTypeId')
            ->get();

        $elecFeeType = $utilityFeeTypes->first(fn (FeeType $ft): bool => in_array(strtoupper((string) $ft->Code), ['ELECTRIC', 'ELEC'], true));
        $waterFeeType = $utilityFeeTypes->first(fn (FeeType $ft): bool => strtoupper((string) $ft->Code) === 'WATER');

        $elecFeeId = $elecFeeType?->FeeTypeId ?? 0;
        $waterFeeId = $waterFeeType?->FeeTypeId ?? 0;
        $missingUtilityConfig = $utilityFeeTypes->isEmpty() || ! $elecFeeType || ! $waterFeeType;

        // Lọc theo Tòa nhà, Tầng & Trạng thái ghi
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
        $selectedStatus = (string) $request->query('status', 'all');

        $previousPeriod = now()->subMonth()->format('m/Y');
        $currentPeriod = $request->filled('period')
            ? BillingPeriod::normalize((string) $request->query('period'))
            : now()->format('m/Y');

        $apartmentsQuery = Apartment::where('IsDeleted', false)
            ->with(['floor.building', 'meterReadings' => function ($q) use ($elecFeeId, $waterFeeId): void {
                $ids = array_values(array_filter([$elecFeeId, $waterFeeId]));
                if ($ids === []) {
                    $q->whereRaw('1 = 0');

                    return;
                }
                $q->whereIn('FeeTypeId', $ids)
                    ->orderByDesc('MeterReadingId');
            }]);

        if ($selectedFloor) {
            $apartmentsQuery->where('FloorId', $selectedFloor->FloorId);
        } elseif ($selectedBuilding) {
            $apartmentsQuery->whereHas('floor', function ($q) use ($selectedBuilding): void {
                $q->where('BuildingId', $selectedBuilding->BuildingId);
            });
        }

        $apartments = $apartmentsQuery->orderBy('ApartmentNumber')->get();

        $extractReading = function ($readings, int $feeId, string $period, float $fallback): array {
            if ($feeId <= 0) {
                return ['prev' => $fallback, 'curr' => null, 'usage' => 0, 'recorded' => false];
            }

            $normalizedPeriod = BillingPeriod::normalize($period);
            $targetSortKey = BillingPeriod::toSortKey($normalizedPeriod);
            $byFee = $readings->where('FeeTypeId', $feeId)
                ->sortByDesc(fn (MeterReading $mr): int => BillingPeriod::toSortKey((string) $mr->BillingPeriod) * 1000000 + (int) $mr->MeterReadingId);

            $currentPeriodReading = $byFee->first(
                fn (MeterReading $mr): bool => BillingPeriod::normalize((string) $mr->BillingPeriod) === $normalizedPeriod
            );
            $previousReadingRecord = $byFee->first(
                fn (MeterReading $mr): bool => BillingPeriod::toSortKey((string) $mr->BillingPeriod) < $targetSortKey
            );

            if ($currentPeriodReading) {
                return [
                    'prev' => (float) $currentPeriodReading->PreviousReading,
                    'current' => (float) $currentPeriodReading->CurrentReading,
                ];
            }

            $latest = $previousReadingRecord ?? $byFee->first();

            return [
                'prev' => $latest ? (float) $latest->CurrentReading : $fallback,
                'current' => null,
            ];
        };

        $apartmentsCollection = $apartments->map(function (Apartment $apt) use ($currentPeriod, $elecFeeId, $waterFeeId, $extractReading) {
            $elec = $extractReading($apt->meterReadings, $elecFeeId, $currentPeriod, 100.0);
            $water = $extractReading($apt->meterReadings, $waterFeeId, $currentPeriod, 20.0);

            $hasElec = $elec['current'] !== null;
            $hasWater = $water['current'] !== null;
            $recordStatus = ($hasElec && $hasWater)
                ? 'done'
                : (($hasElec || $hasWater) ? 'partial' : 'none');

            return [
                'id' => $apt->ApartmentId,
                'code' => $apt->ApartmentNumber,
                'building_name' => $apt->floor?->building?->BuildingName ?? 'Tòa A',
                'floor_number' => $apt->floor?->FloorNumber ?? 1,
                'elec_prev' => $elec['prev'],
                'elec_current' => $elec['current'],
                'water_prev' => $water['prev'],
                'water_current' => $water['current'],
                'has_elec' => $hasElec,
                'has_water' => $hasWater,
                'status' => $recordStatus,
            ];
        });

        $filteredApartments = match ($selectedStatus) {
            'none' => $apartmentsCollection->where('status', 'none'),
            'partial' => $apartmentsCollection->where('status', 'partial'),
            'missing_elec' => $apartmentsCollection->where('has_elec', false),
            'missing_water' => $apartmentsCollection->where('has_water', false),
            'done' => $apartmentsCollection->where('status', 'done'),
            default => $apartmentsCollection,
        };

        return view('tech.utilities.index', [
            'apartments' => $filteredApartments->values()->toArray(),
            'totalApartmentsCount' => $apartmentsCollection->count(),
            'doneApartmentsCount' => $apartmentsCollection->where('status', 'done')->count(),
            'elecFeeId' => $elecFeeId,
            'waterFeeId' => $waterFeeId,
            'buildings' => $buildings,
            'selectedBuilding' => $selectedBuilding,
            'floors' => $floors,
            'selectedFloor' => $selectedFloor,
            'selectedStatus' => $selectedStatus,
            'previousPeriod' => $previousPeriod,
            'currentPeriod' => $currentPeriod,
            'missingUtilityConfig' => $missingUtilityConfig,
        ]);
    }

    /**
     * Lưu chỉ số điện nước đã ghi nhận.
     */
    public function utilitiesStore(StoreTechUtilityRequest $request, UtilityService $utilityService): RedirectResponse|JsonResponse
    {
        $tech = $this->getCurrentTech();
        $dto = TechUtilityDTO::fromRequest($request, $tech->UserId);

        DB::transaction(function () use ($dto, $utilityService): void {
            foreach ($dto->readings as $r) {
                $normalizedPeriod = BillingPeriod::normalize((string) $r['billing_period']);
                $targetSortKey = BillingPeriod::toSortKey($normalizedPeriod);

                $utilityService->ensurePeriodNotPaid((int) $r['apartment_id'], $normalizedPeriod);

                $existingReading = MeterReading::where('ApartmentId', $r['apartment_id'])
                    ->where('FeeTypeId', $r['fee_type_id'])
                    ->whereIn('BillingPeriod', BillingPeriod::variants($normalizedPeriod))
                    ->orderByDesc('MeterReadingId')
                    ->first();

                if ($existingReading) {
                    $previousReading = (float) $existingReading->PreviousReading;
                } else {
                    $latestPrior = MeterReading::where('ApartmentId', $r['apartment_id'])
                        ->where('FeeTypeId', $r['fee_type_id'])
                        ->get()
                        ->filter(fn (MeterReading $mr): bool => BillingPeriod::toSortKey((string) $mr->BillingPeriod) < $targetSortKey)
                        ->sortByDesc(fn (MeterReading $mr): int => BillingPeriod::toSortKey((string) $mr->BillingPeriod) * 1000000 + (int) $mr->MeterReadingId)
                        ->first();

                    $previousReading = $latestPrior
                        ? (float) $latestPrior->CurrentReading
                        : max(0.0, (float) $r['previous_reading']);
                }

                $currentReading = (float) $r['current_reading'];
                if ($currentReading < $previousReading) {
                    throw new BusinessException("Chỉ số mới ({$currentReading}) không được nhỏ hơn chỉ số cũ ({$previousReading}).");
                }

                $consumption = max(0.0, $currentReading - $previousReading);

                $reading = MeterReading::updateOrCreate(
                    [
                        'ApartmentId' => $r['apartment_id'],
                        'FeeTypeId' => $r['fee_type_id'],
                        'BillingPeriod' => $normalizedPeriod,
                    ],
                    [
                        'RecordedByUserId' => $dto->recordedByUserId,
                        'PreviousReading' => $previousReading,
                        'CurrentReading' => $currentReading,
                        'Consumption' => $consumption,
                        'RecordedAt' => now(),
                    ]
                );

                $utilityService->syncUnpaidInvoice($reading);
            }
        });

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
