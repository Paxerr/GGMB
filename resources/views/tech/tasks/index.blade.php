@extends('layouts.portal', [
    'title' => 'Bàn việc hiện trường · GGMB',
    'portalType' => 'tech',
    'activeTab' => 'tasks'
])

@section('content')
@php
    $statusBadgeMap = [
        'ASSIGNED' => ['label' => 'Đã giao mới', 'bg' => 'bg-sky-50 text-sky-700', 'dot' => 'bg-sky-500'],
        'PROCESSING' => ['label' => 'Đang xử lý', 'bg' => 'bg-[#FFF4DB] text-[#8F5316]', 'dot' => 'bg-amber-500'],
        'RESOLVED' => ['label' => 'Chờ nghiệm thu', 'bg' => 'bg-emerald-50 text-emerald-700', 'dot' => 'bg-emerald-500'],
        'CLOSED' => ['label' => 'Đã hoàn tất', 'bg' => 'bg-gray-100 text-gray-600', 'dot' => 'bg-gray-400'],
    ];

    $categoryLabelMap = [
        'TECHNICAL' => 'Kỹ thuật & Sửa chữa',
        'VEHICLE' => 'Phương tiện',
        'BILLING' => 'Hóa đơn',
        'ACCOUNT' => 'Tài khoản',
        'COMPLAINT' => 'Phản ánh',
        'OTHER' => 'Khác',
    ];
@endphp

<div class="space-y-7">
    <!-- Page Header & Quick Action -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="text-[12.5px] font-semibold text-[#6B7280] mb-1 flex items-center gap-1.5">
                <span>Cổng kỹ thuật</span>
                <span>/</span>
                <span class="text-[#111827]">Tòa A</span>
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

    <!-- 3 Stat KPI Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 ggmb-stagger">
        <!-- Stat Card 1 -->
        <div class="ggmb-card-hover bg-white border border-[#E5E7EB] rounded-[16px] p-5 sm:p-6 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[12px] font-bold text-[#6B7280] uppercase tracking-wider">
                    Đang xử lý
                </span>
                <span class="sr-only">ĐANG XỬ LÝ</span>
                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span>
            </div>
            <div class="text-[32px] font-extrabold font-mono text-[#111827] tracking-tight mt-2 leading-none">
                {{ $processingCount ?? 0 }}
            </div>
            <div class="mt-2.5 text-[12.5px] text-amber-800 font-medium">
                Phiếu cần thực hiện tại hiện trường
            </div>
        </div>

        <!-- Stat Card 2 -->
        <div class="ggmb-card-hover bg-white border border-[#E5E7EB] rounded-[16px] p-5 sm:p-6 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[12px] font-bold text-[#6B7280] uppercase tracking-wider">
                    Đã giao mới
                </span>
                <span class="w-2 h-2 rounded-full bg-sky-500"></span>
            </div>
            <div class="text-[32px] font-extrabold font-mono text-[#111827] tracking-tight mt-2 leading-none">
                {{ $assignedCount ?? 0 }}
            </div>
            <div class="mt-2.5 text-[12.5px] text-[#6B7280]">
                Chưa tiếp nhận
            </div>
        </div>

        <!-- Stat Card 3 -->
        <div class="ggmb-card-hover bg-white border border-[#E5E7EB] rounded-[16px] p-5 sm:p-6 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[12px] font-bold text-[#6B7280] uppercase tracking-wider">
                    Chờ nghiệm thu / Hoàn tất
                </span>
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            </div>
            <div class="text-[32px] font-extrabold font-mono text-[#111827] tracking-tight mt-2 leading-none">
                {{ $resolvedCount ?? 0 }}
            </div>
            <div class="mt-2.5 text-[12.5px] text-[#6B7280]">
                Đã gửi báo cáo kết quả cho BQL
            </div>
        </div>
    </div>

    <!-- Main Card -->
    <div class="bg-white border border-[#E5E7EB] rounded-[18px] p-5 sm:p-7 shadow-2xs">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-5 mb-5 border-b border-[#F3F4F6]">
            <div>
                <h2 class="text-[17px] font-bold text-[#111827] tracking-tight">
                    {{ $tasks->count() }} yêu cầu được phân công
                </h2>
                <p class="text-[12.5px] text-[#6B7280] mt-0.5">Ưu tiên kiểm tra theo thứ tự thời gian điều phối từ Ban Quản Lý</p>
            </div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[12px] font-semibold bg-amber-50 text-amber-800 border border-amber-200/70 self-start sm:self-auto">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                Ca trực hiện trường
            </span>
        </div>

        <!-- 2-column Grid of Task Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 ggmb-stagger">
            @forelse ($tasks as $t)
                @php
                    $st = $statusBadgeMap[$t->Status] ?? ['label' => $t->Status, 'bg' => 'bg-gray-100 text-gray-600', 'dot' => 'bg-gray-400'];
                    $aptLabel = $t->apartment ? ('Căn ' . $t->apartment->ApartmentNumber) : 'Khu vực chung';
                    $catLabel = $categoryLabelMap[$t->Category] ?? ($t->Category ?? 'Kỹ thuật');
                    $timeText = $t->assignment?->AssignedAt
                        ? \Carbon\Carbon::parse($t->assignment->AssignedAt)->format('d/m/Y · H:i')
                        : ($t->CreatedAt ? \Carbon\Carbon::parse($t->CreatedAt)->format('d/m/Y · H:i') : '—');
                @endphp
                <a href="{{ route('tech.tasks.show', $t->TicketId) }}" class="ggmb-card-hover group bg-[#F8FAF8] hover:bg-white border border-[#E5E7EB] rounded-[14px] p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-2.5">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11.5px] font-semibold {{ $st['bg'] }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $st['dot'] }}"></span>
                                {{ $st['label'] }}
                            </span>
                            <span class="text-[11.5px] font-mono font-semibold text-[#6B7280]">{{ $timeText }}</span>
                        </div>
                        <div class="font-bold text-[#111827] group-hover:text-[#0E4D3C] transition-colors text-[15px]">
                            #{{ $t->TicketId }} · {{ $t->Subject }}
                        </div>
                        <div class="text-[12.5px] text-[#6B7280] mt-1.5 flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-[#9CA3AF]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <span>{{ $aptLabel }} · {{ $catLabel }}</span>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-[#E5E7EB]/60 flex items-center justify-between text-[12px]">
                        <span class="font-semibold text-[#0E4D3C] group-hover:underline">Mở công việc →</span>
                        <span class="text-[#9CA3AF]">Ticket #{{ $t->TicketId }}</span>
                    </div>
                </a>
            @empty
                <div class="col-span-full py-10 text-center text-[13.5px] text-[#6B7280]">
                    Hiện tại bạn chưa có công việc kỹ thuật nào được phân công.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
