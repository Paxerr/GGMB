@extends('layouts.portal', [
    'title' => 'Chi tiết yêu cầu của tôi · GGMB',
    'portalType' => 'resident',
    'activeTab' => 'tickets'
])

@section('content')
@php
    $ticketId = $ticket->TicketId ?? ($id ?? 0);
    $status = $ticket->Status ?? 'WAITING';

    $statusConfig = match ($status) {
        'WAITING' => [
            'label' => 'Chờ xử lý',
            'step' => 1,
            'stepText' => 'Bước 1 / 4 · Đã tiếp nhận',
            'badge' => 'bg-[#E4EFE9] text-[#0E4D3C]',
        ],
        'ASSIGNED' => [
            'label' => 'Đã phân công',
            'step' => 2,
            'stepText' => 'Bước 2 / 4 · Đã phân công xử lý',
            'badge' => 'bg-sky-50 text-sky-700',
        ],
        'PROCESSING' => [
            'label' => 'Đang xử lý',
            'step' => 3,
            'stepText' => 'Bước 3 / 4 · Đang thực hiện',
            'badge' => 'bg-amber-50 text-amber-700',
        ],
        'RESOLVED' => [
            'label' => 'Đã xử lý',
            'step' => 4,
            'stepText' => 'Bước 4 / 4 · Đã xử lý, chờ nghiệm thu',
            'badge' => 'bg-emerald-50 text-emerald-700',
        ],
        'CLOSED' => [
            'label' => 'Đã đóng',
            'step' => 4,
            'stepText' => 'Hoàn thành · Ban quản lý đã nghiệm thu & đóng phiếu',
            'badge' => 'bg-[#E4EFE9] text-[#0E4D3C]',
        ],
        'CANCELLED' => [
            'label' => 'Đã hủy',
            'step' => 0,
            'stepText' => 'Yêu cầu đã được hủy',
            'badge' => 'bg-rose-50 text-rose-700',
        ],
        default => [
            'label' => $status,
            'step' => 1,
            'stepText' => 'Đang theo dõi',
            'badge' => 'bg-gray-100 text-gray-700',
        ],
    };

    $creatorName = $ticket->creator?->FullName ?? 'Cư dân';
    $aptNum = $ticket->apartment?->ApartmentNumber;
    $categoryLabel = isset($ticketService)
        ? $ticketService->getCategoryLabel($ticket->Category)
        : ($ticket->Category ?? 'Khác');
    $createdAtFull = $ticket->CreatedAt ? \Carbon\Carbon::parse($ticket->CreatedAt)->format('d/m/Y H:i') : '—';
    $createdDateOnly = $ticket->CreatedAt ? \Carbon\Carbon::parse($ticket->CreatedAt)->format('d/m/Y') : '—';
    $assigneeName = $ticket->assignment?->assignedTo?->FullName;
    $assigneeStatusText = $assigneeName ? "Phụ trách: {$assigneeName}" : 'Chưa phân công';
    $isClosedOrCancelled = in_array($status, ['CLOSED', 'CANCELLED'], true);
@endphp

