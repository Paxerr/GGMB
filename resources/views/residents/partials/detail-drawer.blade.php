<!-- Modal Popup: Chi tiết cư dân (SCR-RES-02 · 688px) -->
<div
    id="residentDetailDrawer"
    onclick="if (event.target === this) closeResidentDetailDrawer()"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 backdrop-blur-xs p-4 overflow-y-auto"
    aria-labelledby="slide-over-title"
    role="dialog"
    aria-modal="true"
>
    <!-- Modal Card Container -->
    <div
        id="drawerPanel"
        class="relative w-full max-w-[688px] bg-white border border-[#E5E7EB] shadow-2xl rounded-[16px] overflow-hidden transition-all my-8"
        onclick="event.stopPropagation()"
    >
        <!-- Header -->
        <div class="px-6 py-4 bg-[#F2F6F4] border-b border-[#E5E7EB] flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">
                    CHI TIẾT / POPUP
                </span>
                <h2 class="text-[20px] leading-[26px] font-bold text-[#111827] mt-0.5" id="slide-over-title">
                    Hồ sơ cư dân
                </h2>
                <p class="text-[13px] leading-[18px] text-[#6B7280] mt-0.5" id="drawerSubtitle">
                    Thông tin tài khoản cư dân và quan hệ cư trú
                </p>
            </div>
            <button
                type="button"
                onclick="closeResidentDetailDrawer()"
                class="text-[24px] leading-none text-[#6B7280] hover:text-[#111827] transition-colors cursor-pointer p-1"
                aria-label="Đóng"
            >
                &times;
            </button>
        </div>

        <!-- Body -->
        <div class="p-6 space-y-5 max-h-[calc(85vh-150px)] overflow-y-auto overscroll-contain">
            <!-- Thông tin định danh -->
            <div class="bg-[#F8FAF8] border border-[#E5E7EB] p-4 rounded-[12px]">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-full bg-[#0E4D3C] text-white flex items-center justify-center text-lg font-bold shrink-0" id="drawerAvatar">
                        --
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 class="text-[16px] font-bold text-[#111827] truncate" id="drawerFullName">
                            Đang tải…
                        </h3>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1 text-[12px] text-[#6B7280]">
                            <span>Mã cư dân: <strong class="font-mono text-[#111827]" id="drawerUserId">--</strong></span>
                        </div>
                    </div>
                    <div id="drawerStatusBadge">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-[6px] text-[12px] font-semibold bg-[#E4EFE9] text-[#0E4D3C]">
                            Đang cư trú
                        </span>
                    </div>
                </div>
            </div>

            <!-- Chi tiết liên hệ & giấy tờ -->
            <div>
                <h4 class="text-[12px] font-bold text-[#374151] uppercase tracking-wider mb-3 pb-1.5 border-b border-[#E5E7EB]">
                    Thông tin liên hệ &amp; Giấy tờ
                </h4>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-3 text-[13.5px]">
                    <div class="p-3 bg-[#F8FAF8] rounded-[8px] border border-[#E5E7EB]/70">
                        <dt class="text-[11.5px] font-medium text-[#6B7280]">Số CCCD / CMND</dt>
                        <dd class="font-semibold text-[#111827] mt-0.5 font-mono" id="drawerCitizenId">—</dd>
                    </div>
                    <div class="p-3 bg-[#F8FAF8] rounded-[8px] border border-[#E5E7EB]/70">
                        <dt class="text-[11.5px] font-medium text-[#6B7280]">Số điện thoại</dt>
                        <dd class="font-semibold text-[#111827] mt-0.5 font-mono" id="drawerPhone">—</dd>
                    </div>
                    <div class="p-3 bg-[#F8FAF8] rounded-[8px] border border-[#E5E7EB]/70">
                        <dt class="text-[11.5px] font-medium text-[#6B7280]">Tên tài khoản</dt>
                        <dd class="font-semibold text-[#111827] mt-0.5 font-mono" id="drawerUserName">—</dd>
                    </div>
                    <div class="p-3 bg-[#F8FAF8] rounded-[8px] border border-[#E5E7EB]/70">
                        <dt class="text-[11.5px] font-medium text-[#6B7280]">Địa chỉ Email</dt>
                        <dd class="font-medium text-[#111827] mt-0.5 truncate" id="drawerEmail">—</dd>
                    </div>
                </dl>
            </div>

            <!-- Quan hệ cư trú & Căn hộ -->
            <div>
                <h4 class="text-[12px] font-bold text-[#374151] uppercase tracking-wider mb-3 pb-1.5 border-b border-[#E5E7EB]">
                    Thông tin căn hộ &amp; Cư trú
                </h4>
                <div class="bg-white border border-[#E5E7EB] p-4 rounded-[12px] space-y-2.5 text-[13.5px]">
                    <div class="flex items-center justify-between">
                        <span class="text-[#6B7280]">Căn hộ</span>
                        <span class="text-[15px] font-bold text-[#0E4D3C]" id="drawerApartment">—</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-[#6B7280]">Tòa nhà / Tầng</span>
                        <span class="font-medium text-[#111827]" id="drawerLocation">—</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-[#6B7280]">Ngày bắt đầu cư trú</span>
                        <span class="font-medium text-[#111827]" id="drawerStartDate">—</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-[#6B7280]">Ngày kết thúc</span>
                        <span class="font-medium text-[#6B7280]" id="drawerEndDate">Chưa kết thúc</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="px-6 py-4 bg-[#F2F6F4] border-t border-[#E5E7EB] flex flex-wrap items-center justify-between gap-2">
            <button
                type="button"
                onclick="closeResidentDetailDrawer()"
                class="h-[38px] px-4 bg-white border border-[#E5E7EB] hover:bg-[#F9FBFA] text-[#374151] text-[13px] font-semibold rounded-[8px] transition-colors cursor-pointer"
            >
                Đóng
            </button>
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    onclick="const d = window.currentResidentData; closeResidentDetailDrawer(); if (d) openStatusResidentModal(d);"
                    class="h-[38px] px-4 bg-white border border-[#E5E7EB] hover:bg-[#F9FBFA] text-[#374151] text-[13px] font-semibold rounded-[8px] transition-colors cursor-pointer"
                >
                    Đổi trạng thái
                </button>
                <button
                    type="button"
                    onclick="const d = window.currentResidentData; closeResidentDetailDrawer(); if (d?.userId) openEditResidentModal(d.userId);"
                    class="h-[38px] px-5 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-[13px] font-semibold rounded-[8px] transition-colors cursor-pointer shadow-sm"
                >
                    Chỉnh sửa
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    function openResidentDetailDrawer(idOrData) {
        document.documentElement.style.overflow = 'hidden';
        document.body.style.overflow = 'hidden';
        const drawerEl = document.getElementById('residentDetailDrawer');
        if (drawerEl && drawerEl.parentElement !== document.body) {
            document.body.appendChild(drawerEl);
        }
        const residentData = (typeof idOrData === 'object' && idOrData !== null)
            ? idOrData
            : (window.residentsMap?.[idOrData] || null);
        if (!residentData || !residentData.userId) return;

        window.currentResidentData = residentData;
        const modal = document.getElementById('residentDetailDrawer');
        if (!modal) return;

        document.getElementById('drawerFullName').textContent = residentData.fullName || '—';
        document.getElementById('drawerUserId').textContent = residentData.userId || '—';
        document.getElementById('drawerUserName').textContent = residentData.userName || '—';
        document.getElementById('drawerCitizenId').textContent = residentData.citizenId || '—';
        document.getElementById('drawerPhone').textContent = residentData.phone || '—';
        document.getElementById('drawerEmail').textContent = residentData.email || 'Chưa cập nhật';
        document.getElementById('drawerApartment').textContent = residentData.apartmentNumber && residentData.apartmentNumber !== '—'
            ? `Căn ${residentData.apartmentNumber}`
            : 'Chưa gán căn hộ';
        document.getElementById('drawerLocation').textContent =
            (residentData.buildingName && residentData.buildingName !== '—')
                ? `${residentData.buildingName} · Tầng ${residentData.floorNumber || '—'}`
                : '—';
        document.getElementById('drawerStartDate').textContent = residentData.startDate || '—';
        document.getElementById('drawerEndDate').textContent = residentData.endDate || 'Chưa kết thúc';

        const nameParts = (residentData.fullName || '').trim().split(/\s+/).filter(Boolean);
        const initials = nameParts.length > 1
            ? (Array.from(nameParts[0])[0] + Array.from(nameParts[nameParts.length - 1])[0]).toUpperCase()
            : (residentData.fullName ? Array.from(residentData.fullName).slice(0, 2).join('').toUpperCase() : '--');
        document.getElementById('drawerAvatar').textContent = initials;

        const isCurrent = residentData.residenceStatus === 'ACTIVE';
        const badgeContainer = document.getElementById('drawerStatusBadge');
        badgeContainer.innerHTML = isCurrent
            ? '<span class="inline-flex items-center px-2.5 py-0.5 rounded-[6px] text-[12px] font-semibold bg-[#E4EFE9] text-[#0E4D3C]">Đang cư trú</span>'
            : '<span class="inline-flex items-center px-2.5 py-0.5 rounded-[6px] text-[12px] font-semibold bg-gray-100 text-[#6B7280]">Đã rời đi</span>';

        modal.classList.remove('hidden');
        modal.classList.add('flex');

        const url = new URL(window.location.href);
        url.searchParams.set('selected_id', residentData.userId);
        window.history.replaceState({}, '', url);
    }

    function closeResidentDetailDrawer() {
        document.documentElement.style.overflow = '';
        document.body.style.overflow = '';
        const modal = document.getElementById('residentDetailDrawer');
        if (!modal) return;
        modal.classList.remove('flex');
        modal.classList.add('hidden');

        const url = new URL(window.location.href);
        if (url.searchParams.has('selected_id')) {
            url.searchParams.delete('selected_id');
            window.history.replaceState({}, '', url);
        }
    }
</script>
