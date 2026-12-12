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

        TicketResponse::create([
            'TicketId' => $ticket->TicketId,
            'RespondedByUserId' => $tech->UserId,
            'Content' => trim($validated['content']),
            'CreatedAt' => now(),
        ]);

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

        if (in_array($ticket->Status, ['RESOLVED', 'CLOSED', 'CANCELLED'], true)) {
            $msg = 'Không thể hủy yêu cầu đã xử lý hoặc đã hủy.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        $ticket->update(['Status' => 'CANCELLED']);
        $reason = trim((string) $request->input('reason', ''));
        if ($reason !== '') {
            TicketResponse::create([
                'TicketId' => $ticket->TicketId,
                'RespondedByUserId' => $tech->UserId,
                'Content' => '[Hủy yêu cầu] '.$reason,
                'CreatedAt' => now(),
            ]);
        }

        Cache::forget('dashboard_stats');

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

        $elecFeeType = $utilityFeeTypes->first(fn (FeeType $ft) => str_contains(strtolower($ft->Name), 'điện') || str_contains(strtoupper($ft->Code), 'ELEC') || str_contains(strtoupper($ft->Code), 'DIEN'))
            ?? $utilityFeeTypes->first();
        $waterFeeType = $utilityFeeTypes->first(fn (FeeType $ft) => str_contains(strtolower($ft->Name), 'nước') || str_contains(strtoupper($ft->Code), 'WATER') || str_contains(strtoupper($ft->Code), 'NUOC'))
            ?? $utilityFeeTypes->skip(1)->first()
            ?? $elecFeeType;

        $elecFeeId = $elecFeeType?->FeeTypeId ?? 1;
        $waterFeeId = $waterFeeType?->FeeTypeId ?? 2;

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
            ? trim((string) $request->query('period'))
            : now()->format('m/Y');

        $apartmentsQuery = Apartment::where('IsDeleted', false)
            ->with(['floor.building', 'meterReadings' => function ($q) use ($elecFeeId, $waterFeeId): void {
                $q->whereIn('FeeTypeId', [$elecFeeId, $waterFeeId])
                    ->orderByDesc('BillingPeriod')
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
            $byFee = $readings->where('FeeTypeId', $feeId);
            $currentPeriodReading = $byFee->firstWhere('BillingPeriod', $period);
            $previousReadingRecord = $byFee->first(fn (MeterReading $mr) => $mr->BillingPeriod !== $period);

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
        ]);
    }

    /**
     * Lưu chỉ số điện nước đã ghi nhận.
     */
    public function utilitiesStore(StoreTechUtilityRequest $request, \App\Services\UtilityService $utilityService): RedirectResponse|JsonResponse
    {
        $tech = $this->getCurrentTech();
        $dto = TechUtilityDTO::fromRequest($request, $tech->UserId);

        \Illuminate\Support\Facades\DB::transaction(function () use ($dto, $utilityService): void {
            foreach ($dto->readings as $r) {
                $utilityService->ensurePeriodNotPaid((int) $r['apartment_id'], (string) $r['billing_period']);

                $reading = MeterReading::updateOrCreate(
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
