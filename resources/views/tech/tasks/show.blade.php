@extends('layouts.portal', [
    'title' => 'Chi tiết công việc được giao · GGMB',
    'portalType' => 'tech',
    'activeTab' => 'tasks'
])

@section('content')
@php
    $taskId = $task->TicketId ?? ($id ?? 3);
    $stCode = $task->Status ?? 'PROCESSING';
    $statusMeta = match ($stCode) {
        'ASSIGNED' => ['step' => 1, 'label' => 'Đã giao mới', 'stepText' => 'Bước 1 / 3 · Chờ tiếp nhận', 'badge' => 'bg-sky-50 text-sky-700', 'dot' => 'bg-sky-500'],
        'PROCESSING' => ['step' => 2, 'label' => 'Đang xử lý', 'stepText' => 'Bước 2 / 3 · Đang xử lý hiện trường', 'badge' => 'bg-[#FFF4DB] text-[#8F5316]', 'dot' => 'bg-amber-500'],
        'RESOLVED', 'CLOSED' => ['step' => 3, 'label' => 'Đã xử lý', 'stepText' => 'Bước 3 / 3 · Hoàn thành báo cáo', 'badge' => 'bg-emerald-50 text-emerald-700', 'dot' => 'bg-emerald-500'],
        default => ['step' => 1, 'label' => $stCode, 'stepText' => $stCode, 'badge' => 'bg-gray-100 text-gray-600', 'dot' => 'bg-gray-400'],
    };
    $creatorName = $task->creator?->FullName ?? 'Cư dân';
    $aptLabel = $task->apartment ? ('Căn ' . $task->apartment->ApartmentNumber) : 'Khu vực chung';
    $buildingName = $task->apartment?->floor?->building?->BuildingName ?? 'Tòa A';
    $assignedTime = $task->assignment?->AssignedAt
        ? \Carbon\Carbon::parse($task->assignment->AssignedAt)->format('d/m/Y H:i')
        : ($task->CreatedAt ? \Carbon\Carbon::parse($task->CreatedAt)->format('d/m/Y H:i') : '—');
    $assignee = $task->assignment?->assignedTo;
@endphp

