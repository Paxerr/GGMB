<!-- Modal Popup: Soạn thông báo mới -->
<div
    id="createNotificationModal"
    class="fixed inset-0 z-50 overflow-y-auto hidden"
    aria-labelledby="create-notif-title"
    role="dialog"
    aria-modal="true"
>
    <!-- Backdrop -->
    <div
        id="createNotifBackdrop"
        onclick="closeCreateNotificationModal()"
        class="fixed inset-0 bg-slate-900/40 backdrop-blur-[1px] transition-opacity duration-200 opacity-0"
    ></div>

    <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
        <div
            id="createNotifPanel"
            class="relative transform overflow-hidden bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-[640px] border border-[#E5E7EB] rounded-[16px] opacity-0 scale-95 duration-200"
        >
            <!-- Modal Header -->
            <div class="px-6 py-4 bg-[#F2F6F4] border-b border-[#E5E7EB] rounded-t-[16px]">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold text-[#0E4D3C] tracking-wider uppercase select-none">
                        THÔNG TIN
                    </span>
                    <button
                        type="button"
                        onclick="closeCreateNotificationModal()"
                        class="text-[#6B7280] hover:text-[#111827] text-2xl leading-none cursor-pointer p-1"
                        aria-label="Đóng"
                    >
                        &times;
                    </button>
                </div>
                <h3 class="text-[18px] sm:text-[20px] font-bold text-[#111827] tracking-tight mt-1" id="create-notif-title">
                    Soạn thông báo mới
                </h3>
                <p class="text-[13px] text-[#6B7280] mt-0.5">
                    Gửi thông báo đến cư dân theo đúng tòa nhà, tầng hoặc căn hộ được chọn.
                </p>
            </div>

            <!-- Modal Form -->
            <form id="createNotificationForm" method="POST" action="{{ route('notifications.store') }}">
                @csrf
                <div class="p-6 space-y-4">
                    <!-- Tiêu đề * -->
                    <div>
                        <label for="create_notif_title" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Tiêu đề thông báo *
                        </label>
                        <input
                            type="text"
                            id="create_notif_title"
                            name="Title"
                            required
                            placeholder="Nhập tiêu đề thông báo ngắn gọn, rõ ràng"
                            class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                        />
                    </div>

                    <!-- Phạm vi nhận * -->
                    <div>
                        <label for="create_notif_scope" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Phạm vi nhận *
                        </label>
                        <div class="relative">
                            <select
                                id="create_notif_scope"
                                name="TargetType"
                                required
                                onchange="syncNotificationScopeTargets()"
                                class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] appearance-none focus:outline-none focus:border-[#0E4D3C] cursor-pointer"
                            >
                                <option value="BUILDING" selected>Theo tòa nhà</option>
                                <option value="ALL">Tất cả cư dân toàn khu</option>
                                <option value="FLOOR">Theo tầng cụ thể</option>
                                <option value="APARTMENT">Theo căn hộ riêng lẻ</option>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-[#6B7280]">▾</div>
                        </div>
                    </div>

                    <!-- Chọn Tòa nhà (khi TargetType = BUILDING) -->
                    <div id="createNotifBuildingWrap">
                        <label for="create_notif_building" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Chọn tòa nhà *
                        </label>
                        <div class="relative">
                            <select
                                id="create_notif_building"
                                name="BuildingId"
                                required
                                class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] appearance-none focus:outline-none focus:border-[#0E4D3C] cursor-pointer"
                            >
                                <option value="">-- Chọn tòa nhà --</option>
                                @foreach (($buildings ?? []) as $building)
                                    <option value="{{ $building->BuildingId }}" {{ $loop->first ? 'selected' : '' }}>
                                        {{ $building->BuildingName }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-[#6B7280]">▾</div>
                        </div>
                    </div>

                    <!-- Chọn Tầng (khi TargetType = FLOOR) -->
                    <div id="createNotifFloorWrap" class="hidden">
                        <label for="create_notif_floor" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Chọn tầng *
                        </label>
                        <div class="relative">
                            <select
                                id="create_notif_floor"
                                name="FloorId"
                                disabled
                                class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] appearance-none focus:outline-none focus:border-[#0E4D3C] cursor-pointer"
                            >
                                <option value="">-- Chọn tầng --</option>
                                @foreach (($floors ?? []) as $floor)
                                    <option value="{{ $floor->FloorId }}">
                                        {{ $floor->building?->BuildingName ? $floor->building->BuildingName.' · ' : '' }}Tầng {{ $floor->FloorNumber }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-[#6B7280]">▾</div>
                        </div>
                    </div>

                    <!-- Chọn Căn hộ (khi TargetType = APARTMENT, hỗ trợ chọn nhiều căn hộ) -->
                    <div id="createNotifApartmentWrap" class="hidden space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <label class="block text-[12px] font-semibold text-[#374151]">
                                Chọn căn hộ nhận thông báo *
                            </label>
                            <span id="createNotifAptSelectedCount" class="text-[11.5px] font-semibold text-[#0E4D3C]">
                                Đã chọn: 0 căn
                            </span>
                        </div>
                        <input
                            type="text"
                            id="createNotifAptSearch"
                            placeholder="Tìm nhanh số căn hộ (vd: 0101)..."
                            oninput="filterNotificationApartments(this.value)"
                            class="w-full h-[36px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:border-[#0E4D3C]"
                        />
                        <div id="createNotifApartmentList" class="max-h-44 overflow-y-auto border border-[#E5E7EB] rounded-[8px] p-2 bg-[#F8FAF8] grid grid-cols-2 sm:grid-cols-3 gap-1.5">
                            @foreach (($apartments ?? []) as $apt)
                                @php
                                    $aptSearchText = strtolower($apt->ApartmentNumber.' '.($apt->floor?->building?->BuildingName ?? ''));
                                @endphp
                                <label
                                    data-notif-apt-item="{{ $aptSearchText }}"
                                    class="flex items-center gap-2 px-2.5 py-1.5 bg-white border border-[#E5E7EB] hover:border-[#0E4D3C] rounded-[6px] cursor-pointer text-[12.5px] transition-colors"
                                >
                                    <input
                                        type="checkbox"
                                        name="apartment_ids[]"
                                        value="{{ $apt->ApartmentId }}"
                                        disabled
                                        onchange="updateSelectedNotifAptCount()"
                                        class="rounded-[4px] border-[#E5E7EB] text-[#0E4D3C] focus:ring-[#0E4D3C]"
                                    />
                                    <span class="font-mono font-semibold text-[#111827]">{{ $apt->ApartmentNumber }}</span>
                                    @if ($apt->floor?->building?->BuildingName)
                                        <span class="text-[11px] text-[#6B7280] truncate">{{ $apt->floor->building->BuildingName }}</span>
                                    @endif
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <!-- Nội dung thông báo * -->
                    <div>
                        <label for="create_notif_body" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Nội dung thông báo *
                        </label>
                        <textarea
                            id="create_notif_body"
                            name="Content"
                            rows="4"
                            required
                            placeholder="Nhập nội dung chi tiết thông báo gửi đến cư dân..."
                            class="w-full px-3 py-2.5 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                        ></textarea>
                    </div>

                    <div class="p-3 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] text-[12px] text-[#6B7280]">
                        Người tạo: <span class="font-bold text-[#111827]">{{ auth()->user()?->UserId ?? 1 }} · {{ auth()->user()?->FullName ?? 'Ban quản lý' }}</span>. Hệ thống chỉ gửi thông báo đến đúng các cư dân đang cư trú thuộc phạm vi đã chọn.
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="px-6 py-4 bg-[#F8FAF8] border-t border-[#E5E7EB] rounded-b-[16px] flex items-center justify-between">
                    <button
                        type="button"
                        onclick="closeCreateNotificationModal()"
                        class="h-[40px] px-5 bg-white border border-[#E5E7EB] hover:bg-[#F9FBFA] text-[#374151] text-[13px] font-semibold rounded-[8px] transition-colors cursor-pointer select-none"
                    >
                        Hủy
                    </button>
                    <button
                        type="submit"
                        class="h-[40px] px-5 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-[13.5px] font-semibold rounded-[8px] shadow-sm transition-colors cursor-pointer select-none"
                    >
                        Gửi thông báo
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function syncNotificationScopeTargets() {
        const scopeSelect = document.getElementById('create_notif_scope');
        const buildingWrap = document.getElementById('createNotifBuildingWrap');
        const floorWrap = document.getElementById('createNotifFloorWrap');
        const aptWrap = document.getElementById('createNotifApartmentWrap');
        const buildingSelect = document.getElementById('create_notif_building');
        const floorSelect = document.getElementById('create_notif_floor');
        const aptCheckboxes = document.querySelectorAll('#createNotifApartmentList input[type="checkbox"]');

        if (!scopeSelect) return;
        const scope = scopeSelect.value;

        const isBuilding = scope === 'BUILDING';
        const isFloor = scope === 'FLOOR';
        const isApt = scope === 'APARTMENT';

        if (buildingWrap) buildingWrap.classList.toggle('hidden', !isBuilding);
        if (floorWrap) floorWrap.classList.toggle('hidden', !isFloor);
        if (aptWrap) aptWrap.classList.toggle('hidden', !isApt);

        if (buildingSelect) {
            buildingSelect.disabled = !isBuilding;
            buildingSelect.required = isBuilding;
        }
        if (floorSelect) {
            floorSelect.disabled = !isFloor;
            floorSelect.required = isFloor;
        }
        aptCheckboxes.forEach(cb => {
            cb.disabled = !isApt;
        });
    }

    function filterNotificationApartments(keyword) {
        const kw = String(keyword || '').trim().toLowerCase();
        document.querySelectorAll('[data-notif-apt-item]').forEach(item => {
            const hay = item.getAttribute('data-notif-apt-item') || '';
            item.classList.toggle('hidden', kw !== '' && !hay.includes(kw));
        });
    }

    function updateSelectedNotifAptCount() {
        const countEl = document.getElementById('createNotifAptSelectedCount');
        if (!countEl) return;
        const checked = document.querySelectorAll('#createNotifApartmentList input[type="checkbox"]:checked').length;
        countEl.textContent = `Đã chọn: ${checked} căn`;
    }

    function openCreateNotificationModal() {
        const modal = document.getElementById('createNotificationModal');
        const backdrop = document.getElementById('createNotifBackdrop');
        const panel = document.getElementById('createNotifPanel');

        if (!modal || !backdrop || !panel) return;

        syncNotificationScopeTargets();
        updateSelectedNotifAptCount();

        modal.classList.remove('hidden');
        requestAnimationFrame(() => {
            backdrop.classList.remove('opacity-0');
            backdrop.classList.add('opacity-100');
            panel.classList.remove('opacity-0', 'scale-95');
            panel.classList.add('opacity-100', 'scale-100');
        });
    }

    function closeCreateNotificationModal() {
        const modal = document.getElementById('createNotificationModal');
        const backdrop = document.getElementById('createNotifBackdrop');
        const panel = document.getElementById('createNotifPanel');

        if (!modal || !backdrop || !panel) return;

        backdrop.classList.remove('opacity-100');
        backdrop.classList.add('opacity-0');
        panel.classList.remove('opacity-100', 'scale-100');
        panel.classList.add('opacity-0', 'scale-95');

        setTimeout(() => {
            modal.classList.add('hidden');
        }, 200);
    }

    document.addEventListener('DOMContentLoaded', syncNotificationScopeTargets);
</script>
