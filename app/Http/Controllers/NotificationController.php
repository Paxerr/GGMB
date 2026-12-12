<?php

namespace App\Http\Controllers;

use App\DTOs\NotificationDTO;
use App\Http\Requests\Notification\StoreNotificationRequest;
use App\Http\Requests\Notification\UpdateNotificationRequest;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationService $notificationService
    ) {}

    /**
     * Bảng tin tòa nhà (SCR-NTF-01).
     */
    public function index(Request $request): View
    {
        $notifications = $this->notificationService->getFilteredNotifications($request->only(['scope', 'q']));
        $options = $this->notificationService->getTargetOptions();

        return view('notifications.index', [
            'notifications' => $notifications,
            'buildings' => $options['buildings'],
            'floors' => $options['floors'],
            'apartments' => $options['apartments'],
        ]);
    }

    /**
     * Soạn thông báo mới (SCR-NTF-02).
     */
    public function create(Request $request): View
    {
        $options = $this->notificationService->getTargetOptions();

        return view('notifications.create', [
            'buildings' => $options['buildings'],
            'floors' => $options['floors'],
            'apartments' => $options['apartments'],
        ]);
    }

    /**
     * Lưu thông báo mới và tự động gửi tới cư dân mục tiêu.
     */
    public function store(StoreNotificationRequest $request): RedirectResponse|JsonResponse
    {
        $dto = NotificationDTO::fromStoreRequest($request, (int) (auth()->id() ?? 1));
        $result = $this->notificationService->createNotification($dto);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Gửi thông báo thành công.',
                'recipients_count' => $result['recipientsCount'],
            ]);
        }

        return redirect()->route('notifications.index')
            ->with('success', 'Gửi thông báo thành công.');
    }

    /**
     * Cập nhật thông báo.
     */
    public function update(int $id, UpdateNotificationRequest $request): RedirectResponse|JsonResponse
    {
        $notification = Notification::where('IsDeleted', false)->findOrFail($id);
        $updated = $this->notificationService->updateNotification(
            $notification,
            (string) $request->validated('Title'),
            (string) $request->validated('Content')
        );

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Cập nhật thông báo #{$id} thành công.",
                'data' => $updated,
            ]);
        }

        return redirect()->route('notifications.index')
            ->with('success', "Cập nhật thông báo #{$id} thành công.");
    }
}