<div class="space-y-7">
    <!-- Subtitle & Page Heading -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="text-[12.5px] font-semibold text-[#6B7280] mb-1 flex items-center gap-1.5">
                <a href="{{ route('tech.tasks') }}" class="hover:text-[#0E4D3C] transition-colors">Bàn việc hiện trường</a>
                <span>/</span>
                <span class="text-[#111827]">Phiếu #{{ $taskId }}</span>
            </div>
            <h1 class="text-[26px] font-bold text-[#111827] tracking-tight">
                Chi tiết công việc
            </h1>
            <span class="sr-only">Chi tiết công việc được giao</span>
            <p class="mt-1 text-[13.5px] text-[#6B7280]">
                #{{ $taskId }} · {{ $task->Subject }}
            </p>
        </div>

        <a href="{{ route('tech.tasks') }}" class="inline-flex items-center gap-1.5 px-4 py-2 border border-[#E5E7EB] bg-white hover:bg-[#F9FBFA] text-[#374151] hover:text-[#0E4D3C] text-[13px] font-semibold rounded-[10px] transition-colors shrink-0 self-start sm:self-auto shadow-2xs">
            <span>← Quay lại bàn việc</span>
        </a>
    </div>

    <!-- Field Workflow Segmented Progress -->
    <div class="bg-white border border-[#E5E7EB] rounded-[16px] p-5 sm:p-6 shadow-2xs">
        <div class="flex items-center justify-between mb-3">
            <span class="text-[11.5px] font-bold text-[#6B7280] uppercase tracking-wider">Quy trình xử lý kỹ thuật</span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11.5px] font-semibold {{ $statusMeta['badge'] }}">
                <span class="w-1.5 h-1.5 rounded-full {{ $statusMeta['dot'] }} animate-pulse"></span>
                {{ $statusMeta['stepText'] }}
            </span>
        </div>
        <div class="grid grid-cols-3 gap-2">
            <div class="h-1.5 rounded-full {{ $statusMeta['step'] >= 1 ? 'bg-[#0E4D3C]' : 'bg-gray-200' }}"></div>
            <div class="h-1.5 rounded-full {{ $statusMeta['step'] >= 2 ? 'bg-amber-500' : 'bg-gray-200' }}"></div>
            <div class="h-1.5 rounded-full {{ $statusMeta['step'] >= 3 ? 'bg-emerald-500' : 'bg-gray-200' }}"></div>
        </div>
    </div>

    <!-- Thông tin chi tiết -->
    <div class="bg-white border border-[#E5E7EB] rounded-[18px] p-5 sm:p-7 shadow-2xs space-y-6">
        <div class="flex items-center justify-between pb-4 border-b border-[#F3F4F6]">
            <h2 class="text-[17px] font-bold text-[#111827]">
                Thông tin chi tiết
            </h2>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[12px] font-semibold {{ $statusMeta['badge'] }}">
                <span class="w-1.5 h-1.5 rounded-full {{ $statusMeta['dot'] }}"></span>
                {{ $statusMeta['label'] }}
            </span>
        </div>

        <!-- Row 1: Tình trạng & Người gửi -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pb-5 border-b border-[#F3F4F6]">
            <div class="p-4 sm:p-5 bg-[#F8FAF8] border border-[#E5E7EB]/70 rounded-[12px]">
                <div class="text-[11.5px] font-semibold text-[#6B7280] uppercase tracking-wider">
                    Vị trí &amp; Người báo
                </div>
                <div class="text-[14px] font-bold text-[#111827] mt-1">
                    {{ $creatorName }} · {{ $aptLabel }}
                </div>
                <div class="text-[12px] text-[#6B7280] mt-0.5">Khu vực: {{ $buildingName }}</div>
            </div>

            <div class="p-4 sm:p-5 bg-[#F8FAF8] border border-[#E5E7EB]/70 rounded-[12px]">
                <div class="text-[11.5px] font-semibold text-[#6B7280] uppercase tracking-wider">
                    Thời gian điều phối
                </div>
                <div class="text-[14px] font-bold font-mono text-[#111827] mt-1">
                    {{ $assignedTime }}
                </div>
                <div class="text-[12px] text-[#0E4D3C] font-medium mt-0.5">
                    Phụ trách: {{ $assignee ? ($assignee->FullName . ' (' . $assignee->UserName . ')') : 'Chưa phân công' }}
                </div>
            </div>
        </div>

        <!-- Row 2: Mô tả sự cố -->
        <div class="space-y-2">
            <div class="text-[11.5px] font-bold text-[#6B7280] uppercase tracking-wider">
                Mô tả hiện trạng từ cư dân / BQL
            </div>
            <div class="p-4 sm:p-5 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[12px] text-[14px] text-[#111827] leading-relaxed whitespace-pre-line">{{ $task->Description }}</div>
        </div>

        @if (isset($task) && $task->attachments->isNotEmpty())
            <div class="space-y-2">
                <div class="text-[11.5px] font-bold text-[#6B7280] uppercase tracking-wider">
                    Tệp đính kèm ({{ $task->attachments->count() }})
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach ($task->attachments as $att)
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

        <!-- Row 3 & 4: Form kết quả & File upload -->
        <form action="{{ route('tech.tasks.complete', $taskId) }}" method="POST" enctype="multipart/form-data" class="pt-5 border-t border-[#F3F4F6] space-y-5">
            @csrf
            <input type="hidden" name="status" value="RESOLVED">
            <div>
                <label class="block text-[13px] font-bold text-[#111827] mb-1.5">
                    Nội dung kết quả <span class="text-rose-500">*</span>
                </label>
                <textarea name="content" rows="4" required placeholder="Mô tả chi tiết công việc đã xử lý, linh kiện/vật tư thay thế nếu có..." class="w-full p-3.5 bg-white border border-[#E5E7EB] focus:border-[#0E4D3C] rounded-[10px] text-[13.5px] text-[#111827] placeholder-[#9CA3AF] focus:outline-none shadow-2xs"></textarea>
            </div>

            <div>
                <label class="block text-[13px] font-bold text-[#111827] mb-1.5">
                    Ảnh / video minh chứng hiện trường
                </label>
                <div class="bg-[#F8FAF8] border-2 border-dashed border-[#E5E7EB] hover:border-[#0E4D3C] rounded-[12px] p-5 text-center transition-colors">
                    <div class="text-[12.5px] text-[#6B7280] mb-2.5" id="techResultLabel">
                        Chưa chọn tệp · Không bắt buộc
                    </div>
                    <label class="inline-flex items-center gap-2 px-4 py-2 border border-[#E5E7EB] bg-white rounded-[8px] text-[13px] font-semibold text-[#374151] hover:text-[#0E4D3C] hover:bg-[#F9FBFA] transition-colors cursor-pointer shadow-2xs">
                        <svg class="w-4 h-4 text-[#0E4D3C]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        <input type="file" name="result_image" class="sr-only" onchange="document.getElementById('techResultLabel').innerText = this.files[0]?.name || 'Chưa chọn tệp · Không bắt buộc'">
                        <span>Chọn tệp đính kèm</span>
                    </label>
                </div>
            </div>

            <!-- Action buttons -->
            <div class="flex items-center gap-3 pt-4 border-t border-[#F3F4F6]">
                <a href="{{ route('tech.tasks') }}" class="px-5 py-2.5 border border-[#E5E7EB] bg-white text-[#374151] hover:bg-[#F9FBFA] text-[13px] font-semibold rounded-[10px] transition-colors">
                    Về bàn việc
                </a>
                <button type="submit" class="px-6 py-2.5 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-[13px] font-semibold rounded-[10px] shadow-xs transition-all cursor-pointer">
                    Gửi kết quả
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
