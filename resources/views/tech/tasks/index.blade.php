@extends('layouts.portal', [
    'title' => 'Bàn việc hiện trường · GGMB',
    'portalType' => 'tech',
    'activeTab' => 'tasks'
])

@section('content')
@php
    $currentStatus = $statusFilter ?? 'ALL';
    $currentKeyword = $keyword ?? '';
    $hasFilters = $currentStatus !== 'ALL' || $currentKeyword !== '';
    $techAccount = $tech?->UserName ?? auth()->user()?->UserName ?? '—';
    $techName = $tech?->FullName ?? auth()->user()?->FullName ?? 'Kỹ thuật viên';

    $statusBadgeMap = [
        'ASSIGNED' => ['label' => 'Đã giao mới', 'bg' => 'bg-sky-50 text-sky-700', 'dot' => 'bg-sky-500'],
        'PROCESSING' => ['label' => 'Đang xử lý', 'bg' => 'bg-[#FFF4DB] text-[#8F5316]', 'dot' => 'bg-amber-500'],
        'RESOLVED' => ['label' => 'Chờ nghiệm thu', 'bg' => 'bg-emerald-50 text-emerald-700', 'dot' => 'bg-emerald-500'],
        'CLOSED' => ['label' => 'Đã đóng', 'bg' => 'bg-[#E4EFE9] text-[#0E4D3C]', 'dot' => 'bg-[#0E4D3C]'],
        'CANCELLED' => ['label' => 'Đã hủy', 'bg' => 'bg-rose-50 text-rose-700', 'dot' => 'bg-rose-500'],
        'WAITING' => ['label' => 'Chờ xử lý', 'bg' => 'bg-gray-100 text-gray-700', 'dot' => 'bg-gray-400'],
    ];
@endphp

