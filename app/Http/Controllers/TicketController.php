<?php

namespace App\Http\Controllers;

use App\DTOs\TicketDTO;
use App\Http\Requests\Ticket\AssignTicketRequest;
use App\Http\Requests\Ticket\CancelTicketRequest;
use App\Http\Requests\Ticket\StoreTicketRequest;
use App\Http\Requests\Ticket\UpdateTicketRequest;
use App\Http\Requests\Ticket\VerifyTicketRequest;
use App\Models\ApartmentResident;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketController extends Controller
{
    public function __construct(
        private readonly TicketService $ticketService
    ) {}

    /**
     * Danh sách yêu cầu hỗ trợ dạng Kanban (SCR-TCK-01).
     */
    public function index(Request $request): View
    {
        $options = $this->ticketService->getFilterOptions();
        $board = $this->ticketService->getBoardData($request->only([
            'category',
            'creator_id',
            'assignee_id',
            'apartment_id',
            'keyword',
        ]));

        return view('tickets.index', [
            'tickets' => $board['tickets'],
            'columns' => $board['columns'],
            'totalAll' => $board['totalAll'],
            'totalFiltered' => $board['totalFiltered'],
            'defaultColumnVisible' => TicketService::DEFAULT_COLUMN_VISIBLE,
            'apartments' => $options['apartments'],
            'staff' => $options['staff'],
            'creators' => $options['creators'],
            'categories' => $options['categories'],
        ]);
    }

    /**
     * Tạo yêu cầu hỗ trợ mới (SCR-TCK-03).
     */
    public function store(StoreTicketRequest $request): JsonResponse|RedirectResponse
    {
        $userId = (int) (auth()->id() ?? 1);
        $dto = TicketDTO::fromStoreRequest($request, $userId);
        $ticket = $this->ticketService->createTicket($dto, $request->file('attachment'));

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Tạo yêu cầu #{$ticket->TicketId} thành công.",
                'data' => $ticket,
            ]);
        }

        return redirect()->route('tickets.index')
            ->with('success', "Tạo yêu cầu #{$ticket->TicketId} thành công.");
    }

    /**
     * Cập nhật yêu cầu hỗ trợ.
     */
    public function update(int $id, UpdateTicketRequest $request): JsonResponse|RedirectResponse
    {
        $ticket = Ticket::findOrFail($id);
        $dto = TicketDTO::fromUpdateRequest($request, $ticket->CreatedByUserId, $ticket->ApartmentId);

        $hasApartmentInput = $request->has('ApartmentId');
        $apartmentId = $request->filled('ApartmentId') ? (int) $request->input('ApartmentId') : null;

        $this->ticketService->updateTicket($ticket, $dto, $hasApartmentInput, $apartmentId);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Cập nhật yêu cầu #{$ticket->TicketId} thành công.",
                'data' => $ticket,
            ]);
        }

        return redirect()->route('tickets.index')
            ->with('success', "Cập nhật yêu cầu #{$ticket->TicketId} thành công.");
    }

    /**
     * Di chuyển yêu cầu sang trạng thái khác (Kéo thả Kanban).
     */
    public function move(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $ticket = Ticket::findOrFail($id);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:WAITING,ASSIGNED,PROCESSING,RESOLVED,CLOSED,CANCELLED'],
        ]);

        $actor = auth()->user() ?? User::findOrFail(1);
        $result = $this->ticketService->moveTicket($ticket, $actor, $validated['status']);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Đã chuyển yêu cầu #{$ticket->TicketId} sang {$result['newLabel']}.",
                'ticketId' => $ticket->TicketId,
                'oldStatus' => $result['oldStatus'],
                'newStatus' => $result['newStatus'],
            ]);
        }

        return redirect()->route('tickets.index')
            ->with('success', "Đã chuyển yêu cầu #{$ticket->TicketId} sang {$result['newLabel']}.");
    }

    /**
     * Phân công kỹ thuật viên cho yêu cầu (SCR-TCK-04).
     */
    public function assign(int $id, AssignTicketRequest $request): JsonResponse|RedirectResponse
    {
        $ticket = Ticket::findOrFail($id);
        $result = $this->ticketService->assignTicket($ticket, (int) $request->validated('AssignedToUserId'));
        $assignee = $result['assignee'];

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Đã phân công yêu cầu #{$ticket->TicketId} cho {$assignee->FullName}.",
                'data' => $result['ticket'],
            ]);
        }

        return redirect()->route('tickets.index')
            ->with('success', "Đã phân công yêu cầu #{$ticket->TicketId} cho {$assignee->FullName}.");
    }

    /**
     * Xác nhận xử lý hoàn tất / nghiệm thu đóng yêu cầu (SCR-TCK-05).
     */
    public function verify(int $id, VerifyTicketRequest $request): JsonResponse|RedirectResponse
    {
        $ticket = Ticket::findOrFail($id);
        $manager = auth()->user() ?? User::findOrFail(1);

        $result = $this->ticketService->verifyTicket(
            $ticket,
            $manager,
            (string) ($request->validated('action') ?? 'RESOLVE'),
            $request->validated('notes'),
            $request->file('after_image')
        );

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Đã xác nhận {$result['label']} yêu cầu #{$ticket->TicketId}.",
                'data' => $result['ticket'],
            ]);
        }

        return redirect()->route('tickets.index')
            ->with('success', "Đã xác nhận {$result['label']} yêu cầu #{$ticket->TicketId}.");
    }

    /**
     * Gửi phản hồi cho yêu cầu hỗ trợ từ BQL/Hỗ trợ.
     */
    public function reply(int $id, Request $request): JsonResponse|RedirectResponse
    {
        if ($request->has('Content') && ! $request->has('content')) {
            $request->merge(['content' => $request->input('Content')]);
        }

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:2000'],
        ]);

        $ticket = Ticket::findOrFail($id);
        $user = auth()->user() ?? User::findOrFail(1);
        $item = $this->ticketService->addResponse($ticket, $user, $validated['content']);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã gửi phản hồi thành công!',
                'responses_count' => $ticket->responses()->count(),
                'response' => $item,
            ]);
        }

        return redirect()->route('tickets.index')->with('success', 'Đã gửi phản hồi thành công!');
    }

    /**
     * Hủy yêu cầu hỗ trợ (SCR-TCK-06).
     */
    public function cancel(int $id, CancelTicketRequest $request): JsonResponse|RedirectResponse
    {
        $ticket = Ticket::findOrFail($id);
        $this->ticketService->cancelTicket($ticket);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Đã hủy yêu cầu #{$ticket->TicketId}.",
                'data' => $ticket,
            ]);
        }

        return redirect()->route('tickets.index')
            ->with('success', "Đã hủy yêu cầu #{$ticket->TicketId}.");
    }

    /**
     * Tải hoặc xem tệp đính kèm ticket có kiểm tra quyền truy cập.
     */
    public function downloadAttachment(Request $request, int $attachmentId): StreamedResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        if (! $user || $user->IsDeleted || strtoupper((string) $user->Status) !== 'ACTIVE') {
            abort(403, 'Tài khoản không còn hoạt động.');
        }

        $attachment = TicketAttachment::with('ticket.assignment')
            ->where('IsDeleted', false)
            ->findOrFail($attachmentId);

        $ticket = $attachment->ticket;
        if (! $ticket || $ticket->IsDeleted) {
            abort(404);
        }

        $role = strtoupper((string) $user->Role);
        $isStaff = in_array($role, ['MANAGER', 'SUPPORT', 'ADMIN'], true);
        $isAssignedTech = $role === 'TECHNICIAN'
            && $ticket->assignment
            && ! $ticket->assignment->IsDeleted
            && (int) $ticket->assignment->AssignedToUserId === (int) $user->UserId;

        $isResidentOwner = false;
        if ($role === 'RESIDENT') {
            if ($ticket->ApartmentId) {
                $isResidentOwner = ApartmentResident::where('UserId', $user->UserId)
                    ->where('ApartmentId', $ticket->ApartmentId)
                    ->where('Status', 'ACTIVE')
                    ->where('IsDeleted', false)
                    ->exists();
            } else {
                $isResidentOwner = (int) $ticket->CreatedByUserId === (int) $user->UserId;
            }
        }

        if (! $isStaff && ! $isAssignedTech && ! $isResidentOwner) {
            abort(403, 'Bạn không có quyền truy cập tệp đính kèm này.');
        }

        $path = trim((string) $attachment->FilePath);
        if (Str::startsWith($path, 'private:')) {
            $diskPath = Str::after($path, 'private:');
            if (! Storage::disk('local')->exists($diskPath)) {
                abort(404);
            }

            return Storage::disk('local')->response($diskPath, $attachment->FileName);
        }

        if (Str::startsWith($path, '/storage/')) {
            $diskPath = ltrim(Str::after($path, '/storage/'), '/');
            if (Storage::disk('public')->exists($diskPath)) {
                return Storage::disk('public')->response($diskPath, $attachment->FileName);
            }
        }

        abort(404);
    }
}
