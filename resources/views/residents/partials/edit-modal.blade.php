<!-- Modal Popup: Chỉnh sửa thông tin cư dân (SCR-RES-04 · 688px) -->
<div
    id="editResidentModal"
    onclick="if (event.target === this) closeEditResidentModal()"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 backdrop-blur-xs p-4 overflow-y-auto"
    aria-labelledby="editResidentModalTitle"
    role="dialog"
    aria-modal="true"
>
    <!-- Modal Card Container -->
    <div
        class="relative w-full max-w-[688px] bg-white border border-[#E5E7EB] shadow-2xl rounded-[16px] overflow-hidden transition-all my-8"
        onclick="event.stopPropagation()"
    >
        <!-- Modal Header -->
        <div class="px-6 py-4 bg-[#F2F6F4] border-b border-[#E5E7EB]">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">
                    CHỈNH SỬA / POPUP
                </span>
                <button
                    type="button"
                    onclick="closeEditResidentModal()"
                    class="text-[24px] leading-none text-[#6B7280] hover:text-[#111827] transition-colors cursor-pointer p-1"
                    aria-label="Đóng"
                >
                    &times;
                </button>
            </div>
            <h2 id="editResidentModalTitle" class="text-[20px] font-bold text-[#111827] mt-1">
                Chỉnh sửa thông tin cư dân
            </h2>
            <p id="editResidentModalSubtitle" class="text-[13px] text-[#6B7280] mt-0.5">
                Cập nhật hồ sơ cá nhân và căn hộ cư trú.
            </p>
        </div>

        <!-- Form Body -->
        <form id="editResidentForm" action="#" method="POST">
            @csrf
            @method('PUT')

            <div class="px-6 py-5 space-y-4 max-h-[calc(85vh-150px)] overflow-y-auto">
                <!-- Hàng 1: Họ và tên & Mật khẩu mới -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="edit_resident_full_name" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Họ và tên <span class="text-rose-600">*</span>
                        </label>
                        <input
                            type="text"
                            id="edit_resident_full_name"
                            name="full_name"
                            required
                            maxlength="100"
                            class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                        />
                    </div>
                    <div>
                        <label for="edit_resident_password" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Mật khẩu mới (bỏ trống nếu giữ nguyên)
                        </label>
                        <input
                            type="password"
                            id="edit_resident_password"
                            name="password"
                            minlength="6"
                            placeholder="••••••••"
                            class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                        />
                    </div>
                </div>

                <!-- Hàng 2: Điện thoại & Email -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="edit_resident_phone" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Điện thoại
                        </label>
                        <input
                            type="tel"
                            id="edit_resident_phone"
                            name="phone"
                            maxlength="20"
                            class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                        />
                    </div>
                    <div>
                        <label for="edit_resident_email" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Email
                        </label>
                        <input
                            type="email"
                            id="edit_resident_email"
                            name="email"
                            maxlength="255"
                            class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                        />
                    </div>
                </div>

                <!-- Hàng 3: Căn cước & Căn hộ -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="edit_resident_citizen_id" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Căn cước
                        </label>
                        <input
                            type="text"
                            id="edit_resident_citizen_id"
                            name="citizen_id"
                            maxlength="20"
                            class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                        />
                    </div>
                    <div>
                        <label for="edit_resident_apartment_id" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Căn hộ cư trú
                        </label>
                        <div class="relative">
                            <select
                                id="edit_resident_apartment_id"
                                name="apartment_id"
                                class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] appearance-none focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C] cursor-pointer"
                            >
                                <option value="">-- Giữ nguyên căn hộ hiện tại --</option>
                                @foreach ($apartments as $apt)
                                    @if (! in_array($apt->Status, ['SUSPENDED', 'INACTIVE'], true))
                                        <option value="{{ $apt->ApartmentId }}">
                                            {{ $apt->floor?->building?->BuildingName ?? '—' }} · Căn {{ $apt->ApartmentNumber }} (Tầng {{ $apt->floor?->FloorNumber ?? $apt->FloorId }})
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-[#6B7280]">
                                ▾
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="px-6 py-4 bg-[#F2F6F4] border-t border-[#E5E7EB] flex items-center justify-between">
                <button
                    type="button"
                    onclick="closeEditResidentModal()"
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

<script>
    function openEditResidentModal(userId) {
        const data = window.residentsMap?.[userId];
        if (!data) return;

        const form = document.getElementById('editResidentForm');
        if (form) form.action = `/residents/${data.userId}`;

        const subtitle = document.getElementById('editResidentModalSubtitle');
        if (subtitle) {
            subtitle.textContent = `${data.fullName} · Tài khoản: ${data.userName || '—'}`;
        }

        document.getElementById('edit_resident_full_name').value = data.fullName || '';
        document.getElementById('edit_resident_password').value = '';
        document.getElementById('edit_resident_phone').value = data.phone || '';
        document.getElementById('edit_resident_email').value = (data.email && data.email !== 'Chưa cập nhật') ? data.email : '';
        document.getElementById('edit_resident_citizen_id').value = data.citizenId || '';
        document.getElementById('edit_resident_apartment_id').value = data.apartmentId ? String(data.apartmentId) : '';

        const modal = document.getElementById('editResidentModal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => document.getElementById('edit_resident_full_name')?.focus(), 50);
        }
    }

    function closeEditResidentModal() {
        const modal = document.getElementById('editResidentModal');
        if (!modal) return;
        modal.classList.remove('flex');
        modal.classList.add('hidden');
    }
</script>
