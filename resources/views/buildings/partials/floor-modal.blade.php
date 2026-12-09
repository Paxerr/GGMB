<!-- ========================================== -->
<!-- 1. Modal: Thêm tầng mới (Create Floor)     -->
<!-- ========================================== -->
<div
    id="createFloorModal"
    class="fixed inset-0 z-50 overflow-y-auto hidden"
    aria-labelledby="create-floor-title"
    role="dialog"
    aria-modal="true"
>
    <div
        id="createFloorBackdrop"
        onclick="closeCreateFloorModal()"
        class="fixed inset-0 bg-black/40 backdrop-blur-[1px] transition-opacity duration-200 opacity-0"
    ></div>

    <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
        <div
            id="createFloorPanel"
            class="relative transform overflow-hidden bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-[540px] border border-[#E5E7EB] rounded-[16px] opacity-0 scale-95 duration-200"
        >
            <div class="px-6 py-4 bg-[#F2F6F4] border-b border-[#E5E7EB] rounded-t-[16px]">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold text-[#6B7280] tracking-wider uppercase select-none">
                        CẤU TRÚC
                    </span>
                    <button
                        type="button"
                        onclick="closeCreateFloorModal()"
                        class="text-[#6B7280] hover:text-[#111827] text-2xl leading-none cursor-pointer p-1"
                    >&times;</button>
                </div>
                <h3 class="text-[18px] font-bold text-[#111827] mt-1" id="create-floor-title">
                    Thêm tầng mới
                </h3>
                <p class="text-[13px] text-[#6B7280] mt-0.5" id="createFloorSubtitle">
                    Thêm tầng vào tòa nhà {{ $selectedBuilding->BuildingName ?? '—' }}.
                </p>
            </div>

            <form id="createFloorForm" method="POST" action="{{ isset($selectedBuilding) ? route('buildings.floors.store', $selectedBuilding->BuildingId) : '#' }}">
                @csrf
                <div class="px-6 py-5 space-y-4">
                    <div>
                        <label class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Tòa nhà
                        </label>
                        <input
                            type="text"
                            id="create_floor_building_name"
                            value="{{ $selectedBuilding->BuildingName ?? '—' }}"
                            readonly
                            class="w-full h-[38px] px-3 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#6B7280] select-none cursor-not-allowed"
                        />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="create_floor_number" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                                Số tầng <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="number"
                                id="create_floor_number"
                                name="floor_number"
                                required
                                min="1"
                                max="99"
                                value="{{ $nextFloorNumber ?? 1 }}"
                                placeholder="Ví dụ: {{ $nextFloorNumber ?? 1 }}"
                                class="w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                            />
                        </div>
                        <div>
                            <label for="create_floor_units" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                                Tạo nhanh số căn hộ trống
                            </label>
                            <input
                                type="number"
                                id="create_floor_units"
                                name="unit_count"
                                min="0"
                                max="30"
                                value="0"
                                placeholder="0 (không tạo sẵn)"
                                class="w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                            />
                        </div>
                    </div>

                    <p class="text-[11.5px] text-[#6B7280]">
                        Nếu nhập số căn hộ &gt; 0, hệ thống sẽ tự động tạo sẵn các căn hộ trạng thái Trống (VD: 0401, 0402...).
                    </p>

                    <div>
                        <label for="create_floor_note" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Mô tả căn hộ tạo nhanh (tùy chọn)
                        </label>
                        <input
                            type="text"
                            id="create_floor_note"
                            name="note"
                            maxlength="255"
                            placeholder="VD: Căn hộ tiêu chuẩn"
                            class="w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                        />
                    </div>
                </div>

                <div class="px-6 py-4 bg-[#F2F6F4] border-t border-[#E5E7EB] flex items-center justify-between rounded-b-[16px]">
                    <button
                        type="button"
                        onclick="closeCreateFloorModal()"
                        class="h-[38px] px-5 bg-white border border-[#E5E7EB] hover:bg-[#F9FBFA] text-[#374151] text-[13px] font-semibold rounded-[8px] transition-colors cursor-pointer"
                    >
                        Hủy
                    </button>
                    <button
                        type="submit"
                        class="h-[38px] px-6 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-[13px] font-semibold rounded-[8px] transition-colors cursor-pointer shadow-sm"
                    >
                        Tạo tầng
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 2. Modal: Chỉnh sửa tầng (Edit Floor)      -->
<!-- ========================================== -->
<div
    id="editFloorModal"
    class="fixed inset-0 z-50 overflow-y-auto hidden"
    aria-labelledby="edit-floor-title"
    role="dialog"
    aria-modal="true"
>
    <div
        id="editFloorBackdrop"
        onclick="closeEditFloorModal()"
        class="fixed inset-0 bg-black/40 backdrop-blur-[1px] transition-opacity duration-200 opacity-0"
    ></div>

    <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
        <div
            id="editFloorPanel"
            class="relative transform overflow-hidden bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-[540px] border border-[#E5E7EB] rounded-[16px] opacity-0 scale-95 duration-200"
        >
            <div class="px-6 py-4 bg-[#F2F6F4] border-b border-[#E5E7EB] rounded-t-[16px]">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold text-[#6B7280] tracking-wider uppercase select-none">
                        CHỈNH SỬA
                    </span>
                    <button
                        type="button"
                        onclick="closeEditFloorModal()"
                        class="text-[#6B7280] hover:text-[#111827] text-2xl leading-none cursor-pointer p-1"
                    >&times;</button>
                </div>
                <h3 class="text-[18px] font-bold text-[#111827] mt-1" id="edit-floor-title">
                    Chỉnh sửa tầng
                </h3>
                <p class="text-[13px] text-[#6B7280] mt-0.5" id="editFloorSubtitle">
                    Cập nhật thông tin số tầng.
                </p>
            </div>

            <form id="editFloorForm" method="POST" action="">
                @csrf
                @method('PUT')
                <input type="hidden" id="edit_floor_id">
                <div class="px-6 py-5 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                                Mã tầng
                            </label>
                            <input
                                type="text"
                                id="edit_floor_code_display"
                                readonly
                                class="w-full h-[38px] px-3 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#6B7280] select-none cursor-not-allowed"
                            />
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                                Tòa nhà
                            </label>
                            <input
                                type="text"
                                id="edit_floor_building_display"
                                readonly
                                class="w-full h-[38px] px-3 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#6B7280] select-none cursor-not-allowed"
                            />
                        </div>
                    </div>

                    <div>
                        <label for="edit_floor_number" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Số tầng <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="number"
                            id="edit_floor_number"
                            name="floor_number"
                            required
                            min="1"
                            max="99"
                            class="w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                        />
                    </div>

                    <div class="p-3 bg-amber-50 border border-amber-200 rounded-[8px] text-[12.5px] text-amber-800">
                        Lưu ý: Chỉ được phép chỉnh sửa tầng khi tất cả các phòng/căn hộ thuộc tầng đã chuyển sang trạng thái ngừng hoạt động (hoặc chưa có phòng nào).
                    </div>
                </div>

                <div class="px-6 py-4 bg-[#F2F6F4] border-t border-[#E5E7EB] flex items-center justify-between rounded-b-[16px]">
                    <button
                        type="button"
                        onclick="closeEditFloorModal()"
                        class="h-[38px] px-5 bg-white border border-[#E5E7EB] hover:bg-[#F9FBFA] text-[#374151] text-[13px] font-semibold rounded-[8px] transition-colors cursor-pointer"
                    >
                        Hủy
                    </button>
                    <button
                        type="submit"
                        class="h-[38px] px-6 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-[13px] font-semibold rounded-[8px] transition-colors cursor-pointer shadow-sm"
                    >
                        Lưu thay đổi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 3. Modal: Xóa tầng (Delete Floor)         -->
<!-- ========================================== -->
<div
    id="deleteFloorModal"
    class="fixed inset-0 z-50 overflow-y-auto hidden"
    aria-labelledby="del-floor-title"
    role="dialog"
    aria-modal="true"
>
    <div
        id="deleteFloorBackdrop"
        onclick="closeDeleteFloorModal()"
        class="fixed inset-0 bg-black/40 backdrop-blur-[1px] transition-opacity duration-200 opacity-0"
    ></div>

    <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
        <div
            id="deleteFloorPanel"
            class="relative transform overflow-hidden bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-[480px] border border-[#E5E7EB] rounded-[16px] opacity-0 scale-95 duration-200"
        >
            <div class="px-6 py-4 bg-[#F2F6F4] border-b border-[#E5E7EB] rounded-t-[16px]">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold text-rose-600 tracking-wider uppercase select-none">
                        XÁC NHẬN
                    </span>
                    <button
                        type="button"
                        onclick="closeDeleteFloorModal()"
                        class="text-[#6B7280] hover:text-[#111827] text-2xl leading-none cursor-pointer p-1"
                    >&times;</button>
                </div>
                <h3 class="text-[18px] font-bold text-[#111827] mt-1" id="del-floor-title">
                    Xóa tầng này?
                </h3>
                <p class="text-[13px] text-[#6B7280] mt-1" id="deleteFloorMessage">
                    Bạn có chắc chắn muốn xóa tầng này khỏi tòa nhà?
                </p>
            </div>

            <div class="px-6 py-4 space-y-3">
                <div class="p-3.5 bg-rose-50 border border-rose-200 rounded-[8px] text-[13px] text-rose-700" id="deleteFloorWarning">
                    Lưu ý: Chỉ được xóa tầng khi không còn căn hộ nào thuộc tầng đó. Nếu đã có căn hộ, vui lòng chuyển căn hộ sang tầng khác trước.
                </div>
            </div>

            <form id="deleteFloorForm" method="POST" action="">
                @csrf
                @method('DELETE')
                <div class="px-6 py-4 bg-[#F2F6F4] border-t border-[#E5E7EB] flex items-center justify-between rounded-b-[16px]">
                    <button
                        type="button"
                        onclick="closeDeleteFloorModal()"
                        class="h-[38px] px-5 bg-white border border-[#E5E7EB] hover:bg-[#F9FBFA] text-[#374151] text-[13px] font-semibold rounded-[8px] transition-colors cursor-pointer"
                    >
                        Hủy bỏ
                    </button>
                    <button
                        type="submit"
                        id="deleteFloorSubmitBtn"
                        class="h-[38px] px-6 bg-rose-600 hover:bg-rose-700 text-white text-[13px] font-semibold rounded-[8px] transition-colors cursor-pointer shadow-sm"
                    >
                        Xác nhận xóa
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 4. Modal: Chi tiết tầng (Detail Floor)    -->
<!-- ========================================== -->
<div
    id="detailFloorModal"
    class="fixed inset-0 z-50 overflow-y-auto hidden"
    aria-labelledby="detail-floor-title"
    role="dialog"
    aria-modal="true"
>
    <div
        id="detailFloorBackdrop"
        onclick="closeDetailFloorModal()"
        class="fixed inset-0 bg-black/40 backdrop-blur-[1px] transition-opacity duration-200 opacity-0"
    ></div>

    <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
        <div
            id="detailFloorPanel"
            class="relative transform overflow-hidden bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-[580px] border border-[#E5E7EB] rounded-[16px] opacity-0 scale-95 duration-200"
        >
            <div class="px-6 py-4 bg-[#F2F6F4] border-b border-[#E5E7EB] rounded-t-[16px]">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold text-[#6B7280] tracking-wider uppercase select-none">
                        THÔNG TIN TẦNG
                    </span>
                    <button
                        type="button"
                        onclick="closeDetailFloorModal()"
                        class="text-[#6B7280] hover:text-[#111827] text-2xl leading-none cursor-pointer p-1"
                    >&times;</button>
                </div>
                <h3 class="text-[18px] font-bold text-[#111827] mt-1" id="detail_floor_title">
                    Chi tiết tầng
                </h3>
            </div>

            <div class="px-6 py-5 space-y-4 text-[13.5px]">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <span class="block text-[11px] font-bold text-[#6B7280] uppercase">Mã tầng</span>
                        <span class="block text-[14px] font-semibold text-[#111827] mt-1 font-mono" id="detail_floor_id">—</span>
                    </div>
                    <div>
                        <span class="block text-[11px] font-bold text-[#6B7280] uppercase">Tên số tầng</span>
                        <span class="block text-[14px] font-semibold text-[#111827] mt-1" id="detail_floor_num">—</span>
                    </div>
                </div>

                <div>
                    <span class="block text-[11px] font-bold text-[#6B7280] uppercase">Tòa nhà</span>
                    <span class="block text-[14px] text-[#111827] mt-1 font-medium" id="detail_floor_building">—</span>
                </div>

                <div class="p-3.5 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[10px] space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="block text-[11px] font-bold text-[#6B7280] uppercase" id="detail_floor_apartments_label">Căn hộ thuộc tầng</span>
                        <a href="#" id="detail_floor_apartments_link" class="text-[12px] font-semibold text-[#0E4D3C] hover:underline hidden">
                            Xem trên Quản lý căn hộ &rarr;
                        </a>
                    </div>
                    <div class="flex flex-wrap gap-2 text-[12.5px] text-[#374151]" id="detail_floor_apartments">
                        —
                    </div>
                </div>
            </div>

            <div class="px-6 py-4 bg-[#F2F6F4] border-t border-[#E5E7EB] flex items-center justify-end rounded-b-[16px]">
                <button
                    type="button"
                    onclick="closeDetailFloorModal()"
                    class="h-[38px] px-6 bg-white border border-[#E5E7EB] hover:bg-[#F9FBFA] text-[#374151] text-[13px] font-semibold rounded-[8px] transition-colors cursor-pointer"
                >
                    Đóng
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 5. Modal: Xóa tòa nhà (Delete Building)   -->
<!-- ========================================== -->
<div
    id="deleteBuildingModal"
    class="fixed inset-0 z-50 overflow-y-auto hidden"
    aria-labelledby="del-bld-title"
    role="dialog"
    aria-modal="true"
>
    <div
        id="deleteBuildingBackdrop"
        onclick="closeDeleteBuildingModal()"
        class="fixed inset-0 bg-black/40 backdrop-blur-[1px] transition-opacity duration-200 opacity-0"
    ></div>

    <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
        <div
            id="deleteBuildingPanel"
            class="relative transform overflow-hidden bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-[480px] border border-[#E5E7EB] rounded-[16px] opacity-0 scale-95 duration-200"
        >
            <div class="px-6 py-4 bg-[#F2F6F4] border-b border-[#E5E7EB] rounded-t-[16px]">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold text-rose-600 tracking-wider uppercase select-none">
                        XÁC NHẬN
                    </span>
                    <button
                        type="button"
                        onclick="closeDeleteBuildingModal()"
                        class="text-[#6B7280] hover:text-[#111827] text-2xl leading-none cursor-pointer p-1"
                    >&times;</button>
                </div>
                <h3 class="text-[18px] font-bold text-[#111827] mt-1" id="del-bld-title">
                    Xóa tòa nhà này?
                </h3>
                <p class="text-[13px] text-[#6B7280] mt-1" id="deleteBuildingMessage">
                    Bạn có chắc chắn muốn xóa tòa nhà <strong>{{ $selectedBuilding->BuildingName ?? '—' }}</strong>?
                </p>
            </div>

            <div class="px-6 py-4">
                <div class="p-3.5 bg-rose-50 border border-rose-200 rounded-[8px] text-[13px] text-rose-700" id="deleteBuildingWarning">
                    Hệ thống chỉ cho phép xóa tòa nhà khi không còn căn hộ trực thuộc. Các tầng trống của tòa sẽ được dọn dẹp theo tòa nhà.
                </div>
            </div>

            <form id="deleteBuildingForm" method="POST" action="{{ isset($selectedBuilding) ? route('buildings.destroy', $selectedBuilding->BuildingId) : '#' }}">
                @csrf
                @method('DELETE')
                <div class="px-6 py-4 bg-[#F2F6F4] border-t border-[#E5E7EB] flex items-center justify-between rounded-b-[16px]">
                    <button
                        type="button"
                        onclick="closeDeleteBuildingModal()"
                        class="h-[38px] px-5 bg-white border border-[#E5E7EB] hover:bg-[#F9FBFA] text-[#374151] text-[13px] font-semibold rounded-[8px] transition-colors cursor-pointer"
                    >
                        Hủy bỏ
                    </button>
                    <button
                        type="submit"
                        id="deleteBuildingSubmitBtn"
                        class="h-[38px] px-6 bg-rose-600 hover:bg-rose-700 text-white text-[13px] font-semibold rounded-[8px] transition-colors cursor-pointer shadow-sm"
                    >
                        Xác nhận xóa tòa
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function showAnimatedModal(modalId, backdropId, panelId) {
        const modal = document.getElementById(modalId);
        const backdrop = document.getElementById(backdropId);
        const panel = document.getElementById(panelId);
        if (!modal || !backdrop || !panel) return;

        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');

        requestAnimationFrame(() => {
            backdrop.classList.remove('opacity-0');
            backdrop.classList.add('opacity-100');
            panel.classList.remove('opacity-0', 'scale-95');
            panel.classList.add('opacity-100', 'scale-100');
        });
    }

    function hideAnimatedModal(modalId, backdropId, panelId) {
        const modal = document.getElementById(modalId);
        const backdrop = document.getElementById(backdropId);
        const panel = document.getElementById(panelId);
        if (!modal || !backdrop || !panel) return;

        backdrop.classList.remove('opacity-100');
        backdrop.classList.add('opacity-0');
        panel.classList.remove('opacity-100', 'scale-100');
        panel.classList.add('opacity-0', 'scale-95');

        setTimeout(() => {
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }, 200);
    }

    // --- CREATE FLOOR MODAL ---
    function openCreateFloorModal() {
        const ctx = window.selectedBuildingContext;
        if (!ctx) return;

        const form = document.getElementById('createFloorForm');
        if (form) form.action = `/buildings/${ctx.id}/floors`;

        const subtitle = document.getElementById('createFloorSubtitle');
        if (subtitle) subtitle.textContent = `Thêm tầng vào tòa nhà ${ctx.name}.`;

        const bldInput = document.getElementById('create_floor_building_name');
        if (bldInput) bldInput.value = ctx.name;

        const numInput = document.getElementById('create_floor_number');
        if (numInput) numInput.value = ctx.nextFloorNumber || 1;

        const unitsInput = document.getElementById('create_floor_units');
        if (unitsInput) unitsInput.value = 0;

        const noteInput = document.getElementById('create_floor_note');
        if (noteInput) noteInput.value = '';

        showAnimatedModal('createFloorModal', 'createFloorBackdrop', 'createFloorPanel');
        if (numInput) setTimeout(() => numInput.focus(), 60);
    }

    function closeCreateFloorModal() {
        hideAnimatedModal('createFloorModal', 'createFloorBackdrop', 'createFloorPanel');
    }

    // --- EDIT FLOOR MODAL ---
    function openEditFloorModal(id) {
        const floor = window.buildingFloorsMap?.[id];
        if (!floor) return;

        document.getElementById('edit_floor_id').value = floor.id;
        document.getElementById('edit_floor_code_display').value = floor.id;
        document.getElementById('edit_floor_building_display').value = floor.buildingName;
        document.getElementById('edit_floor_number').value = floor.floorNumber;
        document.getElementById('editFloorSubtitle').textContent = `Cập nhật thông tin cho Tầng ${floor.floorNumber} (Mã #${floor.id}).`;

        const form = document.getElementById('editFloorForm');
        if (form) {
            form.action = `/floors/${floor.id}`;
        }

        showAnimatedModal('editFloorModal', 'editFloorBackdrop', 'editFloorPanel');
        setTimeout(() => document.getElementById('edit_floor_number')?.focus(), 60);
    }

    function closeEditFloorModal() {
        hideAnimatedModal('editFloorModal', 'editFloorBackdrop', 'editFloorPanel');
    }

    // --- DELETE FLOOR MODAL ---
    function openDeleteFloorModal(id) {
        const floor = window.buildingFloorsMap?.[id];
        if (!floor) return;

        document.getElementById('deleteFloorMessage').innerHTML =
            `Bạn có chắc chắn muốn xóa <strong>Tầng ${floor.floorNumber}</strong> (Mã #${floor.id}) thuộc <strong>${floor.buildingName}</strong>?`;

        const warningEl = document.getElementById('deleteFloorWarning');
        const submitBtn = document.getElementById('deleteFloorSubmitBtn');
        if (floor.apartmentsCount > 0) {
            warningEl.innerHTML =
                `Tầng này hiện đang có <strong>${floor.apartmentsCount} căn hộ</strong> trực thuộc. Không thể xóa tầng khi vẫn còn căn hộ!`;
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
            }
        } else {
            warningEl.textContent =
                'Tầng này hiện chưa có căn hộ nào (0 căn). Bạn có thể xác nhận xóa an toàn.';
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            }
        }

        const form = document.getElementById('deleteFloorForm');
        if (form) {
            form.action = `/floors/${floor.id}`;
        }

        showAnimatedModal('deleteFloorModal', 'deleteFloorBackdrop', 'deleteFloorPanel');
    }

    function closeDeleteFloorModal() {
        hideAnimatedModal('deleteFloorModal', 'deleteFloorBackdrop', 'deleteFloorPanel');
    }

    // --- DETAIL FLOOR MODAL ---
    function openDetailFloorModal(id) {
        const floor = window.buildingFloorsMap?.[id];
        if (!floor) return;

        document.getElementById('detail_floor_title').textContent = `Chi tiết Tầng ${floor.floorNumber}`;
        document.getElementById('detail_floor_id').textContent = floor.id;
        document.getElementById('detail_floor_num').textContent = `Tầng ${floor.floorNumber}`;
        document.getElementById('detail_floor_building').textContent = floor.buildingName;
        document.getElementById('detail_floor_apartments_label').textContent = `Căn hộ thuộc tầng (${floor.apartmentsCount})`;

        const linkEl = document.getElementById('detail_floor_apartments_link');
        if (linkEl) {
            if (floor.apartmentsCount > 0) {
                linkEl.href = `/apartments?building_id=${floor.buildingId}&floor_number=${floor.floorNumber}`;
                linkEl.classList.remove('hidden');
            } else {
                linkEl.classList.add('hidden');
            }
        }

        const container = document.getElementById('detail_floor_apartments');
        container.innerHTML = '';

        if (!floor.apartments || floor.apartments.length === 0) {
            const emptySpan = document.createElement('span');
            emptySpan.className = 'text-[#6B7280] italic';
            emptySpan.textContent = 'Chưa có căn hộ nào trên tầng này.';
            container.appendChild(emptySpan);
        } else {
            floor.apartments.forEach(apt => {
                const badge = document.createElement('a');
                badge.href = `/apartments/${apt.id}`;
                const colorClass = apt.status === 'OCCUPIED'
                    ? 'bg-[#E4EFE9] text-[#0E4D3C] border-[#B8D5C7]'
                    : (apt.status === 'VACANT' || apt.status === 'AVAILABLE'
                        ? 'bg-[#FFF4DB] text-[#8F5316] border-[#FDE68A]'
                        : 'bg-[#F3F4F6] text-[#4B5563] border-[#E5E7EB]');
                badge.className = `inline-flex items-center gap-1.5 px-2.5 py-1 rounded-[6px] border text-xs font-semibold hover:opacity-85 transition-opacity ${colorClass}`;
                badge.textContent = `${apt.number} · ${apt.statusLabel}`;
                container.appendChild(badge);
            });
        }

        showAnimatedModal('detailFloorModal', 'detailFloorBackdrop', 'detailFloorPanel');
    }

    function closeDetailFloorModal() {
        hideAnimatedModal('detailFloorModal', 'detailFloorBackdrop', 'detailFloorPanel');
    }

    // --- DELETE BUILDING MODAL ---
    function openDeleteBuildingModal() {
        const ctx = window.selectedBuildingContext;
        if (!ctx) return;

        document.getElementById('deleteBuildingMessage').innerHTML =
            `Bạn có chắc chắn muốn xóa tòa nhà <strong>${ctx.name}</strong>?`;

        const warningEl = document.getElementById('deleteBuildingWarning');
        const submitBtn = document.getElementById('deleteBuildingSubmitBtn');
        if (ctx.apartmentsCount > 0) {
            warningEl.innerHTML =
                `Tòa nhà này hiện còn <strong>${ctx.apartmentsCount} căn hộ</strong> trực thuộc. Không thể xóa tòa nhà khi vẫn còn căn hộ!`;
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
            }
        } else {
            warningEl.innerHTML =
                `Tòa nhà hiện có <strong>${ctx.floorsCount} tầng trống</strong> (0 căn hộ). Khi xác nhận, tòa nhà và các tầng trống thuộc tòa sẽ được xóa cùng lúc.`;
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            }
        }

        const form = document.getElementById('deleteBuildingForm');
        if (form) {
            form.action = `/buildings/${ctx.id}`;
        }

        showAnimatedModal('deleteBuildingModal', 'deleteBuildingBackdrop', 'deleteBuildingPanel');
    }

    function closeDeleteBuildingModal() {
        hideAnimatedModal('deleteBuildingModal', 'deleteBuildingBackdrop', 'deleteBuildingPanel');
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeCreateFloorModal();
            closeEditFloorModal();
            closeDeleteFloorModal();
            closeDetailFloorModal();
            closeDeleteBuildingModal();
        }
    });
</script>
