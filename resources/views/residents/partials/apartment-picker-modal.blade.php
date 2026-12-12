<!-- Modal Chọn Căn Hộ Chuyên Biệt (Apartment Picker) -->
<div
    id="apartmentPickerModal"
    onclick="if (event.target === this) closeApartmentPickerModal()"
    class="fixed inset-0 z-[110] hidden items-center justify-center bg-[#000000]/45 backdrop-blur-xs p-4 overflow-y-auto"
    role="dialog"
    aria-modal="true"
    aria-labelledby="apartmentPickerTitle"
>
    <div
        class="relative w-full max-w-[780px] bg-white border border-[#E5E7EB] shadow-2xl rounded-[16px] overflow-hidden flex flex-col max-h-[88vh]"
        onclick="event.stopPropagation()"
    >
        <!-- Header -->
        <div class="px-6 py-4 bg-[#F2F6F4] border-b border-[#E5E7EB] flex items-center justify-between shrink-0">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">CHỌN CĂN HỘ CƯ TRÚ</span>
                <h3 id="apartmentPickerTitle" class="text-[19px] font-bold text-[#111827] mt-0.5">
                    Tìm và chọn căn hộ
                </h3>
            </div>
            <button
                type="button"
                onclick="closeApartmentPickerModal()"
                class="text-[24px] leading-none text-[#6B7280] hover:text-[#111827] cursor-pointer p-1"
                aria-label="Đóng"
            >
                &times;
            </button>
        </div>

        <!-- Filter Bar bên trong Picker -->
        <div class="px-6 py-3.5 bg-[#F8FAF8] border-b border-[#E5E7EB] grid grid-cols-1 sm:grid-cols-3 gap-3 shrink-0">
            <input
                type="text"
                id="pickerSearchInput"
                oninput="filterApartmentPickerRows()"
                placeholder="Tìm số căn hộ (VD: 0101, B02)..."
                class="h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827] focus:outline-none focus:border-[#0E4D3C]"
            />

            <select
                id="pickerBuildingFilter"
                onchange="filterApartmentPickerRows()"
                class="h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] cursor-pointer"
            >
                <option value="">Tất cả tòa nhà</option>
                @php
                    $pickerBuildings = isset($buildings) && count($buildings) > 0
                        ? $buildings
                        : collect($apartments ?? [])->map(fn($a) => $a->floor?->building)->filter()->unique('BuildingId')->values();
                @endphp
                @foreach ($pickerBuildings as $bld)
                    <option value="{{ $bld->BuildingId }}">{{ $bld->BuildingName }}</option>
                @endforeach
            </select>

            <select
                id="pickerStatusFilter"
                onchange="filterApartmentPickerRows()"
                class="h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] cursor-pointer"
            >
                <option value="">Tất cả trạng thái</option>
                <option value="VACANT">Trống (VACANT)</option>
                <option value="OCCUPIED">Đang ở (OCCUPIED)</option>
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
                        <th class="py-2.5 px-4">Trạng thái</th>
                        <th class="py-2.5 px-4 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody id="apartmentPickerTableBody" class="divide-y divide-[#E5E7EB] text-[13px] text-[#374151]">
                    @foreach ($apartments as $apt)
                        @if (! in_array($apt->Status, ['SUSPENDED', 'INACTIVE'], true))
                            @php
                                $bldId = $apt->floor?->BuildingId ?? '';
                                $bldName = $apt->floor?->building?->BuildingName ?? '—';
                                $flNum = $apt->floor?->FloorNumber ?? $apt->FloorId;
                                $isOccupied = $apt->Status === 'OCCUPIED';
                                $statusText = $isOccupied ? 'Đang ở' : 'Trống';
                                $statusVal = $isOccupied ? 'OCCUPIED' : 'VACANT';
                                $displayText = "{$apt->ApartmentNumber} · {$bldName} · Tầng {$flNum}";
                            @endphp
                            <tr
                                class="picker-apt-row hover:bg-[#F9FBFA] transition-colors"
                                data-number="{{ strtolower($apt->ApartmentNumber) }}"
                                data-building-id="{{ $bldId }}"
                                data-status="{{ $statusVal }}"
                            >
                                <td class="py-2.5 px-4 font-mono font-bold text-[#111827]">{{ $apt->ApartmentNumber }}</td>
                                <td class="py-2.5 px-4 text-[#4B5563]">{{ $bldName }} · Tầng {{ $flNum }}</td>
                                <td class="py-2.5 px-4 font-mono text-[#0E4D3C]">{{ $apt->Area ? number_format((float) $apt->Area, 1) . ' m²' : '—' }}</td>
                                <td class="py-2.5 px-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $isOccupied ? 'bg-[#E4EFE9] text-[#0E4D3C]' : 'bg-amber-50 text-amber-800' }}">
                                        {{ $statusText }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-4 text-right">
                                    <button
                                        type="button"
                                        onclick="selectApartmentFromPicker('{{ $apt->ApartmentId }}', '{{ addslashes($displayText) }}')"
                                        class="px-3 py-1.5 rounded-[7px] bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-[12px] font-semibold transition-colors cursor-pointer"
                                    >
                                        Chọn
                                    </button>
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
            <div id="pickerEmptyState" class="hidden p-8 text-center text-[13px] text-[#6B7280]">
                Không tìm thấy căn hộ phù hợp.
            </div>
        </div>

        <!-- Footer -->
        <div class="px-6 py-3.5 bg-[#F8FAF8] border-t border-[#E5E7EB] flex items-center justify-between shrink-0">
            <button
                type="button"
                onclick="clearApartmentFromPicker()"
                class="text-[12.5px] font-semibold text-[#6B7280] hover:text-rose-600 transition-colors cursor-pointer"
            >
                Bỏ chọn / Giữ nguyên căn hộ hiện tại
            </button>
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    id="pickerConfirmMultiBtn"
                    onclick="confirmMultiApartmentPicker()"
                    class="hidden h-[36px] px-4 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-[13px] font-semibold rounded-[8px] transition-colors cursor-pointer"
                >
                    Xác nhận chọn (0)
                </button>
                <button
                    type="button"
                    onclick="closeApartmentPickerModal()"
                    class="h-[36px] px-4 bg-white border border-[#E5E7EB] hover:bg-[#F3F4F6] text-[#374151] text-[13px] font-semibold rounded-[8px] transition-colors cursor-pointer"
                >
                    Đóng
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    window.activeApartmentPickerTarget = { inputId: null, displayId: null, defaultLabel: '', multiple: false, selected: {} };

    function syncMultiPickerUI() {
        const { multiple, selected } = window.activeApartmentPickerTarget;
        const confirmBtn = document.getElementById('pickerConfirmMultiBtn');
        if (confirmBtn) {
            confirmBtn.classList.toggle('hidden', !multiple);
            confirmBtn.textContent = `Xác nhận chọn (${Object.keys(selected).length})`;
        }
        document.querySelectorAll('.picker-apt-row').forEach(row => {
            const btn = row.querySelector('button');
            const onclickAttr = (btn ? btn.getAttribute('onclick') : null) || row.getAttribute('onclick') || '';
            const m = onclickAttr.match(/selectApartmentFromPicker\('?(\d+)'?/);
            const id = m ? m[1] : null;
            const isSelected = multiple && id && Boolean(selected[id]);
            row.classList.toggle('bg-[#E4EFE9]', isSelected);

            if (btn) {
                btn.textContent = isSelected ? 'Hủy' : 'Chọn';
                btn.classList.toggle('bg-[#0E4D3C]', !isSelected);
                btn.classList.toggle('hover:bg-[#0A3D2F]', !isSelected);
                btn.classList.toggle('text-white', !isSelected);
                btn.classList.toggle('bg-rose-50', isSelected);
                btn.classList.toggle('hover:bg-rose-100', isSelected);
                btn.classList.toggle('text-rose-700', isSelected);
                btn.classList.toggle('border', isSelected);
                btn.classList.toggle('border-rose-200', isSelected);
            }
        });
    }

    window.openApartmentPickerModal = function(inputId, displayId, defaultLabel, options = {}) {
        const multiple = Boolean(options && options.multiple);
        const selected = {};
        if (multiple && inputId) {
            const existingVal = document.getElementById(inputId)?.value || '';
            existingVal.split(',').map(s => s.trim()).filter(Boolean).forEach(id => {
                const btn = document.querySelector(`.picker-apt-row button[onclick*="selectApartmentFromPicker('${id}'"]`);
                const m = btn ? (btn.getAttribute('onclick') || '').match(/selectApartmentFromPicker\('?\d+'?,\s*'([^']*)'/) : null;
                selected[id] = m ? m[1] : `Căn #${id}`;
            });
        }

        window.activeApartmentPickerTarget = {
            inputId: inputId,
            displayId: displayId,
            defaultLabel: defaultLabel || '-- Chọn căn hộ --',
            multiple: multiple,
            selected: selected
        };

        const modal = document.getElementById('apartmentPickerModal');
        const search = document.getElementById('pickerSearchInput');
        if (search) search.value = '';
        if (typeof window.filterApartmentPickerRows === 'function') {
            window.filterApartmentPickerRows();
        }
        syncMultiPickerUI();

        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            if (search) setTimeout(() => search.focus(), 60);
        }
    };

    window.closeApartmentPickerModal = function() {
        const modal = document.getElementById('apartmentPickerModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    };

    window.confirmMultiApartmentPicker = function() {
        const { inputId, displayId, defaultLabel, selected } = window.activeApartmentPickerTarget;
        const ids = Object.keys(selected);
        const labels = Object.values(selected);
        const inputEl = inputId ? document.getElementById(inputId) : null;
        const displayEl = displayId ? document.getElementById(displayId) : null;

        if (inputEl) {
            inputEl.value = ids.join(',');
            inputEl.dispatchEvent(new Event('change', { bubbles: true }));
        }
        if (displayEl) {
            const shortLabels = labels.map(l => l.split('·')[0].trim());
            const text = shortLabels.length > 0 ? shortLabels.join(', ') : defaultLabel;
            if (displayEl.tagName === 'INPUT' || displayEl.tagName === 'TEXTAREA') {
                displayEl.value = text;
            } else if (shortLabels.length > 0) {
                const maxBadges = 2;
                const visible = shortLabels.slice(0, maxBadges);
                const extraCount = shortLabels.length - maxBadges;
                let html = visible
                    .map(code => `<span class="inline-flex items-center px-2 py-0.5 rounded-[6px] text-[11.5px] font-semibold bg-[#E4EFE9] text-[#0E4D3C] mr-1">${code}</span>`)
                    .join('');
                if (extraCount > 0) {
                    html += `<span class="inline-flex items-center px-2 py-0.5 rounded-[6px] text-[11.5px] font-semibold bg-[#F3F4F6] text-[#374151]" title="${shortLabels.join(', ')}">+${extraCount}</span>`;
                }
                displayEl.innerHTML = html;
                displayEl.classList.add('flex', 'items-center', 'overflow-hidden', 'whitespace-nowrap');
                displayEl.classList.remove('flex-wrap', 'py-1');
            } else {
                displayEl.textContent = defaultLabel;
            }
            displayEl.classList.toggle('text-[#9CA3AF]', shortLabels.length === 0);
            displayEl.classList.toggle('text-[#111827]', shortLabels.length > 0);
            displayEl.classList.toggle('font-semibold', shortLabels.length > 0);
        }
        window.closeApartmentPickerModal();
    };

    window.selectApartmentFromPicker = function(apartmentId, displayText) {
        const target = window.activeApartmentPickerTarget;
        if (target.multiple) {
            const key = String(apartmentId);
            if (target.selected[key]) {
                delete target.selected[key];
            } else {
                target.selected[key] = displayText;
            }
            syncMultiPickerUI();
            return;
        }

        const { inputId, displayId } = target;
        const inputEl = inputId ? document.getElementById(inputId) : null;
        const displayEl = displayId ? document.getElementById(displayId) : null;

        if (inputEl) {
            inputEl.value = apartmentId;
            inputEl.dispatchEvent(new Event('change', { bubbles: true }));
        }
        if (displayEl) {
            if (displayEl.tagName === 'INPUT' || displayEl.tagName === 'TEXTAREA') {
                displayEl.value = displayText;
            } else {
                displayEl.textContent = displayText;
            }
            displayEl.classList.remove('text-[#9CA3AF]');
            displayEl.classList.add('text-[#111827]', 'font-semibold');
        }
        window.closeApartmentPickerModal();
    };

    window.clearApartmentFromPicker = function() {
        const { inputId, displayId, defaultLabel } = window.activeApartmentPickerTarget;
        const inputEl = inputId ? document.getElementById(inputId) : null;
        const displayEl = displayId ? document.getElementById(displayId) : null;

        if (inputEl) {
            inputEl.value = '';
            inputEl.dispatchEvent(new Event('change', { bubbles: true }));
        }
        if (displayEl) {
            displayEl.textContent = defaultLabel;
            displayEl.classList.remove('font-semibold', 'text-[#111827]');
            displayEl.classList.add('text-[#9CA3AF]');
        }
        window.closeApartmentPickerModal();
    };

    window.filterApartmentPickerRows = function() {
        const kw = (document.getElementById('pickerSearchInput')?.value || '').trim().toLowerCase();
        const bld = document.getElementById('pickerBuildingFilter')?.value || '';
        const st = document.getElementById('pickerStatusFilter')?.value || '';
        const rows = document.querySelectorAll('#apartmentPickerTableBody .picker-apt-row');
        let visibleCount = 0;

        rows.forEach(row => {
            const matchKw = !kw || (row.dataset.number || '').includes(kw);
            const matchBld = !bld || row.dataset.buildingId === bld;
            const matchSt = !st || row.dataset.status === st;
            const show = matchKw && matchBld && matchSt;
            row.style.display = show ? '' : 'none';
            if (show) visibleCount++;
        });

        const emptyEl = document.getElementById('pickerEmptyState');
        if (emptyEl) {
            emptyEl.classList.toggle('hidden', visibleCount > 0);
        }
    };
</script>

