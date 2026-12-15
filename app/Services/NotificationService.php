<?php

namespace App\Services;

use App\DTOs\NotificationDTO;
use App\Models\Apartment;
use App\Models\ApartmentResident;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Notification;
use App\Models\NotificationRecipient;
use App\Models\NotificationTarget;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class NotificationService
{
    /**
     * Lấy danh sách Tòa nhà, Tầng, Căn hộ phục vụ form soạn thông báo.
     *
     * @return array{
     *     buildings: Collection<int, Building>,
     *     floors: Collection<int, Floor>,
     *     apartments: Collection<int, Apartment>
     * }
     */
    public function getTargetOptions(): array
    {
        return [
            'buildings' => Building::where('IsDeleted', false)->orderBy('BuildingId')->get(),
            'floors' => Floor::with('building')->where('IsDeleted', false)->orderBy('BuildingId')->orderBy('FloorNumber')->get(),
            'apartments' => Apartment::with('floor.building')->where('IsDeleted', false)->orderBy('ApartmentNumber')->get(),
        ];
    }

    /**
     * Lọc và phân trang danh sách thông báo kèm thống kê đọc/chưa đọc và phạm vi nhận thực tế.
     *
     * @param  array<string, mixed>  $filters
     */
    public function getFilteredNotifications(array $filters, int $perPage = 10): LengthAwarePaginator
    {
        $query = Notification::with([
            'creator',
            'recipients.user.apartmentResidents.apartment',
            'targets.building',
            'targets.floor.building',
            'targets.apartment.floor.building',
        ])
            ->where('IsDeleted', false);

        $rawScope = trim((string) ($filters['scope'] ?? ''));
        if ($rawScope !== '' && strtoupper($rawScope) !== 'ALL') {
            $scope = match ($rawScope) {
                'Tòa nhà' => 'BUILDING',
                'Tầng' => 'FLOOR',
                'Căn hộ' => 'APARTMENT',
                'Tất cả' => 'ALL',
                default => strtoupper($rawScope),
            };
            $query->where('TargetType', $scope);
        }

        $keyword = trim((string) ($filters['q'] ?? ''));
        if ($keyword !== '') {
            $query->where(function ($sq) use ($keyword): void {
                $sq->where('Title', 'like', "%{$keyword}%")
                    ->orWhere('Content', 'like', "%{$keyword}%");
            });
        }

        return $query->orderByDesc('NotificationId')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (Notification $ntf): object => $this->formatNotification($ntf));
    }

    /**
     * Tạo thông báo mới, lưu phạm vi mục tiêu và gửi tới đúng danh sách cư dân thuộc phạm vi.
     *
     * @return array{notification: Notification, recipientsCount: int}
     */
    public function createNotification(NotificationDTO $dto): array
    {
        return DB::transaction(function () use ($dto): array {
            $notification = Notification::create($dto->toModelArray());

            $this->storeTargets($notification, $dto);
            $recipientIds = $this->resolveRecipientUserIds($dto);

            foreach ($recipientIds as $uid) {
                NotificationRecipient::create([
                    'NotificationId' => $notification->NotificationId,
                    'UserId' => $uid,
                    'IsRead' => false,
                    'IsDeleted' => false,
                ]);
            }

            return [
                'notification' => $notification,
                'recipientsCount' => count($recipientIds),
            ];
        });
    }

    /**
     * Cập nhật tiêu đề và nội dung thông báo.
     */
    public function updateNotification(Notification $notification, string $title, string $content): Notification
    {
        $notification->update([
            'Title' => trim($title),
            'Content' => trim($content),
        ]);

        return $notification;
    }

    /**
     * Lấy chi tiết thông báo cho Cư dân (kiểm tra quyền người nhận và đánh dấu đã đọc).
     */
    public function getNotificationForResident(int $notificationId, User $resident, bool $enforceRecipient = true): Notification
    {
        $notification = Notification::with(['creator', 'targets.building', 'targets.floor.building', 'targets.apartment'])
            ->where('IsDeleted', false)
            ->findOrFail($notificationId);

        $recipient = NotificationRecipient::where('NotificationId', $notification->NotificationId)
            ->where('UserId', $resident->UserId)
            ->where('IsDeleted', false)
            ->first();

        if ($enforceRecipient && ! $recipient) {
            abort(403, 'Bạn không thuộc danh sách người nhận của thông báo này.');
        }

        if ($recipient && ! $recipient->IsRead) {
            $recipient->update(['IsRead' => true]);
        }

        return $notification;
    }

    /**
     * Gửi thông báo cá nhân từ các phân hệ nghiệp vụ khác (ví dụ nghiệm thu/trả lại ticket).
     */
    public function notifyUser(
        int $senderUserId,
        int $recipientUserId,
        string $title,
        string $content,
        string $targetType = 'USER'
    ): Notification {
        $notification = Notification::create([
            'CreatedByUserId' => $senderUserId,
            'Title' => $title,
            'Content' => $content,
            'TargetType' => $targetType,
            'CreatedAt' => now(),
            'IsDeleted' => false,
        ]);

        NotificationRecipient::create([
            'NotificationId' => $notification->NotificationId,
            'UserId' => $recipientUserId,
            'IsRead' => false,
            'IsDeleted' => false,
        ]);

        return $notification;
    }

    /**
     * Lưu các bản ghi NotificationTarget theo đúng phạm vi đã chọn.
     */
    private function storeTargets(Notification $notification, NotificationDTO $dto): void
    {
        if ($dto->targetType === 'APARTMENT' && ! empty($dto->apartmentIds)) {
            foreach ($dto->apartmentIds as $aptId) {
                NotificationTarget::create([
                    'NotificationId' => $notification->NotificationId,
                    'BuildingId' => null,
                    'FloorId' => null,
                    'ApartmentId' => $aptId,
                    'IsDeleted' => false,
                ]);
            }

            return;
        }

        if ($dto->targetType === 'BUILDING' && $dto->buildingId) {
            NotificationTarget::create([
                'NotificationId' => $notification->NotificationId,
                'BuildingId' => $dto->buildingId,
                'FloorId' => null,
                'ApartmentId' => null,
                'IsDeleted' => false,
            ]);

            return;
        }

        if ($dto->targetType === 'FLOOR' && $dto->floorId) {
            NotificationTarget::create([
                'NotificationId' => $notification->NotificationId,
                'BuildingId' => $dto->buildingId,
                'FloorId' => $dto->floorId,
                'ApartmentId' => null,
                'IsDeleted' => false,
            ]);
        }
    }

    /**
     * Xác định danh sách UserId cư dân đang cư trú thuộc phạm vi nhận.
     *
     * @return array<int, int>
     */
    private function resolveRecipientUserIds(NotificationDTO $dto): array
    {
        $targetUserIds = collect([]);

        if ($dto->targetType === 'ALL') {
            $targetUserIds = User::where('Role', 'RESIDENT')
                ->where('Status', 'ACTIVE')
                ->where('IsDeleted', false)
                ->whereHas('apartmentResidents', function ($q): void {
                    $q->where('Status', 'ACTIVE')->where('IsDeleted', false);
                })
                ->pluck('UserId');
        } elseif ($dto->targetType === 'BUILDING' && $dto->buildingId) {
            $targetUserIds = ApartmentResident::whereHas('apartment.floor', function ($q) use ($dto): void {
                $q->where('BuildingId', $dto->buildingId);
            })
                ->whereHas('user', function ($q): void {
                    $q->where('Status', 'ACTIVE')->where('IsDeleted', false);
                })
                ->where('Status', 'ACTIVE')
                ->where('IsDeleted', false)
                ->pluck('UserId');
        } elseif ($dto->targetType === 'FLOOR' && $dto->floorId) {
            $targetUserIds = ApartmentResident::whereHas('apartment', function ($q) use ($dto): void {
                $q->where('FloorId', $dto->floorId);
            })
                ->whereHas('user', function ($q): void {
                    $q->where('Status', 'ACTIVE')->where('IsDeleted', false);
                })
                ->where('Status', 'ACTIVE')
                ->where('IsDeleted', false)
                ->pluck('UserId');
        } elseif ($dto->targetType === 'APARTMENT' && ! empty($dto->apartmentIds)) {
            $targetUserIds = ApartmentResident::whereIn('ApartmentId', $dto->apartmentIds)
                ->whereHas('user', function ($q): void {
                    $q->where('Status', 'ACTIVE')->where('IsDeleted', false);
                })
                ->where('Status', 'ACTIVE')
                ->where('IsDeleted', false)
                ->pluck('UserId');
        }

        return $targetUserIds
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Chuẩn hóa dữ liệu thông báo để hiển thị trên bảng và Drawer chi tiết.
     */
    private function formatNotification(Notification $ntf): object
    {
        $readCount = $ntf->recipients->where('IsRead', true)->count();
        $unreadCount = $ntf->recipients->where('IsRead', false)->count();
        $totalCount = $ntf->recipients->count();

        $scopeLabel = match ($ntf->TargetType) {
            'BUILDING' => 'Tòa nhà',
            'FLOOR' => 'Tầng',
            'APARTMENT' => 'Căn hộ',
            'USER' => 'Cá nhân',
            default => 'Tất cả',
        };

        $recipientsList = $ntf->recipients->map(function (NotificationRecipient $rcp, int $idx): array {
            $activeResidency = $rcp->user?->apartmentResidents?->firstWhere('Status', 'ACTIVE');
            $aptNum = $activeResidency?->apartment?->ApartmentNumber ?? '—';

            return [
                'stt' => $idx + 1,
                'name' => $rcp->user?->FullName ?? 'Cư dân',
                'apartment' => $aptNum,
                'read' => (bool) $rcp->IsRead,
                'read_label' => $rcp->IsRead ? 'Đã đọc' : 'Chưa đọc',
            ];
        })->values()->toArray();

        return (object) [
            'id' => $ntf->NotificationId,
            'title' => $ntf->Title,
            'body' => $ntf->Content,
            'scope' => $scopeLabel,
            'scope_detail' => $this->resolveScopeDetail($ntf),
            'creator' => $ntf->creator ? "{$ntf->creator->UserId} · {$ntf->creator->FullName}" : 'Ban quản lý',
            'created_at' => $ntf->CreatedAt ? Carbon::parse($ntf->CreatedAt)->format('d/m/Y H:i') : '—',
            'read_count' => $readCount,
            'unread_count' => $unreadCount,
            'total_count' => $totalCount,
            'recipients' => $recipientsList,
        ];
    }

    /**
     * Tạo chuỗi mô tả chi tiết phạm vi nhận từ bảng NotificationTarget thực tế.
     */
    private function resolveScopeDetail(Notification $ntf): string
    {
        if ($ntf->TargetType === 'BUILDING') {
            $names = $ntf->targets
                ->pluck('building.BuildingName')
                ->filter()
                ->unique()
                ->values();

            return $names->isNotEmpty()
                ? 'Toàn '.$names->implode(', ')
                : 'Toàn tòa nhà · GGMB Residence';
        }

        if ($ntf->TargetType === 'FLOOR') {
            $labels = $ntf->targets
                ->map(function (NotificationTarget $target): ?string {
                    if (! $target->floor) {
                        return null;
                    }
                    $buildingName = $target->floor->building?->BuildingName;

                    return 'Tầng '.$target->floor->FloorNumber.($buildingName ? " · {$buildingName}" : '');
                })
                ->filter()
                ->unique()
                ->values();

            return $labels->isNotEmpty()
                ? $labels->implode(', ')
                : 'Theo tầng chỉ định · GGMB Residence';
        }

        if ($ntf->TargetType === 'APARTMENT') {
            $aptNumbers = $ntf->targets
                ->pluck('apartment.ApartmentNumber')
                ->filter()
                ->unique()
                ->values();

            return $aptNumbers->isNotEmpty()
                ? 'Căn '.$aptNumbers->implode(', ')
                : 'Gửi riêng căn hộ';
        }

        if ($ntf->TargetType === 'USER') {
            $recipientNames = $ntf->recipients
                ->pluck('user.FullName')
                ->filter()
                ->unique()
                ->take(3)
                ->values();

            return $recipientNames->isNotEmpty()
                ? 'Cá nhân: '.$recipientNames->implode(', ')
                : 'Gửi riêng cá nhân';
        }

        return 'Tất cả cư dân · GGMB Residence';
    }
}
