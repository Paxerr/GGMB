<?php

namespace App\Http\Controllers;

use App\DTOs\TicketDTO;
use App\Exceptions\BusinessException;
use App\Http\Requests\Ticket\AssignTicketRequest;
use App\Http\Requests\Ticket\CancelTicketRequest;
use App\Http\Requests\Ticket\StoreTicketRequest;
use App\Http\Requests\Ticket\UpdateTicketRequest;
use App\Http\Requests\Ticket\VerifyTicketRequest;
use App\Models\Notification;
use App\Models\NotificationRecipient;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketResponse;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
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
        $data = $dto->toModelArray();
        $data['Category'] = $this->ticketService->normalizeCategory($dto->category);
        $ticket = Ticket::create($data);

        if ($request->hasFile('attachment')) {
            $this->ticketService->storeAttachment($ticket, $request->file('attachment'), $userId);
        }

        Cache::forget('dashboard_stats');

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

        if (in_array($ticket->Status, ['CLOSED', 'CANCELLED'], true)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể chỉnh sửa yêu cầu đã đóng hoặc đã hủy.',
                ], 422);
            }
            throw new BusinessException('Không thể chỉnh sửa yêu cầu đã đóng hoặc đã hủy.');
        }

        $dto = TicketDTO::fromUpdateRequest($request, $ticket->CreatedByUserId, $ticket->ApartmentId);
        $updateData = [
            'Subject' => $dto->subject,
            'Description' => $dto->description,
            'Category' => $this->ticketService->normalizeCategory($dto->category),
        ];

        if ($request->has('ApartmentId')) {
            $updateData['ApartmentId'] = $request->filled('ApartmentId')
                ? (int) $request->input('ApartmentId')
                : null;
        }

        $ticket->update($updateData);

        Cache::forget('dashboard_stats');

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

        if (in_array($ticket->Status, ['CLOSED', 'CANCELLED'], true)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể chỉnh sửa yêu cầu đã đóng hoặc đã hủy.',
                ], 422);
            }
            throw new BusinessException('Không thể chỉnh sửa yêu cầu đã đóng hoặc đã hủy.');
        }

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:WAITING,ASSIGNED,PROCESSING,RESOLVED,CLOSED,CANCELLED'],
        ]);

        $newStatus = $validated['status'];

        if ($newStatus === 'ASSIGNED' && $ticket->assignment()->doesntExist()) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Chưa phân công kỹ thuật viên phụ trách cho yêu cầu này.',
                ], 422);
            }
            throw new BusinessException('Chưa phân công kỹ thuật viên phụ trách cho yêu cầu này.');
        }

        if ($ticket->Status === 'CLOSED' && $newStatus !== 'CLOSED') {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể chuyển trạng thái yêu cầu đã hoàn tất và đóng.',
                ], 422);
            }
            throw new BusinessException('Không thể chuyển trạng thái yêu cầu đã hoàn tất và đóng.');
        }

        $oldStatus = $ticket->Status;

        $updateData = [
            'Status' => $newStatus,
        ];

        if (in_array($newStatus, ['RESOLVED', 'CLOSED'], true)) {
            $updateData['ResolvedAt'] = now();
        } elseif (in_array($newStatus, ['WAITING', 'ASSIGNED', 'PROCESSING'], true)) {
            $updateData['ResolvedAt'] = null;
        }

        $ticket->update($updateData);

        Cache::forget('dashboard_stats');

        $newLabel = $this->ticketService->getStatusLabel($newStatus);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Đã chuyển yêu cầu #{$ticket->TicketId} sang {$newLabel}.",
                'ticketId' => $ticket->TicketId,
                'oldStatus' => $oldStatus,
                'newStatus' => $newStatus,
            ]);
        }

        return redirect()->route('tickets.index')
            ->with('success', "Đã chuyển yêu cầu #{$ticket->TicketId} sang {$newLabel}.");
    }

    /**
     * Phân công kỹ thuật viên cho yêu cầu (SCR-TCK-04).
     */
    public function assign(int $id, AssignTicketRequest $request): JsonResponse|RedirectResponse
    {
        $ticket = Ticket::findOrFail($id);

        if (in_array($ticket->Status, ['CLOSED', 'CANCELLED'], true)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể chỉnh sửa yêu cầu đã đóng hoặc đã hủy.',
                ], 422);
            }
            throw new BusinessException('Không thể chỉnh sửa yêu cầu đã đóng hoặc đã hủy.');
        }

        if ($ticket->Status === 'CLOSED' || $ticket->Status === 'CANCELLED') {
            throw new BusinessException('Không thể phân công yêu cầu đã đóng hoặc đã hủy.');
        }

        $techUserId = (int) $request->validated('AssignedToUserId');
        $user = User::findOrFail($techUserId);

        if ($user->Role === 'RESIDENT' || $user->Status !== 'ACTIVE') {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể phân công cho cư dân hoặc tài khoản đang bị khóa.',
                ], 422);
            }
            throw new BusinessException('Không thể phân công cho cư dân hoặc tài khoản đang bị khóa.');
        }

        TicketAssignment::updateOrCreate(
            ['TicketId' => $ticket->TicketId],
            [
                'AssignedToUserId' => $user->UserId,
                'AssignedAt' => now(),
            ]
        );

        $ticket->update([
            'Status' => 'ASSIGNED',
            'ResolvedAt' => null,
        ]);

        Cache::forget('dashboard_stats');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Đã phân công yêu cầu #{$ticket->TicketId} cho {$user->FullName}.",
                'data' => $ticket,
            ]);
        }

        return redirect()->route('tickets.index')
            ->with('success', "Đã phân công yêu cầu #{$ticket->TicketId} cho {$user->FullName}.");
    }

    /**
     * Xác nhận xử lý hoàn tất yêu cầu (SCR-TCK-05).
     */
    public function verify(int $id, VerifyTicketRequest $request): JsonResponse|RedirectResponse
    {
        $ticket = Ticket::findOrFail($id);

        if (in_array($ticket->Status, ['CLOSED', 'CANCELLED'], true)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể nghiệm thu yêu cầu đã đóng hoặc đã hủy.',
                ], 400);
            }
            throw new BusinessException('Không thể nghiệm thu yêu cầu đã đóng hoặc đã hủy.');
        }

        $actionInput = (string) $request->validated('action');
        $action = match ($actionInput) {
            'CLOSE' => 'CLOSED',
            'REOPEN', 'PROCESSING' => 'PROCESSING',
            default => 'RESOLVED',
        };

        $ticket->update([
            'Status' => $action,
            'ResolvedAt' => in_array($action, ['CLOSED', 'RESOLVED'], true) ? now() : null,
        ]);

        if ($actionInput === 'REOPEN') {
            $notes = trim((string) ($request->validated('notes') ?? ''));
            if ($notes !== '') {
                TicketResponse::create([
                    'TicketId' => $ticket->TicketId,
                    'RespondedByUserId' => (int) (auth()->id() ?? 1),
                    'Content' => '[Trả lại xử lý] '.$notes,
                    'CreatedAt' => now(),
                ]);
            }

            $assignedTechId = $ticket->assignment?->AssignedToUserId;
            if ($assignedTechId) {
                $notification = Notification::create([
                    'Title' => "Yêu cầu #{$ticket->TicketId} cần xử lý lại",
                    'Content' => $notes !== '' ? $notes : "Yêu cầu #{$ticket->TicketId} đã được trả lại xử lý.",
                    'TargetType' => 'INDIVIDUAL',
                    'CreatedByUserId' => (int) (auth()->id() ?? 1),
                    'CreatedAt' => now(),
                    'IsDeleted' => false,
                ]);
                NotificationRecipient::create([
                    'NotificationId' => $notification->NotificationId,
                    'UserId' => $assignedTechId,
                    'IsRead' => false,
                    'IsDeleted' => false,
                ]);
            }
        } elseif ($actionInput === 'CLOSE') {
            $notes = trim((string) ($request->validated('notes') ?? ''));
            if ($notes !== '') {
                TicketResponse::create([
                    'TicketId' => $ticket->TicketId,
                    'RespondedByUserId' => (int) (auth()->id() ?? 1),
                    'Content' => '[Nghiệm thu & đóng] '.$notes,
                    'CreatedAt' => now(),
                ]);
            }

            if ($ticket->CreatedByUserId) {
                $notification = Notification::create([
                    'Title' => "Yêu cầu #{$ticket->TicketId} đã được nghiệm thu & đóng",
                    'Content' => $notes !== '' ? $notes : "Yêu cầu #{$ticket->TicketId} đã hoàn tất và đóng.",
                    'TargetType' => 'INDIVIDUAL',
                    'CreatedByUserId' => (int) (auth()->id() ?? 1),
                    'CreatedAt' => now(),
                    'IsDeleted' => false,
                ]);
                NotificationRecipient::create([
                    'NotificationId' => $notification->NotificationId,
                    'UserId' => $ticket->CreatedByUserId,
                    'IsRead' => false,
                    'IsDeleted' => false,
                ]);
            }
        }

        if ($request->hasFile('after_image')) {
            $this->ticketService->storeAttachment($ticket, $request->file('after_image'), (int) (auth()->id() ?? 1));
        }

        Cache::forget('dashboard_stats');

        $label = match ($action) {
            'CLOSED' => 'đóng',
            'PROCESSING' => 'chuyển lại xử lý',
            default => 'xử lý xong',
        };

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Đã xác nhận {$label} yêu cầu #{$ticket->TicketId}.",
                'data' => $ticket,
            ]);
        }

        return redirect()->route('tickets.index')
            ->with('success', "Đã xác nhận {$label} yêu cầu #{$ticket->TicketId}.");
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

        if (in_array($ticket->Status, ['CLOSED', 'CANCELLED'], true)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể chỉnh sửa yêu cầu đã đóng hoặc đã hủy.',
                ], 422);
            }
            throw new BusinessException('Không thể chỉnh sửa yêu cầu đã đóng hoặc đã hủy.');
        }
        $user = auth()->user();
        $userId = (int) ($user?->UserId ?? 1);

        $response = TicketResponse::create([
            'TicketId' => $ticket->TicketId,
            'RespondedByUserId' => $userId,
            'Content' => trim($validated['content']),
            'CreatedAt' => now(),
        ]);

        $roleLabel = match ($user?->Role ?? '') {
            'MANAGER' => 'Ban quản lý',
            'SUPPORT' => 'Hỗ trợ cư dân',
            'TECHNICIAN', 'TECH' => 'Kỹ thuật',
            default => 'Ban quản lý',
        };

        $formattedTime = $response->CreatedAt
            ? $response->CreatedAt->format('d/m/Y H:i')
            : now()->format('d/m/Y H:i');

        $item = [
            'id' => $response->TicketResponseId,
            'author' => $user?->FullName ?? 'Ban quản lý',
            'role' => $roleLabel,
            'role_label' => $roleLabel,
            'time' => $formattedTime,
            'created_at' => $formattedTime,
            'content' => $response->Content,
        ];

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

        if (in_array($ticket->Status, ['CLOSED', 'CANCELLED'], true)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể chỉnh sửa yêu cầu đã đóng hoặc đã hủy.',
                ], 422);
            }
            throw new BusinessException('Không thể chỉnh sửa yêu cầu đã đóng hoặc đã hủy.');
        }

        if ($ticket->Status === 'CLOSED') {
            throw new BusinessException('Không thể hủy yêu cầu đã hoàn tất và đóng.');
        }

        $ticket->update([
            'Status' => 'CANCELLED',
        ]);

        Cache::forget('dashboard_stats');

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
}
