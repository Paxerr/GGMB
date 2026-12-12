@extends('layouts.app', [
    'title' => 'Danh bạ cư dân · GGMB',
    'active' => 'residents',
    'breadcrumbs' => ['GGMB', 'Cư dân']
])

@section('content')
<div class="w-full space-y-6">
    @if (session('success'))
        <div class="p-4 bg-[#e6f5ec] border border-[#c3e6cb] text-[#16734b] text-[13.5px] rounded-[10px] flex items-center justify-between">
            <span>{{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-[#16734b] font-bold text-lg leading-none cursor-pointer">&times;</button>
        </div>
    @endif

    @if ($errors->any())
        <div class="p-4 bg-rose-50 border border-rose-200 text-rose-700 text-[13.5px] rounded-[10px] flex items-center justify-between">
            <div>
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-700 font-bold text-lg leading-none cursor-pointer">&times;</button>
        </div>
    @endif

    <!-- Header Title & Action -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-[26px] leading-[34px] font-bold text-[#111827] tracking-tight">
                Danh bạ cư dân
            </h1>
            <p class="mt-1 text-[13.5px] leading-[20px] text-[#6b7280]">
                Thông tin tài khoản cư dân và quan hệ cư trú
            </p>
        </div>

        <button
            type="button"
            onclick="openCreateResidentModal()"
            class="px-4 py-2 bg-[#0e4d3c] hover:bg-[#0a3d2f] text-white rounded-[10px] text-[13.5px] font-semibold transition-all cursor-pointer inline-flex items-center gap-1.5 shadow-xs self-start sm:self-auto"
        >
            ＋ Tiếp nhận cư dân
        </button>
    </div>

    <!-- Filter Card: 3 Filter Dropdowns -->
    <div class="bg-white border border-[#e5e7eb] rounded-[14px] p-4 shadow-2xs">
        <form method="GET" action="{{ route('residents.index') }}" class="flex flex-wrap items-center gap-3 sm:gap-4 flex-1">
            <!-- Filter 1: Họ tên / CCCD / SĐT -->
            <div class="flex-1 min-w-[220px]">
                <label for="keywordInput" class="sr-only">
                    Họ tên / CCCD / SĐT
                </label>
                <div class="relative">
                    <input
                        type="text"
                        id="keywordInput"
                        name="keyword"
                        value="{{ request('keyword') }}"
                        placeholder="Tìm kiếm cư dân (Họ tên, SĐT, CCCD)..."
                        class="w-full h-[40px] px-3.5 pr-8 bg-white border border-[#e5e7eb] rounded-[10px] text-[13.5px] text-[#111827] placeholder:text-[#9ca3af] focus:outline-none focus:border-[#0e4d3c]"
                    />
                    @if (request('keyword'))
                        <a href="{{ route('residents.index', request()->except(['keyword', 'page'])) }}" class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600" title="Xóa từ khóa">
                            &times;
                        </a>
                    @endif
                </div>
            </div>

            <!-- Filter 2: Tòa nhà · BuildingId -->
            <div class="w-full sm:w-[200px]">
                <label for="buildingIdSelect" class="sr-only">
                    Tòa nhà · BuildingId
                </label>
                <div class="relative">
                    <select
                        id="buildingIdSelect"
                        name="building_id"
                        onchange="const aptSel = document.getElementById('apartmentIdSelect'); if (aptSel) aptSel.value = '';"
                        class="w-full h-[40px] px-3 bg-white border border-[#e5e7eb] rounded-[10px] text-[13.5px] text-[#111827] appearance-none focus:outline-none focus:border-[#0e4d3c] cursor-pointer"
                    >
                        <option value="">Tất cả tòa nhà</option>
                        @foreach ($buildings ?? [] as $bld)
                            <option value="{{ $bld->BuildingId }}" {{ request('building_id') == $bld->BuildingId ? 'selected' : '' }}>
                                {{ $bld->BuildingName }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Filter 3: Căn hộ · ApartmentId -->
            <div class="w-full sm:w-[160px]">
                <label for="apartmentIdSelect" class="sr-only">
                    Căn hộ · ApartmentId
                </label>
                <div class="relative">
                    <select
                        id="apartmentIdSelect"
                        name="apartment_id"
                        class="w-full h-[40px] px-3 bg-white border border-[#e5e7eb] rounded-[10px] text-[13.5px] text-[#111827] appearance-none focus:outline-none focus:border-[#0e4d3c] cursor-pointer"
                    >
                        <option value="">Tất cả căn hộ</option>
                        @foreach ($apartments as $apt)
                            <option value="{{ $apt->ApartmentId }}" {{ request('apartment_id') == $apt->ApartmentId ? 'selected' : '' }}>
                                {{ $apt->ApartmentNumber }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Filter 3: Trạng thái cư trú -->
            <div class="w-full sm:w-[190px]">
                <label for="statusSelect" class="sr-only">
                    Trạng thái cư trú
                </label>
                <div class="relative">
                    <select
                        id="statusSelect"
                        name="status"
                        class="w-full h-[40px] px-3 bg-white border border-[#e5e7eb] rounded-[10px] text-[13.5px] text-[#111827] appearance-none focus:outline-none focus:border-[#0e4d3c] cursor-pointer"
                    >
                        <option value="">Tất cả trạng thái</option>
                        <option value="ACTIVE" {{ request('status') === 'ACTIVE' ? 'selected' : '' }}>Đang cư trú</option>
                        <option value="INACTIVE" {{ request('status') === 'INACTIVE' ? 'selected' : '' }}>Đã rời đi</option>
                    </select>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a
                    href="{{ route('residents.index') }}"
                    class="h-[40px] px-4 bg-[#f3f4f6] hover:bg-[#e5e7eb] rounded-[10px] text-[13px] font-medium text-[#374151] transition-colors inline-flex items-center justify-center"
                >
                    Đặt lại
                </a>
            </div>
        </form>
    </div>

    <!-- Data Table (Bảng dữ liệu) -->
    <div class="bg-white border border-[#e5e7eb] rounded-[14px] overflow-x-auto shadow-2xs" data-name="Bảng dữ liệu">
        <!-- Table Header -->
        <div class="bg-[#f2f6f4] border-b border-[#e5e7eb] flex h-[44px] items-center text-[#374151] text-[12px] font-semibold select-none px-4 min-w-[820px]">
            <div class="w-[80px] min-w-[75px]">
                UserId
            </div>
            <div class="w-[190px] min-w-[170px] pr-3">
                Họ tên
            </div>
            <div class="w-[170px] min-w-[155px]">
                CCCD
            </div>
            <div class="w-[150px] min-w-[135px]">
                Điện thoại
            </div>
            <div class="flex-1 min-w-[180px] pr-3">
                Căn hộ
            </div>
            <div class="w-[150px] min-w-[135px]">
                Cư trú
            </div>
            <div class="w-[150px] min-w-[135px] text-[#0e4d3c]">
                Thao tác
            </div>
        </div>

        <!-- Table Rows -->
        @php
            $residentsMap = [];
        @endphp
        @forelse ($residents as $resident)
            @php
                $residencies = $resident->apartmentResidents instanceof \Illuminate\Support\Collection
                    ? $resident->apartmentResidents->where('IsDeleted', false)
                    : collect([]);
                $activeResidencies = $residencies->where('Status', 'ACTIVE')->values();
                $activeResidency = $activeResidencies->first();
                $displayResidency = $activeResidency ?? $residencies->sortByDesc('ApartmentResidentId')->first();

                $isResidentActive = ($resident->residence_status ?? ($activeResidency?->Status ?? ($resident->Status ?? 'INACTIVE'))) === 'ACTIVE';
                $activeApartmentsList = $activeResidencies
                    ->map(fn ($r) => $r->apartment?->ApartmentNumber)
                    ->filter()
                    ->unique()
                    ->values();
                $apartmentNum = $isResidentActive && $activeApartmentsList->isNotEmpty()
                    ? $activeApartmentsList->implode(', ')
                    : ($isResidentActive ? ($resident->apartment_number ?? ($activeResidency?->apartment?->ApartmentNumber ?? '—')) : '—');
                $startDate = $resident->StartDate
                    ?? ($displayResidency?->StartDate ? \Carbon\Carbon::parse($displayResidency->StartDate)->format('d/m/Y') : '—');
                $endDate = $displayResidency?->EndDate
                    ? \Carbon\Carbon::parse($displayResidency->EndDate)->format('d/m/Y')
                    : null;

                $jsData = [
                    'userId' => $resident->UserId,
                    'userName' => $resident->UserName,
                    'fullName' => $resident->FullName,
                    'citizenId' => $resident->CitizenId,
                    'phone' => $resident->Phone,
                    'email' => $resident->Email ?? 'Chưa cập nhật',
                    'apartmentId' => $isResidentActive && $activeResidencies->isNotEmpty()
                        ? $activeResidencies->pluck('ApartmentId')->filter()->unique()->implode(',')
                        : null,
                    'apartmentNumber' => $apartmentNum,
                    'buildingName' => $displayResidency?->apartment?->floor?->building?->BuildingName ?? '—',
                    'floorNumber' => $displayResidency?->apartment?->floor?->FloorNumber ?? '—',
                    'startDate' => $startDate,
                    'endDate' => $endDate,
                    'residenceStatus' => $isResidentActive ? 'ACTIVE' : 'INACTIVE',
                ];
                $residentsMap[$resident->UserId] = $jsData;
            @endphp
            <div
                class="bg-white border-b last:border-b-0 border-[#e5e7eb] flex min-h-[54px] py-2.5 items-center text-[#374151] text-[13.5px] hover:bg-[#f9fbfa] transition-colors cursor-pointer px-4 group min-w-[820px]"
                onclick="if(!event.target.closest('a') && !event.target.closest('button')) openResidentDetailDrawer({{ $resident->UserId }})"
            >
                <div class="w-[80px] min-w-[75px] font-mono text-[13px] text-[#6b7280]">
                    #{{ $resident->UserId }}
                </div>

                <div class="w-[190px] min-w-[170px] pr-3 font-semibold text-[#111827] group-hover:text-[#0e4d3c] transition-colors truncate">
                    {{ $resident->FullName }}
                </div>

                <div class="w-[170px] min-w-[155px] font-mono text-[13px] text-[#4b5563] truncate">
                    {{ $resident->CitizenId ?? '—' }}
                </div>

                <div class="w-[150px] min-w-[135px] font-mono text-[13px] text-[#374151] truncate">
                    {{ $resident->Phone ?? '—' }}
                </div>

                <div class="flex-1 min-w-[180px] pr-3 font-mono font-semibold text-[#111827]">
                    @if ($isResidentActive && $activeApartmentsList->isNotEmpty())
                        <div class="flex flex-wrap gap-1">
                            @foreach ($activeApartmentsList as $aptCode)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-[6px] text-[12px] font-semibold bg-[#E4EFE9] text-[#0E4D3C]">
                                    {{ $aptCode }}
                                </span>
                            @endforeach
                        </div>
                    @else
                        {{ $apartmentNum }}
                    @endif
                </div>

                <div class="w-[150px] min-w-[135px]">
                    <button
                        type="button"
                        onclick="event.stopPropagation(); openStatusResidentModal({{ $resident->UserId }})"
                        title="Bấm để thay đổi trạng thái cư trú"
                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 text-xs font-semibold rounded-full transition-opacity cursor-pointer {{ $isResidentActive ? 'text-[#0e4d3c] bg-[#e4efe9]' : 'text-[#6b7280] bg-[#f3f4f6]' }}"
                    >
                        <span class="w-1.5 h-1.5 rounded-full {{ $isResidentActive ? 'bg-[#0e4d3c]' : 'bg-[#9ca3af]' }}"></span>
                        <span>{{ $isResidentActive ? 'Đang cư trú' : 'Đã rời đi' }}</span>
                    </button>
                </div>

                <div class="w-[150px] min-w-[135px] flex items-center gap-1.5 text-[13px]">
                    <button
                        type="button"
                        onclick="event.stopPropagation(); openResidentDetailDrawer({{ $resident->UserId }})"
                        title="Xem hồ sơ cư dân"
                        class="p-1.5 text-[#0E4D3C] hover:bg-[#E4EFE9] rounded-[6px] transition-colors cursor-pointer inline-flex items-center justify-center"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <span class="sr-only">Xem hồ sơ</span>
                    </button>
                    <button
                        type="button"
                        onclick="event.stopPropagation(); openEditResidentModal({{ $resident->UserId }})"
                        title="Chỉnh sửa thông tin cư dân"
                        class="p-1.5 text-[#374151] hover:text-[#0E4D3C] hover:bg-[#F3F4F6] rounded-[6px] transition-colors cursor-pointer inline-flex items-center justify-center"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        <span class="sr-only">Sửa</span>
                    </button>
                    <button
                        type="button"
                        onclick="event.stopPropagation(); openStatusResidentModal({{ $resident->UserId }})"
                        title="Đổi trạng thái cư trú"
                        class="p-1.5 text-[#8F5316] hover:bg-amber-50 rounded-[6px] transition-colors cursor-pointer inline-flex items-center justify-center"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                        </svg>
                        <span class="sr-only">Đổi trạng thái</span>
                    </button>
                </div>
            </div>
        @empty
            <div class="px-6 py-12 text-center text-[#6b7280]">
                <p class="text-[15px] font-medium text-[#374151]">Không tìm thấy cư dân nào phù hợp</p>
                <p class="text-[13px] mt-1 text-[#9ca3af]">Vui lòng thử lại với bộ lọc hoặc từ khóa khác</p>
            </div>
        @endforelse
    </div>

    <!-- Pagination Controls -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-1 pb-6">
        <div class="text-[13px] text-[#6b7280]">
            Trang {{ $residents->currentPage() }}/{{ $residents->lastPage() }} · {{ $residents->total() }} bản ghi hiện có
        </div>

        @include('layouts.partials.pagination', ['paginator' => $residents])
    </div>
</div>

<!-- Popups: Chi tiết, Tiếp nhận, Chỉnh sửa & Đổi trạng thái cư dân -->
@include('residents.partials.detail-drawer')
@include('residents.partials.create-modal')
@include('residents.partials.edit-modal')
@include('residents.partials.status-modal')
@include('residents.partials.apartment-picker-modal')

<script>
    window.residentsMap = @json($residentsMap ?? []);

    document.addEventListener('DOMContentLoaded', function() {
        const selectedId = new URLSearchParams(window.location.search).get('selected_id');
        if (selectedId && window.residentsMap[selectedId]) {
            openResidentDetailDrawer(selectedId);
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            if (typeof closeResidentDetailDrawer === 'function') closeResidentDetailDrawer();
            if (typeof closeEditResidentModal === 'function') closeEditResidentModal();
            if (typeof closeCreateResidentModal === 'function') closeCreateResidentModal();
            if (typeof closeStatusResidentModal === 'function') closeStatusResidentModal();
        }
    });
</script>
@endsection
