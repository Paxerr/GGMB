@extends('layouts.portal', [
    'title' => 'Chi tiết yêu cầu của tôi · GGMB',
    'portalType' => 'resident',
    'activeTab' => 'tickets'
])

@section('content')
@php
    $categoryLabelMap = [
        'TECHNICAL' => 'Kỹ thuật & Sửa chữa',
        'Kỹ thuật' => 'Kỹ thuật & Sửa chữa',
        'VEHICLE' => 'Phương tiện & Thẻ xe',
        'Phương tiện' => 'Phương tiện & Thẻ xe',
        'Xe' => 'Phương tiện & Thẻ xe',
        'BILLING' => 'Hóa đơn & Phí',
        'Hóa đơn' => 'Hóa đơn & Phí',
        'ACCOUNT' => 'Tài khoản & Hồ sơ',
        'Tài khoản' => 'Tài khoản & Hồ sơ',
        'COMPLAINT' => 'Phản ánh & Nội quy',
        'Phản ánh' => 'Phản ánh & Nội quy',
        'OTHER' => 'Tiện ích & Khác',
        'Khác' => 'Tiện ích & Khác',
    ];

    $statusConfig = [
        'WAITING' => ['step' => 1, 'label' => 'Chờ xử lý', 'badge' => 'bg-[#E4EFE9] text-[#0E4D3C]', 'progressText' => 'Bước 1 / 4 · Chờ tiếp nhận'],
        'ASSIGNED' => ['step' => 2, 'label' => 'Đã giao xử lý', 'badge' => 'bg-sky-50 text-sky-700', 'progressText' => 'Bước 2 / 4 · Đã phân công'],
        'PROCESSING' => ['step' => 3, 'label' => 'Đang xử lý', 'badge' => 'bg-amber-50 text-amber-700', 'progressText' => 'Bước 3 / 4 · Đang thực hiện'],
        'RESOLVED' => ['step' => 4, 'label' => 'Đã xử lý', 'badge' => 'bg-emerald-50 text-emerald-700', 'progressText' => 'Bước 4 / 4 · Hoàn tất xử lý'],
        'CLOSED' => ['step' => 4, 'label' => 'Đã đóng', 'badge' => 'bg-gray-100 text-gray-600', 'progressText' => 'Bước 4 / 4 · Đã nghiệm thu & đóng'],
        'CANCELLED' => ['step' => 0, 'label' => 'Đã hủy', 'badge' => 'bg-rose-50 text-rose-700', 'progressText' => 'Phiếu đã hủy'],
    ];

    $ticketId = $ticket->TicketId ?? ($id ?? 1);
    $stCode = $ticket->Status ?? 'WAITING';
    $st = $statusConfig[$stCode] ?? $statusConfig['WAITING'];
    $currentStep = $st['step'];
    $catLabel = $categoryLabelMap[$ticket->Category ?? ''] ?? ($ticket->Category ?? 'Hỗ trợ');
    $assigneeName = $ticket->assignment?->assignedTo?->FullName;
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
                #{{ $ticketId }} · {{ $ticket->Subject ?? 'Yêu cầu hỗ trợ' }}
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
        <div class="flex items-center justify-between mb-4">
            <div class="text-[12px] font-bold text-[#6B7280] uppercase tracking-wider">Tiến trình xử lý</div>
            <span class="text-[12px] font-semibold px-2.5 py-0.5 rounded-full {{ $st['badge'] }}">
                {{ $st['progressText'] }}
            </span>
        </div>

        <!-- 4-Stage Segmented Bar -->
        <div class="grid grid-cols-4 gap-2.5 mb-4">
            @for ($step = 1; $step <= 4; $step++)
                <div class="h-2 rounded-full {{ $currentStep >= $step ? 'bg-[#0E4D3C]' : 'bg-gray-200' }}"></div>
            @endfor
        </div>

        <div class="grid grid-cols-4 gap-2 text-[12px]">
            <div class="{{ $currentStep >= 1 ? '' : 'opacity-50' }}">
                <div class="font-bold text-[#0E4D3C] flex items-center gap-1">
                    <span>Tiếp nhận</span>
                </div>
                <div class="text-[11px] text-[#6B7280] mt-1">
                    {{ $ticket->CreatedAt ? \Carbon\Carbon::parse($ticket->CreatedAt)->format('d/m/Y') : '—' }}
                </div>
            </div>
            <div class="{{ $currentStep >= 2 ? '' : 'opacity-50' }}">
                <div class="{{ $currentStep >= 2 ? 'font-bold text-[#0E4D3C]' : 'font-medium text-[#6B7280]' }}">Phân công</div>
                <div class="text-[11px] text-[#6B7280] mt-1">{{ $assigneeName ? $assigneeName : 'Chờ phân công' }}</div>
            </div>
            <div class="{{ $currentStep >= 3 ? '' : 'opacity-50' }}">
                <div class="{{ $currentStep >= 3 ? 'font-bold text-[#0E4D3C]' : 'font-medium text-[#6B7280]' }}">Thực hiện</div>
                <div class="text-[11px] text-[#6B7280] mt-1">{{ $currentStep >= 3 ? 'Đang xử lý' : 'Chờ xử lý' }}</div>
            </div>
            <div class="{{ $currentStep >= 4 ? '' : 'opacity-50' }}">
                <div class="{{ $currentStep >= 4 ? 'font-bold text-[#0E4D3C]' : 'font-medium text-[#6B7280]' }}">Hoàn thành</div>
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
            <span class="inline-flex items-center px-3 py-1 rounded-full text-[12px] font-semibold {{ $st['badge'] }}">
                {{ $st['label'] }}
            </span>
            <span class="sr-only">{{ $st['label'] }} · {{ $assigneeName ? 'Phụ trách: '.$assigneeName : 'Chưa phân công' }}</span>
        </div>

        <!-- Row 1: Tình trạng & Thông tin yêu cầu -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 pb-6 border-b border-[#F3F4F6] text-[13px]">
            <div class="p-5 bg-[#F8FAF8] rounded-[14px] border border-[#E5E7EB]/60">
                <div class="text-[11.5px] font-semibold text-[#6B7280] uppercase tracking-wider">Người gửi &amp; Căn hộ</div>
                <div class="font-bold text-[#111827] mt-1.5 text-[14px]">
                    {{ $ticket->creator?->FullName ?? 'Cư dân' }} · Căn {{ $ticket->apartment?->ApartmentNumber ?? '—' }}
                </div>
                <div class="text-[12px] text-[#6B7280] mt-1">Nhóm: {{ $catLabel }}</div>
            </div>

            <div class="p-5 bg-[#F8FAF8] rounded-[14px] border border-[#E5E7EB]/60">
                <div class="text-[11.5px] font-semibold text-[#6B7280] uppercase tracking-wider">Thời gian tiếp nhận</div>
                <div class="font-bold text-[#111827] mt-1.5 text-[14px]">
                    {{ $ticket->CreatedAt ? \Carbon\Carbon::parse($ticket->CreatedAt)->format('d/m/Y H:i') : '—' }}
                </div>
                <div class="text-[12px] {{ $assigneeName ? 'text-[#0E4D3C]' : 'text-amber-700' }} font-medium mt-1">
                    Phụ trách: {{ $assigneeName ?? 'Chưa phân công' }}
                </div>
            </div>
        </div>

        <!-- Row 2: Nội dung yêu cầu -->
        <div class="space-y-2.5">
            <div class="text-[11.5px] font-semibold text-[#6B7280] uppercase tracking-wider">
                Nội dung yêu cầu
            </div>
            <div class="p-5 bg-[#F8FAF8] rounded-[14px] border border-[#E5E7EB] text-[14px] text-[#111827] leading-relaxed whitespace-pre-line">{{ $ticket->Description }}</div>
        </div>

        @if (isset($ticket) && $ticket->attachments->isNotEmpty())
            <div class="space-y-2.5">
                <div class="text-[11.5px] font-semibold text-[#6B7280] uppercase tracking-wider">
                    Tệp đính kèm ({{ $ticket->attachments->count() }})
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach ($ticket->attachments as $att)
                        @php
                            $attUrl = \Illuminate\Support\Str::startsWith((string) $att->FilePath, ['http://', 'https://'])
                                ? $att->FilePath
                                : asset(ltrim((string) $att->FilePath, '/'));
                            $isImg = \Illuminate\Support\Str::startsWith((string) $att->ContentType, 'image/');
                        @endphp
                        <a href="{{ $attUrl }}" target="_blank" rel="noopener" class="flex items-center gap-3 p-3 bg-white border border-[#E5E7EB] hover:border-[#0E4D3C] rounded-[12px] transition-colors">
                            <div class="w-12 h-12 rounded-[8px] bg-[#F8FAF8] border border-[#E5E7EB] overflow-hidden shrink-0 flex items-center justify-center">
                                @if ($isImg)
                                    <img src="{{ $attUrl }}" alt="{{ $att->FileName }}" class="w-full h-full object-cover" />
                                @else
                                    <span class="text-[10px] font-bold text-[#0E4D3C]">TỆP</span>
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

        <!-- Lịch sử phản hồi -->
        @if ($ticket->responses && $ticket->responses->isNotEmpty())
            <div class="space-y-3 pt-4 border-t border-[#F3F4F6]">
                <div class="text-[11.5px] font-semibold text-[#6B7280] uppercase tracking-wider">
                    Trao đổi &amp; Phản hồi ({{ $ticket->responses->count() }})
                </div>
                <div class="space-y-3">
                    @foreach ($ticket->responses as $resp)
                        <div class="p-4 rounded-[12px] border border-[#E5E7EB] bg-[#F8FAF8]">
                            <div class="flex items-center justify-between text-[12px] mb-1.5">
                                <span class="font-bold text-[#111827]">{{ $resp->respondedBy?->FullName ?? 'Người dùng' }}</span>
                                <span class="text-[#6B7280]">{{ $resp->CreatedAt ? \Carbon\Carbon::parse($resp->CreatedAt)->format('d/m/Y H:i') : '' }}</span>
                            </div>
                            <div class="text-[13.5px] text-[#374151] whitespace-pre-line">{{ $resp->Content }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Row 3: Form gửi phản hồi -->
        @if (! in_array($stCode, ['CLOSED', 'CANCELLED'], true))
            <form action="{{ route('portal.tickets.reply', $ticketId) }}" method="POST" data-ajax="true" class="pt-6 border-t border-[#F3F4F6] space-y-5">
                @csrf
                <div>
                    <label class="block text-[13px] font-bold text-[#111827] mb-2">
                        Gửi phản hồi bổ sung cho BQL <span class="text-rose-500">*</span>
                    </label>
                    <textarea name="reply_content" rows="4" required placeholder="Nhập thêm thông tin, mô tả chi tiết hơn hoặc phản hồi cho kỹ thuật viên..." class="w-full p-3.5 bg-white border border-[#E5E7EB] focus:border-[#0E4D3C] rounded-[10px] text-[13.5px] text-[#111827] placeholder-[#9CA3AF] focus:outline-none transition-colors shadow-2xs"></textarea>
                </div>

                <!-- Action buttons -->
                <div class="flex items-center space-x-3 pt-2">
                    <a href="{{ route('portal.tickets') }}" class="px-5 py-2.5 border border-[#E5E7EB] bg-white text-[#374151] hover:bg-[#F9FBFA] text-[13px] font-semibold rounded-[10px] transition-colors">
                        Về yêu cầu của tôi
                    </a>
                    <button type="submit" class="px-6 py-2.5 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-[13px] font-semibold rounded-[10px] shadow-xs transition-colors cursor-pointer">
                        Gửi phản hồi
                    </button>
                </div>
            </form>
        @endif
    </div>
</div>
@endsection
