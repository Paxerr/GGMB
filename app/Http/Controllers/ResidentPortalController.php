<?php

namespace App\Http\Controllers;

use App\DTOs\PortalProfileDTO;
use App\DTOs\PortalTicketDTO;
use App\Exceptions\BusinessException;
use App\Http\Requests\Portal\ReplyPortalTicketRequest;
use App\Http\Requests\Portal\StorePortalTicketRequest;
use App\Http\Requests\Portal\UpdatePortalProfileRequest;
use App\Models\ApartmentResident;
use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\MeterReading;
use App\Models\NotificationRecipient;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\InvoiceService;
use App\Services\NotificationService;
use App\Services\TicketService;
use App\Support\BillingPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class ResidentPortalController extends Controller
{
    /**
     * Lấy thông tin người dùng cư dân hiện tại (chặn nếu không phải tài khoản RESIDENT).
     */
    protected function getCurrentResident(): User
    {
        /** @var User|null $user */
        $user = auth()->user();

        if (! $user || $user->Role !== 'RESIDENT') {
            abort(403, 'Chỉ tài khoản Cư dân mới có quyền truy cập Cổng cư dân.');
        }

        return $user;
    }

    /**
     * Trang chủ Cổng cư dân (SCR-PORTAL-01).
     */
    public function dashboard(Request $request): View
    {
        $user = $this->getCurrentResident();

        $activeResidencies = ApartmentResident::with([
            'apartment.floor.building',
            'apartment.vehicles' => fn ($q) => $q->where('IsDeleted', false),
            'apartment.residents' => fn ($q) => $q->where('Status', 'ACTIVE')->where('IsDeleted', false),
        ])
            ->where('UserId', $user->UserId)
            ->where('Status', 'ACTIVE')
            ->where('IsDeleted', false)
            ->get();

        $apartments = $activeResidencies->pluck('apartment')->filter()->values();

        $requestedAptId = $request->filled('apartment_id') ? (int) $request->query('apartment_id') : null;
        $activeResidency = ($requestedAptId ? $activeResidencies->firstWhere('ApartmentId', $requestedAptId) : null)
            ?? $activeResidencies->first();

        $apartment = $activeResidency?->apartment;
        $activeApartmentIds = $apartments->pluck('ApartmentId')->filter()->unique()->values();

        $unpaidInvoices = $activeApartmentIds->isNotEmpty()
            ? Invoice::whereIn('ApartmentId', $activeApartmentIds)
                ->whereIn('Status', ['PENDING', 'UNPAID', 'OVERDUE', 'RECONCILING'])
                ->get()
            : collect([]);

        $unpaidTotal = $unpaidInvoices->sum('TotalAmount');

        $openTickets = Ticket::where('IsDeleted', false)
            ->where(function ($q) use ($user, $activeApartmentIds): void {
                $q->where('CreatedByUserId', $user->UserId);
                if ($activeApartmentIds->isNotEmpty()) {
                    $q->orWhereIn('ApartmentId', $activeApartmentIds);
                }
            })
            ->whereNotIn('Status', ['RESOLVED', 'CLOSED', 'CANCELLED'])
            ->get();

        $notifications = NotificationRecipient::with('notification')
            ->where('UserId', $user->UserId)
            ->where('IsDeleted', false)
            ->take(5)
            ->get();

        $vehicles = $activeApartmentIds->isNotEmpty()
            ? Vehicle::with('apartment:ApartmentId,ApartmentNumber')
                ->whereIn('ApartmentId', $activeApartmentIds)
                ->where('IsDeleted', false)
                ->orderBy('ApartmentId')
                ->orderBy('VehicleId')
                ->get()
            : collect([]);

        $members = $activeApartmentIds->isNotEmpty()
            ? ApartmentResident::with(['user', 'apartment:ApartmentId,ApartmentNumber'])
                ->whereIn('ApartmentId', $activeApartmentIds)
                ->where('Status', 'ACTIVE')
                ->where('IsDeleted', false)
                ->orderBy('ApartmentId')
                ->get()
            : collect([]);

        $recentTickets = Ticket::where('IsDeleted', false)
            ->where(function ($q) use ($user, $activeApartmentIds): void {
                $q->where('CreatedByUserId', $user->UserId);
                if ($activeApartmentIds->isNotEmpty()) {
                    $q->orWhereIn('ApartmentId', $activeApartmentIds);
                }
            })
            ->orderByDesc('UpdatedAt')
            ->orderByDesc('TicketId')
            ->take(5)
            ->get();

        $meterReadings = $apartment
            ? MeterReading::with('feeType')
                ->where('ApartmentId', $apartment->ApartmentId)
                ->orderByRaw("CASE WHEN BillingPeriod LIKE '__/____' THEN SUBSTR(BillingPeriod, 4, 4) ELSE SUBSTR(BillingPeriod, 1, 4) END DESC")
                ->orderByRaw("CASE WHEN BillingPeriod LIKE '__/____' THEN SUBSTR(BillingPeriod, 1, 2) ELSE SUBSTR(BillingPeriod, 6, 2) END DESC")
                ->orderByDesc('MeterReadingId')
                ->take(12)
                ->get()
            : collect([]);

        $utilityPeriods = $meterReadings
            ->groupBy(fn (MeterReading $mr): string => BillingPeriod::normalize((string) $mr->BillingPeriod))
            ->take(4)
            ->map(function ($items, $period) {
                $electric = 0;
                $water = 0;
                foreach ($items as $r) {
                    $usage = max(0, (float) ($r->Consumption ?? ((float) $r->CurrentReading - (float) $r->PreviousReading)));
                    $code = strtoupper((string) ($r->feeType?->Code ?? ''));
                    $name = mb_strtolower((string) ($r->feeType?->Name ?? ''));
                    if ($code === 'ELECTRIC' || str_contains($name, 'điện')) {
                        $electric += $usage;
                    } elseif ($code === 'WATER' || str_contains($name, 'nước')) {
                        $water += $usage;
                    }
                }

                return (object) [
                    'period' => $period,
                    'electric' => $electric,
                    'water' => $water,
                ];
            })
            ->values();

        return view('portal.dashboard', [
            'user' => $user,
            'apartment' => $apartment,
            'apartments' => $apartments,
            'activeResidencies' => $activeResidencies,
            'unpaidTotal' => $unpaidTotal,
            'unpaidInvoices' => $unpaidInvoices,
            'openTicketsCount' => $openTickets->count(),
            'openTickets' => $openTickets,
            'notifications' => $notifications,
            'vehicles' => $vehicles,
            'members' => $members,
            'recentTickets' => $recentTickets,
            'utilityPeriods' => $utilityPeriods,
        ]);
    }

    /**
     * Hóa đơn & thanh toán Cổng cư dân (SCR-PORTAL-02).
     */
    public function invoices(Request $request): View
    {
        $user = $this->getCurrentResident();

        $activeResidencies = ApartmentResident::with(['apartment.floor.building'])
            ->where('UserId', $user->UserId)
            ->where('Status', 'ACTIVE')
            ->where('IsDeleted', false)
            ->get();

        $apartments = $activeResidencies->pluck('apartment')->filter()->values();
        $activeApartmentIds = $apartments->pluck('ApartmentId')->filter()->unique()->values();
        $selectedApartmentId = $request->filled('apartment_id') ? (int) $request->query('apartment_id') : null;
        $apartment = ($selectedApartmentId ? $apartments->firstWhere('ApartmentId', $selectedApartmentId) : null)
            ?? $apartments->first();

        $invoicesQuery = Invoice::with(['items.feeType', 'apartment.floor.building'])
            ->whereIn('ApartmentId', $activeApartmentIds)
            ->orderByDesc('BillingPeriod')
            ->orderByDesc('InvoiceId');

        if ($selectedApartmentId && $activeApartmentIds->contains($selectedApartmentId)) {
            $invoicesQuery->where('ApartmentId', $selectedApartmentId);
        }

        $invoices = $activeApartmentIds->isNotEmpty()
            ? $invoicesQuery->get()
                ->sortByDesc(fn (Invoice $inv): int => BillingPeriod::toSortKey((string) $inv->BillingPeriod) * 1000000 + (int) $inv->InvoiceId)
                ->values()
            : collect([]);
        $debtTotal = $invoices->whereIn('Status', ['PENDING', 'UNPAID', 'OVERDUE', 'RECONCILING'])->sum('TotalAmount');

        return view('portal.invoices', [
            'user' => $user,
            'apartment' => $apartment,
            'apartments' => $apartments,
            'selectedApartmentId' => $selectedApartmentId,
            'invoices' => $invoices,
            'debtTotal' => $debtTotal,
        ]);
    }

    /**
     * Cư dân xác nhận đã thanh toán hóa đơn -> chuyển sang Chờ đối soát (PENDING_RECONCILIATION).
     */
    public function confirmInvoicePayment(Request $request, string|int $id, InvoiceService $invoiceService): RedirectResponse|JsonResponse
    {
        $user = $this->getCurrentResident();
        $activeApartmentIds = ApartmentResident::where('UserId', $user->UserId)
            ->where('Status', 'ACTIVE')
            ->where('IsDeleted', false)
            ->pluck('ApartmentId');

        $invoice = Invoice::where('InvoiceId', (int) $id)
            ->whereIn('ApartmentId', $activeApartmentIds)
            ->firstOrFail();

        if ($invoice->Status === 'PAID') {
            $msg = 'Hóa đơn này đã được xác nhận thanh toán trước đó.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        $invoiceService->markResidentTransferPending($invoice);

        $message = "Đã gửi yêu cầu đối soát cho hóa đơn #{$invoice->InvoiceId}! Ban quản lý sẽ kiểm tra và xác nhận trong 24h.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $invoice,
            ]);
        }

        return redirect()->route('portal.invoices')->with('success', $message);
    }

    /**
     * Gửi yêu cầu hỗ trợ Cổng cư dân (SCR-PORTAL-03).
     */
    public function tickets(Request $request, TicketService $ticketService): View
    {
        $ticketService->autoCloseStaleResolvedTicketsIfDue();

        $user = $this->getCurrentResident();

        $activeResidencies = ApartmentResident::with('apartment.floor.building')
            ->where('UserId', $user->UserId)
            ->where('Status', 'ACTIVE')
            ->where('IsDeleted', false)
            ->get();

        $apartments = $activeResidencies->pluck('apartment')->filter()->values();
        $activeApartmentIds = $apartments->pluck('ApartmentId')->filter()->unique()->values();
        $activeResidency = $activeResidencies->first();

        $myTicketsQuery = Ticket::with(['assignment.assignedTo', 'responses', 'apartment'])
            ->where('IsDeleted', false)
            ->where(function ($q) use ($user, $activeApartmentIds): void {
                $q->where('CreatedByUserId', $user->UserId);
                if ($activeApartmentIds->isNotEmpty()) {
                    $q->orWhereIn('ApartmentId', $activeApartmentIds);
                }
            });

        $filterQ = trim((string) $request->query('q', ''));
        $filterAptId = $request->filled('apartment_id') ? (int) $request->query('apartment_id') : null;
        $filterCategory = strtoupper(trim((string) $request->query('category', '')));
        $filterStatus = strtoupper(trim((string) $request->query('status', '')));

        if ($filterQ !== '') {
            $cleanId = ltrim($filterQ, '#');
            $myTicketsQuery->where(function ($q) use ($filterQ, $cleanId): void {
                $q->where('Subject', 'like', "%{$filterQ}%");
                if (is_numeric($cleanId)) {
                    $q->orWhere('TicketId', (int) $cleanId);
                }
            });
        }

        if ($filterAptId && $activeApartmentIds->contains($filterAptId)) {
            $myTicketsQuery->where('ApartmentId', $filterAptId);
        }

        if ($filterCategory !== '' && in_array($filterCategory, ['TECHNICAL', 'BILLING', 'PARKING', 'ACCOUNT'], true)) {
            $myTicketsQuery->where('Category', $filterCategory);
        }

        if ($filterStatus !== '' && in_array($filterStatus, ['WAITING', 'ASSIGNED', 'PROCESSING', 'RESOLVED', 'CLOSED', 'CANCELLED'], true)) {
            if ($filterStatus === 'PROCESSING') {
                $myTicketsQuery->whereIn('Status', ['ASSIGNED', 'PROCESSING']);
            } else {
                $myTicketsQuery->where('Status', $filterStatus);
            }
        }

        $myTickets = $myTicketsQuery->orderByDesc('TicketId')->get();

        $apartmentId = $activeResidency?->ApartmentId;

        $apartmentVehicles = $activeApartmentIds->isNotEmpty()
            ? Vehicle::whereIn('ApartmentId', $activeApartmentIds)
                ->where('IsDeleted', false)
                ->orderBy('VehicleId')
                ->get(['VehicleId', 'ApartmentId', 'LicensePlate', 'VehicleType'])
            : collect();

        $apartmentInvoices = $activeApartmentIds->isNotEmpty()
            ? Invoice::whereIn('ApartmentId', $activeApartmentIds)
                ->where('Status', '!=', 'CANCELLED')
                ->orderByDesc('InvoiceId')
                ->limit(24)
                ->get(['InvoiceId', 'ApartmentId', 'BillingPeriod', 'TotalAmount', 'Status'])
            : collect();

        $vehicleTypes = FeeType::parkingTypes();

        return view('portal.tickets.index', [
            'user' => $user,
            'apartment' => $activeResidency?->apartment,
            'apartments' => $apartments,
            'apartmentId' => $apartmentId,
            'myTickets' => $myTickets,
            'apartmentVehicles' => $apartmentVehicles,
            'apartmentInvoices' => $apartmentInvoices,
            'vehicleTypes' => $vehicleTypes,
        ]);
    }

    /**
     * Form tạo yêu cầu hỗ trợ mới.
     */
    public function ticketCreate(): View
    {
        $user = $this->getCurrentResident();

        $activeResidencies = ApartmentResident::with('apartment.floor.building')
            ->where('UserId', $user->UserId)
            ->where('Status', 'ACTIVE')
            ->where('IsDeleted', false)
            ->get();

        $apartments = $activeResidencies->pluck('apartment')->filter()->values();
        $activeResidency = $activeResidencies->first();
        $activeApartmentIds = $apartments->pluck('ApartmentId')->filter()->unique()->values();

        $myTickets = Ticket::with(['apartment'])
            ->where('IsDeleted', false)
            ->where(function ($q) use ($user, $activeApartmentIds): void {
                $q->where('CreatedByUserId', $user->UserId);
                if ($activeApartmentIds->isNotEmpty()) {
                    $q->orWhereIn('ApartmentId', $activeApartmentIds);
                }
            })
            ->orderByDesc('TicketId')
            ->get();

        return view('portal.tickets.create', [
            'user' => $user,
            'apartment' => $activeResidency?->apartment,
            'apartments' => $apartments,
            'apartmentId' => $activeResidency?->ApartmentId,
            'myTickets' => $myTickets,
        ]);
    }

    /**
     * Tiếp nhận yêu cầu hỗ trợ mới từ Cư dân.
     */
    public function ticketStore(StorePortalTicketRequest $request, TicketService $ticketService): RedirectResponse|JsonResponse
    {
        $user = $this->getCurrentResident();

        $activeResidencies = ApartmentResident::where('UserId', $user->UserId)
            ->where('Status', 'ACTIVE')
            ->where('IsDeleted', false)
            ->get();

        $activeApartmentIds = $activeResidencies->pluck('ApartmentId')->filter()->unique()->values();
        $requestedApartmentId = $request->validated('ApartmentId');

        if ($requestedApartmentId !== null && $requestedApartmentId !== '') {
            $requestedApartmentId = (int) $requestedApartmentId;
            if (! $activeApartmentIds->contains($requestedApartmentId)) {
                throw new BusinessException('Bạn không có quyền gửi yêu cầu cho căn hộ này hoặc đã ngừng cư trú.', 403);
            }
            $selectedApartmentId = $requestedApartmentId;
        } elseif ($activeApartmentIds->count() > 1) {
            throw new BusinessException('Vui lòng chọn căn hộ phát sinh sự cố.', 422);
        } else {
            $selectedApartmentId = $activeApartmentIds->first();
        }

        $dto = PortalTicketDTO::fromRequest($request, $user->UserId, $selectedApartmentId ? (int) $selectedApartmentId : null);
        $ticket = $ticketService->createTicketFromPortal($dto, $request->file('attachment'));

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Gửi yêu cầu hỗ trợ #{$ticket->TicketId} thành công! Ban quản lý sẽ sớm xử lý.",
                'data' => $ticket,
            ]);
        }

        return redirect()->route('portal.tickets')
            ->with('success', "Gửi yêu cầu hỗ trợ #{$ticket->TicketId} thành công! Ban quản lý sẽ sớm xử lý.");
    }

    /**
     * Chi tiết yêu cầu của tôi (SCR-PORTAL-04).
     */
    public function ticketShow(string|int $id, TicketService $ticketService): View
    {
        $user = $this->getCurrentResident();
        $enforceOwnership = auth()->user()?->Role === 'RESIDENT';
        $ticket = $ticketService->getTicketDetailForResident((int) $id, $user, $enforceOwnership);

        return view('portal.tickets.show', [
            'id' => $ticket->TicketId,
            'ticket' => $ticket,
            'ticketService' => $ticketService,
        ]);
    }

    /**
     * Cư dân tự hủy yêu cầu hỗ trợ khi chưa xử lý xong.
     */
    public function ticketCancel(Request $request, string|int $id): RedirectResponse|JsonResponse
    {
        $user = $this->getCurrentResident();
        $ticket = Ticket::where('TicketId', (int) $id)
            ->where('CreatedByUserId', $user->UserId)
            ->where('IsDeleted', false)
            ->firstOrFail();

        if (in_array($ticket->Status, ['RESOLVED', 'CLOSED', 'CANCELLED'], true)) {
            $msg = 'Không thể hủy yêu cầu đã xử lý hoặc đã hủy.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        $ticket->update(['Status' => 'CANCELLED']);
        Cache::forget('dashboard_stats');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Đã hủy yêu cầu #{$ticket->TicketId}.",
            ]);
        }

        return redirect()->route('portal.tickets.show', $ticket->TicketId)
            ->with('success', "Đã hủy yêu cầu #{$ticket->TicketId}.");
    }

    /**
     * Gửi phản hồi bổ sung cho yêu cầu.
     */
    public function ticketReply(ReplyPortalTicketRequest $request, string|int $id, TicketService $ticketService): RedirectResponse|JsonResponse
    {
        $user = $this->getCurrentResident();
        $enforceOwnership = auth()->user()?->Role === 'RESIDENT';
        $ticket = $ticketService->getTicketDetailForResident((int) $id, $user, $enforceOwnership);

        $ticketService->addResponse($ticket, $user, (string) $request->validated('content'));

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Gửi phản hồi thành công! Thông tin đã được cập nhật tới Ban quản lý.',
            ]);
        }

        return redirect()->route('portal.tickets.show', $ticket->TicketId)
            ->with('success', 'Gửi phản hồi thành công! Thông tin đã được cập nhật tới Ban quản lý.');
    }

    /**
     * Xem thông báo riêng hoặc chung (SCR-PORTAL-05).
     */
    /**
     * Danh sách thông báo Cổng cư dân (gộp thông báo chung tầng/tòa 1 lần, giữ nhãn phòng cho thông báo riêng căn).
     */
    public function notifications(Request $request): View
    {
        $user = $this->getCurrentResident();

        $activeResidencies = ApartmentResident::with(['apartment.floor.building'])
            ->where('UserId', $user->UserId)
            ->where('Status', 'ACTIVE')
            ->where('IsDeleted', false)
            ->get();

        $apartment = $activeResidencies->first()?->apartment;

        $recipients = NotificationRecipient::with([
            'notification.creator',
            'notification.targets.building',
            'notification.targets.floor',
            'notification.targets.apartment',
        ])
            ->where('UserId', $user->UserId)
            ->where('IsDeleted', false)
            ->whereHas('notification', fn ($q) => $q->where('IsDeleted', false))
            ->orderByDesc('NotificationId')
            ->get()
            ->unique('NotificationId')
            ->values();

        $filter = (string) $request->query('filter', 'all');
        if ($filter === 'unread') {
            $recipients = $recipients->where('IsRead', false)->values();
        }

        return view('portal.notifications.index', [
            'user' => $user,
            'apartment' => $apartment,
            'recipients' => $recipients,
            'filter' => $filter,
        ]);
    }

    public function notificationShow(string|int $id, NotificationService $notificationService): View
    {
        $user = $this->getCurrentResident();
        $enforceRecipient = auth()->user()?->Role === 'RESIDENT';
        $notification = $notificationService->getNotificationForResident((int) $id, $user, $enforceRecipient);

        return view('portal.notifications.show', [
            'id' => $notification->NotificationId,
            'notification' => $notification,
        ]);
    }

    /**
     * Thông tin cá nhân Cư dân (SCR-PORTAL-06).
     */
    public function profile(): View
    {
        $user = $this->getCurrentResident();

        $activeResidencies = ApartmentResident::with([
            'apartment.floor.building',
            'apartment.vehicles' => fn ($q) => $q->where('IsDeleted', false)->orderBy('VehicleId'),
            'apartment.residents' => fn ($q) => $q->where('Status', 'ACTIVE')->where('IsDeleted', false),
        ])
            ->where('UserId', $user->UserId)
            ->where('Status', 'ACTIVE')
            ->where('IsDeleted', false)
            ->orderBy('ApartmentId')
            ->get()
            ->filter(fn (ApartmentResident $res) => $res->apartment !== null)
            ->values();

        $apartments = $activeResidencies->pluck('apartment')->filter()->values();
        $activeApartmentIds = $apartments->pluck('ApartmentId')->filter()->unique()->values();
        $activeResidency = $activeResidencies->first();

        $vehicles = $activeApartmentIds->isNotEmpty()
            ? Vehicle::with('apartment:ApartmentId,ApartmentNumber')
                ->whereIn('ApartmentId', $activeApartmentIds)
                ->where('IsDeleted', false)
                ->orderBy('ApartmentId')
                ->orderBy('VehicleId')
                ->get()
            : collect([]);

        return view('portal.profile', [
            'user' => $user,
            'activeResidency' => $activeResidency,
            'activeResidencies' => $activeResidencies,
            'apartment' => $activeResidency?->apartment,
            'apartments' => $apartments,
            'vehicles' => $vehicles,
        ]);
    }

    /**
     * Cập nhật liên hệ Cư dân (SCR-PORTAL-07).
     */
    public function profileEdit(): View
    {
        $user = $this->getCurrentResident();

        return view('portal.profile.edit', [
            'user' => $user,
        ]);
    }

    /**
     * Lưu cập nhật thông tin liên hệ.
     */
    public function profileUpdate(UpdatePortalProfileRequest $request): RedirectResponse|JsonResponse
    {
        $user = $this->getCurrentResident();
        $dto = PortalProfileDTO::fromRequest($request);

        $user->update($dto->toModelArray());

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Cập nhật thông tin liên hệ thành công!',
                'data' => $user,
            ]);
        }

        return redirect()->route('portal.profile')
            ->with('success', 'Cập nhật thông tin liên hệ thành công!');
    }
}
