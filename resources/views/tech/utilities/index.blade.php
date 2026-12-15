@extends('layouts.portal', [
    'title' => 'Ghi điện nước · GGMB',
    'portalType' => 'tech',
    'activeTab' => 'utilities'
])

@section('content')
@php
    $locationLabel = ($selectedBuilding?->BuildingName ?? 'Tất cả tòa nhà')
        . ($selectedFloor ? ' · Tầng ' . $selectedFloor->FloorNumber : '');
    $totalCount = $totalApartmentsCount ?? count($apartments);
    $doneCount = $doneApartmentsCount ?? collect($apartments)->where('status', 'done')->count();
@endphp
<div class="space-y-6" id="techUtilitiesRoot">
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
                Nhập đồng thời chỉ số <strong>Điện (kWh)</strong> và <strong>Nước (m³)</strong> cho từng căn hộ theo kỳ thanh toán <strong>{{ $currentPeriod }}</strong>.
            </p>
        </div>

        <!-- Live Counter Pill -->
        <div class="bg-white border border-[#E5E7EB] rounded-[12px] px-4 py-2.5 shadow-2xs flex items-center gap-3 self-start sm:self-auto">
            <div class="text-[12.5px] text-[#6B7280]">
                Đã ghi đủ: <strong id="meterProgressText" class="text-[#0E4D3C] font-mono">{{ $doneCount }} / {{ $totalCount }}</strong> căn
            </div>
            <div class="w-24 h-2 bg-gray-100 rounded-full overflow-hidden">
                @php $pct = $totalCount > 0 ? round(($doneCount / $totalCount) * 100) : 0; @endphp
                <div id="meterProgressBar" class="h-full bg-[#0E4D3C] transition-all duration-300 rounded-full" style="width: {{ $pct }}%;"></div>
            </div>
        </div>
    </div>

    <!-- Filter Bar: Building, Floor & Detailed Status -->
    <div class="bg-white border border-[#E5E7EB] rounded-[16px] p-4 shadow-2xs">
        <form id="techUtilityFilterForm" method="GET" action="{{ route('tech.utilities') }}" class="flex flex-wrap items-center gap-3">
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

            <div class="w-full sm:w-[230px]">
                <label for="techStatusSelect" class="sr-only">Trạng thái ghi</label>
                <select
                    id="techStatusSelect"
                    name="status"
                    onchange="window.submitTechUtilityFilterForm(this.form);"
                    class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[10px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] cursor-pointer"
                >
                    <option value="all" {{ ($selectedStatus ?? 'all') === 'all' ? 'selected' : '' }}>Tất cả trạng thái</option>
                    <option value="none" {{ ($selectedStatus ?? '') === 'none' ? 'selected' : '' }}>Chưa ghi (cả Điện &amp; Nước)</option>
                    <option value="partial" {{ ($selectedStatus ?? '') === 'partial' ? 'selected' : '' }}>Mới ghi 1 loại</option>
                    <option value="missing_elec" {{ ($selectedStatus ?? '') === 'missing_elec' ? 'selected' : '' }}>Chưa ghi Điện</option>
                    <option value="missing_water" {{ ($selectedStatus ?? '') === 'missing_water' ? 'selected' : '' }}>Chưa ghi Nước</option>
                    <option value="done" {{ ($selectedStatus ?? '') === 'done' ? 'selected' : '' }}>Đã ghi đủ Điện &amp; Nước</option>
                </select>
            </div>

            @if ($selectedBuilding || $selectedFloor || (($selectedStatus ?? 'all') !== 'all'))
                <a
                    href="{{ route('tech.utilities') }}"
                    onclick="if (window.switchTechUtilityFilter) { event.preventDefault(); window.switchTechUtilityFilter('{{ route('tech.utilities') }}'); }"
                    class="h-[40px] px-3.5 inline-flex items-center justify-center rounded-[10px] border border-[#E5E7EB] bg-[#F8FAF8] hover:bg-[#E4EFE9] text-[13px] font-medium text-[#374151] hover:text-[#0E4D3C] transition-colors"
                >
                    Xóa lọc
                </a>
            @endif
        </form>
    </div>

    <!-- Main Card -->
    <div class="bg-white border border-[#E5E7EB] rounded-[18px] p-5 sm:p-7 shadow-2xs">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-5 border-b border-[#E5E7EB] mb-6">
            <div class="flex items-center gap-2 text-[14px] font-semibold text-[#111827]">
                <span class="w-2.5 h-2.5 rounded-full bg-[#0E4D3C]"></span>
                <span>{{ $locationLabel }} · Điện (kWh) &amp; Nước (m³) · Kỳ {{ $currentPeriod }}</span>
            </div>
            <div class="text-[12.5px] text-[#6B7280]">
                Nhấn phím <kbd class="px-1.5 py-0.5 text-[11px] bg-gray-100 border border-gray-300 rounded font-mono">TAB</kbd> để chuyển nhanh giữa các ô
            </div>
        </div>

        <form id="techUtilityForm" method="POST" action="{{ route('tech.utilities.store') }}" class="space-y-6">
            @csrf
            <input type="hidden" name="building_id" value="{{ $selectedBuilding?->BuildingId ?? '' }}">
            <input type="hidden" name="floor_id" value="{{ $selectedFloor?->FloorId ?? '' }}">

            @if (count($apartments) > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    @foreach ($apartments as $apt)
                        @php
                            $elecVal = $apt['elec_current'];
                            $waterVal = $apt['water_current'];
                            $elecUsage = $elecVal !== null ? max(0, $elecVal - $apt['elec_prev']) : null;
                            $waterUsage = $waterVal !== null ? max(0, $waterVal - $apt['water_prev']) : null;

                            $cardStatus = $apt['status'] ?? 'none';
                            $badgeClass = match ($cardStatus) {
                                'done' => 'bg-emerald-50 text-emerald-700',
                                'partial' => 'bg-sky-50 text-sky-700',
                                default => 'bg-amber-50 text-amber-700',
                            };
                            $badgeLabel = match ($cardStatus) {
                                'done' => 'Đã ghi đủ',
                                'partial' => 'Mới ghi 1/2',
                                default => 'Chưa nhập',
                            };
                        @endphp
                        <div class="meter-card border border-[#E5E7EB] rounded-[14px] p-4 bg-[#FAFBFB] hover:border-[#0E4D3C]/40 transition-colors flex flex-col gap-3" data-apt-id="{{ $apt['id'] }}">
                            <!-- Card Header -->
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <span class="text-[15px] font-bold text-[#111827] block">Căn {{ $apt['code'] }}</span>
                                    <span class="text-[11px] text-[#6B7280]">{{ $apt['building_name'] }} · Tầng {{ $apt['floor_number'] }}</span>
                                </div>
                                <span class="meter-status-badge text-[11px] font-semibold px-2.5 py-0.5 rounded-full {{ $badgeClass }}">
                                    {{ $badgeLabel }}
                                </span>
                            </div>

                            <!-- Điện (kWh) -->
                            <div class="rounded-[10px] border border-[#E5E7EB] bg-white p-3 space-y-2">
                                <div class="flex items-center justify-between text-[12px]">
                                    <span class="font-semibold text-[#0E4D3C] flex items-center gap-1.5">
                                        <span>⚡ Điện (kWh)</span>
                                    </span>
                                    <span class="text-[#6B7280] font-mono">Kỳ trước: <strong class="text-[#111827]">{{ $apt['elec_prev'] }}</strong></span>
                                </div>
                                <input
                                    type="number"
                                    step="0.1"
                                    min="{{ $apt['elec_prev'] }}"
                                    data-apt-id="{{ $apt['id'] }}"
                                    data-fee-id="{{ $elecFeeId }}"
                                    data-kind="elec"
                                    data-prev="{{ $apt['elec_prev'] }}"
                                    value="{{ $elecVal }}"
                                    placeholder="Nhập số ≥ {{ $apt['elec_prev'] }} (kWh)"
                                    class="meter-input w-full h-[38px] px-3 rounded-[8px] border border-[#D1D5DB] bg-white text-[13.5px] font-semibold text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:border-[#0E4D3C] focus:ring-2 focus:ring-[#0E4D3C]/15 transition-all"
                                />
                                <div class="flex items-center justify-between text-[11.5px]">
                                    <span class="text-[#6B7280]">Sản lượng:</span>
                                    <span class="meter-usage font-mono font-bold {{ $elecUsage !== null ? 'text-[#0E4D3C]' : 'text-[#9CA3AF]' }}" data-kind="elec">
                                        {{ $elecUsage !== null ? number_format($elecUsage, 1) . ' kWh' : '—' }}
                                    </span>
                                </div>
                            </div>

                            <!-- Nước (m³) -->
                            <div class="rounded-[10px] border border-[#E5E7EB] bg-white p-3 space-y-2">
                                <div class="flex items-center justify-between text-[12px]">
                                    <span class="font-semibold text-sky-700 flex items-center gap-1.5">
                                        <span>💧 Nước (m³)</span>
                                    </span>
                                    <span class="text-[#6B7280] font-mono">Kỳ trước: <strong class="text-[#111827]">{{ $apt['water_prev'] }}</strong></span>
                                </div>
                                <input
                                    type="number"
                                    step="0.1"
                                    min="{{ $apt['water_prev'] }}"
                                    data-apt-id="{{ $apt['id'] }}"
                                    data-fee-id="{{ $waterFeeId }}"
                                    data-kind="water"
                                    data-prev="{{ $apt['water_prev'] }}"
                                    value="{{ $waterVal }}"
                                    placeholder="Nhập số ≥ {{ $apt['water_prev'] }} (m³)"
                                    class="meter-input w-full h-[38px] px-3 rounded-[8px] border border-[#D1D5DB] bg-white text-[13.5px] font-semibold text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:border-sky-600 focus:ring-2 focus:ring-sky-600/15 transition-all"
                                />
                                <div class="flex items-center justify-between text-[11.5px]">
                                    <span class="text-[#6B7280]">Sản lượng:</span>
                                    <span class="meter-usage font-mono font-bold {{ $waterUsage !== null ? 'text-sky-700' : 'text-[#9CA3AF]' }}" data-kind="water">
                                        {{ $waterUsage !== null ? number_format($waterUsage, 1) . ' m³' : '—' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="py-14 text-center text-[13.5px] text-[#6B7280]">
                    Không có căn hộ nào phù hợp với bộ lọc hiện tại.
                </div>
            @endif

            <!-- Action Bar -->
            @if (!empty($missingUtilityConfig))
                <div class="mb-3 px-4 py-3 rounded-[10px] bg-amber-50 border border-amber-200 text-amber-800 text-[13px] font-medium">
                    Hệ thống chưa cấu hình đầy đủ loại phí Điện (ELECTRIC) và Nước (WATER) đang hoạt động. Vui lòng liên hệ Quản lý trước khi ghi chỉ số.
                </div>
            @endif
            <div class="pt-4 border-t border-[#E5E7EB] flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="text-[12.5px] text-[#6B7280]">
                    Chỉ số mới phải lớn hơn hoặc bằng chỉ số kỳ trước. Có thể lưu từng phần hoặc lưu toàn bộ.
                </div>
                <div class="flex items-center gap-3 w-full sm:w-auto justify-end">
                    <button
                        type="submit"
                        id="saveTechUtilityBtn"
                        @if (!empty($missingUtilityConfig)) disabled @endif
                        class="h-[42px] px-6 rounded-[10px] bg-[#0E4D3C] hover:bg-[#0A3D2F] disabled:opacity-50 disabled:cursor-not-allowed text-white text-[13.5px] font-semibold shadow-xs transition-all cursor-pointer inline-flex items-center gap-2"
                    >
                        <span>Lưu chỉ số điện nước</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        const currentPeriod = @json($currentPeriod);

        function updateCardState(card) {
            const elecInput = card.querySelector('.meter-input[data-kind="elec"]');
            const waterInput = card.querySelector('.meter-input[data-kind="water"]');
            const badge = card.querySelector('.meter-status-badge');

            const hasElec = elecInput && elecInput.value.trim() !== '' && !isNaN(parseFloat(elecInput.value));
            const hasWater = waterInput && waterInput.value.trim() !== '' && !isNaN(parseFloat(waterInput.value));

            if (badge) {
                badge.classList.remove('bg-emerald-50', 'text-emerald-700', 'bg-sky-50', 'text-sky-700', 'bg-amber-50', 'text-amber-700');
                if (hasElec && hasWater) {
                    badge.classList.add('bg-emerald-50', 'text-emerald-700');
                    badge.textContent = 'Đã ghi đủ';
                } else if (hasElec || hasWater) {
                    badge.classList.add('bg-sky-50', 'text-sky-700');
                    badge.textContent = 'Mới ghi 1/2';
                } else {
                    badge.classList.add('bg-amber-50', 'text-amber-700');
                    badge.textContent = 'Chưa nhập';
                }
            }
        }

        function updateProgress() {
            const cards = document.querySelectorAll('.meter-card');
            let done = 0;
            cards.forEach(card => {
                const elecInput = card.querySelector('.meter-input[data-kind="elec"]');
                const waterInput = card.querySelector('.meter-input[data-kind="water"]');
                const hasElec = elecInput && elecInput.value.trim() !== '' && !isNaN(parseFloat(elecInput.value));
                const hasWater = waterInput && waterInput.value.trim() !== '' && !isNaN(parseFloat(waterInput.value));
                if (hasElec && hasWater) done++;
            });

            const total = cards.length;
            const textEl = document.getElementById('meterProgressText');
            const barEl = document.getElementById('meterProgressBar');
            if (textEl) textEl.textContent = `${done} / ${total}`;
            if (barEl) barEl.style.width = total > 0 ? `${Math.round((done / total) * 100)}%` : '0%';
        }

        document.addEventListener('input', function (e) {
            const input = e.target.closest('.meter-input');
            if (!input) return;

            const card = input.closest('.meter-card');
            if (!card) return;

            const kind = input.dataset.kind;
            const prev = parseFloat(input.dataset.prev || '0');
            const val = parseFloat(input.value);
            const usageEl = card.querySelector(`.meter-usage[data-kind="${kind}"]`);
            const unit = kind === 'water' ? 'm³' : 'kWh';

            if (usageEl) {
                if (input.value.trim() === '' || isNaN(val)) {
                    usageEl.textContent = '—';
                    usageEl.className = 'meter-usage font-mono font-bold text-[#9CA3AF]';
                } else if (val < prev) {
                    usageEl.textContent = 'Không hợp lệ (< kỳ trước)';
                    usageEl.className = 'meter-usage font-mono font-bold text-rose-600';
                } else {
                    usageEl.textContent = `${(val - prev).toFixed(1)} ${unit}`;
                    usageEl.className = `meter-usage font-mono font-bold ${kind === 'water' ? 'text-sky-700' : 'text-[#0E4D3C]'}`;
                }
            }

            updateCardState(card);
            updateProgress();
        });

        function scheduleAutoSaveMeterInput(input) {
            if (!input) return;
            clearTimeout(input._autoSaveTimer);
            input._autoSaveTimer = setTimeout(() => {
                autoSaveMeterInput(input);
            }, 350);
        }

        async function autoSaveMeterInput(input) {
            const raw = input.value.trim();
            if (raw === '') return;

            const val = parseFloat(raw);
            const prev = parseFloat(input.dataset.prev || '0');
            if (isNaN(val) || val < prev) return;
            if (input.dataset.lastSaved !== undefined && parseFloat(input.dataset.lastSaved) === val) return;

            if (input._saving) {
                input._queued = true;
                return;
            }
            input._saving = true;
            input._queued = false;

            const card = input.closest('.meter-card');
            const kind = input.dataset.kind;
            const usageEl = card ? card.querySelector(`.meter-usage[data-kind="${kind}"]`) : null;
            const unit = kind === 'water' ? 'm³' : 'kWh';

            if (usageEl) {
                usageEl.className = 'meter-usage font-mono font-bold text-[#0E4D3C]';
                usageEl.textContent = `${(val - prev).toFixed(1)} ${unit} · Đang lưu...`;
            }

            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    body: JSON.stringify({
                        readings: [{
                            apartment_id: parseInt(input.dataset.aptId, 10),
                            fee_type_id: parseInt(input.dataset.feeId, 10),
                            previous_reading: prev,
                            current_reading: val,
                            billing_period: currentPeriod,
                        }],
                    }),
                });

                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    throw new Error(data.message || 'Không thể lưu chỉ số.');
                }

                input.dataset.lastSaved = String(val);
                if (parseFloat(input.value.trim()) !== val) {
                    input._queued = true;
                    return;
                }

                if (usageEl) {
                    usageEl.className = 'meter-usage font-mono font-bold text-[#0E4D3C]';
                    usageEl.textContent = `${(val - prev).toFixed(1)} ${unit} · ✓ Đã lưu`;
                }
            } catch (err) {
                if (usageEl) {
                    usageEl.textContent = `${(val - prev).toFixed(1)} ${unit} · Lỗi lưu`;
                    usageEl.className = 'meter-usage font-mono font-bold text-rose-600';
                }
                if (window.showToast) window.showToast(err.message || 'Có lỗi xảy ra khi tự động lưu.', 'error');
            } finally {
                input._saving = false;
                if (input._queued) {
                    input._queued = false;
                    autoSaveMeterInput(input);
                }
            }
        }

        document.addEventListener('input', function (e) {
            const input = e.target.closest('.meter-input');
            if (!input) return;
            scheduleAutoSaveMeterInput(input);
        });

        document.addEventListener('change', function (e) {
            const input = e.target.closest('.meter-input');
            if (!input) return;
            clearTimeout(input._autoSaveTimer);
            autoSaveMeterInput(input);
        });

        const form = document.getElementById('techUtilityForm');
        if (form) {
            form.addEventListener('submit', async function (e) {
                e.preventDefault();

                const readings = [];
                let hasInvalid = false;

                document.querySelectorAll('.meter-input').forEach(input => {
                    const raw = input.value.trim();
                    if (raw === '') return;

                    const val = parseFloat(raw);
                    const prev = parseFloat(input.dataset.prev || '0');
                    if (isNaN(val) || val < prev) {
                        hasInvalid = true;
                        input.focus();
                        return;
                    }

                    readings.push({
                        apartment_id: parseInt(input.dataset.aptId, 10),
                        fee_type_id: parseInt(input.dataset.feeId, 10),
                        previous_reading: prev,
                        current_reading: val,
                        billing_period: currentPeriod,
                    });
                });

                if (hasInvalid) {
                    if (window.showToast) window.showToast('Vui lòng kiểm tra lại: chỉ số mới phải ≥ chỉ số kỳ trước.', 'error');
                    return;
                }

                if (readings.length === 0) {
                    if (window.showToast) window.showToast('Vui lòng nhập ít nhất 1 chỉ số điện hoặc nước.', 'error');
                    return;
                }

                const btn = document.getElementById('saveTechUtilityBtn');
                if (btn) btn.disabled = true;

                try {
                    const res = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        },
                        body: JSON.stringify({ readings }),
                    });

                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.success) {
                        throw new Error(data.message || 'Không thể lưu chỉ số điện nước.');
                    }

                    if (window.showToast) window.showToast(data.message || 'Đã lưu chỉ số điện nước thành công!');
                } catch (err) {
                    if (window.showToast) window.showToast(err.message || 'Có lỗi xảy ra khi lưu.', 'error');
                } finally {
                    if (btn) btn.disabled = false;
                }
            });
        }

        window.switchTechUtilityFilter = function (url) {
            window.location.href = url;
        };

        window.submitTechUtilityFilterForm = function (filterForm) {
            const params = new URLSearchParams(new FormData(filterForm));
            window.location.href = `${filterForm.action}?${params.toString()}`;
        };
    })();
</script>
@endsection
