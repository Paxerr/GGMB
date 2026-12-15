<!-- Modal Popup: Chi tiết phương tiện -->
<div
    id="vehicleDetailModal"
    onclick="if (event.target === this) closeVehicleDetailModal()"
    class="fixed inset-0 z-50 overflow-y-auto hidden"
    aria-labelledby="vehicle-detail-title"
    role="dialog"
    aria-modal="true"
>
    <!-- Background backdrop -->
    <div
        id="vehicleDetailBackdrop"
        onclick="closeVehicleDetailModal()"
        class="fixed inset-0 bg-black/40 backdrop-blur-[1px] transition-opacity duration-200 opacity-0"
    ></div>

    <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
        <div
            id="vehicleDetailPanel"
            onclick="event.stopPropagation()"
            class="relative flex flex-col max-h-[calc(100dvh-2rem)] transform overflow-hidden bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-[640px] border border-[#E5E7EB] rounded-[16px] opacity-0 scale-95 duration-200"
        >
            <!-- Modal Header -->
            <div class="px-6 py-4 bg-[#F2F6F4] border-b border-[#E5E7EB] rounded-t-[16px] shrink-0">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold text-[#6B7280] tracking-wider uppercase select-none">
                        THÔNG TIN
                    </span>
                    <button
                        type="button"
                        onclick="closeVehicleDetailModal()"
                        class="text-[#6B7280] hover:text-[#111827] text-2xl leading-none cursor-pointer p-1"
                        aria-label="Đóng"
                    >
                        &times;
                    </button>
                </div>
                <h3 class="text-[18px] font-bold text-[#111827] mt-1" id="vehicle-detail-title">
                    Chi tiết phương tiện
                </h3>
                <p class="text-[13px] text-[#6B7280] mt-1" id="vehicleDetailSubtitle">
                    —
                </p>
            </div>

            <!-- Modal Content -->
            <div class="px-6 py-5 space-y-4">
                <div id="vehicleDetailEmptyNotice" class="hidden p-3 rounded-[8px] bg-amber-50 border border-amber-200 text-amber-800 text-[13px] font-medium">
                    Không tìm thấy thông tin phương tiện.
                </div>

                <!-- Hàng 1: Biển số & Loại xe (2 cột) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] p-3">
                        <span class="block text-[12px] font-semibold text-[#6B7280]">
                            Biển số
                        </span>
                        <span class="block text-[14px] font-bold text-[#111827] mt-0.5 font-mono" id="vehicleDetailPlate">
                            —
                        </span>
                    </div>
                    <div class="bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] p-3">
                        <span class="block text-[12px] font-semibold text-[#6B7280]">
                            Loại xe
                        </span>
                        <span class="block text-[14px] font-medium text-[#111827] mt-0.5" id="vehicleDetailType">
                            —
                        </span>
                    </div>
                </div>

                <!-- Hàng 2: Căn hộ liên kết -->
                <div class="bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] p-3">
                    <span class="block text-[12px] font-semibold text-[#6B7280]">
                        Căn hộ liên kết
                    </span>
                    <span class="block text-[14px] font-medium text-[#111827] mt-0.5" id="vehicleDetailApartment">
                        —
                    </span>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="px-6 py-4 bg-[#F2F6F4] border-t border-[#E5E7EB] flex flex-col sm:flex-row items-center gap-3 rounded-b-[16px]">
                <button
                    type="button"
                    onclick="closeVehicleDetailModal()"
                    class="w-full sm:flex-1 h-[38px] bg-white border border-[#E5E7EB] hover:bg-[#F9FBFA] text-[#374151] text-[13px] font-semibold rounded-[8px] transition-colors flex items-center justify-center whitespace-nowrap cursor-pointer select-none"
                >
                    Về danh sách
                </button>
                <button
                    type="button"
                    id="vehicleDetailEditBtn"
                    onclick="editVehicleFromDetail()"
                    class="w-full sm:flex-1 h-[38px] bg-[#0E4D3C] hover:bg-[#0A3D2F] disabled:opacity-50 disabled:cursor-not-allowed text-white text-[13px] font-semibold rounded-[8px] transition-colors flex items-center justify-center whitespace-nowrap cursor-pointer select-none shadow-sm"
                >
                    Chỉnh sửa
                </button>
                <button
                    type="button"
                    id="vehicleDetailCancelBtn"
                    onclick="cancelVehicleFromDetail()"
                    class="w-full sm:flex-1 h-[38px] bg-white border border-rose-200 hover:bg-rose-50 disabled:opacity-50 disabled:cursor-not-allowed text-rose-600 text-[13px] font-semibold rounded-[8px] transition-colors flex items-center justify-center whitespace-nowrap cursor-pointer select-none"
                >
                    Hủy đăng ký
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    let activeVehicleData = null;

    function openVehicleDetailModal(idOrData) {
        const data = (typeof idOrData === 'object' && idOrData !== null) ? idOrData : (window.vehiclesMap?.[idOrData] || null);
        activeVehicleData = data;
        const modal = document.getElementById('vehicleDetailModal');
        const backdrop = document.getElementById('vehicleDetailBackdrop');
        const panel = document.getElementById('vehicleDetailPanel');
        const emptyNotice = document.getElementById('vehicleDetailEmptyNotice');
        const editBtn = document.getElementById('vehicleDetailEditBtn');
        const cancelBtn = document.getElementById('vehicleDetailCancelBtn');

        if (!modal || !backdrop || !panel) return;

        if (!data || !data.vehicleId) {
            if (emptyNotice) emptyNotice.classList.remove('hidden');
            if (editBtn) editBtn.disabled = true;
            if (cancelBtn) cancelBtn.disabled = true;
            document.getElementById('vehicleDetailSubtitle').textContent = 'Không tìm thấy dữ liệu phương tiện';
            document.getElementById('vehicleDetailPlate').textContent = '—';
            document.getElementById('vehicleDetailType').textContent = '—';
            document.getElementById('vehicleDetailApartment').textContent = '—';
        } else {
            if (emptyNotice) emptyNotice.classList.add('hidden');
            if (editBtn) editBtn.disabled = false;
            if (cancelBtn) cancelBtn.disabled = false;

            const plate = data.licensePlate || '—';
            const typeName = data.typeName || '—';
            const aptNumber = data.apartmentNumber || '—';
            const building = data.buildingName || '—';
            const floor = data.floorNumber ?? '—';

            document.getElementById('vehicleDetailSubtitle').textContent = `Biển số ${plate} · ${typeName}`;
            document.getElementById('vehicleDetailPlate').textContent = plate;
            document.getElementById('vehicleDetailType').textContent = typeName;
            document.getElementById('vehicleDetailApartment').textContent = `${building} · Tầng ${floor} · ${aptNumber}`;
        }

        window.lockBodyScroll?.(true);
        modal.classList.remove('hidden');
        requestAnimationFrame(() => {
            backdrop.classList.remove('opacity-0');
            backdrop.classList.add('opacity-100');
            panel.classList.remove('opacity-0', 'scale-95');
            panel.classList.add('opacity-100', 'scale-100');
        });
    }

    function closeVehicleDetailModal() {
        const modal = document.getElementById('vehicleDetailModal');
        const backdrop = document.getElementById('vehicleDetailBackdrop');
        const panel = document.getElementById('vehicleDetailPanel');

        if (!modal || !backdrop || !panel) return;

        backdrop.classList.remove('opacity-100');
        backdrop.classList.add('opacity-0');
        panel.classList.remove('opacity-100', 'scale-100');
        panel.classList.add('opacity-0', 'scale-95');

        setTimeout(() => {
            modal.classList.add('hidden');
            window.lockBodyScroll?.(false);
        }, 200);
    }

    function editVehicleFromDetail() {
        if (!activeVehicleData) return;
        const targetData = activeVehicleData;
        closeVehicleDetailModal();
        setTimeout(() => {
            if (typeof openEditVehicleModal === 'function') {
                openEditVehicleModal(targetData);
            }
        }, 220);
    }

    function cancelVehicleFromDetail() {
        if (!activeVehicleData) return;
        const targetData = activeVehicleData;
        closeVehicleDetailModal();
        setTimeout(() => {
            if (typeof openCancelVehicleModal === 'function') {
                openCancelVehicleModal(targetData);
            }
        }, 220);
    }
</script>
