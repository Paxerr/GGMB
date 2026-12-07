@extends('layouts.portal', [
    'title' => 'Ghi điện nước · GGMB',
    'portalType' => 'tech',
    'activeTab' => 'utilities'
])

@section('content')
@php
    $activeUnit = $unit ?? 'kWh';
    $activeIsWater = $isWater ?? false;
    $locationLabel = ($selectedBuilding?->BuildingName ?? 'Tất cả tòa nhà')
        . ($selectedFloor ? ' · Tầng ' . $selectedFloor->FloorNumber : '');
@endphp
<div class="space-y-6" id="techUtilitiesRoot" data-unit="{{ $activeUnit }}">
    <!-- Subtitle & Page Heading -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="text-[12.5px] font-semibold text-[#6B7280] mb-1 flex items-center gap-1.5">
                <span>Cổng kỹ thuật</span>
                <span>/</span>
                <span class="text-[#111827]">{{ $selectedBuilding?->BuildingName ?? 'Toàn khu' }}</span>
            </div>
            <h1 class="text-[26px] font-bold text-[#111827] tracking-tight">
                Ghi điện nước
            </h1>
            <p class="mt-1 text-[13.5px] text-[#6B7280]">
                Chọn loại đồng hồ <strong>Điện (kWh)</strong> hoặc <strong>Nước (m³)</strong> để nhập chỉ số hiện trường cho các căn hộ theo kỳ thanh toán.
            </p>
        </div>

        <!-- Live Counter Pill -->
        <div class="bg-white border border-[#E5E7EB] rounded-[12px] px-4 py-2.5 shadow-2xs flex items-center gap-3 self-start sm:self-auto">
            <div class="text-[12.5px] text-[#6B7280]">
                Tiến độ nhập: <strong id="meterProgressText" class="text-[#0E4D3C] font-mono">0 / {{ count($apartments) }}</strong> căn
            </div>
            <div class="w-24 h-2 bg-gray-100 rounded-full overflow-hidden">
                <div id="meterProgressBar" class="h-full bg-[#0E4D3C] transition-all duration-300 rounded-full" style="width: 0%;"></div>
            </div>
        </div>
    </div>

    <!-- Utility Switcher (Điện / Nước) & Location Filter Bar -->
    <div class="bg-white border border-[#E5E7EB] rounded-[16px] p-4 shadow-2xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <!-- Segmented Tabs: Điện vs Nước -->
        <div class="inline-flex items-center p-1 bg-[#F3F4F6] rounded-[12px] gap-1 self-start">
            @foreach ($utilityFeeTypes ?? [] as $ft)
                @php
                    $ftIsWater = str_contains(strtolower($ft->Name), 'nước') || str_contains(strtoupper($ft->Code), 'WATER') || str_contains(strtoupper($ft->Code), 'NUOC');
                    $ftActive = isset($feeType) && $feeType->FeeTypeId === $ft->FeeTypeId;
                    $ftUnit = $ftIsWater ? 'm³' : 'kWh';
                    $switchUrl = route('tech.utilities', array_filter([
                        'fee_type_id' => $ft->FeeTypeId,
                        'building_id' => $selectedBuilding?->BuildingId,
                        'floor_id' => $selectedFloor?->FloorId,
                    ]));
                @endphp
                <a
                    href="{{ $switchUrl }}"
                    onclick="if (window.switchTechUtilityFilter) { event.preventDefault(); window.switchTechUtilityFilter('{{ $switchUrl }}'); }"
                    class="px-4 py-2 rounded-[9px] text-[13.5px] font-semibold flex items-center gap-2 transition-all {{ $ftActive ? ($ftIsWater ? 'bg-white text-sky-700 shadow-xs' : 'bg-white text-[#0E4D3C] shadow-xs') : 'text-[#4B5563] hover:text-[#111827]' }}"
                >
                    @if ($ftIsWater)
                        <svg class="w-4 h-4 {{ $ftActive ? 'text-sky-600' : 'text-[#6B7280]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 2.69l5.66 5.66a8 8 0 11-11.31 0z" />
                        </svg>
                    @else
                        <svg class="w-4 h-4 {{ $ftActive ? 'text-amber-500' : 'text-[#6B7280]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    @endif
                    <span>Ghi {{ $ft->Name }}</span>
                    <span class="text-[11px] font-mono px-1.5 py-0.5 rounded {{ $ftActive ? ($ftIsWater ? 'bg-sky-50 text-sky-700' : 'bg-[#E4EFE9] text-[#0E4D3C]') : 'bg-gray-200/70 text-[#6B7280]' }}">
                        {{ $ftUnit }}
                    </span>
                </a>
            @endforeach
        </div>

        <!-- Quick Filter: Building & Floor (Live Auto-Switch) -->
        <form id="techUtilityFilterForm" method="GET" action="{{ route('tech.utilities') }}" class="flex flex-wrap items-center gap-3">
            <input type="hidden" name="fee_type_id" value="{{ $feeType?->FeeTypeId ?? 1 }}">

            <div class="w-full sm:w-[210px]">
                <label for="techBuildingSelect" class="sr-only">Tòa nhà</label>
                <select
                    id="techBuildingSelect"
                    name="building_id"
                    onchange="document.getElementById('techFloorSelect') && (document.getElementById('techFloorSelect').value = ''); window.submitTechUtilityFilterForm(this.form);"
                    class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[10px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] cursor-pointer"
                >
                    <option value="">Tất cả tòa nhà</option>
                    @foreach ($buildings ?? [] as $b)
                        <option value="{{ $b->BuildingId }}" {{ ($selectedBuilding?->BuildingId == $b->BuildingId) ? 'selected' : '' }}>
                            {{ $b->BuildingName }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="w-full sm:w-[170px]">
                <label for="techFloorSelect" class="sr-only">Tầng</label>
                <select
                    id="techFloorSelect"
                    name="floor_id"
                    onchange="window.submitTechUtilityFilterForm(this.form);"
                    class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[10px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] cursor-pointer"
                >
                    <option value="">Tất cả tầng</option>
                    @foreach ($floors ?? [] as $fl)
                        <option value="{{ $fl->FloorId }}" {{ ($selectedFloor?->FloorId == $fl->FloorId) ? 'selected' : '' }}>
                            Tầng {{ $fl->FloorNumber }}{{ ! $selectedBuilding && $fl->building ? ' · ' . $fl->building->BuildingName : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>

    <!-- Main Card -->
    <div class="bg-white border border-[#E5E7EB] rounded-[18px] p-5 sm:p-7 shadow-2xs">
        <!-- Card Header Info -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 mb-6 border-b border-[#F3F4F6]">
            <div class="text-[16px] font-bold text-[#111827] flex flex-wrap items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full {{ $activeIsWater ? 'bg-sky-600' : 'bg-[#0E4D3C]' }}"></span>
                <span>{{ $locationLabel }} · Đồng hồ {{ $feeType?->Name ?? 'Điện' }} ({{ $activeUnit }}) · Kỳ <span class="font-mono">{{ $currentPeriod ?? now()->format('m/Y') }}</span></span>
            </div>
            <span class="text-[12px] text-[#6B7280]">Nhấn phím <kbd class="px-1.5 py-0.5 text-[11px] font-mono bg-[#F3F4F6] border border-[#E5E7EB] rounded">Tab</kbd> để chuyển nhanh giữa các căn</span>
        </div>
        <span class="sr-only">NHẬP CHỈ SỐ · {{ count($apartments) }} CĂN</span>

        <form action="{{ route('tech.utilities.store') }}" method="POST" id="meterForm" data-ajax="true">
            @csrf
            <input type="hidden" name="fee_type_id" value="{{ $feeType?->FeeTypeId ?? 1 }}">
            <input type="hidden" name="billing_period" value="{{ $currentPeriod ?? now()->format('m/Y') }}">
            @if ($selectedBuilding)
                <input type="hidden" name="building_id" value="{{ $selectedBuilding->BuildingId }}">
            @endif
            @if ($selectedFloor)
                <input type="hidden" name="floor_id" value="{{ $selectedFloor->FloorId }}">
            @endif

            <!-- Responsive Grid of Apartment Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 ggmb-stagger">
                @foreach ($apartments as $apt)
                    @php
                        $hasRecordedCurrent = isset($apt['current']) && $apt['current'] !== null;
                        $initialDiff = $hasRecordedCurrent ? max(0, $apt['current'] - $apt['prev']) : null;
                    @endphp
                    <div class="meter-card ggmb-card-hover {{ $hasRecordedCurrent ? 'bg-white border-[#B8D5C7]' : 'bg-[#F8FAF8] border-[#E5E7EB]' }} border rounded-[14px] p-5 space-y-3.5 transition-all">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <span class="font-bold font-mono text-[#111827] text-[15px]">
                                    Căn {{ $apt['code'] }}
                                </span>
                                @if (! $selectedBuilding && isset($apt['building_name']))
                                    <span class="block text-[11px] text-[#6B7280]">{{ $apt['building_name'] }}</span>
                                @endif
                            </div>
                            <span class="status-badge inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $hasRecordedCurrent ? 'bg-[#E4EFE9] text-[#0E4D3C]' : 'bg-[#FFF4DB] text-[#8F5316]' }}">
                                {{ $hasRecordedCurrent ? 'Đã ghi' : 'Chưa nhập' }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between text-[12px] text-[#6B7280] bg-white px-3 py-1.5 rounded-[8px] border border-[#E5E7EB]/70">
                            <span>Kỳ trước ({{ $previousPeriod ?? 'Kỳ trước' }})</span>
                            <strong class="text-[#111827] font-mono text-[13px]">{{ $apt['prev'] }} {{ $activeUnit }}</strong>
                        </div>
                        <input type="hidden" name="prev_meters[{{ $apt['id'] }}]" value="{{ $apt['prev'] }}">

                        <div>
                            <input
                                type="number"
                                step="any"
                                name="meters[{{ $apt['id'] }}]"
                                value="{{ $hasRecordedCurrent ? $apt['current'] : '' }}"
                                data-prev="{{ $apt['prev'] }}"
                                data-unit="{{ $activeUnit }}"
                                placeholder="Nhập số ≥ {{ $apt['prev'] }} ({{ $activeUnit }})"
                                min="{{ $apt['prev'] }}"
                                class="meter-input w-full h-[40px] px-3.5 bg-white border border-[#E5E7EB] rounded-[10px] text-[13.5px] font-mono text-[#111827] focus:outline-none focus:border-[#0E4D3C] shadow-2xs"
                            >
                            <div class="meter-error text-[11px] text-rose-600 font-medium hidden mt-1">Số mới phải ≥ {{ $apt['prev'] }}</div>
                        </div>

                        <div class="flex items-center justify-between text-[12px] text-[#6B7280] pt-1 border-t border-[#E5E7EB]/60">
                            <span>Sản lượng tiêu thụ:</span>
                            @if ($hasRecordedCurrent)
                                <span class="consumption-val font-mono font-bold text-[#0E4D3C]">+{{ $initialDiff }} {{ $activeUnit }}</span>
                            @else
                                <span class="consumption-val font-mono font-semibold text-[#9CA3AF]">—</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Bottom Note and Action Buttons -->
            <div class="mt-7 pt-5 border-t border-[#F3F4F6] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <p class="text-[12.5px] text-[#6B7280]">
                    Nhập ít nhất 1 dòng; chỉ số {{ strtolower($feeType?->Name ?? 'điện') }} mới phải lớn hơn hoặc bằng số kỳ trước ({{ $activeUnit }}). Sau khi lưu, ban quản lý sẽ đối soát và chốt số.
                </p>

                <div class="flex items-center gap-3 shrink-0">
                    <a href="{{ route('tech.tasks') }}" class="px-5 py-2.5 border border-[#E5E7EB] bg-white text-[#374151] hover:bg-[#F9FBFA] text-[13px] font-semibold rounded-[10px] transition-colors">
                        Hủy
                    </a>
                    <button type="submit" class="px-6 py-2.5 {{ $activeIsWater ? 'bg-sky-700 hover:bg-sky-800' : 'bg-[#0E4D3C] hover:bg-[#0A3D2F]' }} text-white text-[13px] font-semibold rounded-[10px] shadow-xs transition-all cursor-pointer">
                        Lưu chỉ số {{ strtolower($feeType?->Name ?? '') }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    (function() {
        window.initTechUtilitiesInputs = function() {
            const root = document.getElementById('techUtilitiesRoot');
            const defaultUnit = root?.dataset?.unit || 'kWh';
            const inputs = document.querySelectorAll('.meter-input');
            const totalApts = inputs.length;
            const progressText = document.getElementById('meterProgressText');
            const progressBar = document.getElementById('meterProgressBar');

            function updateOverallProgress() {
                let validCount = 0;
                inputs.forEach(inp => {
                    const val = inp.value.trim();
                    const prev = parseFloat(inp.dataset.prev);
                    if (val !== '' && !isNaN(parseFloat(val)) && parseFloat(val) >= prev) {
                        validCount++;
                    }
                });
                if (progressText) progressText.innerText = `${validCount} / ${totalApts}`;
                if (progressBar && totalApts > 0) {
                    progressBar.style.width = `${Math.round((validCount / totalApts) * 100)}%`;
                }
            }

            inputs.forEach(input => {
                if (input.dataset.boundMeter === 'true') return;
                input.dataset.boundMeter = 'true';

                input.addEventListener('input', function() {
                    const prev = parseFloat(this.dataset.prev);
                    const unitLabel = this.dataset.unit || defaultUnit;
                    const card = this.closest('.meter-card');
                    const consumptionEl = card.querySelector('.consumption-val');
                    const badgeEl = card.querySelector('.status-badge');
                    const errorEl = card.querySelector('.meter-error');
                    const val = this.value.trim();

                    if (val !== '') {
                        const current = parseFloat(val);
                        if (!isNaN(current)) {
                            if (current >= prev) {
                                const diff = Math.round((current - prev) * 100) / 100;
                                consumptionEl.innerText = '+' + diff + ' ' + unitLabel;
                                consumptionEl.className = 'consumption-val font-mono font-bold text-[#0E4D3C]';
                                badgeEl.innerText = 'Hợp lệ';
                                badgeEl.className = 'status-badge inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#E4EFE9] text-[#0E4D3C]';
                                card.classList.add('bg-white', 'border-[#B8D5C7]');
                                card.classList.remove('bg-[#F8FAF8]', 'border-rose-300');
                                this.classList.remove('border-rose-400');
                                errorEl.classList.add('hidden');
                            } else {
                                consumptionEl.innerText = 'Lỗi';
                                consumptionEl.className = 'consumption-val font-mono font-bold text-rose-600';
                                badgeEl.innerText = 'Chưa hợp lệ';
                                badgeEl.className = 'status-badge inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700';
                                card.classList.add('border-rose-300');
                                card.classList.remove('border-[#B8D5C7]');
                                this.classList.add('border-rose-400');
                                errorEl.classList.remove('hidden');
                            }
                        }
                    } else {
                        consumptionEl.innerText = '—';
                        consumptionEl.className = 'consumption-val font-mono font-semibold text-[#9CA3AF]';
                        badgeEl.innerText = 'Chưa nhập';
                        badgeEl.className = 'status-badge inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#FFF4DB] text-[#8F5316]';
                        card.classList.remove('bg-white', 'border-[#B8D5C7]', 'border-rose-300');
                        card.classList.add('bg-[#F8FAF8]');
                        this.classList.remove('border-rose-400');
                        errorEl.classList.add('hidden');
                    }
                    updateOverallProgress();
                });
            });

            updateOverallProgress();
        };

        window.switchTechUtilityFilter = async function(targetUrl) {
            if (window.startTopProgress) window.startTopProgress();
            try {
                const res = await fetch(targetUrl, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!res.ok) {
                    window.location.href = targetUrl;
                    return;
                }
                window.history.replaceState({}, '', targetUrl);
                const htmlText = await res.text();
                const parser = new DOMParser();
                const doc = parser.parseFromString(htmlText, 'text/html');
                const currentMain = document.querySelector('main');
                const newMain = doc.querySelector('main');
                if (currentMain && newMain) {
                    currentMain.innerHTML = newMain.innerHTML;
                    if (window.initPortalDropdowns) window.initPortalDropdowns();
                    if (window.initTechUtilitiesInputs) window.initTechUtilitiesInputs();
                }
            } catch (e) {
                window.location.href = targetUrl;
            } finally {
                if (window.doneTopProgress) window.doneTopProgress();
            }
        };

        window.submitTechUtilityFilterForm = function(form) {
            if (!form) return;
            const url = new URL(form.action || window.location.href, window.location.origin);
            url.search = '';
            const fd = new FormData(form);
            for (const [k, v] of fd.entries()) {
                if (String(v).trim() !== '') {
                    url.searchParams.set(k, String(v).trim());
                }
            }
            window.switchTechUtilityFilter(url.toString());
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', window.initTechUtilitiesInputs);
        } else {
            window.initTechUtilitiesInputs();
        }
    })();
</script>
@endsection
