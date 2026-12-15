<?php

namespace App\Services;

use App\DTOs\PortalTicketDTO;
use App\DTOs\TechTaskDTO;
use App\DTOs\TicketDTO;
use App\Exceptions\BusinessException;
use App\Models\Apartment;
use App\Models\ApartmentResident;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketAttachment;
use App\Models\TicketResponse;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TicketService
{
    public const int DEFAULT_COLUMN_VISIBLE = 5;

    public const int AUTO_CLOSE_RESOLVED_DAYS = 3;

    private const string AUTO_CLOSE_CACHE_KEY = 'tickets_auto_close_checked';

    public function __construct(
        private readonly NotificationService $notificationService
    ) {}

    /**
     * Danh mục yêu cầu chuẩn (mã lưu DB => nhãn tiếng Việt).
     *
     * @var array<string, string>
     */
    public const array CATEGORIES = [
        'ACCOUNT' => 'Tài khoản',
        'VEHICLE' => 'Phương tiện',
        'TECHNICAL' => 'Kỹ thuật',
        'BILLING' => 'Hóa đơn',
        'COMPLAINT' => 'Phản ánh',
        'OTHER' => 'Khác',
    ];

    /**
     * Các giá trị cũ/tiếng Việt tương ứng với từng mã danh mục để lọc không bị sót dữ liệu.
     *
     * @var array<string, array<int, string>>
     */
    private const array CATEGORY_ALIASES = [
        'ACCOUNT' => ['ACCOUNT', 'Tài khoản', 'Tài khoản & Hồ sơ', 'Tài khoản & Cư dân'],
        'VEHICLE' => ['VEHICLE', 'Phương tiện', 'Phương tiện & Thẻ xe', 'Xe'],
        'TECHNICAL' => ['TECHNICAL', 'Kỹ thuật', 'Kỹ thuật & Sửa chữa'],
        'BILLING' => ['BILLING', 'INVOICE', 'Hóa đơn', 'Hóa đơn & Phí', 'Hóa đơn & Biểu phí'],
        'COMPLAINT' => ['COMPLAINT', 'FEEDBACK', 'Phản ánh', 'Phản ánh dịch vụ', 'Phản ánh & Nội quy'],
        'OTHER' => ['OTHER', 'GENERAL', 'Khác', 'Tiện ích & Khác', 'Vấn đề khác'],
    ];

    /**
     * Cấu hình các cột trạng thái trên bảng Kanban.
     *
     * @var array<string, array{title: string, step: string}>
     */
    public const array STATUS_META = [
        'WAITING' => ['title' => 'Chờ xử lý', 'step' => 'Bước 1 / 5'],
        'ASSIGNED' => ['title' => 'Đã giao', 'step' => 'Bước 2 / 5'],
        'PROCESSING' => ['title' => 'Đang xử lý', 'step' => 'Bước 3 / 5'],
        'RESOLVED' => ['title' => 'Đã xử lý', 'step' => 'Bước 4 / 5'],
        'CLOSED' => ['title' => 'Đã đóng', 'step' => 'Bước 5 / 5'],
        'CANCELLED' => ['title' => 'Đã hủy', 'step' => 'Dừng xử lý · lưu lịch sử'],
    ];

    /**
     * Lấy danh sách dữ liệu phục vụ bộ lọc và các modal tạo/sửa/phân công trên trang ticket.
     *
     * @return array{
     *     apartments: Collection<int, Apartment>,
     *     staff: Collection<int, User>,
     *     creators: Collection<int, User>,
     *     categories: array<string, string>
     * }
     */
    public function getFilterOptions(): array
    {
        return [
            'apartments' => Apartment::with('floor.building:BuildingId,BuildingName')
                ->where('IsDeleted', false)
                ->orderBy('ApartmentNumber')
                ->get(['ApartmentId', 'ApartmentNumber', 'FloorId', 'Status', 'Area']),
            'staff' => User::whereIn('Role', ['SUPPORT', 'TECHNICIAN', 'MANAGER'])
                ->where('IsDeleted', false)
                ->orderBy('FullName')
                ->get(['UserId', 'FullName', 'Role']),
            'creators' => User::where('IsDeleted', false)
                ->orderBy('FullName')
                ->get(['UserId', 'FullName', 'Role']),
            'categories' => self::CATEGORIES,
        ];
    }

    /**
     * Lấy dữ liệu bảng Kanban ticket đã lọc, gom nhóm theo trạng thái kèm đầy đủ tệp đính kèm và phản hồi.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     tickets: BaseCollection<int, object>,
     *     columns: array<string, array{title: string, step: string, count: int, remaining: int, items: BaseCollection<int, object>}>,
     *     totalAll: int,
     *     totalFiltered: int
     * }
     */
    public function getBoardData(array $filters): array
    {
        $this->autoCloseStaleResolvedTicketsIfDue();

        $totalAll = Ticket::where('IsDeleted', false)->count();

        $query = Ticket::query()
            ->with([
                'creator:UserId,FullName,Phone,Email',
                'apartment:ApartmentId,ApartmentNumber,FloorId',
                'apartment.floor:FloorId,FloorNumber,BuildingId',
                'apartment.floor.building:BuildingId,BuildingName',
                'assignment.assignedTo:UserId,FullName,Role',
                'attachments' => fn ($q) => $q
                    ->where('IsDeleted', false)
                    ->with('uploadedBy:UserId,FullName')
                    ->orderBy('TicketAttachmentId'),
                'responses' => fn ($q) => $q
                    ->with('respondedBy:UserId,FullName,Role')
                    ->orderBy('CreatedAt')
                    ->orderBy('TicketResponseId'),
            ])
            ->where('IsDeleted', false);

        $category = trim((string) ($filters['category'] ?? ''));
        if ($category !== '' && strtoupper($category) !== 'ALL') {
            $query->whereIn('Category', $this->resolveCategoryFilterValues($category));
        }

        if (! empty($filters['creator_id'])) {
            $query->where('CreatedByUserId', (int) $filters['creator_id']);
        }

        $assigneeFilter = trim((string) ($filters['assignee_id'] ?? ''));
        if ($assigneeFilter === 'UNASSIGNED') {
            $query->whereDoesntHave('assignment');
        } elseif ($assigneeFilter !== '' && ctype_digit($assigneeFilter)) {
            $assigneeId = (int) $assigneeFilter;
            $query->whereHas('assignment', function ($q) use ($assigneeId): void {
                $q->where('AssignedToUserId', $assigneeId);
            });
        }

        if (! empty($filters['apartment_id'])) {
            $query->where('ApartmentId', (int) $filters['apartment_id']);
        }

        $keyword = trim((string) ($filters['keyword'] ?? ''));
        if ($keyword !== '') {
            $numericKeyword = ltrim($keyword, '#');
            $query->where(function ($q) use ($keyword, $numericKeyword): void {
                $q->where('Subject', 'like', "%{$keyword}%")
                    ->orWhere('Description', 'like', "%{$keyword}%")
                    ->orWhereHas('apartment', function ($aptQuery) use ($keyword): void {
                        $aptQuery->where('ApartmentNumber', 'like', "%{$keyword}%");
                    })
                    ->orWhereHas('creator', function ($creatorQuery) use ($keyword): void {
                        $creatorQuery->where('FullName', 'like', "%{$keyword}%");
                    });

                if ($numericKeyword !== '' && ctype_digit($numericKeyword)) {
                    $q->orWhere('TicketId', (int) $numericKeyword);
                }
            });
        }

        $tickets = $query
            ->orderByDesc('TicketId')
            ->get()
            ->map(fn (Ticket $ticket): object => $this->formatTicket($ticket));

        $grouped = $tickets->groupBy('status');
        $columns = [];

        foreach (self::STATUS_META as $statusKey => $meta) {
            /** @var BaseCollection<int, object> $items */
            $items = $grouped->get($statusKey, collect())->values();
            $count = $items->count();

            $columns[$statusKey] = [
                'title' => $meta['title'],
                'step' => $meta['step'],
                'count' => $count,
                'remaining' => max(0, $count - self::DEFAULT_COLUMN_VISIBLE),
                'items' => $items,
            ];
        }

        return [
            'tickets' => $tickets,
            'columns' => $columns,
            'totalAll' => $totalAll,
            'totalFiltered' => $tickets->count(),
        ];
    }

    /**
     * Chuẩn hóa giá trị danh mục (từ mã hoặc tên tiếng Việt) về mã chuẩn lưu DB.
     */
    public function normalizeCategory(?string $category): string
    {
        $value = trim((string) $category);
        if ($value === '') {
            return 'OTHER';
        }

        $upper = Str::upper($value);
        if (array_key_exists($upper, self::CATEGORIES)) {
            return $upper;
        }

        foreach (self::CATEGORY_ALIASES as $code => $aliases) {
            foreach ($aliases as $alias) {
                if (Str::lower($alias) === Str::lower($value)) {
                    return $code;
                }
            }
        }

        return 'OTHER';
    }

    /**
     * Lấy nhãn hiển thị tiếng Việt cho mã danh mục.
     */
    public function getCategoryLabel(?string $category): string
    {
        $code = $this->normalizeCategory($category);

        return self::CATEGORIES[$code] ?? ($category ?: 'Khác');
    }

    /**
     * Lấy nhãn hiển thị tiếng Việt cho trạng thái ticket.
     */
    public function getStatusLabel(string $status): string
    {
        return self::STATUS_META[$status]['title'] ?? $status;
    }

    /**
     * Lấy danh sách phiếu công việc được phân công cho kỹ thuật viên kèm thống kê KPI và bộ lọc.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     tasks: Collection<int, Ticket>,
     *     processingCount: int,
     *     assignedCount: int,
     *     resolvedCount: int,
     *     closedCount: int,
     *     totalCount: int,
     *     statusFilter: string,
     *     keyword: string
     * }
     */
    public function getAssignedTasksForTechnician(User $tech, array $filters = []): array
    {
        $this->autoCloseStaleResolvedTicketsIfDue();

        $baseQuery = Ticket::query()
            ->where('IsDeleted', false)
            ->whereHas('assignment', function ($q) use ($tech): void {
                $q->where('AssignedToUserId', $tech->UserId);
            });

        $statusCounts = (clone $baseQuery)
            ->selectRaw('Status, COUNT(*) as total')
            ->groupBy('Status')
            ->pluck('total', 'Status');

        $processingCount = (int) ($statusCounts['PROCESSING'] ?? 0);
        $assignedCount = (int) ($statusCounts['ASSIGNED'] ?? 0);
        $resolvedCount = (int) ($statusCounts['RESOLVED'] ?? 0);
        $closedCount = (int) ($statusCounts['CLOSED'] ?? 0);
        $totalCount = (int) $statusCounts->sum();

        $statusFilter = strtoupper(trim((string) ($filters['status'] ?? 'ALL')));
        $keyword = trim((string) ($filters['keyword'] ?? ''));

        $tasksQuery = (clone $baseQuery)
            ->with([
                'creator:UserId,FullName,Phone',
                'apartment:ApartmentId,ApartmentNumber,FloorId',
                'apartment.floor:FloorId,FloorNumber,BuildingId',
                'apartment.floor.building:BuildingId,BuildingName',
                'assignment.assignedTo:UserId,FullName,UserName',
            ])
            ->withCount([
                'attachments as attachments_count' => fn ($q) => $q->where('IsDeleted', false),
                'responses as responses_count',
            ]);

        if (in_array($statusFilter, ['ASSIGNED', 'PROCESSING', 'RESOLVED', 'CLOSED', 'CANCELLED'], true)) {
            $tasksQuery->where('Status', $statusFilter);
        } else {
            $statusFilter = 'ALL';
        }

        if ($keyword !== '') {
            $numericKeyword = ltrim($keyword, '#');
            $tasksQuery->where(function ($q) use ($keyword, $numericKeyword): void {
                $q->where('Subject', 'like', "%{$keyword}%")
                    ->orWhere('Description', 'like', "%{$keyword}%")
                    ->orWhereHas('apartment', function ($aptQuery) use ($keyword): void {
                        $aptQuery->where('ApartmentNumber', 'like', "%{$keyword}%");
                    })
                    ->orWhereHas('creator', function ($creatorQuery) use ($keyword): void {
                        $creatorQuery->where('FullName', 'like', "%{$keyword}%");
                    });

                if ($numericKeyword !== '' && ctype_digit($numericKeyword)) {
                    $q->orWhere('TicketId', (int) $numericKeyword);
                }
            });
        }

        $tasks = $tasksQuery
            ->orderByRaw("CASE Status WHEN 'PROCESSING' THEN 1 WHEN 'ASSIGNED' THEN 2 WHEN 'RESOLVED' THEN 3 WHEN 'CLOSED' THEN 4 ELSE 5 END")
            ->orderByDesc('TicketId')
            ->get();

        return [
            'tasks' => $tasks,
            'processingCount' => $processingCount,
            'assignedCount' => $assignedCount,
            'resolvedCount' => $resolvedCount,
            'closedCount' => $closedCount,
            'totalCount' => $totalCount,
            'statusFilter' => $statusFilter,
            'keyword' => $keyword,
        ];
    }

    /**
     * Lấy chi tiết một phiếu công việc cho kỹ thuật viên (kiểm tra phạm vi phân công).
     */
    public function getTaskDetailForTechnician(int $ticketId, User $tech, bool $enforceOwnership = true): Ticket
    {
        $task = Ticket::with([
            'creator:UserId,FullName,Phone,Email',
            'apartment:ApartmentId,ApartmentNumber,FloorId',
            'apartment.floor:FloorId,FloorNumber,BuildingId',
            'apartment.floor.building:BuildingId,BuildingName',
            'assignment.assignedTo:UserId,FullName,UserName',
            'responses' => fn ($q) => $q->with('respondedBy:UserId,FullName,Role')->orderBy('CreatedAt')->orderBy('TicketResponseId'),
            'attachments' => fn ($q) => $q->where('IsDeleted', false)->with('uploadedBy:UserId,FullName')->orderBy('TicketAttachmentId'),
        ])
            ->where('IsDeleted', false)
            ->findOrFail($ticketId);

        if ($enforceOwnership && (int) ($task->assignment?->AssignedToUserId ?? 0) !== (int) $tech->UserId) {
            abort(403, 'Bạn không được phân công xử lý yêu cầu này.');
        }

        return $task;
    }

    /**
     * Lấy chi tiết một phiếu yêu cầu cho Cư dân (kiểm tra đúng chủ sở hữu phiếu).
     */
    public function getTicketDetailForResident(int $ticketId, User $resident, bool $enforceOwnership = true): Ticket
    {
        $ticket = Ticket::with([
            'creator:UserId,FullName,Phone,Email',
            'apartment:ApartmentId,ApartmentNumber,FloorId',
            'apartment.floor:FloorId,FloorNumber,BuildingId',
            'apartment.floor.building:BuildingId,BuildingName',
            'assignment.assignedTo:UserId,FullName,Role',
            'responses' => fn ($q) => $q->with('respondedBy:UserId,FullName,Role')->orderBy('CreatedAt')->orderBy('TicketResponseId'),
            'attachments' => fn ($q) => $q->where('IsDeleted', false)->with('uploadedBy:UserId,FullName')->orderBy('TicketAttachmentId'),
        ])
            ->where('IsDeleted', false)
            ->findOrFail($ticketId);

        if ($enforceOwnership && (int) $ticket->CreatedByUserId !== (int) $resident->UserId) {
            $belongsToResidentApartment = $ticket->ApartmentId !== null
                && ApartmentResident::where('UserId', $resident->UserId)
                    ->where('ApartmentId', $ticket->ApartmentId)
                    ->where('Status', 'ACTIVE')
                    ->where('IsDeleted', false)
                    ->exists();

            if (! $belongsToResidentApartment) {
                abort(403, 'Bạn chỉ có quyền xem và trao đổi trên yêu cầu của mình hoặc căn hộ đang cư trú.');
            }
        }

        return $ticket;
    }

    /**
     * Tạo phiếu yêu cầu mới (kèm tệp đính kèm nếu có) trong transaction.
     */
    public function createTicket(TicketDTO $dto, ?UploadedFile $attachment = null): Ticket
    {
        return $this->persistTicketWithAttachment(
            data: $dto->toModelArray(),
            uploadedByUserId: $dto->createdByUserId,
            attachment: $attachment,
        );
    }

    /**
     * Tiếp nhận yêu cầu từ cổng cư dân trong cùng transaction an toàn.
     */
    public function createTicketFromPortal(PortalTicketDTO $dto, ?UploadedFile $attachment = null): Ticket
    {
        return $this->persistTicketWithAttachment(
            data: $dto->toModelArray(),
            uploadedByUserId: $dto->userId,
            attachment: $attachment,
        );
    }

    /**
     * Tạo ticket và lưu tệp đính kèm trong một transaction; xóa tệp vật lý nếu rollback.
     *
     * @param  array<string, mixed>  $data
     */
    private function persistTicketWithAttachment(array $data, int $uploadedByUserId, ?UploadedFile $attachment = null): Ticket
    {
        $storedDiskPath = null;

        try {
            $ticket = DB::transaction(function () use ($data, $uploadedByUserId, $attachment, &$storedDiskPath): Ticket {
                $data['Category'] = $this->normalizeCategory((string) ($data['Category'] ?? 'TECHNICAL'));
                $ticket = Ticket::create($data);

                if ($attachment !== null) {
                    $savedAttachment = $this->storeAttachment($ticket, $attachment, $uploadedByUserId);
                    if (Str::startsWith((string) $savedAttachment->FilePath, 'private:')) {
                        $storedDiskPath = Str::after((string) $savedAttachment->FilePath, 'private:');
                    }
                }

                return $ticket;
            });
        } catch (\Throwable $e) {
            if ($storedDiskPath !== null && Storage::disk('local')->exists($storedDiskPath)) {
                Storage::disk('local')->delete($storedDiskPath);
            }

            throw $e;
        }

        Cache::forget('dashboard_stats');

        return $ticket;
    }

    /**
     * Cập nhật thông tin phiếu yêu cầu (chặn sửa phiếu đã đóng hoặc đã hủy).
     */
    public function updateTicket(
        Ticket $ticket,
        TicketDTO $dto,
        bool $hasApartmentInput = false,
        ?int $apartmentId = null
    ): Ticket {
        if (in_array($ticket->Status, ['CLOSED', 'CANCELLED'], true)) {
            throw new BusinessException("Không thể chỉnh sửa yêu cầu #{$ticket->TicketId} đã đóng hoặc đã hủy.", 422);
        }

        $updateData = [
            'Subject' => $dto->subject,
            'Description' => $dto->description,
            'Category' => $this->normalizeCategory($dto->category),
        ];

        if ($hasApartmentInput) {
            $updateData['ApartmentId'] = $apartmentId;
        }

        $ticket->update($updateData);
        Cache::forget('dashboard_stats');

        return $ticket;
    }

    /**
     * Di chuyển trạng thái phiếu trên bảng Kanban (kiểm tra ràng buộc trạng thái hợp lệ).
     *
     * @return array{ticket: Ticket, oldStatus: string, newStatus: string, newLabel: string}
     */
    public function moveTicket(Ticket $ticket, User $actor, string $newStatus): array
    {
        $oldStatus = $ticket->Status;

        if ($oldStatus === 'CLOSED' && $newStatus !== 'CLOSED') {
            throw new BusinessException('Không thể thay đổi trạng thái yêu cầu đã hoàn tất và đóng.', 422);
        }

        if ($oldStatus === 'CANCELLED' && $newStatus !== 'CANCELLED') {
            throw new BusinessException('Không thể thay đổi trạng thái yêu cầu đã hủy.', 422);
        }

        if ($newStatus === 'CLOSED') {
            throw new BusinessException('Không thể chuyển thẳng yêu cầu sang Đã đóng. Vui lòng thực hiện nghiệm thu bởi Quản lý.', 422);
        }

        if ($newStatus === 'ASSIGNED' && ! $ticket->assignment()->exists()) {
            throw new BusinessException('Vui lòng phân công người phụ trách trước khi chuyển yêu cầu sang Đã giao.', 422);
        }

        $updateData = [
            'Status' => $newStatus,
        ];

        if (in_array($newStatus, ['RESOLVED', 'CLOSED'], true)) {
            $updateData['ResolvedAt'] = $ticket->ResolvedAt ?? now();
        } elseif (in_array($newStatus, ['WAITING', 'ASSIGNED', 'PROCESSING'], true)) {
            $updateData['ResolvedAt'] = null;
        }

        $ticket->update($updateData);
        Cache::forget('dashboard_stats');

        return [
            'ticket' => $ticket,
            'oldStatus' => $oldStatus,
            'newStatus' => $newStatus,
            'newLabel' => $this->getStatusLabel($newStatus),
        ];
    }

    /**
     * Phân công người phụ trách xử lý phiếu (chỉ cho phép nhân sự đang hoạt động).
     *
     * @return array{ticket: Ticket, assignee: User}
     */
    public function assignTicket(Ticket $ticket, int $assigneeUserId): array
    {
        if (in_array($ticket->Status, ['CLOSED', 'CANCELLED'], true)) {
            throw new BusinessException('Không thể phân công yêu cầu đã đóng hoặc đã hủy.');
        }

        $assignee = User::where('IsDeleted', false)->findOrFail($assigneeUserId);
        $assigneeRole = strtoupper((string) ($assignee->Role ?? ''));
        $assigneeStatus = strtoupper((string) ($assignee->Status ?? ''));

        if (! in_array($assigneeRole, ['SUPPORT', 'TECHNICIAN', 'MANAGER', 'ADMIN'], true) || $assigneeStatus !== 'ACTIVE') {
            throw new BusinessException('Chỉ có thể phân công cho nhân sự đang hoạt động (Hỗ trợ, Kỹ thuật hoặc Quản lý).', 422);
        }

        DB::transaction(function () use ($ticket, $assignee): void {
            TicketAssignment::updateOrCreate(
                ['TicketId' => $ticket->TicketId],
                [
                    'AssignedToUserId' => $assignee->UserId,
                    'AssignedAt' => now(),
                ]
            );

            $ticket->update([
                'Status' => 'ASSIGNED',
                'ResolvedAt' => null,
            ]);
        });

        Cache::forget('dashboard_stats');

        return [
            'ticket' => $ticket->fresh(),
            'assignee' => $assignee,
        ];
    }

    /**
     * Hủy yêu cầu hỗ trợ (chặn hủy phiếu đã đóng hoặc đã hủy).
     */
    public function cancelTicket(
        Ticket $ticket,
        ?User $actor = null,
        ?string $reason = null,
        bool $allowResolved = true
    ): Ticket {
        if ($ticket->Status === 'CLOSED') {
            throw new BusinessException('Không thể hủy yêu cầu đã hoàn tất và đóng.', 422);
        }

        if ($ticket->Status === 'CANCELLED') {
            throw new BusinessException('Yêu cầu này đã được hủy trước đó.', 422);
        }

        if (! $allowResolved && $ticket->Status === 'RESOLVED') {
            throw new BusinessException('Không thể hủy yêu cầu đã xử lý hoặc đã hủy.', 422);
        }

        DB::transaction(function () use ($ticket, $actor, $reason): void {
            $ticket->update([
                'Status' => 'CANCELLED',
            ]);

            $trimmedReason = trim((string) ($reason ?? ''));
            if ($actor !== null && $trimmedReason !== '') {
                TicketResponse::create([
                    'TicketId' => $ticket->TicketId,
                    'RespondedByUserId' => $actor->UserId,
                    'Content' => '[Hủy yêu cầu] '.$trimmedReason,
                    'CreatedAt' => now(),
                ]);
            }
        });

        Cache::forget('dashboard_stats');

        return $ticket;
    }

    /**
     * Kỹ thuật viên cập nhật tiến độ / gửi kết quả xử lý hiện trường.
     */
    public function completeTaskForTechnician(
        Ticket $ticket,
        User $tech,
        TechTaskDTO $dto,
        ?UploadedFile $resultImage = null
    ): Ticket {
        if (in_array($ticket->Status, ['CLOSED', 'CANCELLED'], true)) {
            throw new BusinessException("Không thể cập nhật kết quả cho yêu cầu #{$ticket->TicketId} đã đóng hoặc đã hủy.", 422);
        }

        DB::transaction(function () use ($ticket, $tech, $dto, $resultImage): void {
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

            if ($resultImage !== null) {
                $this->storeAttachment($ticket, $resultImage, $tech->UserId);
            }
        });

        Cache::forget('dashboard_stats');

        return $ticket->fresh();
    }

    /**
     * Lưu phản hồi mới của Quản lý / nhân sự / cư dân vào bảng TicketResponse.
     *
     * @return array{id: int, content: string, author: string, role: string, role_label: string, time: string, created_at: string}
     */
    public function addResponse(Ticket $ticket, User $author, string $content): array
    {
        if (in_array($ticket->Status, ['CLOSED', 'CANCELLED'], true)) {
            throw new BusinessException("Không thể gửi phản hồi cho yêu cầu #{$ticket->TicketId} đã đóng hoặc đã hủy.");
        }

        $response = TicketResponse::create([
            'TicketId' => $ticket->TicketId,
            'RespondedByUserId' => $author->UserId,
            'Content' => trim($content),
            'CreatedAt' => now(),
        ]);

        $roleLabel = match (strtoupper((string) ($author->Role ?? ''))) {
            'MANAGER', 'ADMIN' => 'Ban quản lý',
            'SUPPORT' => 'Hỗ trợ cư dân',
            'TECHNICIAN', 'TECH' => 'Kỹ thuật',
            'RESIDENT' => 'Cư dân',
            default => $author->role_label ?? 'Ban quản lý',
        };

        $formattedTime = $response->CreatedAt
            ? Carbon::parse($response->CreatedAt)->format('d/m/Y H:i')
            : now()->format('d/m/Y H:i');

        return [
            'id' => $response->TicketResponseId,
            'content' => $response->Content,
            'author' => $author->FullName ?? 'Ban quản lý',
            'role' => $roleLabel,
            'role_label' => $roleLabel,
            'time' => $formattedTime,
            'created_at' => $formattedTime,
        ];
    }

    /**
     * Nghiệm thu, đóng hoặc trả lại xử lý một phiếu yêu cầu (dành cho Quản lý - SCR-TCK-05).
     *
     * @return array{ticket: Ticket, status: string, label: string}
     */
    public function verifyTicket(
        Ticket $ticket,
        User $manager,
        string $actionInput,
        ?string $notes = null,
        ?UploadedFile $afterImage = null
    ): array {
        if (strtoupper((string) $manager->Role) !== 'MANAGER') {
            throw new BusinessException('Chỉ Quản lý mới có quyền nghiệm thu yêu cầu.', 403);
        }

        if ($ticket->Status === 'CLOSED') {
            throw new BusinessException("Yêu cầu #{$ticket->TicketId} đã được nghiệm thu và đóng trước đó.");
        }

        if ($ticket->Status === 'CANCELLED') {
            throw new BusinessException("Không thể nghiệm thu yêu cầu #{$ticket->TicketId} đã bị hủy.");
        }

        $targetStatus = match (strtoupper(trim($actionInput))) {
            'CLOSE' => 'CLOSED',
            'REOPEN', 'PROCESSING' => 'PROCESSING',
            default => 'RESOLVED',
        };

        $trimmedNotes = trim((string) $notes);

        $ticket = DB::transaction(function () use ($ticket, $manager, $targetStatus, $trimmedNotes, $afterImage): Ticket {
            $ticket->loadMissing(['assignment.assignedTo', 'creator']);

            $ticket->update([
                'Status' => $targetStatus,
                'ResolvedAt' => in_array($targetStatus, ['CLOSED', 'RESOLVED'], true)
                    ? ($ticket->ResolvedAt ?? now())
                    : null,
            ]);

            $responseContent = match ($targetStatus) {
                'CLOSED' => $trimmedNotes !== ''
                    ? "[Nghiệm thu & đóng] {$trimmedNotes}"
                    : '[Nghiệm thu & đóng] Ban quản lý đã kiểm tra kết quả và xác nhận đóng phiếu.',
                'PROCESSING' => $trimmedNotes !== ''
                    ? "[Trả lại xử lý] {$trimmedNotes}"
                    : '[Trả lại xử lý] Ban quản lý yêu cầu kiểm tra và xử lý lại.',
                default => $trimmedNotes !== ''
                    ? "[Xác nhận đã xử lý] {$trimmedNotes}"
                    : null,
            };

            if ($responseContent !== null) {
                TicketResponse::create([
                    'TicketId' => $ticket->TicketId,
                    'RespondedByUserId' => $manager->UserId,
                    'Content' => $responseContent,
                    'CreatedAt' => now(),
                ]);
            }

            if ($afterImage !== null) {
                $this->storeAttachment($ticket, $afterImage, $manager->UserId);
            }

            $this->dispatchVerificationNotification($ticket, $manager, $targetStatus, $trimmedNotes);

            return $ticket->fresh(['creator', 'apartment.floor.building', 'assignment.assignedTo', 'attachments', 'responses']);
        });

        Cache::forget('dashboard_stats');

        $label = match ($targetStatus) {
            'CLOSED' => 'nghiệm thu & đóng',
            'PROCESSING' => 'trả lại xử lý',
            default => 'xử lý xong',
        };

        return [
            'ticket' => $ticket,
            'status' => $targetStatus,
            'label' => $label,
        ];
    }

    /**
     * Tự động đóng các yêu cầu ở trạng thái RESOLVED sau $days ngày không có phản hồi mới.
     */
    public function autoCloseStaleResolvedTickets(int $days = self::AUTO_CLOSE_RESOLVED_DAYS): int
    {
        $days = max(1, $days);
        $cutoff = now()->subDays($days);

        $staleTickets = Ticket::query()
            ->where('IsDeleted', false)
            ->where('Status', 'RESOLVED')
            ->where(function ($q) use ($cutoff): void {
                $q->where('ResolvedAt', '<=', $cutoff)
                    ->orWhere(function ($fallback) use ($cutoff): void {
                        $fallback->whereNull('ResolvedAt')
                            ->where('UpdatedAt', '<=', $cutoff);
                    });
            })
            ->whereDoesntHave('responses', function ($q) use ($cutoff): void {
                $q->where('CreatedAt', '>', $cutoff);
            })
            ->get();

        if ($staleTickets->isEmpty()) {
            return 0;
        }

        $systemManagerId = User::where('Role', 'MANAGER')
            ->where('IsDeleted', false)
            ->orderBy('UserId')
            ->value('UserId');

        $closedCount = 0;

        foreach ($staleTickets as $ticket) {
            DB::transaction(function () use ($ticket, $days, $cutoff, $systemManagerId, &$closedCount): void {
                $locked = Ticket::where('TicketId', $ticket->TicketId)
                    ->where('IsDeleted', false)
                    ->where('Status', 'RESOLVED')
                    ->lockForUpdate()
                    ->first();

                if (! $locked || $locked->responses()->where('CreatedAt', '>', $cutoff)->exists()) {
                    return;
                }

                $locked->update([
                    'Status' => 'CLOSED',
                    'ResolvedAt' => $locked->ResolvedAt ?? now(),
                ]);

                $actorUserId = $systemManagerId ? (int) $systemManagerId : ($locked->CreatedByUserId ? (int) $locked->CreatedByUserId : null);

                if ($actorUserId !== null) {
                    TicketResponse::create([
                        'TicketId' => $locked->TicketId,
                        'RespondedByUserId' => $actorUserId,
                        'Content' => "[Tự động đóng] Hệ thống tự động đóng yêu cầu sau {$days} ngày đã xử lý và không có phản hồi mới.",
                        'CreatedAt' => now(),
                    ]);

                    if ($locked->CreatedByUserId && (int) $locked->CreatedByUserId !== $actorUserId) {
                        $this->notificationService->notifyUser(
                            senderUserId: $actorUserId,
                            recipientUserId: (int) $locked->CreatedByUserId,
                            title: "Tự động đóng yêu cầu #{$locked->TicketId}",
                            content: "Yêu cầu #{$locked->TicketId} ({$locked->Subject}) đã được hệ thống tự động đóng sau {$days} ngày đã xử lý và không phát sinh phản hồi mới.",
                            targetType: $locked->ApartmentId ? 'APARTMENT' : 'USER',
                        );
                    }
                }

                $closedCount++;
            });
        }

        if ($closedCount > 0) {
            Cache::forget('dashboard_stats');
        }

        return $closedCount;
    }

    /**
     * Chạy kiểm tra tự động đóng phiếu định kỳ tối đa 1 lần/phút khi có truy cập web (phòng trường hợp môi trường dev không bật cron).
     */
    public function autoCloseStaleResolvedTicketsIfDue(): int
    {
        if (! Cache::add(self::AUTO_CLOSE_CACHE_KEY, true, 60)) {
            return 0;
        }

        return $this->autoCloseStaleResolvedTickets();
    }

    /**
     * Gửi thông báo tự động sau khi Quản lý nghiệm thu đóng phiếu hoặc trả lại xử lý.
     */
    private function dispatchVerificationNotification(
        Ticket $ticket,
        User $manager,
        string $targetStatus,
        string $notes
    ): void {
        if ($targetStatus === 'CLOSED' && $ticket->CreatedByUserId && (int) $ticket->CreatedByUserId !== (int) $manager->UserId) {
            $content = "Yêu cầu #{$ticket->TicketId} ({$ticket->Subject}) đã được Ban quản lý nghiệm thu và đóng.";
            if ($notes !== '') {
                $content .= " Ghi chú: {$notes}";
            }

            $this->notificationService->notifyUser(
                senderUserId: (int) $manager->UserId,
                recipientUserId: (int) $ticket->CreatedByUserId,
                title: "Hoàn tất yêu cầu #{$ticket->TicketId}",
                content: $content,
                targetType: $ticket->ApartmentId ? 'APARTMENT' : 'USER',
            );

            return;
        }

        $assigneeId = $ticket->assignment?->AssignedToUserId;
        if ($targetStatus === 'PROCESSING' && $assigneeId && (int) $assigneeId !== (int) $manager->UserId) {
            $content = "Ban quản lý đã trả lại yêu cầu #{$ticket->TicketId} ({$ticket->Subject}) để tiếp tục xử lý.";
            if ($notes !== '') {
                $content .= " Lý do: {$notes}";
            }

            $this->notificationService->notifyUser(
                senderUserId: (int) $manager->UserId,
                recipientUserId: (int) $assigneeId,
                title: "Trả lại xử lý phiếu #{$ticket->TicketId}",
                content: $content,
                targetType: 'USER',
            );
        }
    }

    /**
     * Lưu tệp đính kèm của ticket vào private storage và tạo bản ghi TicketAttachment.
     */
    public function storeAttachment(Ticket $ticket, UploadedFile $file, int $uploadedByUserId): TicketAttachment
    {
        $storedPath = Storage::disk('local')->putFile("tickets/{$ticket->TicketId}", $file);

        return TicketAttachment::create([
            'TicketId' => $ticket->TicketId,
            'FileName' => $file->getClientOriginalName(),
            'FilePath' => 'private:'.ltrim((string) $storedPath, '/'),
            'ContentType' => $file->getMimeType() ?: ($file->getClientMimeType() ?: 'application/octet-stream'),
            'FileSize' => (int) ($file->getSize() ?: 0),
            'UploadedByUserId' => $uploadedByUserId,
            'UploadedAt' => now(),
            'IsDeleted' => false,
        ]);
    }

    /**
     * Chuẩn hóa URL truy cập tệp đính kèm của ticket (ưu tiên route xác thực cho tệp private).
     */
    public function resolveAttachmentUrl(string $path, ?int $attachmentId = null): string
    {
        $trimmed = trim($path);
        if ($trimmed === '') {
            return '';
        }

        if (Str::startsWith($trimmed, 'private:') && $attachmentId !== null) {
            return route('tickets.attachments.download', ['attachmentId' => $attachmentId]);
        }

        if (Str::startsWith($trimmed, ['http://', 'https://'])) {
            return $trimmed;
        }

        $normalized = ltrim($trimmed, '/');
        if (Str::startsWith($normalized, ['storage/', 'images/', 'demo/'])) {
            return asset($normalized);
        }

        return asset('storage/'.$normalized);
    }

    /**
     * Lấy tất cả biến thể giá trị Category cần khớp khi lọc theo danh mục.
     *
     * @return array<int, string>
     */
    private function resolveCategoryFilterValues(string $category): array
    {
        $code = $this->normalizeCategory($category);

        return self::CATEGORY_ALIASES[$code] ?? [$category];
    }

    /**
     * Chuyển đổi Ticket Eloquent thành view-model thống nhất cho Kanban và Drawer/Modal.
     */
    private function formatTicket(Ticket $ticket): object
    {
        $statusMeta = self::STATUS_META[$ticket->Status] ?? ['title' => $ticket->Status, 'step' => '—'];
        $categoryCode = $this->normalizeCategory($ticket->Category);
        $assignedUser = $ticket->assignment?->assignedTo;

        $assigneeText = $assignedUser
            ? "{$assignedUser->UserId} · {$assignedUser->FullName}"
            : null;

        $attachments = $ticket->attachments
            ->map(function (TicketAttachment $attachment): array {
                $path = trim((string) $attachment->FilePath);
                $url = $this->resolveAttachmentUrl($path, (int) $attachment->TicketAttachmentId);
                $contentType = (string) ($attachment->ContentType ?? '');

                return [
                    'id' => $attachment->TicketAttachmentId,
                    'name' => $attachment->FileName,
                    'path' => $path,
                    'url' => $url,
                    'content_type' => $contentType,
                    'is_image' => Str::startsWith($contentType, 'image/'),
                    'is_video' => Str::startsWith($contentType, 'video/'),
                    'size_label' => $this->formatFileSize((int) ($attachment->FileSize ?? 0)),
                    'uploaded_by' => $attachment->uploadedBy?->FullName ?? 'Hệ thống',
                    'uploaded_at' => $attachment->UploadedAt
                        ? Carbon::parse($attachment->UploadedAt)->format('d/m/Y H:i')
                        : '—',
                ];
            })
            ->values()
            ->all();

        $responses = $ticket->responses
            ->map(function (TicketResponse $response): array {
                return [
                    'id' => $response->TicketResponseId,
                    'content' => $response->Content,
                    'author' => $response->respondedBy?->FullName ?? 'Hệ thống',
                    'role_label' => $response->respondedBy?->role_label ?? '',
                    'created_at' => $response->CreatedAt
                        ? Carbon::parse($response->CreatedAt)->format('d/m/Y H:i')
                        : '—',
                ];
            })
            ->values()
            ->all();

        return (object) [
            'id' => $ticket->TicketId,
            'category' => $categoryCode,
            'category_label' => self::CATEGORIES[$categoryCode] ?? ($ticket->Category ?? 'Khác'),
            'title' => $ticket->Subject,
            'description' => $ticket->Description,
            'apartment' => $ticket->apartment?->ApartmentNumber ?? '—',
            'apartment_id' => $ticket->ApartmentId,
            'building' => $ticket->apartment?->floor?->building?->BuildingName,
            'creator' => $ticket->creator ? "{$ticket->creator->UserId} · {$ticket->creator->FullName}" : 'Cư dân',
            'creator_name' => $ticket->creator?->FullName ?? 'Cư dân',
            'created_at' => $ticket->CreatedAt ? Carbon::parse($ticket->CreatedAt)->format('d/m/Y H:i') : '—',
            'resolved_at' => $ticket->ResolvedAt ? Carbon::parse($ticket->ResolvedAt)->format('d/m/Y H:i') : null,
            'assigned_at' => $ticket->assignment?->AssignedAt
                ? Carbon::parse($ticket->assignment->AssignedAt)->format('d/m/Y H:i')
                : null,
            'status' => $ticket->Status,
            'status_label' => $statusMeta['title'],
            'assignee' => $assigneeText,
            'assignee_id' => $assignedUser?->UserId,
            'assignee_name' => $assignedUser?->FullName,
            'step' => $statusMeta['step'],
            'has_attachment' => count($attachments) > 0,
            'attachments_count' => count($attachments),
            'attachments' => $attachments,
            'responses_count' => count($responses),
            'responses' => $responses,
        ];
    }

    /**
     * Định dạng dung lượng tệp dễ đọc (B / KB / MB).
     */
    private function formatFileSize(int $bytes): string
    {
        if ($bytes <= 0) {
            return '—';
        }

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1).' MB';
        }

        if ($bytes >= 1024) {
            return (int) round($bytes / 1024).' KB';
        }

        return $bytes.' B';
    }
}
