<!-- Modal Popup: Đăng ký xe mới (SCR-VEH-03) -->
<div
    id="createVehicleModal"
    onclick="if (event.target === this) closeCreateVehicleModal()"
    class="fixed inset-0 z-50 overflow-y-auto hidden"
    aria-labelledby="create-vehicle-title"
    role="dialog"
    aria-modal="true"
>
    <!-- Background backdrop -->
    <div
        id="createVehicleBackdrop"
        onclick="closeCreateVehicleModal()"
        class="fixed inset-0 bg-black/40 backdrop-blur-[1px] transition-opacity duration-200 opacity-0"
    ></div>

    <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
        <div
            id="createVehiclePanel"
            onclick="event.stopPropagation()"
            class="relative flex flex-col max-h-[calc(100dvh-2rem)] transform bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-[600px] border border-[#E5E7EB] rounded-[16px] opacity-0 scale-95 duration-200 overflow-hidden"
        >
            <!-- Modal Header -->
            <div class="px-6 py-4 bg-[#F2F6F4] border-b border-[#E5E7EB] rounded-t-[16px] shrink-0">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold text-[#6B7280] tracking-wider uppercase select-none">
                        THÔNG TIN
                    </span>
                    <button
                        type="button"
                        onclick="closeCreateVehicleModal()"
                        class="text-[#6B7280] hover:text-[#111827] text-2xl leading-none cursor-pointer p-1"
                        aria-label="Đóng"
                    >
                        &times;
                    </button>
                </div>
                <h3 class="text-[18px] font-bold text-[#111827] mt-1" id="create-vehicle-title">
                    Đăng ký xe mới
                </h3>
                <p class="text-[13px] text-[#6B7280] mt-1">
                    Ban quản lý / nhân sự có quyền đăng ký phương tiện cho căn hộ.
                </p>
            </div>

            <!-- Modal Form -->
            <form id="createVehicleForm" method="POST" action="{{ route('vehicles.store') }}" onsubmit="return handleCreateVehicleSubmit(event)" class="flex flex-col flex-1 min-h-0">
                @csrf
                <div class="px-6 py-5 space-y-4 flex-1 min-h-0 overflow-y-auto overscroll-contain">
                    <div id="createVehicleErrorAlert" class="hidden p-3 rounded-[8px] bg-rose-50 border border-rose-200 text-rose-700 text-[13px] font-medium" role="alert"></div>

                    <!-- Hàng 1: Căn hộ * & Loại xe * (2 cột) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="veh_apartment_btn" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                                Căn hộ <span class="text-rose-600">*</span>
                            </label>
                            <input type="hidden" id="veh_apartment_id" name="ApartmentId" value="" />
                            <div class="flex items-center gap-2">
                                <div id="veh_apartment_display" class="flex-1 h-[40px] px-3 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#9CA3AF] flex items-center truncate">
                                    Chưa chọn căn hộ...
                                </div>
                                <button id="veh_apartment_btn" type="button" onclick="openApartmentPickerModal('veh_apartment_id', 'veh_apartment_display', 'Chưa chọn căn hộ...')" class="h-[40px] px-3.5 bg-[#E4EFE9] hover:bg-[#D1E5DB] text-[#0E4D3C] rounded-[8px] font-semibold text-[13px] transition-colors cursor-pointer shrink-0">
                                    Chọn căn hộ
                                </button>
                            </div>
                            <p id="create_err_ApartmentId" class="hidden mt-1 text-[12px] text-rose-600"></p>
                        </div>

                        <div>
                            <label id="veh_type_label" for="veh_type_btn" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                                Loại xe <span class="text-rose-600">*</span>
                            </label>
                            <input type="hidden" id="veh_type" name="VehicleType" value="" />
                            <button
                                type="button"
                                id="veh_type_btn"
                                aria-haspopup="listbox"
                                aria-expanded="false"
                                aria-labelledby="veh_type_label veh_type_text"
                                class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-left flex items-center justify-between gap-2 focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C] cursor-pointer"
                            >
                                <span id="veh_type_text" class="truncate text-[#9CA3AF]">Chọn loại phương tiện</span>
                                <span class="text-[#6B7280] shrink-0" aria-hidden="true">▾</span>
                            </button>
                            <p id="create_err_VehicleType" class="hidden mt-1 text-[12px] text-rose-600"></p>
                        </div>
                    </div>

                    <!-- Hàng 2: Biển số * (Full width) -->
                    <div>
                        <label for="veh_license_plate" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Biển số <span class="text-rose-600">*</span>
                        </label>
                        <input
                            type="text"
                            id="veh_license_plate"
                            name="LicensePlate"
                            maxlength="20"
                            required
                            placeholder="Nhập biển số đúng định dạng"
                            class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C] uppercase"
                        />
                        <p id="create_err_LicensePlate" class="hidden mt-1 text-[12px] text-rose-600"></p>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="px-6 py-4 bg-[#F2F6F4] border-t border-[#E5E7EB] flex items-center justify-between rounded-b-[16px]">
                    <button
                        type="button"
                        onclick="closeCreateVehicleModal()"
                        class="h-[38px] px-5 bg-white border border-[#E5E7EB] hover:bg-[#F9FBFA] text-[#374151] text-[13px] font-semibold rounded-[8px] transition-colors cursor-pointer select-none"
                    >
                        Hủy
                    </button>
                    <button
                        type="submit"
                        id="createVehicleSubmitBtn"
                        class="h-[38px] px-6 bg-[#0E4D3C] hover:bg-[#0A3D2F] disabled:opacity-60 disabled:cursor-not-allowed text-white text-[13px] font-semibold rounded-[8px] transition-colors cursor-pointer select-none shadow-sm"
                    >
                        Đăng ký mới
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openCreateVehicleModal() {
        const modal = document.getElementById('createVehicleModal');
        const backdrop = document.getElementById('createVehicleBackdrop');
        const panel = document.getElementById('createVehiclePanel');
        const form = document.getElementById('createVehicleForm');

        if (!modal || !backdrop || !panel) return;

        window.clearVehicleFormErrors?.('create');
        if (form) form.reset();

        const aptIdEl = document.getElementById('veh_apartment_id');
        const aptDisp = document.getElementById('veh_apartment_display');
        if (aptIdEl) aptIdEl.value = '';
        if (aptDisp) {
            aptDisp.textContent = 'Chưa chọn căn hộ...';
            aptDisp.classList.add('text-[#9CA3AF]');
            aptDisp.classList.remove('text-[#111827]', 'font-semibold');
        }
        window.setVehicleTypeDropdownValue?.('veh_type', '');

        window.lockBodyScroll?.(true);
        modal.classList.remove('hidden');
        requestAnimationFrame(() => {
            backdrop.classList.remove('opacity-0');
            backdrop.classList.add('opacity-100');
            panel.classList.remove('opacity-0', 'scale-95');
            panel.classList.add('opacity-100', 'scale-100');
            setTimeout(() => document.getElementById('veh_apartment_btn')?.focus(), 50);
        });
    }

    function closeCreateVehicleModal() {
        const modal = document.getElementById('createVehicleModal');
        const backdrop = document.getElementById('createVehicleBackdrop');
        const panel = document.getElementById('createVehiclePanel');

        if (!modal || !backdrop || !panel) return;

        window.closeAllVehicleTypeDropdowns?.();
        backdrop.classList.remove('opacity-100');
        backdrop.classList.add('opacity-0');
        panel.classList.remove('opacity-100', 'scale-100');
        panel.classList.add('opacity-0', 'scale-95');

        setTimeout(() => {
            modal.classList.add('hidden');
            window.lockBodyScroll?.(false);
        }, 200);
    }

    async function handleCreateVehicleSubmit(event) {
        event.preventDefault();
        const form = event.target;
        const aptId = document.getElementById('veh_apartment_id')?.value?.trim() || '';
        const vehicleType = document.getElementById('veh_type')?.value?.trim() || '';
        const plate = document.getElementById('veh_license_plate')?.value?.trim() || '';

        window.clearVehicleFormErrors?.('create');

        let hasClientError = false;
        if (!aptId) {
            window.setVehicleFieldError?.('create', 'ApartmentId', 'Vui lòng chọn căn hộ đăng ký phương tiện.');
            hasClientError = true;
        }
        if (!vehicleType) {
            window.setVehicleFieldError?.('create', 'VehicleType', 'Vui lòng chọn loại phương tiện.');
            hasClientError = true;
        }
        if (!plate) {
            window.setVehicleFieldError?.('create', 'LicensePlate', 'Vui lòng nhập biển số xe.');
            hasClientError = true;
        }
        if (hasClientError) return false;

        await window.submitVehicleAjax?.(form, {
            prefix: 'create',
            method: 'POST',
            submitBtnId: 'createVehicleSubmitBtn',
            loadingText: 'Đang đăng ký...',
            defaultText: 'Đăng ký mới',
            onSuccess: () => closeCreateVehicleModal(),
        });

        return false;
    }
</script>
