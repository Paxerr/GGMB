@extends('layouts.app', [
    'title' => 'Bảng tin tòa nhà · GGMB',
    'active' => 'notifications',
    'breadcrumbs' => ['Quản trị', 'Thông báo']
])

@section('content')
<div class="space-y-6 pb-12">
    <span class="sr-only">GGMB</span>

    <!-- Tiêu đề & Nút thao tác -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-[26px] leading-[34px] font-bold text-[#111827] tracking-tight">
                Bảng tin tòa nhà
            </h1>
            <p class="mt-1 text-[13.5px] text-[#6B7280]">
                Gửi thông báo theo đúng phạm vi; theo dõi đã đọc / chưa đọc cho từng người nhận.
            </p>
        </div>
        <div class="shrink-0">
            <button
                type="button"
                onclick="openCreateNotificationModal()"
                class="inline-flex items-center gap-1.5 px-4 py-2 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-[13.5px] font-semibold rounded-[10px] shadow-xs transition-all cursor-pointer"
            >
                <span>＋</span> Soạn thông báo
            </button>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white border border-[#E5E7EB] rounded-[14px] p-4 flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-4 shadow-2xs">
        <form method="GET" action="{{ route('notifications.index') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 flex-1">
            <!-- Phạm vi -->
            <div class="w-full sm:w-[220px]">
                <label for="filterScope" class="sr-only">
                    Phạm vi
                </label>
                <div class="relative">
                    <select
                        id="filterScope"
                        name="scope"
                        class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[10px] text-[13.5px] text-[#111827] appearance-none focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C] cursor-pointer"
                    >
                        <option value="">Tất cả phạm vi</option>
                        <option value="Tòa nhà" {{ request('scope') === 'Tòa nhà' ? 'selected' : '' }}>Tòa nhà</option>
                        <option value="Tất cả" {{ request('scope') === 'Tất cả' ? 'selected' : '' }}>Tất cả</option>
                        <option value="Tầng" {{ request('scope') === 'Tầng' ? 'selected' : '' }}>Tầng</option>
                        <option value="Căn hộ" {{ request('scope') === 'Căn hộ' ? 'selected' : '' }}>Căn hộ</option>
                    </select>
                </div>
            </div>

            <!-- Tìm tiêu đề thông báo -->
            <div class="flex-1">
                <label for="filterSearch" class="sr-only">
                    Tìm tiêu đề thông báo
                </label>
                <input
                    type="text"
                    id="filterSearch"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Tìm kiếm tiêu đề thông báo..."
                    class="w-full h-[40px] px-3.5 bg-white border border-[#E5E7EB] rounded-[10px] text-[13.5px] text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:border-[#0E4D3C]"
                />
            </div>

            <!-- Nút Lọc -->
            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    class="h-[40px] px-5 bg-white border border-[#E5E7EB] hover:bg-[#F9FBFA] text-[#374151] text-[13px] font-semibold rounded-[10px] transition-colors cursor-pointer select-none"
                >
                    Lọc
                </button>
                @if (request('scope') || request('q'))
                    <a
                        href="{{ route('notifications.index') }}"
                        class="h-[40px] px-4 bg-[#F3F4F6] hover:bg-[#E5E7EB] text-[#374151] text-[13px] font-medium rounded-[10px] transition-colors inline-flex items-center justify-center"
                    >
                        Đặt lại
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Data Table -->
    @php
        $notificationsMap = [];
    @endphp
    <div class="bg-white border border-[#E5E7EB] rounded-[14px] overflow-x-auto shadow-2xs">
        <!-- Table Header -->
        <div class="bg-[#F2F6F4] border-b border-[#E5E7EB] flex h-[44px] items-center text-[12px] font-semibold text-[#374151] select-none px-4">
            <div class="w-[64px] min-w-[54px]">ID</div>
            <div class="flex-1 min-w-[220px]">Tiêu đề thông báo</div>
            <div class="w-[140px] min-w-[110px]">Phạm vi</div>
            <div class="w-[200px] min-w-[180px]">Người tạo</div>
            <div class="w-[150px] min-w-[130px]">Ngày tạo</div>
            <div class="w-[150px] min-w-[130px]">Đọc / Chưa / Tổng</div>
            <div class="w-[110px] min-w-[100px] text-[#0E4D3C]">Thao tác</div>
        </div>

        <!-- Table Rows -->
        @forelse ($notifications as $notif)
            @php
                $notificationsMap[$notif->id] = (array) $notif;
            @endphp
            <div
                class="bg-white border-b border-[#E5E7EB] last:border-b-0 flex h-[54px] items-center text-[#374151] text-[13.5px] hover:bg-[#F9FBFA] transition-colors cursor-pointer px-4 group"
                onclick="if(!event.target.closest('button')) openNotificationDetailDrawer({{ $notif->id }})"
            >
                <div class="w-[64px] min-w-[54px] font-mono text-[13px] text-[#6B7280]">#{{ $notif->id }}</div>
                <div class="flex-1 min-w-[220px] pr-3 font-semibold text-[#111827] group-hover:text-[#0E4D3C] transition-colors truncate">
                    {{ $notif->title }}
                </div>
                <div class="w-[140px] min-w-[110px]">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-[6px] text-xs font-semibold bg-[#E4EFE9] text-[#0E4D3C]">
                        {{ $notif->scope }}
                    </span>
                </div>
                <div class="w-[200px] min-w-[180px] pr-2 text-[13px] text-[#6B7280] truncate">
                    {{ $notif->creator }}
                </div>
                <div class="w-[150px] min-w-[130px] font-mono text-[12.5px] text-[#6B7280]">
                    {{ $notif->created_at }}
                </div>
                <div class="w-[150px] min-w-[130px] font-medium font-mono text-[13px] text-[#111827]">
                    <span class="text-[#0E4D3C] font-bold">{{ $notif->read_count }}</span>
                    <span class="text-[#9CA3AF]">/</span>
                    <span class="text-amber-700">{{ $notif->unread_count }}</span>
                    <span class="text-[#9CA3AF]">/</span>
                    <span>{{ $notif->total_count }}</span>
                </div>
                <div class="w-[110px] min-w-[100px] flex items-center gap-1.5 text-[13px]">
                    <button
                        type="button"
                        onclick="event.stopPropagation(); openNotificationDetailDrawer({{ $notif->id }});"
                        title="Xem chi tiết thông báo"
                        class="p-1.5 text-[#0E4D3C] hover:bg-[#E4EFE9] rounded-[6px] transition-colors cursor-pointer inline-flex items-center justify-center"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <span class="sr-only">Xem</span>
                    </button>
                    <button
                        type="button"
                        onclick="event.stopPropagation(); openEditNotificationModal({{ $notif->id }});"
                        title="Chỉnh sửa thông báo"
                        class="p-1.5 text-[#374151] hover:text-[#0E4D3C] hover:bg-[#F3F4F6] rounded-[6px] transition-colors cursor-pointer inline-flex items-center justify-center"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        <span class="sr-only">Sửa</span>
                    </button>
                </div>
            </div>
        @empty
            <div class="px-6 py-12 text-center text-[#6B7280]">
                <p class="text-[14px] font-medium text-[#374151]">Chưa có thông báo nào phù hợp</p>
                <p class="text-[12.5px] mt-1">Thử thay đổi bộ lọc hoặc tạo thông báo mới cho cư dân.</p>
            </div>
        @endforelse
    </div>

    <!-- Pagination & Row Info -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-1 pb-6">
        <div class="text-[13px] text-[#6B7280]">
            Hiển thị {{ count($notifications) }} thông báo
        </div>

        @include('layouts.partials.pagination')
    </div>
</div>

<!-- Partials: Drawer Chi tiết & Modal Soạn / Sửa -->
@include('notifications.partials.detail-drawer')
@include('notifications.partials.create-modal')
@include('notifications.partials.edit-modal')

<script>
    window.notificationsMap = @json($notificationsMap ?? []);
</script>
@endsection
