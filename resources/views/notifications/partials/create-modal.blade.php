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
            class="relative transform overflow-hidden bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-[620px] border border-[#E5E7EB] rounded-[16px] opacity-0 scale-95 duration-200"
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
                    Gửi thông báo đến cư dân theo từng phạm vi lựa chọn.
                </p>
            </div>

            <!-- Modal Form -->
            <form method="POST" action="{{ route('notifications.store') }}">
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
                            name="title"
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
                                name="scope"
                                required
                                onchange="syncCreateNotifScope()"
                                class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] appearance-none focus:outline-none focus:border-[#0E4D3C] cursor-pointer"
                            >
                                <option value="Tòa nhà" selected>Theo tòa nhà</option>
                                <option value="Tất cả">Tất cả cư dân toàn khu</option>
                                <option value="Tầng">Theo tầng cụ thể</option>
                                <option value="Căn hộ">Theo căn hộ riêng lẻ</option>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-[#6B7280]">▾</div>
                        </div>
                    </div>

                    <!-- Chọn tòa nhà (khi scope = Tòa nhà) -->
                    <div id="create_notif_building_wrap">
                        <label for="create_notif_building" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Chọn tòa nhà *
                        </label>
                        <select
                            id="create_notif_building"
                            name="building_id"
                            onchange="filterNotifFloorsByBuilding()"
                            class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] cursor-pointer"
                        >
                            <option value="" id="create_notif_building_all" class="hidden">Tất cả tòa nhà</option>
                            @foreach ($buildings ?? [] as $b)
                                <option value="{{ $b->BuildingId }}">{{ $b->BuildingName }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Chọn tầng (khi scope = Tầng) -->
                    <div id="create_notif_floor_wrap" class="hidden">
                        <label for="create_notif_floor" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Chọn tầng *
                        </label>
                        <select
                            id="create_notif_floor"
                            name="floor_id"
                            disabled
                            onchange="filterNotifApartments()"
                            class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] cursor-pointer"
                        >
                            <option value="" id="create_notif_floor_all" class="hidden">Tất cả tầng</option>
                            @foreach ($floors ?? [] as $fl)
                                <option value="{{ $fl->FloorId }}" data-building-id="{{ $fl->BuildingId }}">
                                    Tầng {{ $fl->FloorNumber }}{{ $fl->building ? ' · ' . $fl->building->BuildingName : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Chọn căn hộ (khi scope = Căn hộ) -->
                    <div id="create_notif_apartment_wrap" class="hidden">
                        <label for="create_notif_apartment" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Chọn căn hộ *
                        </label>
                        <select
                            id="create_notif_apartment"
                            name="apartment_ids[]"
                            disabled
                            class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] cursor-pointer"
                        >
                            @foreach ($apartments ?? [] as $apt)
                                <option
                                    value="{{ $apt->ApartmentId }}"
                                    data-building-id="{{ $apt->floor?->BuildingId }}"
                                    data-floor-id="{{ $apt->FloorId }}"
                                >
                                    Căn {{ $apt->ApartmentNumber }}{{ $apt->floor ? ' · Tầng ' . $apt->floor->FloorNumber : '' }}{{ $apt->floor?->building ? ' · ' . $apt->floor->building->BuildingName : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Nội dung thông báo * -->
                    <div>
                        <label for="create_notif_body" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Nội dung thông báo *
                        </label>
                        <textarea
                            id="create_notif_body"
                            name="body"
                            rows="4"
                            required
                            placeholder="Nhập nội dung chi tiết thông báo gửi đến cư dân..."
                            class="w-full px-3 py-2.5 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                        ></textarea>
                    </div>

                    <div class="p-3 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] text-[12px] text-[#6B7280]">
                        Người tạo: <span class="font-bold text-[#111827]">1 · Nguyễn Minh Quản lý</span>. Hệ thống sẽ tự động gửi thông báo đến các cư dân thuộc phạm vi trên.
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
    function filterNotifApartments() {
        const buildingId = document.getElementById('create_notif_building')?.value || '';
        const floorId = document.getElementById('create_notif_floor')?.value || '';
        const aptSelect = document.getElementById('create_notif_apartment');
        if (!aptSelect) return;

        let firstVisible = null;
        Array.from(aptSelect.options).forEach(opt => {
            const matchBuilding = !buildingId || opt.dataset.buildingId === buildingId;
            const matchFloor = !floorId || opt.dataset.floorId === floorId;
            const match = matchBuilding && matchFloor;
            opt.hidden = !match;
            opt.disabled = !match;
            if (match && !firstVisible) firstVisible = opt;
        });

        if (aptSelect.selectedOptions[0]?.hidden && firstVisible) {
            aptSelect.value = firstVisible.value;
        }
    }

    function filterNotifFloorsByBuilding() {
        const buildingId = document.getElementById('create_notif_building')?.value || '';
        const floorSelect = document.getElementById('create_notif_floor');
        if (!floorSelect) return;

        let firstVisible = null;
        Array.from(floorSelect.options).forEach(opt => {
            if (opt.value === '') return;
            const match = !buildingId || opt.dataset.buildingId === buildingId;
            opt.hidden = !match;
            opt.disabled = !match;
            if (match && !firstVisible) firstVisible = opt;
        });

        if (floorSelect.selectedOptions[0]?.hidden) {
            const allFloorOpt = document.getElementById('create_notif_floor_all');
            if (allFloorOpt && !allFloorOpt.hidden) {
                floorSelect.value = '';
            } else if (firstVisible) {
                floorSelect.value = firstVisible.value;
            }
        }
        filterNotifApartments();
    }

    function syncCreateNotifScope() {
        const scope = document.getElementById('create_notif_scope')?.value || 'Tòa nhà';
        const toggleWrap = (wrapId, selectId, visible) => {
            const wrap = document.getElementById(wrapId);
            const sel = document.getElementById(selectId);
            if (wrap) wrap.classList.toggle('hidden', !visible);
            if (sel) sel.disabled = !visible;
        };

        const showBuilding = scope === 'Tòa nhà' || scope === 'Tầng' || scope === 'Căn hộ';
        const showFloor = scope === 'Tầng' || scope === 'Căn hộ';
        toggleWrap('create_notif_building_wrap', 'create_notif_building', showBuilding);
        toggleWrap('create_notif_floor_wrap', 'create_notif_floor', showFloor);
        toggleWrap('create_notif_apartment_wrap', 'create_notif_apartment', scope === 'Căn hộ');

        const allOpt = document.getElementById('create_notif_building_all');
        const buildingSel = document.getElementById('create_notif_building');
        if (allOpt && buildingSel) {
            const allowAll = scope === 'Tầng' || scope === 'Căn hộ';
            allOpt.hidden = !allowAll;
            allOpt.disabled = !allowAll;
            if (!allowAll && buildingSel.value === '') {
                const firstReal = Array.from(buildingSel.options).find(o => o.value !== '');
                if (firstReal) buildingSel.value = firstReal.value;
            }
        }

        const allFloorOpt = document.getElementById('create_notif_floor_all');
        const floorSel = document.getElementById('create_notif_floor');
        if (allFloorOpt && floorSel) {
            const allowAllFloor = scope === 'Căn hộ';
            allFloorOpt.hidden = !allowAllFloor;
            allFloorOpt.disabled = !allowAllFloor;
            if (!allowAllFloor && floorSel.value === '') {
                const firstRealFloor = Array.from(floorSel.options).find(o => o.value !== '' && !o.hidden);
                if (firstRealFloor) floorSel.value = firstRealFloor.value;
            }
        }

        if (showFloor) {
            filterNotifFloorsByBuilding();
        }
    }

    function openCreateNotificationModal() {
        syncCreateNotifScope();
        const modal = document.getElementById('createNotificationModal');
        const backdrop = document.getElementById('createNotifBackdrop');
        const panel = document.getElementById('createNotifPanel');

        if (!modal || !backdrop || !panel) return;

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

    function simulateCreateNotification() {
        closeCreateNotificationModal();
        if (window.showToast) {
            window.showToast('Gửi thông báo mới thành công!');
        }
    }
</script>
