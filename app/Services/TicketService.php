<?php

namespace App\Services;

use App\Models\Apartment;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketResponse;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TicketService
{
    public const int DEFAULT_COLUMN_VISIBLE = 5;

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
        'ACCOUNT' => ['ACCOUNT', 'Tài khoản'],
        'VEHICLE' => ['VEHICLE', 'Phương tiện', 'Xe'],
        'TECHNICAL' => ['TECHNICAL', 'Kỹ thuật'],
        'BILLING' => ['BILLING', 'Hóa đơn'],
        'COMPLAINT' => ['COMPLAINT', 'Phản ánh'],
        'OTHER' => ['OTHER', 'Khác'],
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
                ->get(['ApartmentId', 'ApartmentNumber', 'FloorId']),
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
     * Lưu tệp đính kèm của ticket vào public storage và tạo bản ghi TicketAttachment.
     */
    public function storeAttachment(Ticket $ticket, UploadedFile $file, int $uploadedByUserId): TicketAttachment
    {
        $storedPath = Storage::disk('public')->putFile("tickets/{$ticket->TicketId}", $file);

        return TicketAttachment::create([
            'TicketId' => $ticket->TicketId,
            'FileName' => $file->getClientOriginalName(),
            'FilePath' => '/storage/'.ltrim((string) $storedPath, '/'),
            'ContentType' => $file->getMimeType() ?: ($file->getClientMimeType() ?: 'application/octet-stream'),
            'FileSize' => (int) ($file->getSize() ?: 0),
            'UploadedByUserId' => $uploadedByUserId,
            'UploadedAt' => now(),
            'IsDeleted' => false,
        ]);
    }

    /**
     * Chuẩn hóa URL công khai cho tệp đính kèm của ticket.
     */
    public function resolveAttachmentUrl(string $path): string
    {
        $trimmed = trim($path);
        if ($trimmed === '') {
            return '';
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
                $url = $this->resolveAttachmentUrl($path);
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
