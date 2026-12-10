@extends('layouts.app', [
    'title' => 'Soạn thông báo mới · GGMB',
    'active' => 'notifications',
    'breadcrumbs' => ['Quản trị', 'Thông báo', 'Soạn mới']
])

@section('content')
<div class="max-w-[760px] mx-auto space-y-6 pb-12">
    <span class="sr-only">GGMB</span>
    <!-- Breadcrumb -->
    <nav class="flex items-center text-[12px] text-[#6B7280] space-x-1.5 mb-1.5">
        <span>Quản trị</span>
        <span>/</span>
        <a href="{{ route('notifications.index') }}" class="hover:text-[#0E4D3C]">Thông báo</a>
        <span>/</span>
        <span class="text-[#111827] font-medium">Soạn thông báo mới</span>
    </nav>

    <!-- Header động theo Scope -->
    <div class="space-y-0.5" id="pageHeaderContainer">
        <h1 class="text-[24px] font-bold text-[#111827] tracking-tight" id="pageTitle">
            Soạn thông báo mới
        </h1>
        <p class="text-[13.5px] text-[#6B7280] hidden" id="pageSubtitle">
            Bước chọn người nhận trong biểu mẫu thông báo.
        </p>
    </div>

    <!-- Form Container -->
    <div class="bg-white border border-[#E5E7EB] rounded-[14px] p-6 shadow-none">
        @if ($errors->any())
            <div class="mb-4 p-3.5 rounded-[10px] bg-rose-50 border border-rose-200 text-[13px] text-rose-700">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="notificationCreateForm" method="POST" action="{{ route('notifications.store') }}">
            @csrf
            <div class="space-y-4">
                <!-- Tiêu đề * -->
                <div>
                    <label for="notif_title" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                        Tiêu đề *
                    </label>
                    <input
                        type="text"
                        id="notif_title"
                        name="Title"
                        required
                        placeholder="Nhập tiêu đề thông báo"
                        value="{{ old('Title') }}"
                        class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                    />
                </div>

                <!-- Nội dung * -->
                <div>
                    <label for="notif_body" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                        Nội dung *
                    </label>
                    <textarea
                        id="notif_body"
                        name="Content"
                        rows="4"
                        required
                        placeholder="Nhập nội dung thông báo cho cư dân"
                        class="w-full px-3 py-2.5 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                    >{{ old('Content') }}</textarea>
                </div>

                <!-- Phạm vi & Đối tượng nhận -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="create_page_scope" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Phạm vi nhận *
                        </label>
                        <div class="relative">
                            <select
                                id="create_page_scope"
                                name="TargetType"
                                required
                                onchange="syncCreatePageScope(this.value)"
                                class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] appearance-none focus:outline-none focus:border-[#0E4D3C] cursor-pointer"
                            >
                                <option value="ALL" {{ old('TargetType', 'BUILDING') === 'ALL' ? 'selected' : '' }}>Tất cả cư dân</option>
                                <option value="BUILDING" {{ old('TargetType', 'BUILDING') === 'BUILDING' ? 'selected' : '' }}>Tòa nhà</option>
                                <option value="FLOOR" {{ old('TargetType') === 'FLOOR' ? 'selected' : '' }}>Tầng</option>
                                <option value="APARTMENT" {{ old('TargetType') === 'APARTMENT' ? 'selected' : '' }}>Căn hộ</option>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-[#6B7280]">▾</div>
                        </div>
                    </div>

                    <div id="create_page_building_group">
                        <label for="create_page_building" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Tòa nhà nhận *
                        </label>
                        <div class="relative">
                            <select
                                id="create_page_building"
                                name="BuildingId"
                                class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] appearance-none focus:outline-none focus:border-[#0E4D3C] cursor-pointer"
                            >
                                <option value="">-- Chọn tòa nhà --</option>
                                @foreach ($buildings ?? [] as $b)
                                    <option value="{{ $b->BuildingId }}" {{ (string) old('BuildingId') === (string) $b->BuildingId ? 'selected' : '' }}>
                                        {{ $b->BuildingName }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-[#6B7280]">▾</div>
                        </div>
                    </div>

                    <div id="create_page_floor_group" class="hidden">
                        <label for="create_page_floor" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Tầng nhận *
                        </label>
                        <div class="relative">
                            <select
                                id="create_page_floor"
                                name="FloorId"
                                class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] appearance-none focus:outline-none focus:border-[#0E4D3C] cursor-pointer"
                            >
                                <option value="">-- Chọn tầng --</option>
                                @foreach ($floors ?? [] as $f)
                                    <option value="{{ $f->FloorId }}" {{ (string) old('FloorId') === (string) $f->FloorId ? 'selected' : '' }}>
                                        {{ $f->building?->BuildingName ? $f->building->BuildingName . ' · ' : '' }}Tầng {{ $f->FloorNumber }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-[#6B7280]">▾</div>
                        </div>
                    </div>

                    <div id="create_page_apartment_group" class="hidden">
                        <label for="create_page_apartment" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Căn hộ nhận *
                        </label>
                        <div class="relative">
                            <select
                                id="create_page_apartment"
                                name="ApartmentId"
                                class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] appearance-none focus:outline-none focus:border-[#0E4D3C] cursor-pointer"
                            >
                                <option value="">-- Chọn căn hộ --</option>
                                @foreach ($apartments ?? [] as $a)
                                    <option value="{{ $a->ApartmentId }}" {{ (string) old('ApartmentId') === (string) $a->ApartmentId ? 'selected' : '' }}>
                                        Căn hộ {{ $a->ApartmentNumber }}{{ $a->floor?->building?->BuildingName ? ' · ' . $a->floor->building->BuildingName : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-[#6B7280]">▾</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Buttons -->
            <div class="pt-6 mt-6 border-t border-[#E5E7EB] flex items-center justify-between">
                <button
                    type="button"
                    id="cancelBtn"
                    onclick="window.location.href='{{ route('notifications.index') }}'"
                    class="h-[40px] px-5 bg-white border border-[#E5E7EB] hover:bg-[#F9FBFA] text-[#374151] text-[13.5px] font-medium rounded-[8px] transition-colors cursor-pointer select-none"
                >
                    Hủy
                </button>
                <button
                    type="submit"
                    class="h-[40px] px-6 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-[13.5px] font-semibold rounded-[8px] transition-colors cursor-pointer select-none shadow-sm"
                >
                    Gửi thông báo
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function syncCreatePageScope(scope) {
        const normalized = String(scope || 'BUILDING').toUpperCase();
        const select = document.getElementById('create_page_scope');
        if (select && ['ALL', 'BUILDING', 'FLOOR', 'APARTMENT'].includes(normalized)) {
            select.value = normalized;
        }

        const groups = {
            BUILDING: { wrap: document.getElementById('create_page_building_group'), field: document.getElementById('create_page_building') },
            FLOOR: { wrap: document.getElementById('create_page_floor_group'), field: document.getElementById('create_page_floor') },
            APARTMENT: { wrap: document.getElementById('create_page_apartment_group'), field: document.getElementById('create_page_apartment') },
        };

        Object.entries(groups).forEach(([key, item]) => {
            const active = key === normalized;
            if (item.wrap) item.wrap.classList.toggle('hidden', !active);
            if (item.field) {
                item.field.required = active;
                item.field.disabled = !active;
            }
        });
    }

    (function initCreatePageScope() {
        const params = new URLSearchParams(window.location.search);
        const queryScope = params.get('scope');
        const initial = queryScope ? queryScope.toUpperCase() : document.getElementById('create_page_scope')?.value || 'BUILDING';
        syncCreatePageScope(initial);
    })();
</script>
@endsection
