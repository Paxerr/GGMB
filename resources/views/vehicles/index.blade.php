@extends('layouts.app', [
    'title' => 'Quản lý xe & thẻ · GGMB',
    'active' => 'vehicles',
    'breadcrumbs' => ['GGMB', 'Xe & đăng ký']
])

@section('content')
<div class="w-full space-y-6">
    @if (session('success'))
        <div class="p-4 bg-[#e6f5ec] border border-[#c3e6cb] text-[#16734b] text-[14px] rounded-[4px] flex items-center justify-between">
            <span>{{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-[#16734b] font-bold text-lg leading-none cursor-pointer">&times;</button>
        </div>
    @endif

    <!-- Header Title & Subtitle -->
    <div>
        <h1 class="text-[26px] leading-[34px] font-bold text-[#111827] tracking-tight">
            Quản lý xe & đăng ký
            <span class="sr-only">Đăng ký xe mới</span>
        </h1>
        <p class="mt-1 text-[13px] leading-[20px] text-[#6b7280]">
            Thêm phương tiện gắn với căn hộ.
        </p>
    </div>

    <!-- Heading & Action Button Row -->
    <div class="flex items-center justify-between">
        <h2 class="text-[16px] font-bold text-[#111827]">
            Danh sách phương tiện
        </h2>
        <button
            type="button"
            onclick="openCreateVehicleModal()"
            class="px-4 py-2 bg-[#0e4d3c] hover:bg-[#0a3d2f] text-white rounded-[8px] text-[13.5px] font-semibold transition-colors cursor-pointer flex items-center gap-1.5 shadow-sm"
        >
            ＋ Đăng ký xe
        </button>
    </div>

    <!-- Filter Card: 3 Filter Fields -->
    <div class="bg-white border border-[#e5e7eb] rounded-[14px] p-4 shadow-none">
        <form id="vehicleFilterForm" method="GET" action="{{ route('vehicles.index') }}" class="flex flex-wrap items-center gap-3 sm:gap-4 flex-1">
            <!-- Filter 1: Biển số -->
            <div class="flex-1 min-w-[200px]">
                <label for="plateInput" class="sr-only">
                    Biển số
                </label>
                <div class="relative">
                    <input
                        type="text"
                        id="plateInput"
                        name="license_plate"
                        value="{{ request('license_plate') }}"
                        placeholder="Tìm kiếm biển số xe…"
                        class="w-full h-[40px] px-3 bg-white border border-[#e5e7eb] rounded-[8px] text-[13.5px] text-[#111827] placeholder:text-[#9ca3af] focus:outline-none focus:border-[#0e4d3c] focus:ring-1 focus:ring-[#0e4d3c]"
                    />
                </div>
            </div>

            <!-- Filter 2: Loại xe -->
            <div class="flex-1 min-w-[200px]">
                <label for="typeSelect" class="sr-only">
                    Loại xe
                </label>
                <div class="relative">
                    <select
                        id="typeSelect"
                        name="vehicle_type"
                        class="w-full h-[40px] px-3 bg-white border border-[#e5e7eb] rounded-[8px] text-[13.5px] text-[#111827] appearance-none focus:outline-none focus:border-[#0e4d3c] focus:ring-1 focus:ring-[#0e4d3c] cursor-pointer"
                    >
                        <option value="">Tất cả loại xe</option>
                        @foreach ($vehicleTypes ?? ['MOTORBIKE' => 'Xe máy', 'CAR' => 'Ô tô'] as $vKey => $vLabel)
                            <option value="{{ $vKey }}" {{ request('vehicle_type') === $vKey ? 'selected' : '' }}>{{ $vLabel }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Filter 3: Căn hộ -->
            <div class="flex-1 min-w-[200px]">
                <label for="apartmentIdSelect" class="sr-only">
                    Căn hộ
                </label>
                <div class="relative">
                    <select
                        id="apartmentIdSelect"
                        name="apartment_id"
                        class="w-full h-[40px] px-3 bg-white border border-[#e5e7eb] rounded-[8px] text-[13.5px] text-[#111827] appearance-none focus:outline-none focus:border-[#0e4d3c] focus:ring-1 focus:ring-[#0e4d3c] cursor-pointer"
                    >
                        <option value="">Tất cả căn hộ</option>
                        @foreach ($apartments as $apt)
                            <option value="{{ $apt->ApartmentId }}" {{ request('apartment_id') == $apt->ApartmentId ? 'selected' : '' }}>
                                {{ $apt->ApartmentNumber }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <button type="submit" class="h-[40px] px-4 bg-[#0e4d3c] hover:bg-[#0a3d2f] text-white rounded-[8px] text-[13px] font-semibold transition-colors cursor-pointer">
                    Lọc
                </button>
                @if (request()->filled('license_plate') || request()->filled('vehicle_type') || request()->filled('apartment_id'))
                    <a href="{{ route('vehicles.index') }}" class="h-[40px] px-3.5 bg-white border border-[#e5e7eb] hover:bg-[#f9fbfa] text-[#374151] rounded-[8px] text-[13px] font-semibold transition-colors inline-flex items-center">
                        Đặt lại
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Data Table (Bảng dữ liệu) -->
    <div class="bg-white border border-[#e5e7eb] rounded-[14px] overflow-x-auto shadow-none" data-name="Bảng dữ liệu">
        <!-- Table Header (Tiêu đề cột) -->
        <div class="bg-[#f2f6f4] border-b border-[#e5e7eb] flex h-[44px] items-center text-[#374151] text-[12px] font-semibold select-none px-4">
            <div class="w-[100px] min-w-[90px]">
                Mã xe
            </div>
            <div class="w-[240px] min-w-[200px]">
                Biển số
            </div>
            <div class="w-[220px] min-w-[180px]">
                Loại xe
            </div>
            <div class="w-[160px] min-w-[130px]">
                Căn hộ
            </div>
            <div class="flex-1 min-w-[200px] text-[#0e4d3c]">
                Thao tác
            </div>
        </div>

        <!-- Table Rows (h=48px, text=[14px] #334b5d) -->
        @php
            $vehiclesMap = [];
        @endphp
        @forelse ($vehicles as $veh)
            @php
                $aptNumber = $veh->apartment?->ApartmentNumber ?? '—';
                $building = $veh->apartment?->floor?->building?->BuildingName ?? '—';
                $floorNum = $veh->apartment?->floor?->FloorNumber ?? '—';
                $isCar = ($veh->VehicleType === 'CAR');
                $isElec = ($veh->VehicleType === 'ELECTRIC_BIKE');
                $isBike = ($veh->VehicleType === 'BICYCLE');

                $typeLabel = match($veh->VehicleType) {
                    'CAR' => 'CAR · Ô tô',
                    'ELECTRIC_BIKE' => 'ELECTRIC · Xe điện',
                    'BICYCLE' => 'BICYCLE · Xe đạp',
                    default => 'MOTORBIKE · Xe máy',
                };

                $jsData = [
                    'vehicleId' => $veh->VehicleId,
                    'licensePlate' => $veh->LicensePlate,
                    'vehicleType' => $veh->VehicleType,
                    'typeName' => $typeLabel,
                    'apartmentId' => $veh->ApartmentId,
                    'apartmentNumber' => $aptNumber,
                    'buildingName' => $building,
                    'floorNumber' => $floorNum,
                    'createdAt' => !empty($veh->CreatedAt) ? \Carbon\Carbon::parse($veh->CreatedAt)->format('d/m/Y') : '—',
                ];
                $vehiclesMap[$veh->VehicleId] = $jsData;
            @endphp
            <div
                id="vehicle_row_{{ $veh->VehicleId }}"
                data-plate="{{ $veh->LicensePlate }}"
                data-type="{{ $veh->VehicleType }}"
                data-apt="{{ $veh->ApartmentId }}"
                class="vehicle-row border-b last:border-b-0 border-[#e5e7eb] flex h-[52px] items-center text-[#374151] text-[13.5px] hover:bg-[#f9fbfa] transition-colors cursor-pointer px-4"
                onclick="if(!event.target.closest('a') && !event.target.closest('button')) openVehicleDetailModal({{ $veh->VehicleId }})"
            >
                <!-- VehicleId: 100px -->
                <div class="w-[100px] min-w-[90px] font-normal">
                    {{ $veh->VehicleId }}
                </div>

                <!-- Biển số: 240px -->
                <div class="w-[240px] min-w-[200px] font-semibold text-[#111827] font-mono tracking-wide">
                    {{ $veh->LicensePlate }}
                </div>

                <!-- Loại xe: 220px -->
                <div class="w-[220px] min-w-[180px]">
                    @if ($isCar)
                        <span class="inline-flex items-center px-2.5 py-1 rounded-[6px] text-xs font-semibold bg-[#e6efe9] text-[#0e4d3c]">
                            Ô tô
                            <span class="sr-only">CAR</span>
                        </span>
                    @elseif ($isElec)
                        <span class="inline-flex items-center px-2.5 py-1 rounded-[6px] text-xs font-semibold bg-[#f0edfa] text-[#6a51ae]">
                            Xe máy điện
                            <span class="sr-only">ELECTRIC_BIKE</span>
                        </span>
                    @elseif ($isBike)
                        <span class="inline-flex items-center px-2.5 py-1 rounded-[6px] text-xs font-semibold bg-gray-100 text-[#6b7280]">
                            Xe đạp
                            <span class="sr-only">BICYCLE</span>
                        </span>
                    @else
                        <span class="inline-flex items-center px-2.5 py-1 rounded-[6px] text-xs font-semibold bg-[#e8f1ff] text-[#2864ad]">
                            Xe máy
                            <span class="sr-only">MOTORBIKE</span>
                        </span>
                    @endif
                </div>

                <!-- Căn hộ: 160px -->
                <div class="w-[160px] min-w-[130px] font-medium text-[#111827]">
                    {{ $aptNumber }}
                </div>

                <!-- Thao tác: flex-1 -->
                <div class="flex-1 min-w-[200px] flex items-center gap-1.5 text-[13px]">
                    <button
                        type="button"
                        onclick="event.stopPropagation(); openVehicleDetailModal({{ $veh->VehicleId }});"
                        title="Xem chi tiết"
                        class="p-1.5 text-[#0e4d3c] hover:bg-[#e4efe9] rounded-[6px] transition-colors cursor-pointer inline-flex items-center justify-center"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <span class="sr-only">Xem Chi tiết</span>
                    </button>
                    <button
                        type="button"
                        onclick="event.stopPropagation(); openEditVehicleModal({{ $veh->VehicleId }});"
                        title="Chỉnh sửa"
                        class="p-1.5 text-[#374151] hover:text-[#0e4d3c] hover:bg-[#f3f4f6] rounded-[6px] transition-colors cursor-pointer inline-flex items-center justify-center"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        <span class="sr-only">Sửa</span>
                    </button>
                    <button
                        type="button"
                        onclick="event.stopPropagation(); openCancelVehicleModal({{ $veh->VehicleId }});"
                        title="Hủy đăng ký / Hủy thẻ"
                        class="p-1.5 text-rose-600 hover:text-rose-700 hover:bg-rose-50 rounded-[6px] transition-colors cursor-pointer inline-flex items-center justify-center"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        <span class="sr-only">Hủy thẻ Hủy đăng ký</span>
                    </button>
                </div>
            </div>
        @empty
            <div class="px-6 py-12 text-center text-[#52697c]">
                <p class="text-[15px] font-medium">Không tìm thấy phương tiện nào phù hợp</p>
                <p class="text-[13px] mt-1 text-[#8a9ba8]">Vui lòng thử lại với biển số hoặc bộ lọc khác</p>
            </div>
        @endforelse
    </div>

    <!-- Bottom Info & Pagination Controls -->
    @php
        $isFilteringVehicles = request()->filled('license_plate') || request()->filled('vehicle_type') || request()->filled('apartment_id');
    @endphp
    <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-1 pb-6">
        <div class="text-[13px] leading-[18px] text-[#52697c]">
            @if ($isFilteringVehicles)
                Hiển thị {{ $vehicles->firstItem() ?? 0 }}–{{ $vehicles->lastItem() ?? 0 }} trong {{ $vehicles->total() }} kết quả phù hợp (Tổng toàn hệ thống: {{ $totalVehicles ?? 0 }} xe · {{ $motorbikesCount ?? 0 }} xe máy, {{ $carsCount ?? 0 }} ô tô@if (($otherVehiclesCount ?? 0) > 0), {{ $otherVehiclesCount }} xe khác @endif)
            @else
                Hiển thị {{ $vehicles->firstItem() ?? 0 }}–{{ $vehicles->lastItem() ?? 0 }} trong {{ $totalVehicles ?? 0 }} xe · {{ $motorbikesCount ?? 0 }} xe máy và {{ $carsCount ?? 0 }} ô tô@if (($otherVehiclesCount ?? 0) > 0) · {{ $otherVehiclesCount }} xe khác @endif
            @endif
        </div>

        @include('layouts.partials.pagination', ['paginator' => $vehicles])
    </div>
</div>

<!-- Shared Floating Listbox Menu cho Dropdown Loại xe (tránh bị cắt bởi modal overflow/viewport) -->
<div
    id="vehicleTypeDropdownMenu"
    role="listbox"
    tabindex="-1"
    class="fixed z-[90] hidden bg-white border border-[#E5E7EB] rounded-[10px] shadow-xl py-1 overflow-y-auto overscroll-contain focus:outline-none"
></div>

<!-- Partials: Chi tiết phương tiện Modal, Đăng ký Modal, Sửa Modal & Hủy đăng ký Modal -->
@include('vehicles.partials.detail-modal')
@include('vehicles.partials.create-modal')
@include('vehicles.partials.edit-modal')
@include('vehicles.partials.cancel-modal')

<script>
    window.vehiclesMap = @json($vehiclesMap ?? []);
    window.vehicleTypesCatalog = @json($vehicleTypes ?? ['MOTORBIKE' => 'Xe máy', 'CAR' => 'Ô tô']);

    window.lockBodyScroll = function(lock) {
        if (typeof window.ggmbSyncScrollLock === 'function') {
            window.ggmbSyncScrollLock();
            return;
        }
        if (lock) {
            document.documentElement.classList.add('overflow-hidden');
            document.body.style.overflow = 'hidden';
        } else {
            const anyModalOpen = ['createVehicleModal', 'editVehicleModal', 'vehicleDetailModal', 'cancelVehicleModal', 'apartmentPickerModal']
                .some(id => {
                    const el = document.getElementById(id);
                    return el && !el.classList.contains('hidden');
                });
            if (!anyModalOpen) {
                document.documentElement.classList.remove('overflow-hidden');
                document.body.style.overflow = '';
            }
        }
    };

    window.clearVehicleFormErrors = function(prefix) {
        const alertBox = document.getElementById(`${prefix}VehicleErrorAlert`);
        if (alertBox) {
            alertBox.textContent = '';
            alertBox.classList.add('hidden');
        }
        ['ApartmentId', 'VehicleType', 'LicensePlate'].forEach(field => {
            const el = document.getElementById(`${prefix}_err_${field}`);
            if (el) {
                el.textContent = '';
                el.classList.add('hidden');
            }
        });
    };

    window.setVehicleFieldError = function(prefix, field, message) {
        const el = document.getElementById(`${prefix}_err_${field}`);
        if (el) {
            el.textContent = message;
            el.classList.remove('hidden');
        }
    };

    window.submitVehicleAjax = async function(form, opts) {
        const { prefix, submitBtnId, loadingText, defaultText, onSuccess } = opts;
        const submitBtn = document.getElementById(submitBtnId);
        const alertBox = document.getElementById(`${prefix}VehicleErrorAlert`);
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            || form.querySelector('input[name="_token"]')?.value
            || '';

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = loadingText;
        }

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: new FormData(form),
            });

            const contentType = response.headers.get('content-type') || '';
            let payload = null;
            if (contentType.includes('application/json')) {
                payload = await response.json();
            }

            if (response.status === 401) {
                throw new Error('Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.');
            }
            if (response.status === 403) {
                throw new Error(payload?.message || 'Bạn không có quyền thực hiện thao tác này.');
            }
            if (response.status === 404) {
                throw new Error(payload?.message || 'Không tìm thấy phương tiện hoặc dữ liệu đã bị xóa.');
            }
            if (response.status === 422 && payload?.errors) {
                Object.entries(payload.errors).forEach(([field, msgs]) => {
                    const firstMsg = Array.isArray(msgs) ? msgs[0] : String(msgs);
                    window.setVehicleFieldError(prefix, field, firstMsg);
                });
                if (alertBox && payload.message) {
                    alertBox.textContent = payload.message;
                    alertBox.classList.remove('hidden');
                }
                return;
            }
            if (!response.ok || !payload?.success) {
                throw new Error(payload?.message || `Máy chủ trả về lỗi (${response.status}). Vui lòng thử lại.`);
            }

            if (typeof onSuccess === 'function') {
                onSuccess(payload);
            }
            if (window.showToast) {
                window.showToast(payload.message || 'Thao tác thành công.');
            }
            setTimeout(() => window.location.reload(), 250);
        } catch (err) {
            if (alertBox) {
                alertBox.textContent = err?.message || 'Không thể kết nối máy chủ. Vui lòng kiểm tra mạng và thử lại.';
                alertBox.classList.remove('hidden');
            }
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = defaultText;
            }
        }
    };

    // Custom accessible VehicleType dropdown (positioned fixed so modal overflow never clips it)
    (function () {
        const instances = {};
        let activeInstance = null;
        let highlightedIndex = -1;

        function renderMenu(inst) {
            const menu = document.getElementById('vehicleTypeDropdownMenu');
            const trigger = document.getElementById(inst.triggerId);
            const hidden = document.getElementById(inst.hiddenId);
            if (!menu || !trigger || !hidden) return;

            if (menu.parentElement !== document.body) {
                document.body.appendChild(menu);
            }

            menu.innerHTML = '';
            const entries = Object.entries(window.vehicleTypesCatalog || {});
            const currentVal = hidden.value;
            highlightedIndex = Math.max(0, entries.findIndex(([k]) => k === currentVal));

            entries.forEach(([key, label], idx) => {
                const opt = document.createElement('button');
                opt.type = 'button';
                opt.setAttribute('role', 'option');
                opt.setAttribute('data-value', key);
                opt.setAttribute('aria-selected', key === currentVal ? 'true' : 'false');
                opt.className = 'w-full px-3.5 py-2.5 text-left text-[13.5px] flex items-center justify-between gap-2 transition-colors cursor-pointer '
                    + (key === currentVal ? 'bg-[#E4EFE9] text-[#0E4D3C] font-semibold' : 'text-[#111827] hover:bg-[#F2F6F4]');

                const textSpan = document.createElement('span');
                textSpan.textContent = label;
                opt.appendChild(textSpan);

                if (key === currentVal) {
                    const checkSpan = document.createElement('span');
                    checkSpan.textContent = '✓';
                    checkSpan.className = 'text-[#0E4D3C] text-xs font-bold';
                    opt.appendChild(checkSpan);
                }

                opt.addEventListener('click', () => {
                    window.setVehicleTypeDropdownValue(inst.hiddenId, key);
                    window.closeAllVehicleTypeDropdowns();
                    trigger.focus();
                });

                opt.addEventListener('mouseenter', () => {
                    highlightedIndex = idx;
                    syncHighlight(menu);
                });

                menu.appendChild(opt);
            });

            positionMenu(menu, trigger);
            menu.classList.remove('hidden');
            trigger.setAttribute('aria-expanded', 'true');
            activeInstance = inst;
            syncHighlight(menu);
        }

        function positionMenu(menu, trigger) {
            const rect = trigger.getBoundingClientRect();
            const vpW = window.visualViewport ? window.visualViewport.width : window.innerWidth;
            const vpH = window.visualViewport ? window.visualViewport.height : window.innerHeight;
            const pad = 8;
            const gap = 4;

            if (rect.bottom < 0 || rect.top > vpH || rect.right < 0 || rect.left > vpW) {
                window.closeAllVehicleTypeDropdowns?.();
                return;
            }

            const maxWidth = Math.max(120, vpW - pad * 2);
            const width = Math.min(rect.width, maxWidth);
            const left = Math.max(pad, Math.min(rect.left, vpW - width - pad));

            const spaceBelow = Math.max(0, vpH - rect.bottom - gap - pad);
            const spaceAbove = Math.max(0, rect.top - gap - pad);
            const openUpward = spaceBelow < 160 && spaceAbove > spaceBelow;
            const available = openUpward ? spaceAbove : spaceBelow;
            const maxH = Math.min(280, Math.max(64, available));

            menu.style.left = `${left}px`;
            menu.style.width = `${width}px`;
            menu.style.maxHeight = `${maxH}px`;

            if (openUpward) {
                menu.style.top = 'auto';
                menu.style.bottom = `${vpH - rect.top + gap}px`;
            } else {
                menu.style.bottom = 'auto';
                menu.style.top = `${rect.bottom + gap}px`;
            }
        }

        function syncHighlight(menu) {
            const items = menu.querySelectorAll('[role="option"]');
            const trigger = activeInstance ? document.getElementById(activeInstance.triggerId) : null;
            items.forEach((el, idx) => {
                if (!el.id) {
                    el.id = `vehicle-type-opt-${idx}`;
                }
                if (idx === highlightedIndex) {
                    el.classList.add('ring-1', 'ring-inset', 'ring-[#0E4D3C]', 'bg-[#F2F6F4]');
                    el.scrollIntoView({ block: 'nearest' });
                    if (trigger) trigger.setAttribute('aria-activedescendant', el.id);
                } else {
                    el.classList.remove('ring-1', 'ring-inset', 'ring-[#0E4D3C]');
                    if (el.getAttribute('aria-selected') !== 'true') {
                        el.classList.remove('bg-[#F2F6F4]');
                    }
                }
            });
            if (highlightedIndex < 0 && trigger) {
                trigger.removeAttribute('aria-activedescendant');
            }
        }

        window.closeAllVehicleTypeDropdowns = function() {
            const menu = document.getElementById('vehicleTypeDropdownMenu');
            if (menu) menu.classList.add('hidden');
            if (activeInstance) {
                const tr = document.getElementById(activeInstance.triggerId);
                if (tr) {
                    tr.setAttribute('aria-expanded', 'false');
                    tr.removeAttribute('aria-activedescendant');
                }
            }
            activeInstance = null;
        };

        window.setVehicleTypeDropdownValue = function(hiddenId, value) {
            const inst = instances[hiddenId];
            const hidden = document.getElementById(hiddenId);
            if (!hidden) return;

            hidden.value = value || '';
            if (!inst) return;
            const textEl = document.getElementById(inst.textId);
            if (!textEl) return;

            const catalog = window.vehicleTypesCatalog || {};
            if (value && catalog[value]) {
                textEl.textContent = catalog[value];
                textEl.classList.remove('text-[#9CA3AF]');
                textEl.classList.add('text-[#111827]', 'font-medium');
            } else if (value) {
                textEl.textContent = value;
                textEl.classList.remove('text-[#9CA3AF]');
                textEl.classList.add('text-[#111827]', 'font-medium');
            } else {
                textEl.textContent = 'Chọn loại phương tiện';
                textEl.classList.add('text-[#9CA3AF]');
                textEl.classList.remove('text-[#111827]', 'font-medium');
            }
        };

        function registerDropdown(triggerId, hiddenId, textId) {
            const trigger = document.getElementById(triggerId);
            if (!trigger) return;
            trigger.setAttribute('aria-controls', 'vehicleTypeDropdownMenu');
            const inst = { triggerId, hiddenId, textId };
            instances[hiddenId] = inst;

            trigger.addEventListener('click', (e) => {
                e.stopPropagation();
                if (activeInstance && activeInstance.hiddenId === hiddenId) {
                    window.closeAllVehicleTypeDropdowns();
                } else {
                    renderMenu(inst);
                }
            });

            trigger.addEventListener('keydown', (e) => {
                const menu = document.getElementById('vehicleTypeDropdownMenu');
                const isOpen = activeInstance && activeInstance.hiddenId === hiddenId && menu && !menu.classList.contains('hidden');

                if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    if (!isOpen) {
                        renderMenu(inst);
                        return;
                    }
                    const items = menu.querySelectorAll('[role="option"]');
                    if (!items.length) return;
                    highlightedIndex = e.key === 'ArrowDown'
                        ? (highlightedIndex + 1) % items.length
                        : (highlightedIndex - 1 + items.length) % items.length;
                    syncHighlight(menu);
                } else if (e.key === 'Enter' && isOpen) {
                    e.preventDefault();
                    const items = menu.querySelectorAll('[role="option"]');
                    const chosen = items[highlightedIndex];
                    if (chosen) {
                        window.setVehicleTypeDropdownValue(hiddenId, chosen.getAttribute('data-value') || '');
                    }
                    window.closeAllVehicleTypeDropdowns();
                } else if (e.key === 'Escape' && isOpen) {
                    e.stopPropagation();
                    window.closeAllVehicleTypeDropdowns();
                    trigger.focus();
                } else if (e.key === 'Tab' && isOpen) {
                    window.closeAllVehicleTypeDropdowns();
                }
            });
        }

        document.addEventListener('DOMContentLoaded', () => {
            registerDropdown('veh_type_btn', 'veh_type', 'veh_type_text');
            registerDropdown('edit_vehicle_type_btn', 'edit_vehicle_type', 'edit_vehicle_type_text');
        });

        window.addEventListener('scroll', (e) => {
            if (!activeInstance) return;
            const menu = document.getElementById('vehicleTypeDropdownMenu');
            if (menu && e.target === menu) return;
            const trigger = document.getElementById(activeInstance.triggerId);
            if (menu && trigger && !menu.classList.contains('hidden')) {
                positionMenu(menu, trigger);
            }
        }, true);

        document.addEventListener('click', (e) => {
            if (!activeInstance) return;
            const menu = document.getElementById('vehicleTypeDropdownMenu');
            const trigger = document.getElementById(activeInstance.triggerId);
            if (menu && !menu.contains(e.target) && trigger && !trigger.contains(e.target)) {
                window.closeAllVehicleTypeDropdowns();
            }
        });

        const repositionActiveVehicleMenu = () => {
            if (activeInstance) {
                const menu = document.getElementById('vehicleTypeDropdownMenu');
                const trigger = document.getElementById(activeInstance.triggerId);
                if (menu && trigger && !menu.classList.contains('hidden')) {
                    positionMenu(menu, trigger);
                }
            }
        };

        window.addEventListener('resize', repositionActiveVehicleMenu);
        if (window.visualViewport) {
            window.visualViewport.addEventListener('resize', repositionActiveVehicleMenu);
            window.visualViewport.addEventListener('scroll', repositionActiveVehicleMenu);
        }

        document.addEventListener('keydown', (e) => {
            if (e.key !== 'Escape') return;
            const menu = document.getElementById('vehicleTypeDropdownMenu');
            if (menu && !menu.classList.contains('hidden')) {
                window.closeAllVehicleTypeDropdowns();
                return;
            }
            const picker = document.getElementById('apartmentPickerModal');
            if (picker && !picker.classList.contains('hidden')) {
                window.closeApartmentPickerModal?.();
                return;
            }
            ['createVehicleModal', 'editVehicleModal', 'vehicleDetailModal', 'cancelVehicleModal'].forEach(id => {
                const m = document.getElementById(id);
                if (m && !m.classList.contains('hidden')) {
                    if (id === 'createVehicleModal') closeCreateVehicleModal();
                    if (id === 'editVehicleModal') closeEditVehicleModal();
                    if (id === 'vehicleDetailModal') closeVehicleDetailModal();
                    if (id === 'cancelVehicleModal') closeCancelVehicleModal();
                }
            });
        });
    })();
</script>
@include('residents.partials.apartment-picker-modal')
@endsection
