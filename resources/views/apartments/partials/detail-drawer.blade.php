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
    <div class="px-6 py-5 overflow-y-auto overscroll-contain flex-1 space-y-5" data-name="Nội dung">
        <!-- Nhóm trường -->
        <div class="space-y-4" data-name="Nhóm trường">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Số căn · ApartmentNumber -->
                <div>
                    <label class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                        Số căn · ApartmentNumber
                    </label>
                    <div id="drawer-apartment-number" class="h-[40px] px-3.5 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] text-[13.5px] font-bold text-[#111827] flex items-center">
                        {{ $selectedApartment->ApartmentNumber ?? '—' }}
                    </div>
                </div>

                <!-- Diện tích · Area -->
                <div>
                    <label class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                        Diện tích · m²
                    </label>
                    <div id="drawer-apartment-area" class="h-[40px] px-3.5 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] text-[13.5px] font-semibold text-[#0E4D3C] flex items-center">
                        {{ isset($selectedApartment) && $selectedApartment->Area ? number_format((float) $selectedApartment->Area, 1) . ' m²' : '—' }}
                    </div>
                </div>
            </div>

            <!-- Mô tả · Description (Riêng 1 dòng, hiển thị đầy đủ) -->
            <div>
                <label class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                    Mô tả · Description
                </label>
                <div id="drawer-apartment-desc" class="min-h-[42px] px-3.5 py-2.5 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] text-[13.5px] leading-relaxed text-[#374151]">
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
                    @if (isset($selectedApartment) && $selectedApartment->residents->where('Status', 'ACTIVE')->isNotEmpty())
                        @foreach ($selectedApartment->residents->where('Status', 'ACTIVE') as $res)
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
            @php
                $drawerVehicleTypes = \App\Models\FeeType::vehicleTypeLabels();
            @endphp
            <div id="drawer-vehicles-list" class="border border-[#E5E7EB] rounded-[8px] overflow-hidden bg-white">
                @if (isset($selectedApartment) && $selectedApartment->vehicles->isNotEmpty())
                    <div class="bg-[#F8FAF8] border-b border-[#E5E7EB] flex h-[38px] items-center text-[12px] font-semibold text-[#6B7280]">
                        <div class="w-[220px] min-w-[180px] px-3 border-r border-[#E5E7EB] h-full flex items-center">Biển số</div>
                        <div class="flex-1 px-3 h-full flex items-center">Loại phương tiện</div>
                    </div>
                    @foreach ($selectedApartment->vehicles as $veh)
                        @php
                            $vehLabel = $drawerVehicleTypes[$veh->VehicleType ?? ''] ?? match ($veh->VehicleType ?? '') {
                                'CAR' => 'Ô tô',
                                'MOTORBIKE' => 'Xe máy',
                                'ELECTRIC_BIKE' => 'Xe máy điện',
                                'BICYCLE' => 'Xe đạp',
                                default => $veh->VehicleType ?? '—',
                            };
                        @endphp
                        <div class="border-b last:border-b-0 border-[#E5E7EB] flex h-[42px] items-center text-[13px] text-[#374151]">
                            <div class="w-[220px] min-w-[180px] px-3 border-r border-[#E5E7EB] h-full flex items-center font-mono font-semibold text-[#111827]">
                                {{ $veh->LicensePlate }}
                            </div>
                            <div class="flex-1 px-3 h-full flex items-center">
                                <span class="inline-block px-2 py-0.5 text-xs font-semibold rounded-[6px] bg-[#E4EFE9] text-[#0E4D3C]">
                                    {{ $vehLabel }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                @else
                    <div class="p-4 text-center text-[13px] text-[#6B7280]">
                        Không có phương tiện đăng ký
                    </div>
                @endif
            </div>
        </div>

        <!-- Chỉ số Điện / Nước -->
        <div data-name="Chỉ số">
            @php
                $drawerPeriod = null;
                $drawerMeterParts = [];
                if (isset($selectedApartment) && $selectedApartment->meterReadings->isNotEmpty()) {
                    $drawerPeriod = $selectedApartment->meterReadings
                        ->sortByDesc(fn ($m) => \App\Services\ApartmentService::billingPeriodSortKey($m->BillingPeriod))
                        ->first()?->BillingPeriod;
                    $periodReadings = $drawerPeriod
                        ? $selectedApartment->meterReadings->where('BillingPeriod', $drawerPeriod)
                        : $selectedApartment->meterReadings;
                    $elec = $periodReadings->first(fn($m) => strtoupper((string) ($m->feeType->Code ?? '')) === 'ELECTRIC' || str_contains(mb_strtolower($m->feeType->Name ?? ''), 'điện'));
                    $water = $periodReadings->first(fn($m) => strtoupper((string) ($m->feeType->Code ?? '')) === 'WATER' || str_contains(mb_strtolower($m->feeType->Name ?? ''), 'nước'));
                    if ($elec) {
                        $drawerMeterParts[] = "Điện: " . (int)$elec->PreviousReading . " → " . (int)$elec->CurrentReading . " = " . (int)$elec->Consumption;
                    }
                    if ($water) {
                        $drawerMeterParts[] = "Nước: " . (int)$water->PreviousReading . " → " . (int)$water->CurrentReading . " = " . (int)$water->Consumption;
                    }
                }
            @endphp
            <div id="drawer-meter-title" class="text-[12px] font-semibold uppercase text-[#374151] tracking-wide mb-2">
                ĐIỆN / NƯỚC{{ $drawerPeriod ? " · Kỳ {$drawerPeriod}" : '' }}
            </div>
            <div id="drawer-meter-readings">
                @if (isset($elec) || isset($water))
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @if (isset($elec) && $elec)
                            <div class="p-3 bg-white border border-[#E5E7EB] rounded-[8px]">
                                <div class="flex items-center justify-between text-[12px] mb-1.5">
                                    <span class="font-semibold text-[#0E4D3C]">Điện (kWh)</span>
                                    <span class="font-mono font-bold text-[#0E4D3C]">+{{ (int) $elec->Consumption }} kWh</span>
                                </div>
                                <div class="text-[12.5px] text-[#6B7280] font-mono">
                                    Cũ: <span class="text-[#111827] font-medium">{{ (int) $elec->PreviousReading }}</span>
                                    · Mới: <span class="text-[#111827] font-medium">{{ (int) $elec->CurrentReading }}</span>
                                </div>
                            </div>
                        @endif
                        @if (isset($water) && $water)
                            <div class="p-3 bg-white border border-[#E5E7EB] rounded-[8px]">
                                <div class="flex items-center justify-between text-[12px] mb-1.5">
                                    <span class="font-semibold text-sky-700">Nước (m³)</span>
                                    <span class="font-mono font-bold text-sky-700">+{{ (int) $water->Consumption }} m³</span>
                                </div>
                                <div class="text-[12.5px] text-[#6B7280] font-mono">
                                    Cũ: <span class="text-[#111827] font-medium">{{ (int) $water->PreviousReading }}</span>
                                    · Mới: <span class="text-[#111827] font-medium">{{ (int) $water->CurrentReading }}</span>
                                </div>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="p-4 border border-[#E5E7EB] rounded-[8px] bg-white text-center text-[13px] text-[#6B7280]">
                        Chưa có chỉ số điện/nước.
                    </div>
                @endif
            </div>
        </div>

        <!-- Ghi chú nghiệp vụ · Nợ phí -->
        <div data-name="Ghi chú nghiệp vụ - Nợ phí">
            @php
                $drawerUnpaid = isset($selectedApartment)
                    ? $selectedApartment->invoices->whereIn('Status', ['PENDING', 'UNPAID', 'OVERDUE', 'RECONCILING'])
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
