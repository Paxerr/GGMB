@extends('layouts.app', [
    'title' => 'Quản lý yêu cầu hỗ trợ · GGMB',
    'active' => 'tickets',
    'breadcrumbs' => ['Quản trị', 'Yêu cầu hỗ trợ']
])

@section('content')
<div class="space-y-6 pb-12">
    <span class="sr-only">GGMB</span>

    <!-- Tiêu đề & Nút tạo phiếu -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-[26px] leading-[34px] font-bold text-[#111827] tracking-tight">
                Quản lý yêu cầu hỗ trợ
            </h1>
            <p class="mt-1 text-[13.5px] text-[#6B7280]">
                Tiếp nhận phản ánh, sự cố và yêu cầu hỗ trợ; phân công và theo dõi kết quả xử lý.
            </p>
        </div>
        <div class="shrink-0">
            <button
                type="button"
                onclick="openCreateTicketModal()"
                class="inline-flex items-center gap-1.5 px-4 py-2 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-[13.5px] font-semibold rounded-[10px] shadow-xs transition-all cursor-pointer"
            >
                <span>＋</span> Tạo phiếu
            </button>
        </div>
    </div>

    <!-- Filter Bar -->
    @php
        $hasActiveFilters = request()->filled('keyword')
            || request()->filled('category')
            || request()->filled('status')
            || request()->filled('creator_id')
            || request()->filled('assignee_id')
            || request()->filled('apartment_id');
    @endphp
    <form method="GET" action="{{ route('tickets.index') }}" class="bg-white border border-[#E5E7EB] rounded-[14px] p-4 flex flex-wrap items-center gap-3 shadow-none">
        <!-- Từ khóa -->
        <div class="flex-1 min-w-[200px]">
            <label for="filterKeyword" class="sr-only">
                Tìm kiếm
            </label>
            <input
                type="text"
                id="filterKeyword"
                name="keyword"
                value="{{ request('keyword') }}"
                placeholder="Tìm mã phiếu, tiêu đề, căn hộ, cư dân..."
                class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
            />
        </div>

        <!-- Nhóm yêu cầu -->
        <div class="flex-1 min-w-[150px]">
            <label for="filterCategory" class="sr-only">
                Nhóm yêu cầu
            </label>
            <div class="relative">
                <select id="filterCategory" name="category" class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] appearance-none focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C] cursor-pointer">
                    <option value="">Tất cả nhóm yêu cầu</option>
                    @foreach ($categories as $catCode => $catLabel)
                        <option value="{{ $catCode }}" {{ strtoupper((string) request('category')) === $catCode || request('category') === $catLabel ? 'selected' : '' }}>{{ $catLabel }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Người tạo -->
        <div class="flex-1 min-w-[150px]">
            <label for="filterCreator" class="sr-only">
                Người tạo
            </label>
            <div class="relative">
                <select id="filterCreator" name="creator_id" class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] appearance-none focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C] cursor-pointer">
                    <option value="">Tất cả người tạo</option>
                    @foreach ($creators as $c)
                        <option value="{{ $c->UserId }}" {{ request('creator_id') == $c->UserId ? 'selected' : '' }}>{{ $c->FullName }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Người phụ trách -->
        <div class="flex-1 min-w-[160px]">
            <label for="filterAssignee" class="sr-only">
                Người phụ trách
            </label>
            <div class="relative">
                <select id="filterAssignee" name="assignee_id" class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] appearance-none focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C] cursor-pointer">
                    <option value="">Tất cả người phụ trách</option>
                    <option value="UNASSIGNED" {{ request('assignee_id') === 'UNASSIGNED' ? 'selected' : '' }}>Chưa phân công</option>
                    @foreach ($staff as $s)
                        <option value="{{ $s->UserId }}" {{ request('assignee_id') == $s->UserId ? 'selected' : '' }}>{{ $s->UserId }} · {{ $s->FullName }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Căn hộ -->
        <div class="flex-1 min-w-[140px]">
            <label for="filterApartment" class="sr-only">
                Căn hộ
            </label>
            <div class="relative">
                <select id="filterApartment" name="apartment_id" class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] appearance-none focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C] cursor-pointer">
                    <option value="">Tất cả căn hộ</option>
                    @foreach ($apartments as $apt)
                        <option value="{{ $apt->ApartmentId }}" {{ request('apartment_id') == $apt->ApartmentId ? 'selected' : '' }}>{{ $apt->ApartmentNumber }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Trạng thái -->
        <div class="flex-1 min-w-[150px]">
            <label for="filterStatus" class="sr-only">
                Trạng thái
            </label>
            <div class="relative">
                <select id="filterStatus" name="status" class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] appearance-none focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C] cursor-pointer">
                    <option value="">Tất cả trạng thái</option>
                    @foreach ($columns as $statusKey => $col)
                        <option value="{{ $statusKey }}" {{ request('status') === $statusKey ? 'selected' : '' }}>{{ $col['title'] }} ({{ $col['count'] }})</option>
                    @endforeach
                </select>
            </div>
        </div>

        @if ($hasActiveFilters)
            <a
                href="{{ route('tickets.index') }}"
                class="h-[40px] px-3.5 inline-flex items-center justify-center rounded-[8px] border border-[#E5E7EB] bg-[#F8FAF8] hover:bg-[#E4EFE9] text-[13px] font-medium text-[#374151] hover:text-[#0E4D3C] transition-colors shrink-0"
            >
                Xóa lọc
            </a>
        @endif
    </form>

    <!-- Status Summary Pills (Grouped for clean overview) -->
    @php
        $ticketsMap = [];
        $allTickets = collect($columns)->flatMap(fn ($col) => $col['items'] ?? [])->sortByDesc('id')->values();
        $activeStatusRaw = (string) request('status', '');
        $activeStatuses = array_values(array_filter(explode(',', $activeStatusRaw)));
        $displayTickets = !empty($activeStatuses)
            ? $allTickets->whereIn('status', $activeStatuses)->values()
            : $allTickets;

        $statusGroups = [
            [
                'key' => 'WAITING',
                'label' => 'Chờ xử lý',
                'dot' => 'bg-amber-500',
                'count' => $allTickets->where('status', 'WAITING')->count(),
            ],
            [
                'key' => 'ASSIGNED,PROCESSING',
                'label' => 'Đang xử lý',
                'dot' => 'bg-blue-600',
                'count' => $allTickets->whereIn('status', ['ASSIGNED', 'PROCESSING'])->count(),
            ],
            [
                'key' => 'RESOLVED,CLOSED',
                'label' => 'Đã xử lý',
                'dot' => 'bg-emerald-500',
                'count' => $allTickets->whereIn('status', ['RESOLVED', 'CLOSED'])->count(),
            ],
            [
                'key' => 'CANCELLED',
                'label' => 'Đã hủy',
                'dot' => 'bg-rose-500',
                'count' => $allTickets->where('status', 'CANCELLED')->count(),
            ],
        ];
    @endphp
    <div class="flex flex-wrap items-center gap-2">
        <a
            href="{{ route('tickets.index', request()->except('status')) }}"
            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-[12.5px] font-medium border transition-colors {{ empty($activeStatuses) ? 'bg-[#0E4D3C] text-white border-[#0E4D3C]' : 'bg-white text-[#374151] border-[#E5E7EB] hover:bg-[#F8FAF8]' }}"
        >
            <span>Tất cả</span>
            <span class="px-1.5 py-0.5 rounded-full text-[11px] font-mono font-bold {{ empty($activeStatuses) ? 'bg-white/20 text-white' : 'bg-[#F3F4F6] text-[#374151]' }}">{{ $allTickets->count() }}</span>
        </a>
        @foreach ($statusGroups as $group)
            @php
                $isActive = $activeStatusRaw === $group['key'];
            @endphp
            <a
                href="{{ route('tickets.index', array_merge(request()->query(), ['status' => $group['key']])) }}"
                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-[12.5px] font-medium border transition-colors {{ $isActive ? 'bg-[#0E4D3C] text-white border-[#0E4D3C]' : 'bg-white text-[#374151] border-[#E5E7EB] hover:bg-[#F8FAF8]' }}"
            >
                <span class="w-2 h-2 rounded-full {{ $isActive ? 'bg-white' : $group['dot'] }} shrink-0"></span>
                <span>{{ $group['label'] }}</span>
                <span class="px-1.5 py-0.5 rounded-full text-[11px] font-mono font-bold {{ $isActive ? 'bg-white/20 text-white' : 'bg-[#F3F4F6] text-[#374151]' }}">{{ $group['count'] }}</span>
            </a>
        @endforeach
    </div>

    <!-- Tickets List Table -->
    <div class="bg-white border border-[#E5E7EB] rounded-[14px] overflow-hidden shadow-none">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-[#E5E7EB] bg-[#F9FBFA] text-[12px] font-semibold uppercase tracking-wider text-[#6B7280]">
                        <th class="py-3.5 px-4 whitespace-nowrap">Mã phiếu</th>
                        <th class="py-3.5 px-4 min-w-[260px]">Tiêu đề &amp; Nhóm</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Căn hộ / Người tạo</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Người phụ trách</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Trạng thái</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Ngày tạo</th>
                        <th class="py-3.5 px-4 text-right whitespace-nowrap">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E5E7EB] text-[13.5px] text-[#111827]">
                    @forelse ($displayTickets as $ticket)
                        @php
                            $ticketsMap[$ticket->id] = (array) $ticket;
                            $statusBadge = match ($ticket->status) {
                                'WAITING' => ['bg' => 'bg-amber-50 text-amber-700 border-amber-200', 'dot' => 'bg-amber-500', 'label' => 'Chờ xử lý'],
                                'ASSIGNED' => ['bg' => 'bg-sky-50 text-sky-700 border-sky-200', 'dot' => 'bg-sky-500', 'label' => 'Đã giao'],
                                'PROCESSING' => ['bg' => 'bg-blue-50 text-blue-700 border-blue-200', 'dot' => 'bg-blue-600', 'label' => 'Đang xử lý'],
                                'RESOLVED' => ['bg' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'dot' => 'bg-emerald-500', 'label' => 'Đã xử lý'],
                                'CLOSED' => ['bg' => 'bg-[#E4EFE9] text-[#0E4D3C] border-[#B7D7C8]', 'dot' => 'bg-[#0E4D3C]', 'label' => 'Đã đóng'],
                                'CANCELLED' => ['bg' => 'bg-rose-50 text-rose-700 border-rose-200', 'dot' => 'bg-rose-500', 'label' => 'Đã hủy'],
                                default => ['bg' => 'bg-gray-50 text-gray-700 border-gray-200', 'dot' => 'bg-gray-400', 'label' => $ticket->status],
                            };
                        @endphp
                        <tr
                            class="hover:bg-[#F8FAF8] transition-colors cursor-pointer"
                            onclick="openTicketDetailDrawer({{ $ticket->id }})"
                        >
                            <td class="py-3.5 px-4 font-mono font-semibold text-[#0E4D3C] whitespace-nowrap">
                                #{{ $ticket->id }}
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-[#111827] line-clamp-1">
                                    {{ $ticket->title ?? $ticket->subject ?? '' }}
                                </div>
                                <div class="mt-0.5 flex items-center gap-2 text-[12px] text-[#6B7280]">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-[#F3F4F6] text-[#374151] font-medium">
                                        {{ $ticket->category_label ?? $ticket->category }}
                                    </span>
                                    @if (($ticket->comments_count ?? 0) > 0)
                                        <span title="Bình luận">💬 {{ $ticket->comments_count }}</span>
                                    @endif
                                    @if (($ticket->attachments_count ?? 0) > 0)
                                        <span title="Tệp đính kèm">📎 {{ $ticket->attachments_count }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="font-medium text-[#111827]">
                                    {{ $ticket->apartment ? 'Căn ' . $ticket->apartment : '—' }}
                                </div>
                                <div class="text-[12px] text-[#6B7280]">
                                    {{ $ticket->creator ?? '—' }}
                                </div>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if (!empty($ticket->assignee))
                                    <span class="font-medium text-[#111827]">{{ $ticket->assignee }}</span>
                                @else
                                    <span class="text-[#9CA3AF] italic">Chưa phân công</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[12px] font-semibold border {{ $statusBadge['bg'] }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $statusBadge['dot'] }}"></span>
                                    {{ $statusBadge['label'] }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-[12.5px] text-[#6B7280] whitespace-nowrap">
                                {{ $ticket->created_at_short ?? $ticket->created_at }}
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap" onclick="event.stopPropagation()">
                                <div class="inline-flex items-center justify-end gap-1">
                                    <button
                                        type="button"
                                        onclick="openTicketDetailDrawer({{ $ticket->id }})"
                                        title="Xem chi tiết"
                                        aria-label="Xem chi tiết"
                                        class="w-8 h-8 inline-flex items-center justify-center rounded-[8px] border border-[#E5E7EB] bg-white hover:bg-[#F3F4F6] text-[#374151] transition-colors cursor-pointer"
                                    >
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                    </button>
                                    @if ($ticket->status === 'WAITING')
                                        <button
                                            type="button"
                                            onclick="openEditTicketModal({{ $ticket->id }})"
                                            title="Chỉnh sửa"
                                            aria-label="Chỉnh sửa"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-[8px] border border-[#E5E7EB] bg-white hover:bg-[#F3F4F6] text-[#374151] transition-colors cursor-pointer"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 3.487a2.1 2.1 0 112.97 2.97L7.5 18.79 3 20l1.21-4.5L16.862 3.487z" />
                                            </svg>
                                        </button>
                                    @endif
                                    @if (!in_array($ticket->status, ['CLOSED', 'CANCELLED'], true))
                                        <button
                                            type="button"
                                            onclick="openAssignTicketModal({{ $ticket->id }})"
                                            title="Phân công xử lý"
                                            aria-label="Phân công xử lý"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-[8px] border border-[#B7D7C8] bg-[#E4EFE9] hover:bg-[#D1E7DC] text-[#0E4D3C] transition-colors cursor-pointer"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 19v-1a4 4 0 00-4-4H6a4 4 0 00-4 4v1" />
                                                <circle cx="9" cy="7" r="3.5" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 8v6m3-3h-6" />
                                            </svg>
                                        </button>
                                    @endif
                                    @if ($ticket->status === 'RESOLVED')
                                        <button
                                            type="button"
                                            onclick="openVerifyTicketModal({{ $ticket->id }})"
                                            title="Nghiệm thu &amp; đóng"
                                            aria-label="Nghiệm thu và đóng"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-[8px] bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white transition-colors cursor-pointer"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </button>
                                    @endif
                                    @if (!in_array($ticket->status, ['CLOSED', 'CANCELLED'], true))
                                        <button
                                            type="button"
                                            onclick="openCancelTicketModal({{ $ticket->id }})"
                                            title="Hủy yêu cầu"
                                            aria-label="Hủy yêu cầu"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-[8px] border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-600 transition-colors cursor-pointer"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                            </svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 px-4 text-center text-[13.5px] text-[#6B7280]">
                                Không có yêu cầu hỗ trợ nào phù hợp với bộ lọc hiện tại.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Bottom summary -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-1">
        <div class="text-[13px] text-[#6B7280]">
            Hiển thị <span class="font-semibold text-[#111827]">{{ $displayTickets->count() }}</span> / {{ $totalAll ?? $tickets->count() }} yêu cầu · Chọn dòng để xem chi tiết
        </div>
    </div>
</div>

<!-- Partials: Drawer Chi tiết & Các Modal Popup -->
@include('tickets.partials.detail-drawer')
@include('tickets.partials.create-modal')
@include('tickets.partials.edit-modal')
@include('tickets.partials.assign-modal')
@include('tickets.partials.verify-modal')
@include('tickets.partials.cancel-modal')

<script>
    window.ticketsMap = @json($ticketsMap ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
</script>
@endsection