<div class="space-y-8 sm:space-y-10">
    <!-- Subtitle & Page Heading -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="text-[12.5px] font-semibold text-[#6B7280] mb-1.5 flex items-center gap-1.5">
                <a href="{{ route('portal.tickets') }}" class="hover:text-[#0E4D3C] transition-colors">Yêu cầu hỗ trợ</a>
                <span>/</span>
                <span class="text-[#111827]">Chi tiết #{{ $ticketId }}</span>
            </div>
            <h1 class="text-[26px] font-bold text-[#111827] tracking-tight">
                Chi tiết yêu cầu và phản hồi
            </h1>
            <span class="sr-only">Chi tiết yêu cầu của tôi</span>
            <p class="mt-1.5 text-[13.5px] text-[#6B7280]">
                #{{ $ticketId }} · {{ $ticket->Subject }}
            </p>
        </div>

        <div class="flex items-center gap-2.5 shrink-0">
            @if (!in_array($ticket->Status ?? '', ['RESOLVED', 'CLOSED', 'CANCELLED'], true))
                <form
                    method="POST"
                    action="{{ route('portal.tickets.cancel', $ticketId) }}"
                    onsubmit="return confirm('Bạn có chắc chắn muốn hủy yêu cầu hỗ trợ #{{ $ticketId }} không?');"
                >
                    @csrf
                    <button
                        type="submit"
                        class="inline-flex items-center gap-1.5 px-4 py-2 border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-[13px] font-semibold rounded-[10px] transition-colors cursor-pointer"
                    >
                        Hủy yêu cầu
                    </button>
                </form>
            @endif
            <a href="{{ route('portal.tickets') }}" class="inline-flex items-center gap-1.5 px-4 py-2 border border-[#E5E7EB] bg-white hover:bg-[#F9FBFA] text-[#374151] hover:text-[#0E4D3C] text-[13px] font-semibold rounded-[10px] transition-colors shrink-0">
                <span>← Quay lại danh sách</span>
            </a>
        </div>
    </div>

    <!-- Modern Segmented Progress Bar -->
    <div class="bg-white border border-[#E5E7EB] rounded-[18px] p-6 sm:p-7 shadow-2xs">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div class="text-[12px] font-bold text-[#6B7280] uppercase tracking-wider">Tiến trình xử lý</div>
            <span class="text-[12px] font-semibold px-2.5 py-0.5 rounded-full {{ $statusConfig['badge'] }}">
                {{ $statusConfig['stepText'] }}
            </span>
        </div>

        <!-- 4-Stage Segmented Bar -->
        <div class="grid grid-cols-4 gap-2.5 mb-4">
            <div class="h-2 rounded-full {{ $statusConfig['step'] >= 1 ? 'bg-[#0E4D3C]' : ($status === 'CANCELLED' ? 'bg-rose-300' : 'bg-gray-200') }}"></div>
            <div class="h-2 rounded-full {{ $statusConfig['step'] >= 2 ? 'bg-[#0E4D3C]' : 'bg-gray-200' }}"></div>
            <div class="h-2 rounded-full {{ $statusConfig['step'] >= 3 ? 'bg-[#0E4D3C]' : 'bg-gray-200' }}"></div>
            <div class="h-2 rounded-full {{ $statusConfig['step'] >= 4 ? 'bg-[#0E4D3C]' : 'bg-gray-200' }}"></div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-[12px]">
            <div class="{{ $statusConfig['step'] >= 1 ? '' : 'opacity-50' }}">
                <div class="font-bold {{ $statusConfig['step'] >= 1 ? 'text-[#0E4D3C]' : 'text-[#6B7280]' }} flex items-center gap-1">
                    <span>Tiếp nhận</span>
                </div>
                <div class="text-[11px] text-[#6B7280] mt-1">{{ $createdDateOnly }}</div>
            </div>
            <div class="{{ $statusConfig['step'] >= 2 ? '' : 'opacity-50' }}">
                <div class="font-bold {{ $statusConfig['step'] >= 2 ? 'text-[#0E4D3C]' : 'text-[#6B7280]' }} flex items-center gap-1">
                    <span>Phân công</span>
                </div>
                <div class="text-[11px] text-[#6B7280] mt-1">{{ $assigneeName ?: 'Chờ phân công' }}</div>
            </div>
            <div class="{{ $statusConfig['step'] >= 3 ? '' : 'opacity-50' }}">
                <div class="font-bold {{ $statusConfig['step'] >= 3 ? 'text-[#0E4D3C]' : 'text-[#6B7280]' }}">Thực hiện</div>
                <div class="text-[11px] text-[#6B7280] mt-1">{{ $statusConfig['step'] >= 3 ? 'Đang / Đã thực hiện' : 'Chờ xử lý' }}</div>
            </div>
            <div class="{{ $statusConfig['step'] >= 4 ? '' : 'opacity-50' }}">
                <div class="font-bold {{ $statusConfig['step'] >= 4 ? 'text-[#0E4D3C]' : 'text-[#6B7280]' }}">Hoàn thành</div>
                <div class="text-[11px] text-[#6B7280] mt-1">
                    {{ $ticket->ResolvedAt ? \Carbon\Carbon::parse($ticket->ResolvedAt)->format('d/m/Y') : 'Nghiệm thu' }}
                </div>
            </div>
        </div>
    </div>

    <!-- Thông tin chi tiết & Form phản hồi -->
    <div class="bg-white border border-[#E5E7EB] rounded-[18px] p-6 sm:p-8 shadow-xs space-y-8">
        <div class="flex items-center justify-between pb-5 border-b border-[#F3F4F6]">
            <h2 class="text-[17px] font-bold text-[#111827]">
                Thông tin chi tiết
            </h2>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-[12px] font-semibold {{ $statusConfig['badge'] }}">
                {{ $statusConfig['label'] }}
            </span>
            <span class="sr-only">{{ $statusConfig['label'] }} · {{ $assigneeName ?: 'Chưa phân công' }}</span>
        </div>

        <!-- Row 1: Tình trạng & Thông tin yêu cầu -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 pb-6 border-b border-[#F3F4F6] text-[13px]">
            <div class="p-5.5 bg-[#F8FAF8] rounded-[14px] border border-[#E5E7EB]/60">
                <div class="text-[11.5px] font-semibold text-[#6B7280] uppercase tracking-wider">Người gửi & Căn hộ</div>
                <div class="font-bold text-[#111827] mt-1.5 text-[14px]">
                    {{ $creatorName }}{{ $aptNum ? " · Căn {$aptNum}" : '' }}
                </div>
                <div class="text-[12px] text-[#6B7280] mt-1">Nhóm: {{ $categoryLabel }}</div>
            </div>

            <div class="p-5.5 bg-[#F8FAF8] rounded-[14px] border border-[#E5E7EB]/60">
                <div class="text-[11.5px] font-semibold text-[#6B7280] uppercase tracking-wider">Thời gian tiếp nhận</div>
                <div class="font-bold text-[#111827] mt-1.5 text-[14px] font-mono">
                    {{ $createdAtFull }}
                </div>
                <div class="text-[12px] {{ $assigneeName ? 'text-[#0E4D3C]' : 'text-amber-700' }} font-medium mt-1">
                    Trạng thái: {{ $assigneeStatusText }}
                </div>
            </div>
        </div>

        <!-- Row 2: Nội dung yêu cầu -->
        <div class="space-y-2.5">
            <div class="text-[11.5px] font-semibold text-[#6B7280] uppercase tracking-wider">
                Nội dung yêu cầu
            </div>
            <div class="p-5.5 bg-[#F8FAF8] rounded-[14px] border border-[#E5E7EB] text-[14px] text-[#111827] leading-relaxed whitespace-pre-line">
                {{ $ticket->Description ?: $ticket->Subject }}
            </div>
        </div>

        @if ($ticket->attachments->isNotEmpty())
            <div class="space-y-2.5">
                <div class="text-[11.5px] font-semibold text-[#6B7280] uppercase tracking-wider">
                    Tệp đính kèm ({{ $ticket->attachments->count() }})
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach ($ticket->attachments as $att)
                        @php
                            $attUrl = isset($ticketService)
                                ? $ticketService->resolveAttachmentUrl((string) $att->FilePath)
                                : asset(ltrim((string) $att->FilePath, '/'));
                            $isImg = \Illuminate\Support\Str::startsWith((string) $att->ContentType, 'image/');
                            $isVideo = \Illuminate\Support\Str::startsWith((string) $att->ContentType, 'video/');
                        @endphp
                        <a href="{{ $attUrl }}" target="_blank" rel="noopener" class="flex items-center gap-3 p-3 bg-white border border-[#E5E7EB] hover:border-[#0E4D3C] rounded-[12px] transition-colors">
                            <div class="w-12 h-12 rounded-[8px] bg-[#F8FAF8] border border-[#E5E7EB] overflow-hidden shrink-0 flex items-center justify-center">
                                @if ($isImg)
                                    <img src="{{ $attUrl }}" alt="{{ $att->FileName }}" class="w-full h-full object-cover" />
                                @else
                                    <span class="text-[10px] font-bold text-[#0E4D3C]">{{ $isVideo ? 'VIDEO' : 'TỆP' }}</span>
                                @endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="text-[13px] font-semibold text-[#111827] truncate">{{ $att->FileName }}</div>
                                <div class="text-[11.5px] text-[#0E4D3C] mt-0.5">Xem tệp →</div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Row 2b: Lịch sử trao đổi / phản hồi thật từ DB -->
        <div class="space-y-3 pt-2 border-t border-[#F3F4F6]">
            <div class="text-[11.5px] font-semibold text-[#6B7280] uppercase tracking-wider">
                Lịch sử trao đổi & phản hồi ({{ $ticket->responses->count() }})
            </div>
            @if ($ticket->responses->isNotEmpty())
                <div class="space-y-3">
                    @foreach ($ticket->responses as $response)
                        <div class="p-4 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[12px] space-y-1.5">
                            <div class="flex items-center justify-between gap-2 text-[12px]">
                                <span class="font-bold text-[#111827]">
                                    {{ $response->respondedBy?->FullName ?? 'Ban quản lý' }}
                                    @if ($response->respondedBy?->role_label)
                                        <span class="font-normal text-[#6B7280]">· {{ $response->respondedBy->role_label }}</span>
                                    @endif
                                </span>
                                <span class="text-[#9CA3AF] font-mono">
                                    {{ $response->CreatedAt ? \Carbon\Carbon::parse($response->CreatedAt)->format('d/m/Y H:i') : '—' }}
                                </span>
                            </div>
                            <p class="text-[13.5px] text-[#374151] leading-relaxed whitespace-pre-line">{{ $response->Content }}</p>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="p-4 bg-[#F8FAF8] border border-dashed border-[#E5E7EB] rounded-[12px] text-[13px] text-[#9CA3AF]">
                    Chưa có phản hồi nào từ Ban quản lý hoặc kỹ thuật viên.
                </div>
            @endif
        </div>

        <!-- Row 3: Form gửi phản hồi -->
        @if (! $isClosedOrCancelled)
            <form action="{{ route('portal.tickets.reply', $ticketId) }}" method="POST" class="pt-6 border-t border-[#F3F4F6] space-y-5">
                @csrf
                <div>
                    <label class="block text-[13px] font-bold text-[#111827] mb-2">
                        Gửi phản hồi bổ sung cho BQL <span class="text-rose-500">*</span>
                    </label>
                    <textarea name="reply_content" rows="4" required placeholder="Nhập thêm thông tin, mô tả chi tiết hơn hoặc phản hồi cho kỹ thuật viên..." class="w-full p-3.5 bg-white border border-[#E5E7EB] focus:border-[#0E4D3C] rounded-[10px] text-[13.5px] text-[#111827] placeholder-[#9CA3AF] focus:outline-none transition-colors shadow-2xs"></textarea>
                </div>

                <!-- Action buttons -->
                <div class="flex items-center space-x-3 pt-3">
                    <a href="{{ route('portal.tickets') }}" class="px-5 py-2.5 border border-[#E5E7EB] bg-white text-[#374151] hover:bg-[#F9FBFA] text-[13px] font-semibold rounded-[10px] transition-colors">
                        Về yêu cầu của tôi
                    </a>
                    <button type="submit" class="px-6 py-2.5 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-[13px] font-semibold rounded-[10px] shadow-xs transition-colors cursor-pointer">
                        Gửi phản hồi
                    </button>
                </div>
            </form>
        @else
            <div class="pt-5 border-t border-[#F3F4F6] flex items-center justify-between gap-3">
                <span class="text-[13px] text-[#6B7280]">Yêu cầu này đã ở trạng thái <strong>{{ $statusConfig['label'] }}</strong> và không thể gửi thêm phản hồi.</span>
                <a href="{{ route('portal.tickets') }}" class="px-5 py-2.5 border border-[#E5E7EB] bg-white text-[#374151] hover:bg-[#F9FBFA] text-[13px] font-semibold rounded-[10px] transition-colors shrink-0">
                    Về yêu cầu của tôi
                </a>
            </div>
        @endif
    </div>
</div>
@endsection
