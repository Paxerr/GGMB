<?php

namespace App\Http\Controllers;

use App\DTOs\TicketDTO;
use App\Http\Requests\Ticket\AssignTicketRequest;
use App\Http\Requests\Ticket\CancelTicketRequest;
use App\Http\Requests\Ticket\ReplyTicketRequest;
use App\Http\Requests\Ticket\StoreTicketRequest;
use App\Http\Requests\Ticket\UpdateTicketRequest;
use App\Http\Requests\Ticket\VerifyTicketRequest;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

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
        $message = "Tạo yêu cầu #{$ticket->TicketId} thành công.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $ticket,
            ]);
        }

        return redirect()->route('tickets.index')
            ->with('success', $message);
    }

    /**
     * Cập nhật yêu cầu hỗ trợ.
     */
    public function update(int $id, UpdateTicketRequest $request): JsonResponse|RedirectResponse
    {
        $ticket = Ticket::where('IsDeleted', false)->findOrFail($id);
        $dto = TicketDTO::fromUpdateRequest($request, $ticket->CreatedByUserId, $ticket->ApartmentId);
        $apartmentId = $request->filled('ApartmentId') ? (int) $request->input('ApartmentId') : null;

        $ticket = $this->ticketService->updateTicket(
            ticket: $ticket,
            dto: $dto,
            hasApartmentInput: $request->has('ApartmentId'),
            apartmentId: $apartmentId,
        );
        $message = "Cập nhật yêu cầu #{$ticket->TicketId} thành công.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $ticket,
            ]);
        }

        return redirect()->route('tickets.index')
            ->with('success', $message);
    }

    /**
     * Di chuyển yêu cầu sang trạng thái khác (Kéo thả Kanban).
     */
    public function move(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $ticket = Ticket::where('IsDeleted', false)->findOrFail($id);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:WAITING,ASSIGNED,PROCESSING,RESOLVED,CLOSED,CANCELLED'],
        ]);

        /** @var User $actor */
        $actor = auth()->user() ?? User::findOrFail(1);
        $result = $this->ticketService->moveTicket($ticket, $actor, (string) $validated['status']);
        $message = "Đã chuyển yêu cầu #{$ticket->TicketId} sang {$result['newLabel']}.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'ticketId' => $ticket->TicketId,
                'oldStatus' => $result['oldStatus'],
                'newStatus' => $result['newStatus'],
            ]);
        }

        return redirect()->route('tickets.index')
            ->with('success', $message);
    }

    /**
     * Phân công kỹ thuật viên cho yêu cầu (SCR-TCK-04).
     */
    public function assign(int $id, AssignTicketRequest $request): JsonResponse|RedirectResponse
    {
        $ticket = Ticket::where('IsDeleted', false)->findOrFail($id);
        $result = $this->ticketService->assignTicket(
            $ticket,
            (int) $request->validated('AssignedToUserId')
        );
        $message = "Đã phân công yêu cầu #{$result['ticket']->TicketId} cho {$result['assignee']->FullName}.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $result['ticket'],
            ]);
        }

        return redirect()->route('tickets.index')
            ->with('success', $message);
    }

    /**
     * Gửi phản hồi cho yêu cầu hỗ trợ từ màn hình chi tiết (Drawer).
     */
    public function reply(int $id, ReplyTicketRequest $request): JsonResponse|RedirectResponse
    {
        $ticket = Ticket::where('IsDeleted', false)->findOrFail($id);
        /** @var User $author */
        $author = auth()->user() ?? User::findOrFail(1);

        $formattedResponse = $this->ticketService->addResponse(
            $ticket,
            $author,
            (string) $request->validated('content')
        );

        $responsesCount = $ticket->responses()->count();
        $message = "Đã gửi phản hồi cho yêu cầu #{$ticket->TicketId}.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'response' => $formattedResponse,
                'responses_count' => $responsesCount,
            ]);
        }

        return redirect()->route('tickets.index')
            ->with('success', $message);
    }

    /**
     * Xác nhận nghiệm thu / đóng hoặc trả lại xử lý yêu cầu (SCR-TCK-05).
     */
    public function verify(int $id, VerifyTicketRequest $request): JsonResponse|RedirectResponse
    {
        $ticket = Ticket::where('IsDeleted', false)->findOrFail($id);
        /** @var User $manager */
        $manager = auth()->user() ?? User::findOrFail(1);

        $result = $this->ticketService->verifyTicket(
            ticket: $ticket,
            manager: $manager,
            actionInput: (string) $request->validated('action', ''),
            notes: $request->validated('notes'),
            afterImage: $request->file('after_image'),
        );

        $message = "Đã xác nhận {$result['label']} yêu cầu #{$result['ticket']->TicketId}.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $result['ticket'],
            ]);
        }

        return redirect()->route('tickets.index')
            ->with('success', $message);
    }

    /**
     * Gửi phản hồi cho yêu cầu hỗ trợ từ BQL/Hỗ trợ.
     */
    public function reply(int $id, Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'Content' => ['required', 'string', 'max:2000'],
        ]);

        $ticket = Ticket::findOrFail($id);
        $user = auth()->user();
        $userId = (int) ($user?->UserId ?? 1);

        $response = \App\Models\TicketResponse::create([
            'TicketId' => $ticket->TicketId,
            'RespondedByUserId' => $userId,
            'Content' => trim($validated['Content']),
            'CreatedAt' => now(),
        ]);

        $roleLabel = match ($user?->Role ?? '') {
            'MANAGER' => 'Ban quản lý',
            'SUPPORT' => 'Hỗ trợ cư dân',
            'TECH' => 'Kỹ thuật',
            default => 'Ban quản lý',
        };

        $item = [
            'author' => $user?->FullName ?? 'Ban quản lý',
            'role' => $roleLabel,
            'time' => $response->CreatedAt ? $response->CreatedAt->format('d/m/Y H:i') : now()->format('d/m/Y H:i'),
            'content' => $response->Content,
        ];

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã gửi phản hồi thành công!',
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
        $ticket = Ticket::where('IsDeleted', false)->findOrFail($id);
        $ticket = $this->ticketService->cancelTicket($ticket);
        $message = "Đã hủy yêu cầu #{$ticket->TicketId}.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $ticket,
            ]);
        }

        return redirect()->route('tickets.index')
            ->with('success', $message);
    }
}
