<!-- Backdrop (Nền ngữ cảnh bất hoạt · SCR-APT-03) -->
<div
    id="drawer-backdrop"
    onclick="closeApartmentDrawer()"
    class="fixed inset-0 bg-black/40 z-40 transition-opacity duration-300 {{ isset($selectedApartment) ? 'opacity-100 pointer-events-auto' : 'opacity-0 pointer-events-none' }}"
></div>

<!-- 03 · Drawer (Slide-over Chi tiết căn hộ · 680px) -->
<aside
    id="apartment-detail-drawer"
    data-name="03 · Drawer"
    class="fixed top-0 right-0 z-50 h-full w-full max-w-[680px] bg-white shadow-2xl flex flex-col transition-transform duration-300 ease-in-out transform {{ isset($selectedApartment) ? 'translate-x-0' : 'translate-x-full' }}"
    aria-label="Chi tiết căn hộ"
>
    <!-- Drawer Header -->
    <div class="px-6 py-4 bg-[#F2F6F4] border-b border-[#E5E7EB] flex-shrink-0">
        <div class="flex items-center justify-between">
            <span class="text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">
                CHI TIẾT / DRAWER
            </span>
            <button
                type="button"
                onclick="closeApartmentDrawer()"
                class="text-[26px] leading-none text-[#6B7280] hover:text-[#111827] transition-colors cursor-pointer p-1"
                aria-label="Đóng drawer"
            >
                &times;
            </button>
        </div>
        <h2 id="drawer-title" class="text-[20px] font-bold text-[#111827] mt-1">
            Căn hộ {{ $selectedApartment->ApartmentNumber ?? '—' }}
        </h2>
        <p id="drawer-subtitle" class="text-[13px] text-[#6B7280] mt-0.5">
            @if (isset($selectedApartment))
                ApartmentId = {{ $selectedApartment->ApartmentId }} · Tầng {{ $selectedApartment->floor->FloorNumber ?? $selectedApartment->FloorId }} ({{ $selectedApartment->floor->building->BuildingName ?? '—' }}) · {{ $selectedApartment->status_label }} <span class="sr-only">{{ $selectedApartment->Status }}</span>
            @else
                —
            @endif
        </p>
    </div>

    <!-- Drawer Body (Nội dung) -->
    <div class="px-6 py-5 overflow-y-auto flex-1 space-y-5" data-name="Nội dung">
        <!-- Apartment Visual Banner -->
        <div class="rounded-[12px] overflow-hidden border border-[#E5E7EB] relative h-[135px] group">
            <img src="{{ asset('images/apartment-interior.jpg') }}" alt="Không gian căn hộ GGMB Residence" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105" />
            <div class="absolute inset-0 bg-gradient-to-t from-black/55 via-black/10 to-transparent flex items-end p-3.5">
                <span class="text-[12px] font-semibold text-white">Không gian căn hộ tiêu chuẩn · GGMB Residence</span>
            </div>
        </div>

        <!-- Nhóm trường -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4" data-name="Nhóm trường">
            <!-- Số căn · ApartmentNumber -->
            <div>
                <label class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                    Số căn · ApartmentNumber
                </label>
                <div id="drawer-apartment-number" class="h-[40px] px-3 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] text-[13.5px] font-bold text-[#111827] flex items-center">
                    {{ $selectedApartment->ApartmentNumber ?? '—' }}
                </div>
            </div>

            <!-- Mô tả · Description -->
            <div>
                <label class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                    Mô tả · Description
                </label>
                <div id="drawer-apartment-desc" class="h-[40px] px-3 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#374151] flex items-center truncate">
                    {{ $selectedApartment->Description ?? '—' }}
                </div>
            </div>
        </div>

        <!-- Cư dân · ApartmentResident → User -->
        <div data-name="Cư dân">
            <div class="text-[12px] font-semibold uppercase text-[#374151] tracking-wide mb-2">
                CƯ DÂN · ApartmentResident → User
            </div>
            <div class="border border-[#E5E7EB] rounded-[8px] overflow-hidden">
                <!-- Tiêu đề cột -->
                <div class="bg-[#F2F6F4] border-b border-[#E5E7EB] flex h-[38px] items-center text-[12px] font-semibold text-[#374151]">
                    <div class="w-[260px] min-w-[260px] px-3 border-r border-[#E5E7EB] h-full flex items-center">
                        Họ tên
                    </div>
                    <div class="w-[190px] min-w-[190px] px-3 border-r border-[#E5E7EB] h-full flex items-center">
                        Ngày vào
                    </div>
                    <div class="flex-1 px-3 h-full flex items-center">
                        Cư trú
                    </div>
                </div>

                <!-- Danh sách cư dân -->
                <div id="drawer-residents-list">
                    @if (isset($selectedApartment) && $selectedApartment->residents->isNotEmpty())
                        @foreach ($selectedApartment->residents as $res)
                            <div class="border-b last:border-b-0 border-[#E5E7EB] flex h-[44px] items-center text-[13px] text-[#374151]">
                                <div class="w-[260px] min-w-[260px] px-3 border-r border-[#E5E7EB] h-full flex items-center font-medium text-[#111827]">
                                    {{ $res->user->FullName ?? '—' }}
                                </div>
                                <div class="w-[190px] min-w-[190px] px-3 border-r border-[#E5E7EB] h-full flex items-center text-[#6B7280]">
                                    {{ $res->StartDate ? \Carbon\Carbon::parse($res->StartDate)->format('d/m/Y') : '—' }}
                                </div>
                                <div class="flex-1 px-3 h-full flex items-center">
                                    <span class="inline-block px-2 py-0.5 text-xs font-semibold rounded-[6px] {{ $res->Status === 'ACTIVE' ? 'bg-[#E4EFE9] text-[#0E4D3C]' : 'bg-gray-100 text-[#6B7280]' }}">
                                        {{ $res->Status === 'ACTIVE' ? 'Đang cư trú' : 'Đã rời đi' }}
                                        <span class="sr-only">{{ $res->Status }}</span>
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="p-4 text-center text-[13px] text-[#6B7280]">
                            Chưa có cư dân liên kết
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Xe thuộc căn hộ · Vehicle -->
        <div data-name="Xe">
            <div class="text-[12px] font-semibold uppercase text-[#374151] tracking-wide mb-2">
                XE THUỘC CĂN HỘ · Vehicle
            </div>
            <div id="drawer-vehicles-list" class="p-3 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827]">
                @if (isset($selectedApartment) && $selectedApartment->vehicles->isNotEmpty())
                    {{ $selectedApartment->vehicles->map(fn($v) => "{$v->LicensePlate} / {$v->VehicleType}")->join(' · ') }}
                @else
                    Không có phương tiện đăng ký
                @endif
            </div>
        </div>

        <!-- Chỉ số Điện / Nước -->
        <div data-name="Chỉ số">
            @php
                $drawerPeriod = null;
                $drawerMeterParts = [];
                if (isset($selectedApartment) && $selectedApartment->meterReadings->isNotEmpty()) {
                    $drawerPeriod = $selectedApartment->meterReadings->sortByDesc('BillingPeriod')->first()?->BillingPeriod;
                    $periodReadings = $drawerPeriod
                        ? $selectedApartment->meterReadings->where('BillingPeriod', $drawerPeriod)
                        : $selectedApartment->meterReadings;
                    $elec = $periodReadings->first(fn($m) => str_contains(mb_strtolower($m->feeType->Name ?? ''), 'điện'));
                    $water = $periodReadings->first(fn($m) => str_contains(mb_strtolower($m->feeType->Name ?? ''), 'nước'));
                    if ($elec) {
                        $drawerMeterParts[] = "Điện: " . (int)$elec->PreviousReading . " → " . (int)$elec->CurrentReading . " = " . (int)$elec->Consumption;
                    }
                    if ($water) {
                        $drawerMeterParts[] = "Nước: " . (int)$water->PreviousReading . " → " . (int)$water->CurrentReading . " = " . (int)$water->Consumption;
                    }
                }
            @endphp
            <div id="drawer-meter-title" class="text-[12px] font-semibold uppercase text-[#374151] tracking-wide mb-2">
                ĐIỆN / NƯỚC{{ $drawerPeriod ? " · {$drawerPeriod}" : '' }}
            </div>
            <div id="drawer-meter-readings" class="p-3 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] font-semibold">
                {{ count($drawerMeterParts) > 0 ? implode(' / ', $drawerMeterParts) : 'Chưa có chỉ số điện/nước.' }}
            </div>
        </div>

        <!-- Ghi chú nghiệp vụ · Nợ phí -->
        <div data-name="Ghi chú nghiệp vụ - Nợ phí">
            @php
                $drawerUnpaid = isset($selectedApartment)
                    ? $selectedApartment->invoices->whereIn('Status', ['UNPAID', 'OVERDUE'])
                    : collect([]);
            @endphp
            <div
                id="drawer-debt-note"
                class="p-3.5 rounded-[8px] text-[13px] font-medium border {{ $drawerUnpaid->isNotEmpty() ? 'bg-[#FEF3C7] border-[#FDE68A] text-[#92400E]' : 'bg-[#E6F5EC] border-[#C3E6CB] text-[#16734B]' }}"
            >
                @if ($drawerUnpaid->isNotEmpty())
                    @php
                        $totalDebt = $drawerUnpaid->sum('TotalAmount');
                    @endphp
                    NỢ PHÍ: {{ number_format($totalDebt, 0, ',', '.') }} đ · InvoiceId {{ $drawerUnpaid->pluck('InvoiceId')->join(', ') }} ({{ $drawerUnpaid->pluck('Status')->unique()->join(', ') }})
                @else
                    Không có nợ phí phát sinh.
                @endif
            </div>
        </div>

        <!-- Ghi chú nghiệp vụ · Audit metadata -->
        <div data-name="Ghi chú nghiệp vụ - Hệ thống">
            <div id="drawer-audit-note" class="p-3 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] text-[12px] text-[#6B7280]">
                @if (isset($selectedApartment))
                    CreatedAt: {{ $selectedApartment->CreatedAt ?? '—' }} · UpdatedAt: {{ $selectedApartment->UpdatedAt ?? '—' }} · IsDeleted: {{ $selectedApartment->IsDeleted ? 'TRUE' : 'FALSE' }}
                @else
                    —
                @endif
            </div>
        </div>
    </div>

    <!-- Drawer Footer Actions -->
    <div class="px-6 py-4 border-t border-[#E5E7EB] flex items-center justify-between bg-[#F2F6F4] flex-shrink-0">
        <button
            type="button"
            onclick="closeApartmentDrawer()"
            class="h-[38px] px-5 border border-[#E5E7EB] bg-white hover:bg-[#F9FBFA] text-[#374151] rounded-[8px] font-semibold text-[13px] transition-colors cursor-pointer flex items-center justify-center select-none"
        >
            Đóng
        </button>
        <button
            type="button"
            id="drawer-edit-btn"
            onclick="const aptId = window.currentDrawerApartmentId || {{ $selectedApartment->ApartmentId ?? 'null' }}; if(aptId) { closeApartmentDrawer(); openEditApartmentModal(aptId); }"
            class="h-[38px] px-6 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white rounded-[8px] font-semibold text-[13px] transition-colors cursor-pointer flex items-center justify-center select-none shadow-sm"
        >
            Chỉnh sửa
        </button>
    </div>
</aside>