<div class="space-y-7">
    <!-- Page Header & Quick Action -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="text-[12.5px] font-semibold text-[#6B7280] mb-1 flex items-center gap-1.5">
                <span>Cổng kỹ thuật</span>
                <span>/</span>
                <span class="text-[#111827]">{{ $techName }}</span>
            </div>
            <h1 class="text-[26px] font-bold text-[#111827] tracking-tight">
                Bàn việc hiện trường
            </h1>
            <p class="mt-1 text-[13.5px] text-[#6B7280]">
                Công việc kỹ thuật được giao cho bạn; không hiển thị yêu cầu ngoài phạm vi phụ trách.
            </p>
        </div>

        <a href="{{ route('tech.utilities') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white hover:bg-[#F8FAF8] border border-[#E5E7EB] hover:border-[#cde0d5] text-[#111827] hover:text-[#0E4D3C] text-[13px] font-semibold rounded-[10px] shadow-2xs transition-all shrink-0 self-start sm:self-auto">
            <svg class="w-4 h-4 text-[#0E4D3C]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            <span>Chuyển sang Ghi điện nước</span>
        </a>
    </div>

    <!-- 3 Stat KPI Cards (bấm để lọc nhanh theo trạng thái) -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 ggmb-stagger">
        <!-- Stat Card 1: Đang xử lý -->
        <a href="{{ route('tech.tasks', array_filter(['status' => $currentStatus === 'PROCESSING' ? null : 'PROCESSING', 'keyword' => $currentKeyword ?: null])) }}"
           class="ggmb-card-hover bg-white border {{ $currentStatus === 'PROCESSING' ? 'border-amber-400 ring-1 ring-amber-200' : 'border-[#E5E7EB]' }} rounded-[16px] p-5 sm:p-6 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[12px] font-bold text-[#6B7280] uppercase tracking-wider">
                    Đang xử lý
                </span>
                <span class="sr-only">ĐANG XỬ LÝ</span>
                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span>
            </div>
            <div class="text-[32px] font-extrabold font-mono text-[#111827] tracking-tight mt-2 leading-none">
                {{ $processingCount }}
            </div>
            <div class="mt-2.5 text-[12.5px] text-amber-800 font-medium">
                Phiếu cần thực hiện tại hiện trường
            </div>
        </a>

        <!-- Stat Card 2: Đã giao mới -->
        <a href="{{ route('tech.tasks', array_filter(['status' => $currentStatus === 'ASSIGNED' ? null : 'ASSIGNED', 'keyword' => $currentKeyword ?: null])) }}"
           class="ggmb-card-hover bg-white border {{ $currentStatus === 'ASSIGNED' ? 'border-sky-400 ring-1 ring-sky-200' : 'border-[#E5E7EB]' }} rounded-[16px] p-5 sm:p-6 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[12px] font-bold text-[#6B7280] uppercase tracking-wider">
                    Đã giao mới
                </span>
                <span class="w-2 h-2 rounded-full bg-sky-500"></span>
            </div>
            <div class="text-[32px] font-extrabold font-mono text-[#111827] tracking-tight mt-2 leading-none">
                {{ $assignedCount }}
            </div>
            <div class="mt-2.5 text-[12.5px] text-[#6B7280]">
                Chưa tiếp nhận
            </div>
        </a>

        <!-- Stat Card 3: Chờ nghiệm thu / Hoàn tất -->
        <a href="{{ route('tech.tasks', array_filter(['status' => $currentStatus === 'RESOLVED' ? null : 'RESOLVED', 'keyword' => $currentKeyword ?: null])) }}"
           class="ggmb-card-hover bg-white border {{ $currentStatus === 'RESOLVED' ? 'border-emerald-400 ring-1 ring-emerald-200' : 'border-[#E5E7EB]' }} rounded-[16px] p-5 sm:p-6 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[12px] font-bold text-[#6B7280] uppercase tracking-wider">
                    Chờ nghiệm thu
                </span>
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            </div>
            <div class="text-[32px] font-extrabold font-mono text-[#111827] tracking-tight mt-2 leading-none">
                {{ $resolvedCount }}
            </div>
            <div class="mt-2.5 text-[12.5px] text-[#6B7280]">
                Đã gửi báo cáo kết quả cho BQL
            </div>
        </a>
    </div>

    <!-- Main Card: Danh sách yêu cầu được phân công -->
    <div class="bg-white border border-[#E5E7EB] rounded-[18px] p-5 sm:p-7 shadow-2xs">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-5 mb-5 border-b border-[#F3F4F6]">
            <div>
                <h2 class="text-[17px] font-bold text-[#111827] tracking-tight">
                    {{ $tasks->count() }} yêu cầu được phân công
                    @if ($hasFilters)
                        <span class="text-[13px] font-normal text-[#6B7280]">(trên tổng {{ $totalCount }} phiếu)</span>
                    @endif
                </h2>
                <p class="text-[12.5px] text-[#6B7280] mt-0.5">Ưu tiên kiểm tra các phiếu đang xử lý và mới được điều phối từ Ban Quản Lý</p>
            </div>

            <!-- Thanh lọc nhanh theo trạng thái & từ khóa -->
            <form method="GET" action="{{ route('tech.tasks') }}" class="flex flex-wrap items-center gap-2.5">
                <input
                    type="text"
                    name="keyword"
                    value="{{ $currentKeyword }}"
                    placeholder="Tìm #mã phiếu, tiêu đề, căn hộ..."
                    class="h-[38px] w-full sm:w-[220px] px-3 bg-white border border-[#E5E7EB] rounded-[9px] text-[13px] text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:border-[#0E4D3C]"
                />
                <select
                    name="status"
                    onchange="this.form.submit()"
                    class="h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[9px] text-[13px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] cursor-pointer"
                >
                    <option value="ALL" {{ $currentStatus === 'ALL' ? 'selected' : '' }}>Tất cả trạng thái ({{ $totalCount }})</option>
                    <option value="PROCESSING" {{ $currentStatus === 'PROCESSING' ? 'selected' : '' }}>Đang xử lý ({{ $processingCount }})</option>
                    <option value="ASSIGNED" {{ $currentStatus === 'ASSIGNED' ? 'selected' : '' }}>Đã giao mới ({{ $assignedCount }})</option>
                    <option value="RESOLVED" {{ $currentStatus === 'RESOLVED' ? 'selected' : '' }}>Chờ nghiệm thu ({{ $resolvedCount }})</option>
                    <option value="CLOSED" {{ $currentStatus === 'CLOSED' ? 'selected' : '' }}>Đã đóng ({{ $closedCount ?? 0 }})</option>
                </select>
                <button type="submit" class="h-[38px] px-3.5 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-[13px] font-semibold rounded-[9px] cursor-pointer transition-colors">
                    Lọc
                </button>
                @if ($hasFilters)
                    <a href="{{ route('tech.tasks') }}" class="h-[38px] px-3 inline-flex items-center border border-[#E5E7EB] bg-[#F8FAF8] hover:bg-[#E4EFE9] text-[#374151] hover:text-[#0E4D3C] text-[12.5px] font-semibold rounded-[9px] transition-colors">
                        Xóa lọc
                    </a>
                @endif
            </form>
        </div>

        <!-- 2-column Grid of Task Cards -->
        @if ($tasks->isEmpty())
            <div class="py-12 px-6 text-center bg-[#F8FAF8] border border-dashed border-[#E5E7EB] rounded-[14px]">
                <div class="text-[15px] font-bold text-[#111827]">
                    {{ $hasFilters ? 'Không tìm thấy yêu cầu phù hợp bộ lọc' : 'Hiện chưa có yêu cầu nào được phân công' }}
                </div>
                <p class="mt-1 text-[13px] text-[#6B7280]">
                    {{ $hasFilters ? 'Hãy thử thay đổi từ khóa hoặc chọn lại trạng thái hiển thị.' : 'Khi Ban quản lý điều phối phiếu kỹ thuật cho bạn, công việc sẽ hiển thị tại đây.' }}
                </p>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 ggmb-stagger">
                @foreach ($tasks as $task)
                    @php
                        $badge = $statusBadgeMap[$task->Status] ?? $statusBadgeMap['WAITING'];
                        $assignedTime = $task->assignment?->AssignedAt
                            ? \Carbon\Carbon::parse($task->assignment->AssignedAt)->format('d/m/Y · H:i')
                            : ($task->CreatedAt ? \Carbon\Carbon::parse($task->CreatedAt)->format('d/m/Y · H:i') : '—');
                        $aptNum = $task->apartment?->ApartmentNumber;
                        $buildingName = $task->apartment?->floor?->building?->BuildingName;
                        $floorNum = $task->apartment?->floor?->FloorNumber;
                        $locationParts = array_filter([
                            $aptNum ? "Căn {$aptNum}" : 'Khu vực chung',
                            $floorNum ? "Tầng {$floorNum}" : null,
                            $buildingName ?: null,
                        ]);
                        $categoryLabel = isset($ticketService)
                            ? $ticketService->getCategoryLabel($task->Category)
                            : ($task->Category ?? 'Khác');
                    @endphp
                    <a href="{{ route('tech.tasks.show', $task->TicketId) }}" class="ggmb-card-hover group bg-[#F8FAF8] hover:bg-white border border-[#E5E7EB] rounded-[14px] p-5 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-2.5">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11.5px] font-semibold {{ $badge['bg'] }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $badge['dot'] }}"></span>
                                    {{ $badge['label'] }}
                                </span>
                                <span class="text-[11.5px] font-mono font-semibold text-[#6B7280]">{{ $assignedTime }}</span>
                            </div>
                            <div class="font-bold text-[#111827] group-hover:text-[#0E4D3C] transition-colors text-[15px]">
                                #{{ $task->TicketId }} · {{ $task->Subject }}
                            </div>
                            <div class="text-[12.5px] text-[#6B7280] mt-1.5 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-[#9CA3AF] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <span class="truncate">{{ implode(' · ', $locationParts) }} · {{ $categoryLabel }}</span>
                            </div>
                            @if ($task->creator)
                                <div class="text-[12px] text-[#6B7280] mt-1">
                                    Người báo: <span class="font-medium text-[#374151]">{{ $task->creator->FullName }}</span>
                                    @if ($task->creator->Phone)
                                        · <span class="font-mono">{{ $task->creator->Phone }}</span>
                                    @endif
                                </div>
                            @endif
                        </div>
                        <div class="mt-4 pt-3.5 border-t border-[#E5E7EB]/70 flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 border border-[#E5E7EB] group-hover:border-[#0E4D3C] bg-white group-hover:bg-[#0E4D3C] rounded-[8px] text-[12.5px] font-semibold text-[#374151] group-hover:text-white transition-all">
                                <span>Mở công việc</span>
                                <span>→</span>
                            </span>
                            <span class="text-[11.5px] font-mono text-[#9CA3AF] flex items-center gap-2">
                                @if (($task->attachments_count ?? 0) > 0)
                                    <span title="Tệp đính kèm">📎 {{ $task->attachments_count }}</span>
                                @endif
                                @if (($task->responses_count ?? 0) > 0)
                                    <span title="Phản hồi">💬 {{ $task->responses_count }}</span>
                                @endif
                                <span>Ticket #{{ $task->TicketId }}</span>
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif

        <p class="text-[12.5px] text-[#6B7280] mt-6 pt-4 border-t border-[#F3F4F6]">
            Hiển thị các yêu cầu được ban quản lý phân công cho tài khoản <strong class="font-mono text-[#111827]">{{ $techAccount }}</strong>.
        </p>
    </div>
</div>
@endsection
