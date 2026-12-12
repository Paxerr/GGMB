<!-- Modal Thay Đổi Trạng Thái & Căn Hộ Cư Dân (SCR-RES-06) -->
<div
    id="statusResidentModal"
    onclick="if (event.target === this) closeStatusResidentModal()"
    class="fixed inset-0 z-[100] hidden items-center justify-center bg-[#000000]/45 backdrop-blur-xs p-4 overflow-y-auto"
    role="dialog"
    aria-modal="true"
    aria-labelledby="statusResidentModalTitle"
>
    <div
        class="relative w-full max-w-[780px] bg-white border border-[#E5E7EB] shadow-2xl rounded-[16px] overflow-hidden flex flex-col max-h-[88vh]"
        onclick="event.stopPropagation()"
    >
        <!-- Modal Header -->
        <div class="px-6 py-4 bg-[#F2F6F4] border-b border-[#E5E7EB] flex items-center justify-between shrink-0">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">CẬP NHẬT CƯ TRÚ</span>
                <h3 id="statusResidentModalTitle" class="text-[20px] font-bold text-[#111827] mt-0.5">
                    Thay đổi trạng thái cư dân
                </h3>
                <p id="statusResidentModalSubtitle" class="text-[13px] text-[#6B7280] mt-0.5">—</p>
            </div>
            <button
                type="button"
                onclick="closeStatusResidentModal()"
                class="text-[24px] leading-none text-[#6B7280] hover:text-[#111827] cursor-pointer p-1"
                aria-label="Đóng"
            >
                &times;
            </button>
        </div>

        <!-- Modal Form -->
        <form id="statusResidentForm" method="POST" action="" class="flex flex-col flex-1 min-h-0">
            @csrf
            @method('PATCH')
            <input type="hidden" name="Status" id="statusResidentExpectedStatus" value="ACTIVE">
            <input type="hidden" name="apartment_id" id="statusResidentApartmentIds" value="">

            <!-- Filter Bar -->
            <div class="px-6 py-3.5 bg-[#F8FAF8] border-b border-[#E5E7EB] grid grid-cols-1 sm:grid-cols-3 gap-3 shrink-0">
                <input
                    type="text"
                    id="statusAptSearchInput"
                    oninput="filterStatusApartmentRows()"
                    placeholder="Tìm số căn hộ (VD: 0101, 0202)..."
                    class="h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827] focus:outline-none focus:border-[#0E4D3C]"
                />

                <select
                    id="statusAptBuildingFilter"
                    onchange="filterStatusApartmentRows()"
                    class="h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] cursor-pointer"
                >
                    <option value="">Tất cả tòa nhà</option>
                    @php
                        $statusBuildings = isset($buildings) && count($buildings) > 0
                            ? $buildings
                            : collect($apartments ?? [])->map(fn($a) => $a->floor?->building)->filter()->unique('BuildingId')->values();
                    @endphp
                    @foreach ($statusBuildings as $bld)
                        <option value="{{ $bld->BuildingId }}">{{ $bld->BuildingName }}</option>
                    @endforeach
                </select>

                <select
                    id="statusAptStateFilter"
                    onchange="filterStatusApartmentRows()"
                    class="h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] cursor-pointer"
                >
                    <option value="">Tất cả phòng</option>
                    <option value="ACTIVE">Đang ở</option>
                    <option value="NONE">Chưa ở</option>
                </select>
            </div>

            <!-- Table List -->
            <div class="overflow-y-auto flex-1">
                <table class="w-full text-left border-collapse">
                    <thead class="sticky top-0 bg-[#F2F6F4] border-b border-[#E5E7EB] text-[12px] font-semibold text-[#374151] z-10">
                        <tr>
                            <th class="py-2.5 px-4">Số căn</th>
                            <th class="py-2.5 px-4">Tòa · Tầng</th>
                            <th class="py-2.5 px-4">Diện tích</th>
                            <th class="py-2.5 px-4">Cư trú</th>
                            <th class="py-2.5 px-4 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody id="statusApartmentTableBody" class="divide-y divide-[#E5E7EB] text-[13px] text-[#374151]">
                        @foreach (($apartments ?? []) as $apt)
                            @if (! in_array($apt->Status, ['SUSPENDED', 'INACTIVE'], true))
                                @php
                                    $bldId = $apt->floor?->BuildingId ?? '';
                                    $bldName = $apt->floor?->building?->BuildingName ?? '—';
                                    $floorNum = $apt->floor?->FloorNumber ?? '—';
                                @endphp
                                <tr
                                    class="status-apt-row hover:bg-[#F8FAF8] transition-colors"
                                    data-apt-id="{{ $apt->ApartmentId }}"
                                    data-apt-number="{{ $apt->ApartmentNumber }}"
                                    data-building-id="{{ $bldId }}"
                                    data-selected="0"
                                >
                                    <td class="py-2.5 px-4 font-bold text-[#111827] font-mono">{{ $apt->ApartmentNumber }}</td>
                                    <td class="py-2.5 px-4 text-[#6B7280]">{{ $bldName }} · Tầng {{ $floorNum }}</td>
                                    <td class="py-2.5 px-4 font-mono text-[#6B7280]">{{ number_format((float) $apt->Area, 1) }} m²</td>
                                    <td class="py-2.5 px-4 status-apt-badge-cell">
                                        <span class="inline-block px-2 py-0.5 rounded-[6px] text-[11.5px] font-semibold bg-gray-100 text-[#6B7280]">Chưa ở</span>
                                    </td>
                                    <td class="py-2.5 px-4 text-right">
                                        <button
                                            type="button"
                                            onclick="toggleResidentStatusApartment({{ $apt->ApartmentId }})"
                                            class="status-apt-toggle-btn h-[30px] px-3 rounded-[6px] text-[12px] font-semibold transition-colors cursor-pointer bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white"
                                        >
                                            Vào ở
                                        </button>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
                <div id="statusAptEmptyState" class="hidden py-10 text-center text-[13px] text-[#6B7280]">
                    Không tìm thấy căn hộ nào phù hợp với bộ lọc.
                </div>
            </div>

            <!-- Live Summary Bar -->
            <div class="px-6 py-2.5 bg-[#F8FAF8] border-t border-[#E5E7EB] flex flex-wrap items-center justify-between gap-2 text-[12.5px] shrink-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <span id="statusSummaryText" class="text-[#374151] font-medium">Chưa chọn căn hộ nào</span>
                    <span id="statusSummaryBadge" class="inline-flex items-center px-2 py-0.5 rounded-[6px] text-[11.5px] font-semibold bg-gray-100 text-[#6B7280]">
                        Đã rời đi (INACTIVE)
                    </span>
                </div>
                <button
                    type="button"
                    id="statusClearAllBtn"
                    onclick="clearAllStatusApartments()"
                    class="text-[12px] font-semibold text-rose-700 hover:underline cursor-pointer"
                >
                    Ngưng ở tất cả
                </button>
            </div>

            <!-- Modal Footer Actions -->
            <div class="px-6 py-4 bg-[#F2F6F4] border-t border-[#E5E7EB] flex items-center justify-between rounded-b-[16px] shrink-0">
                <button
                    type="button"
                    onclick="closeStatusResidentModal()"
                    class="h-[38px] px-5 border border-[#E5E7EB] bg-white hover:bg-[#F9FBFA] text-[#374151] rounded-[8px] font-semibold text-[13px] transition-colors cursor-pointer flex items-center justify-center select-none"
                >
                    Đóng / Hủy
                </button>
                <button
                    type="submit"
                    class="h-[38px] px-6 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white rounded-[8px] font-semibold text-[13px] transition-colors cursor-pointer flex items-center justify-center select-none shadow-sm"
                >
                    Xác nhận
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    let statusSelectedApartmentIds = [];

    function openStatusResidentModal(idOrData) {
        const residentData = (typeof idOrData === 'object' && idOrData !== null) ? idOrData : (window.residentsMap?.[idOrData] || {});
        const modal = document.getElementById('statusResidentModal');
        const form = document.getElementById('statusResidentForm');
        const subtitle = document.getElementById('statusResidentModalSubtitle');

        if (!modal || !form) return;

        form.action = '/residents/' + residentData.userId + '/status';

        const isCurrentlyActive = residentData.residenceStatus === 'ACTIVE';
        subtitle.textContent = (residentData.fullName || 'Cư dân') + ' · Căn hộ ' + (residentData.apartmentNumber || '—') + ' · ' + (isCurrentlyActive ? 'Đang cư trú' : 'Đã rời đi');

        const rawIds = residentData.apartmentIds ?? residentData.apartmentId ?? '';
        statusSelectedApartmentIds = Array.isArray(rawIds)
            ? rawIds.map(v => Number(v)).filter(Boolean)
            : String(rawIds).split(',').map(s => Number(s.trim())).filter(Boolean);

        const searchInput = document.getElementById('statusAptSearchInput');
        const bldFilter = document.getElementById('statusAptBuildingFilter');
        const stateFilter = document.getElementById('statusAptStateFilter');
        if (searchInput) searchInput.value = '';
        if (bldFilter) bldFilter.value = '';
        if (stateFilter) stateFilter.value = '';

        syncStatusApartmentUI();
        filterStatusApartmentRows();

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function toggleResidentStatusApartment(aptId) {
        const id = Number(aptId);
        const idx = statusSelectedApartmentIds.indexOf(id);
        if (idx >= 0) {
            statusSelectedApartmentIds.splice(idx, 1);
        } else {
            statusSelectedApartmentIds.push(id);
        }
        syncStatusApartmentUI();
        filterStatusApartmentRows();
    }

    function clearAllStatusApartments() {
        statusSelectedApartmentIds = [];
        syncStatusApartmentUI();
        filterStatusApartmentRows();
    }

    function syncStatusApartmentUI() {
        const rows = document.querySelectorAll('.status-apt-row');
        const selectedNumbers = [];

        rows.forEach(row => {
            const aptId = Number(row.dataset.aptId);
            const isSelected = statusSelectedApartmentIds.includes(aptId);
            row.dataset.selected = isSelected ? '1' : '0';

            const badgeCell = row.querySelector('.status-apt-badge-cell');
            const btn = row.querySelector('.status-apt-toggle-btn');

            if (isSelected) {
                selectedNumbers.push(row.dataset.aptNumber || ('#' + aptId));
                row.classList.add('bg-[#E4EFE9]/40');
                if (badgeCell) {
                    badgeCell.innerHTML = '<span class="inline-block px-2 py-0.5 rounded-[6px] text-[11.5px] font-semibold bg-[#E4EFE9] text-[#0E4D3C]">Đang ở</span>';
                }
                if (btn) {
                    btn.textContent = 'Ngưng ở';
                    btn.className = 'status-apt-toggle-btn h-[30px] px-3 rounded-[6px] text-[12px] font-semibold transition-colors cursor-pointer bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200';
                }
            } else {
                row.classList.remove('bg-[#E4EFE9]/40');
                if (badgeCell) {
                    badgeCell.innerHTML = '<span class="inline-block px-2 py-0.5 rounded-[6px] text-[11.5px] font-semibold bg-gray-100 text-[#6B7280]">Chưa ở</span>';
                }
                if (btn) {
                    btn.textContent = 'Vào ở';
                    btn.className = 'status-apt-toggle-btn h-[30px] px-3 rounded-[6px] text-[12px] font-semibold transition-colors cursor-pointer bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white';
                }
            }
        });

        const expectedInput = document.getElementById('statusResidentExpectedStatus');
        const idsInput = document.getElementById('statusResidentApartmentIds');
        const summaryText = document.getElementById('statusSummaryText');
        const summaryBadge = document.getElementById('statusSummaryBadge');
        const clearBtn = document.getElementById('statusClearAllBtn');

        const hasAny = statusSelectedApartmentIds.length > 0;
        if (expectedInput) expectedInput.value = hasAny ? 'ACTIVE' : 'INACTIVE';
        if (idsInput) idsInput.value = statusSelectedApartmentIds.join(',');

        if (summaryText) {
            summaryText.textContent = hasAny
                ? `Đã chọn ${selectedNumbers.length} căn: ${selectedNumbers.join(', ')}`
                : 'Chưa chọn căn hộ nào';
        }
        if (summaryBadge) {
            if (hasAny) {
                summaryBadge.textContent = 'Đang cư trú (ACTIVE)';
                summaryBadge.className = 'inline-flex items-center px-2 py-0.5 rounded-[6px] text-[11.5px] font-semibold bg-[#E4EFE9] text-[#0E4D3C]';
            } else {
                summaryBadge.textContent = 'Đã rời đi (INACTIVE)';
                summaryBadge.className = 'inline-flex items-center px-2 py-0.5 rounded-[6px] text-[11.5px] font-semibold bg-gray-100 text-[#6B7280]';
            }
        }
        if (clearBtn) {
            clearBtn.classList.toggle('hidden', !hasAny);
        }
    }

    function filterStatusApartmentRows() {
        const search = (document.getElementById('statusAptSearchInput')?.value || '').trim().toLowerCase();
        const bld = document.getElementById('statusAptBuildingFilter')?.value || '';
        const state = document.getElementById('statusAptStateFilter')?.value || '';
        const rows = document.querySelectorAll('.status-apt-row');
        const emptyEl = document.getElementById('statusAptEmptyState');

        let visibleCount = 0;
        rows.forEach(row => {
            const num = (row.dataset.aptNumber || '').toLowerCase();
            const rowBld = row.dataset.buildingId || '';
            const isSelected = row.dataset.selected === '1';

            const matchSearch = !search || num.includes(search);
            const matchBld = !bld || rowBld === bld;
            const matchState = !state || (state === 'ACTIVE' && isSelected) || (state === 'NONE' && !isSelected);

            const visible = matchSearch && matchBld && matchState;
            row.classList.toggle('hidden', !visible);
            if (visible) visibleCount++;
        });

        if (emptyEl) {
            emptyEl.classList.toggle('hidden', visibleCount > 0);
        }
    }

    function closeStatusResidentModal() {
        const modal = document.getElementById('statusResidentModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }
</script>
