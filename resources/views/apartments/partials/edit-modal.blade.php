<!-- Drawer: Chỉnh sửa căn hộ (13 · SCR-APT-05 · Sát lề phải 688px) -->
<div
    id="editApartmentModal"
    onclick="if (event.target === this) closeEditApartmentModal()"
    class="{{ ($errors->any() && old('_method') === 'PUT' && old('_form') === 'edit_apartment') || isset($editApartment) ? 'flex' : 'hidden' }} fixed inset-0 z-50 justify-end bg-[#000000]/40 backdrop-blur-xs p-0 overflow-hidden"
    aria-labelledby="editModalApartmentTitle"
    role="dialog"
    aria-modal="true"
    data-name="13 · SCR-APT-05 · Chỉnh sửa căn hộ"
>
    <!-- Drawer Container (Sát lề phải, cao full màn hình) -->
    <div
        class="relative w-full max-w-[688px] h-full bg-white border-l border-[#E5E7EB] shadow-2xl flex flex-col overflow-hidden transition-all"
        onclick="event.stopPropagation()"
        data-name="03 · Drawer"
    >
        <!-- Drawer Header -->
        <div class="px-6 py-4 bg-[#F2F6F4] border-b border-[#E5E7EB] flex-shrink-0">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">
                    CHỈNH SỬA / DRAWER
                </span>
                <button
                    type="button"
                    onclick="closeEditApartmentModal()"
                    class="text-[24px] leading-none text-[#6B7280] hover:text-[#111827] transition-colors cursor-pointer p-1"
                    aria-label="Đóng"
                >
                    &times;
                </button>
            </div>
            <h2 id="editModalApartmentTitle" class="text-[20px] font-bold text-[#111827] mt-1">
                Chỉnh sửa căn hộ {{ isset($editApartment) ? $editApartment->ApartmentNumber : '—' }}
            </h2>
            <p id="editModalApartmentSubtitle" class="text-[13px] text-[#6B7280] mt-0.5">
                @if (isset($editApartment))
                    ApartmentId = {{ $editApartment->ApartmentId }} · Tầng {{ $editApartment->floor->FloorNumber ?? $editApartment->FloorId }} · {{ $editApartment->status_label }}
                @else
                    —
                @endif
            </p>
        </div>

        <!-- Form Body -->
        <form
            action="{{ isset($editApartment) ? route('apartments.update', $editApartment->ApartmentId) : '#' }}"
            method="POST"
            id="editApartmentForm"
            class="flex flex-col flex-1 min-h-0"
        >
            @csrf
            @method('PUT')
            <input type="hidden" name="_form" value="edit_apartment">

            <div class="px-6 py-5 space-y-4 flex-1 overflow-y-auto" data-name="Nội dung">
                <!-- Số căn hộ & Diện tích -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="editModalApartmentNumber" class="block text-[12px] font-semibold text-[#334b5d] mb-1.5">
                            Số căn hộ · ApartmentNumber <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="text"
                            id="editModalApartmentNumber"
                            name="ApartmentNumber"
                            value="{{ old('_form') === 'edit_apartment' ? old('ApartmentNumber') : (isset($editApartment) ? $editApartment->ApartmentNumber : '') }}"
                            required
                            maxlength="20"
                            placeholder="Nhập tối đa 20 ký tự"
                            class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] placeholder:text-[#9CA3AF] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C] transition-colors"
                        >
                        @if ($errors->has('ApartmentNumber') && old('_form') === 'edit_apartment')
                            <p class="text-xs text-red-600 mt-1">{{ $errors->first('ApartmentNumber') }}</p>
                        @endif
                    </div>

                    <div>
                        <label for="editModalArea" class="block text-[12px] font-semibold text-[#334b5d] mb-1.5">
                            Diện tích · m²
                        </label>
                        <input
                            type="number"
                            step="0.1"
                            min="1"
                            max="2000"
                            id="editModalArea"
                            name="Area"
                            value="{{ old('_form') === 'edit_apartment' ? old('Area') : (isset($editApartment) ? $editApartment->Area : '') }}"
                            placeholder="VD: 68.5"
                            class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] placeholder:text-[#9CA3AF] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C] transition-colors"
                        >
                    </div>
                </div>

                <!-- Trạng thái · Status * -->
                <div>
                    <label for="editModalStatus" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                        Trạng thái · Status <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <select
                            id="editModalStatus"
                            name="Status"
                            required
                            class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] appearance-none focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C] cursor-pointer"
                        >
                            <option value="OCCUPIED" {{ old('Status', isset($editApartment) ? $editApartment->Status : 'OCCUPIED') === 'OCCUPIED' ? 'selected' : '' }}>Đang ở (OCCUPIED)</option>
                            <option value="VACANT" {{ old('Status', isset($editApartment) ? $editApartment->Status : 'OCCUPIED') === 'VACANT' ? 'selected' : '' }}>Trống (VACANT)</option>
                            <option value="SUSPENDED" {{ old('Status', isset($editApartment) ? $editApartment->Status : 'OCCUPIED') === 'SUSPENDED' ? 'selected' : '' }}>Ngừng hoạt động (SUSPENDED)</option>
                        </select>
                    </div>
                    @if ($errors->has('Status') && old('_form') === 'edit_apartment')
                        <p class="text-xs text-red-600 mt-1">{{ $errors->first('Status') }}</p>
                    @endif
                </div>

                <!-- CƯ DÂN · ApartmentResident → User -->
                <div data-name="Cư dân">
                    <div class="text-[12px] font-semibold uppercase text-[#334b5d] tracking-wide mb-2">
                        CƯ DÂN · ApartmentResident → User
                    </div>
                    <div class="border border-[#d9e4ec] rounded-[8px] overflow-hidden">
                        <div class="bg-[#e4edf3] border-b border-[#d9e4ec] flex h-[38px] items-center text-[12px] font-semibold text-[#334b5d]">
                            <div class="w-[200px] min-w-[200px] px-3 border-r border-[#d9e4ec] h-full flex items-center">
                                Họ tên
                            </div>
                            <div class="w-[150px] min-w-[150px] px-3 border-r border-[#d9e4ec] h-full flex items-center">
                                Ngày vào
                            </div>
                            <div class="w-[130px] min-w-[130px] px-3 border-r border-[#d9e4ec] h-full flex items-center">
                                Cư trú
                            </div>
                            <div class="flex-1 px-3 h-full flex items-center">
                                Thao tác
                            </div>
                        </div>

                        <div id="editModalResidentsList">
                            @php $activeEditResidents = isset($editApartment) ? $editApartment->residents->where('Status', 'ACTIVE') : collect(); @endphp
                            @if ($activeEditResidents->isNotEmpty())
                                @foreach ($activeEditResidents as $res)
                                    <div class="border-b last:border-b-0 border-[#d9e4ec] flex h-[44px] items-center text-[13px] text-[#334b5d]">
                                        <div class="w-[200px] min-w-[200px] px-3 border-r border-[#d9e4ec] h-full flex items-center font-medium">
                                            {{ $res->user->FullName ?? '—' }}
                                        </div>
                                        <div class="w-[150px] min-w-[150px] px-3 border-r border-[#d9e4ec] h-full flex items-center">
                                            {{ $res->StartDate ? \Carbon\Carbon::parse($res->StartDate)->format('d/m/Y') : '—' }}
                                        </div>
                                        <div class="w-[130px] min-w-[130px] px-3 border-r border-[#d9e4ec] h-full flex items-center">
                                            <span class="inline-block px-2 py-0.5 text-xs font-semibold rounded-[4px] bg-[#e6f5ec] text-[#16734b]">
                                                Đang cư trú
                                            </span>
                                        </div>
                                        <div class="flex-1 px-3 h-full flex items-center">
                                            <button
                                                type="button"
                                                onclick="removeApartmentResident({{ $editApartment->ApartmentId }}, {{ $res->ApartmentResidentId }}, this)"
                                                class="text-xs text-[#c53030] hover:underline font-semibold cursor-pointer"
                                            >
                                                Khai trừ
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div class="p-3 text-center text-[13px] text-[#52697c]">
                                    Chưa có cư dân liên kết
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Thêm cư dân nhanh vào căn hộ -->
                    <div class="mt-3">
                        <label for="editModalAddResident" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Thêm cư dân vào căn hộ (tùy chọn)
                        </label>
                        <select
                            id="editModalAddResident"
                            name="AddResidentUserId"
                            onchange="if (this.value) { const st = document.getElementById('editModalStatus'); if (st && st.value === 'VACANT') { st.value = 'OCCUPIED'; } }"
                            class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C] cursor-pointer"
                        >
                            <option value="">— Không thêm cư dân mới —</option>
                            @foreach ($availableResidents ?? [] as $resUser)
                                <option value="{{ $resUser->UserId }}">
                                    {{ $resUser->FullName }}{{ $resUser->Phone ? ' · ' . $resUser->Phone : '' }}
                                </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-[11.5px] text-[#6B7280]">
                            Khi chọn thêm cư dân cho căn hộ trống, trạng thái sẽ tự động chuyển sang <strong>Đang ở (OCCUPIED)</strong>.
                        </p>
                    </div>
                </div>

                <!-- XE THUỘC CĂN HỘ · Vehicle -->
                <div data-name="Xe">
                    <div class="text-[12px] font-semibold uppercase text-[#334b5d] tracking-wide mb-2">
                        XE THUỘC CĂN HỘ · Vehicle
                    </div>
                    <div class="border border-[#d9e4ec] rounded-[8px] overflow-hidden">
                        <div class="bg-[#e4edf3] border-b border-[#d9e4ec] flex h-[38px] items-center text-[12px] font-semibold text-[#334b5d]">
                            <div class="w-[200px] min-w-[200px] px-3 border-r border-[#d9e4ec] h-full flex items-center">
                                Biển số xe
                            </div>
                            <div class="w-[150px] min-w-[150px] px-3 border-r border-[#d9e4ec] h-full flex items-center">
                                Ngày đăng ký
                            </div>
                            <div class="w-[130px] min-w-[130px] px-3 border-r border-[#d9e4ec] h-full flex items-center">
                                Loại xe
                            </div>
                            <div class="flex-1 px-3 h-full flex items-center">
                                Thao tác
                            </div>
                        </div>

                        <div id="editModalVehiclesList">
                            @if (isset($editApartment) && $editApartment->vehicles->isNotEmpty())
                                @foreach ($editApartment->vehicles as $v)
                                    <div class="border-b last:border-b-0 border-[#d9e4ec] flex h-[44px] items-center text-[13px] text-[#334b5d]">
                                        <div class="w-[200px] min-w-[200px] px-3 border-r border-[#d9e4ec] h-full flex items-center font-medium">
                                            {{ $v->LicensePlate }}
                                        </div>
                                        <div class="w-[150px] min-w-[150px] px-3 border-r border-[#d9e4ec] h-full flex items-center">
                                            {{ $v->CreatedAt ? \Carbon\Carbon::parse($v->CreatedAt)->format('d/m/Y') : '—' }}
                                        </div>
                                        <div class="w-[130px] min-w-[130px] px-3 border-r border-[#d9e4ec] h-full flex items-center">
                                            {{ $v->type_label }}
                                        </div>
                                        <div class="flex-1 px-3 h-full flex items-center">
                                            <button
                                                type="button"
                                                onclick="removeApartmentVehicle({{ $editApartment->ApartmentId }}, {{ $v->VehicleId }}, this)"
                                                class="text-xs text-[#c53030] hover:underline font-semibold cursor-pointer"
                                            >
                                                Khai trừ
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div class="p-3 text-center text-[13px] text-[#52697c]">
                                    Không có phương tiện đăng ký
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Mô tả · Description -->
                <div>
                    <label for="editModalDescription" class="block text-[12px] font-semibold text-[#334b5d] mb-1.5">
                        Mô tả · Description
                    </label>
                    <textarea
                        id="editModalDescription"
                        name="Description"
                        rows="3"
                        maxlength="500"
                        placeholder="Nhập mô tả, có thể để trống"
                        class="w-full p-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] placeholder:text-[#9CA3AF] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C] transition-colors resize-y"
                    >{{ old('_form') === 'edit_apartment' ? old('Description') : (isset($editApartment) ? $editApartment->Description : '') }}</textarea>
                    @if ($errors->has('Description') && old('_form') === 'edit_apartment')
                        <p class="text-xs text-red-600 mt-1">{{ $errors->first('Description') }}</p>
                    @endif
                </div>
            </div>

            <!-- Modal Footer Actions -->
            <div class="h-[68px] px-6 border-t border-[#E5E7EB] flex items-center justify-between bg-white rounded-b-[16px] flex-shrink-0">
                <button
                    type="button"
                    onclick="closeEditApartmentModal()"
                    class="px-4 h-[40px] border border-[#E5E7EB] bg-white hover:bg-[#F9FBFA] text-[#374151] rounded-[8px] font-medium text-[13.5px] transition-colors cursor-pointer flex items-center justify-center select-none"
                >
                    Đóng / Hủy
                </button>
                <button
                    type="submit"
                    class="px-5 h-[40px] bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white rounded-[8px] font-semibold text-[13.5px] transition-colors cursor-pointer flex items-center justify-center select-none shadow-sm"
                >
                    Lưu thay đổi
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function escapeEditAptHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function openEditApartmentModal(apartmentId) {
        const data = window.apartmentsMap ? window.apartmentsMap[apartmentId] : null;
        if (!data) return;

        const form = document.getElementById('editApartmentForm');
        if (form) {
            form.setAttribute('action', `/apartments/${apartmentId}`);
        }

        const title = document.getElementById('editModalApartmentTitle');
        if (title) title.textContent = `Chỉnh sửa căn hộ ${data.ApartmentNumber}`;

        const subtitle = document.getElementById('editModalApartmentSubtitle');
        if (subtitle) subtitle.textContent = `ApartmentId = ${data.ApartmentId} · Tầng ${data.FloorNumber} (${data.BuildingName}) · ${data.StatusLabel}`;

        const aptInput = document.getElementById('editModalApartmentNumber');
        if (aptInput) aptInput.value = data.ApartmentNumber;

        const areaInput = document.getElementById('editModalArea');
        if (areaInput) {
            areaInput.value = (data.Area !== null && data.Area !== undefined && data.Area !== '') ? data.Area : '';
        }

        const normalizedStatus = data.Status === 'AVAILABLE'
            ? 'VACANT'
            : (data.Status === 'INACTIVE' ? 'SUSPENDED' : data.Status);
        const statusSelect = document.getElementById('editModalStatus');
        if (statusSelect) statusSelect.value = normalizedStatus;

        const descTextarea = document.getElementById('editModalDescription');
        if (descTextarea) descTextarea.value = data.Description || '';

        const activeUserIds = new Set(
            (data.residents || [])
                .filter(r => r.status === 'ACTIVE' && r.userId)
                .map(r => String(r.userId))
        );
        const addResidentSelect = document.getElementById('editModalAddResident');
        if (addResidentSelect) {
            addResidentSelect.value = '';
            Array.from(addResidentSelect.options).forEach(opt => {
                if (!opt.value) return;
                const exists = activeUserIds.has(String(opt.value));
                opt.hidden = exists;
                opt.disabled = exists;
            });
        }

        const resList = document.getElementById('editModalResidentsList');
        if (resList) {
            const activeResidents = (data.residents || []).filter(r => r.status === 'ACTIVE');
            if (activeResidents.length > 0) {
                resList.innerHTML = activeResidents.map(r => `
                    <div class="border-b last:border-b-0 border-[#d9e4ec] flex h-[44px] items-center text-[13px] text-[#334b5d]">
                        <div class="w-[200px] min-w-[200px] px-3 border-r border-[#d9e4ec] h-full flex items-center font-medium">
                            ${escapeEditAptHtml(r.name || '—')}
                        </div>
                        <div class="w-[150px] min-w-[150px] px-3 border-r border-[#d9e4ec] h-full flex items-center">
                            ${escapeEditAptHtml(r.startDate || '—')}
                        </div>
                        <div class="w-[130px] min-w-[130px] px-3 border-r border-[#d9e4ec] h-full flex items-center">
                            <span class="inline-block px-2 py-0.5 text-xs font-semibold rounded-[4px] bg-[#e6f5ec] text-[#16734b]">
                                Đang cư trú
                            </span>
                        </div>
                        <div class="flex-1 px-3 h-full flex items-center">
                            <button type="button" onclick="removeApartmentResident(${apartmentId}, ${Number(r.id)}, this)" class="text-xs text-[#c53030] hover:underline font-semibold cursor-pointer">
                                Khai trừ
                            </button>
                        </div>
                    </div>
                `).join('');
            } else {
                resList.innerHTML = `
                    <div class="p-3 text-center text-[13px] text-[#52697c]">
                        Chưa có cư dân liên kết
                    </div>
                `;
            }
        }

        const vehList = document.getElementById('editModalVehiclesList');
        if (vehList) {
            if (data.vehicles && data.vehicles.length > 0) {
                vehList.innerHTML = data.vehicles.map(v => `
                    <div class="border-b last:border-b-0 border-[#d9e4ec] flex h-[44px] items-center text-[13px] text-[#334b5d]">
                        <div class="w-[200px] min-w-[200px] px-3 border-r border-[#d9e4ec] h-full flex items-center font-medium">
                            ${escapeEditAptHtml(v.plate)}
                        </div>
                        <div class="w-[150px] min-w-[150px] px-3 border-r border-[#d9e4ec] h-full flex items-center">
                            ${escapeEditAptHtml(v.createdAt || '—')}
                        </div>
                        <div class="w-[130px] min-w-[130px] px-3 border-r border-[#d9e4ec] h-full flex items-center">
                            ${escapeEditAptHtml(v.typeLabel || v.type)}
                        </div>
                        <div class="flex-1 px-3 h-full flex items-center">
                            <button type="button" onclick="removeApartmentVehicle(${apartmentId}, ${Number(v.id)}, this)" class="text-xs text-[#c53030] hover:underline font-semibold cursor-pointer">
                                Khai trừ
                            </button>
                        </div>
                    </div>
                `).join('');
            } else {
                vehList.innerHTML = `
                    <div class="p-3 text-center text-[13px] text-[#52697c]">
                        Không có phương tiện đăng ký
                    </div>
                `;
            }
        }

        const modal = document.getElementById('editApartmentModal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => aptInput && aptInput.focus(), 50);
        }
    }

    function closeEditApartmentModal() {
        const modal = document.getElementById('editApartmentModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    function openApartmentDetachConfirm(title, message) {
        return new Promise((resolve) => {
            let modal = document.getElementById('apartmentDetachConfirmModal');
            if (!modal) {
                modal = document.createElement('div');
                modal.id = 'apartmentDetachConfirmModal';
                modal.className = 'fixed inset-0 z-[120] hidden items-center justify-center bg-black/45 backdrop-blur-xs p-4';
                modal.innerHTML = `
                    <div class="w-full max-w-[420px] bg-white border border-[#E5E7EB] rounded-[16px] shadow-2xl overflow-hidden" onclick="event.stopPropagation()">
                        <div class="px-5 py-4 bg-[#F2F6F4] border-b border-[#E5E7EB] flex items-center justify-between">
                            <h3 id="apartmentDetachConfirmTitle" class="text-[16px] font-bold text-[#111827]">Xác nhận thao tác</h3>
                            <button type="button" id="apartmentDetachConfirmClose" class="text-[22px] leading-none text-[#6B7280] hover:text-[#111827] cursor-pointer">&times;</button>
                        </div>
                        <div class="p-5 text-[13.5px] text-[#374151]" id="apartmentDetachConfirmMessage"></div>
                        <div class="px-5 py-3.5 bg-[#F8FAF8] border-t border-[#E5E7EB] flex items-center justify-end gap-2.5">
                            <button type="button" id="apartmentDetachConfirmCancel" class="h-[36px] px-4 rounded-[8px] border border-[#E5E7EB] bg-white hover:bg-[#F3F4F6] text-[13px] font-semibold text-[#374151] cursor-pointer">Hủy</button>
                            <button type="button" id="apartmentDetachConfirmOk" class="h-[36px] px-4 rounded-[8px] bg-rose-600 hover:bg-rose-700 text-white text-[13px] font-semibold cursor-pointer">Xác nhận</button>
                        </div>
                    </div>
                `;
                document.body.appendChild(modal);
            }

            document.getElementById('apartmentDetachConfirmTitle').textContent = title;
            document.getElementById('apartmentDetachConfirmMessage').textContent = message;

            const cleanup = (result) => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                resolve(result);
            };

            document.getElementById('apartmentDetachConfirmOk').onclick = () => cleanup(true);
            document.getElementById('apartmentDetachConfirmCancel').onclick = () => cleanup(false);
            document.getElementById('apartmentDetachConfirmClose').onclick = () => cleanup(false);
            modal.onclick = (e) => { if (e.target === modal) cleanup(false); };

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        });
    }

    async function removeApartmentResident(apartmentId, residentId, btn) {
        const ok = await openApartmentDetachConfirm('Xác nhận khai trừ cư dân', 'Bạn có chắc chắn muốn khai trừ cư dân này khỏi căn hộ?');
        if (!ok) return;
        await executeApartmentDetach(`/apartments/${apartmentId}/residents/${residentId}`, btn, 'editModalResidentsList', 'Chưa có cư dân liên kết');
    }

    async function removeApartmentVehicle(apartmentId, vehicleId, btn) {
        const ok = await openApartmentDetachConfirm('Xác nhận khai trừ phương tiện', 'Bạn có chắc chắn muốn khai trừ phương tiện này khỏi căn hộ?');
        if (!ok) return;
        await executeApartmentDetach(`/apartments/${apartmentId}/vehicles/${vehicleId}`, btn, 'editModalVehiclesList', 'Không có phương tiện đăng ký');
    }

    async function executeApartmentDetach(url, btn, listContainerId, emptyText) {
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Đang xử lý...';
        }
        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch(url, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                if (window.showToast) window.showToast(data.message || 'Thao tác không thành công.', 'error');
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = 'Khai trừ';
                }
                return;
            }

            if (window.showToast) window.showToast(data.message || 'Đã khai trừ thành công!', 'success');

            const row = btn?.closest('.flex.h-\\[44px\\]');
            const container = document.getElementById(listContainerId);
            if (row) row.remove();
            if (container && container.children.length === 0) {
                container.innerHTML = `<div class="p-3 text-center text-[13px] text-[#52697c]">${emptyText}</div>`;
            }

            if (typeof window.refreshPageContent === 'function') {
                await window.refreshPageContent();
            }
        } catch (err) {
            if (window.showToast) window.showToast('Lỗi kết nối máy chủ.', 'error');
            if (btn) {
                btn.disabled = false;
                btn.textContent = 'Khai trừ';
            }
        }
    }
</script>
