@extends('layouts.app', [
    'title' => 'Danh sách căn hộ · GGMB',
    'active' => 'apartments',
    'breadcrumbs' => ['GGMB', 'Căn hộ']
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
            Danh sách căn hộ
        </h1>
        <p class="mt-1 text-[13px] leading-[20px] text-[#6b7280]">
            Tra cứu, tạo và cập nhật căn hộ
        </p>
    </div>

    <!-- Filters & Action Button Row -->
    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 pt-2">
        <!-- Filter Controls -->
        <form method="GET" action="{{ route('apartments.index') }}" class="flex flex-wrap items-center gap-3 flex-1">
            <!-- Tòa · BuildingId -->
            <div class="w-full sm:w-[210px]">
                <label for="buildingIdSelect" class="sr-only">
                    Tòa · BuildingId
                </label>
                <div class="relative">
                    <select
                        id="buildingIdSelect"
                        name="building_id"
                        class="w-full h-[40px] px-3 bg-white border border-[#e5e7eb] rounded-[8px] text-[13.5px] text-[#111827] appearance-none focus:outline-none focus:border-[#0e4d3c] focus:ring-1 focus:ring-[#0e4d3c] cursor-pointer"
                    >
                        <option value="">Tất cả tòa nhà</option>
                        @foreach ($buildings as $b)
                            <option value="{{ $b->BuildingId }}" {{ request('building_id') == $b->BuildingId ? 'selected' : '' }}>
                                {{ $b->BuildingId }} · {{ $b->BuildingName }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Tầng · FloorId -->
            <div class="w-full sm:w-[170px]">
                <label for="floorIdSelect" class="sr-only">
                    Tầng · FloorId
                </label>
                <div class="relative">
                    <select
                        id="floorIdSelect"
                        name="floor_number"
                        class="w-full h-[40px] px-3 bg-white border border-[#e5e7eb] rounded-[8px] text-[13.5px] text-[#111827] appearance-none focus:outline-none focus:border-[#0e4d3c] focus:ring-1 focus:ring-[#0e4d3c] cursor-pointer"
                    >
                        <option value="">Tất cả tầng</option>
                        @foreach ($floorNumbers as $floorNum)
                            <option value="{{ $floorNum }}" {{ (string) request('floor_number') === (string) $floorNum ? 'selected' : '' }}>
                                Tầng {{ $floorNum }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Trạng thái · Status -->
            <div class="w-full sm:w-[210px]">
                <label for="statusSelect" class="sr-only">
                    Trạng thái · Status
                </label>
                <div class="relative">
                    <select
                        id="statusSelect"
                        name="status"
                        class="w-full h-[40px] px-3 bg-white border border-[#e5e7eb] rounded-[8px] text-[13.5px] text-[#111827] appearance-none focus:outline-none focus:border-[#0e4d3c] focus:ring-1 focus:ring-[#0e4d3c] cursor-pointer"
                    >
                        <option value="">Tất cả trạng thái</option>
                        <option value="OCCUPIED" {{ request('status') === 'OCCUPIED' ? 'selected' : '' }}>Đang ở (OCCUPIED)</option>
                        <option value="VACANT" {{ request('status') === 'VACANT' ? 'selected' : '' }}>Trống (VACANT)</option>
                        <option value="SUSPENDED" {{ request('status') === 'SUSPENDED' ? 'selected' : '' }}>Ngừng hoạt động (SUSPENDED)</option>
                    </select>
                </div>
            </div>

            <!-- Tìm kiếm số căn hộ / mô tả -->
            <div class="flex-1 min-w-[200px]">
                <label for="keywordInput" class="sr-only">Tìm số căn hộ hoặc mô tả</label>
                <input
                    id="keywordInput"
                    type="text"
                    name="keyword"
                    value="{{ request('keyword') }}"
                    placeholder="Tìm số căn hộ, mô tả..."
                    class="w-full h-[40px] px-3 bg-white border border-[#e5e7eb] rounded-[8px] text-[13.5px] text-[#111827] placeholder-[#9ca3af] focus:outline-none focus:border-[#0e4d3c] focus:ring-1 focus:ring-[#0e4d3c]"
                />
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    class="h-[40px] px-4 bg-white hover:bg-[#f9fafb] border border-[#e5e7eb] rounded-[8px] text-[13px] font-medium text-[#374151] transition-colors cursor-pointer"
                >
                    Tìm
                </button>
                <a
                    href="{{ route('apartments.index') }}"
                    class="h-[40px] px-4 bg-[#f3f4f6] hover:bg-[#e5e7eb] rounded-[8px] text-[13px] font-medium text-[#374151] transition-colors inline-flex items-center justify-center"
                >
                    Đặt lại
                </a>
            </div>
        </form>

        <!-- Right: Nút ＋ Thêm căn hộ -->
        <div class="shrink-0">
            <button
                type="button"
                onclick="openCreateApartmentModal()"
                class="w-full sm:w-[196px] h-[40px] px-5 bg-[#0e4d3c] hover:bg-[#0a3d2f] border border-[#0e4d3c] rounded-[8px] text-[13.5px] font-semibold text-white transition-colors cursor-pointer flex items-center justify-center whitespace-nowrap shadow-sm"
            >
                ＋ Thêm căn hộ
            </button>
        </div>
    </div>

    <!-- Data Table (Bảng dữ liệu) -->
    <div class="bg-white border border-[#e5e7eb] rounded-[14px] overflow-x-auto shadow-none" data-name="Bảng dữ liệu">
        <!-- Table Header (Tiêu đề cột) -->
        <div class="bg-[#f2f6f4] border-b border-[#e5e7eb] flex h-[44px] items-center text-[#374151] text-[12px] font-semibold select-none px-4 min-w-[780px]">
            <div class="w-[70px] min-w-[70px]">
                ID
            </div>
            <div class="w-[140px] min-w-[140px]">
                Số căn hộ
            </div>
            <div class="w-[110px] min-w-[110px]">
                Tầng
            </div>
            <div class="w-[180px] min-w-[180px]">
                Trạng thái
            </div>
            <div class="flex-1 min-w-[180px]">
                Mô tả
            </div>
            <div class="w-[140px] min-w-[140px] text-[#0e4d3c]">
                Thao tác
            </div>
        </div>

        <!-- Table Rows -->
        @forelse ($apartments as $apt)
            <div
                class="border-b last:border-b-0 border-[#e5e7eb] flex h-[52px] items-center text-[#374151] text-[13.5px] hover:bg-[#f9fbfa] transition-colors cursor-pointer px-4 min-w-[780px]"
                onclick="if(!event.target.closest('a') && !event.target.closest('button')) openApartmentDrawer({{ $apt->ApartmentId }})"
            >
                <div class="w-[70px] min-w-[70px] font-normal font-mono text-[#6b7280]">
                    {{ $apt->ApartmentId }}
                </div>
                <div class="w-[140px] min-w-[140px] font-semibold text-[#111827]">
                    {{ $apt->ApartmentNumber }}
                </div>
                <div class="w-[110px] min-w-[110px] font-normal">
                    {{ $apt->floor->FloorNumber ?? $apt->FloorId }}
                </div>
                <div class="w-[180px] min-w-[180px]">
                    <button
                        type="button"
                        onclick="event.stopPropagation(); openStatusApartmentModal({{ $apt->ApartmentId }})"
                        title="Thay đổi trạng thái"
                        class="inline-block px-2.5 py-1 text-xs font-semibold rounded-[6px] transition-opacity cursor-pointer {{ $apt->Status === 'OCCUPIED' ? 'text-[#0e4d3c] bg-[#e4efe9]' : (in_array($apt->Status, ['VACANT', 'AVAILABLE']) ? 'text-[#8f5316] bg-[#fff4db]' : 'text-[#6b7280] bg-[#f3f4f6]') }}"
                    >
                        {{ $apt->status_label }}
                        <span class="sr-only">{{ $apt->Status }}</span>
                    </button>
                </div>
                <div class="flex-1 min-w-[180px] font-normal text-[#6b7280] truncate pr-4">
                    {{ $apt->Description ?? '—' }}
                </div>
                <div class="w-[140px] min-w-[140px] flex items-center gap-1.5 text-[13px]">
                    <button
                        type="button"
                        onclick="event.stopPropagation(); openApartmentDrawer({{ $apt->ApartmentId }})"
                        title="Xem chi tiết căn hộ"
                        class="p-1.5 text-[#0E4D3C] hover:bg-[#E4EFE9] rounded-[6px] transition-colors cursor-pointer inline-flex items-center justify-center"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <span class="sr-only">Xem Chi tiết</span>
                    </button>
                    <button
                        type="button"
                        onclick="event.stopPropagation(); openEditApartmentModal({{ $apt->ApartmentId }})"
                        title="Chỉnh sửa căn hộ"
                        class="p-1.5 text-[#374151] hover:text-[#0E4D3C] hover:bg-[#F3F4F6] rounded-[6px] transition-colors cursor-pointer inline-flex items-center justify-center"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        <span class="sr-only">Sửa</span>
                    </button>
                </div>
            </div>
        @empty
            <div class="p-8 text-center text-sm text-[#6b7280]">
                Không tìm thấy căn hộ nào phù hợp với bộ lọc.
            </div>
        @endforelse
    </div>

    <!-- Hàng thông tin & Phân trang -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-1">
        <div class="text-[13px] text-[#6b7280]">
            {{ $apartments->firstItem() ?? 0 }}–{{ $apartments->lastItem() ?? 0 }} / {{ $apartments->total() }} căn hộ · <span class="font-medium text-[#111827]">Chọn bản ghi để mở drawer</span>
        </div>

        @include('layouts.partials.pagination', ['paginator' => $apartments])
    </div>
</div>

<!-- Drawer chi tiết căn hộ · SCR-APT-03 -->
@include('apartments.partials.detail-drawer')

<!-- Modal popup thêm căn hộ · SCR-APT-04 -->
@include('apartments.partials.create-modal')

<!-- Modal popup chỉnh sửa căn hộ · SCR-APT-05 -->
@include('apartments.partials.edit-modal')

<!-- Modal popup thay đổi trạng thái căn hộ · SCR-APT-06 -->
@include('apartments.partials.status-modal')

@php
    $apartmentsJson = [];
    foreach ($apartments as $apt) {
        $residentsList = [];
        foreach ($apt->residents as $res) {
            $residentsList[] = [
                'id' => $res->ApartmentResidentId,
                'userId' => $res->UserId,
                'name' => $res->user->FullName ?? '—',
                'startDate' => $res->StartDate ? \Carbon\Carbon::parse($res->StartDate)->format('d/m/Y') : '—',
                'status' => $res->Status ?? 'ACTIVE',
            ];
        }

        $vehiclesList = [];
        foreach ($apt->vehicles as $v) {
            $vehiclesList[] = [
                'id' => $v->VehicleId,
                'plate' => $v->LicensePlate,
                'type' => $v->VehicleType,
                'typeLabel' => $v->type_label,
                'createdAt' => $v->CreatedAt ? \Carbon\Carbon::parse($v->CreatedAt)->format('d/m/Y') : '—',
            ];
        }

        $meterPeriod = '—';
        $electricMeter = null;
        $waterMeter = null;
        if ($apt->meterReadings->isNotEmpty()) {
            $latestPeriod = $apt->meterReadings
                ->sortByDesc(fn ($m) => \App\Services\ApartmentService::billingPeriodSortKey($m->BillingPeriod))
                ->first()?->BillingPeriod;
            $meterPeriod = $latestPeriod ?? '—';
            $periodReadings = $latestPeriod ? $apt->meterReadings->where('BillingPeriod', $latestPeriod) : $apt->meterReadings;

            $elec = $periodReadings->first(fn ($m) => strtoupper((string) ($m->feeType->Code ?? '')) === 'ELECTRIC' || str_contains(mb_strtolower($m->feeType->Name ?? ''), 'điện'));
            $water = $periodReadings->first(fn ($m) => strtoupper((string) ($m->feeType->Code ?? '')) === 'WATER' || str_contains(mb_strtolower($m->feeType->Name ?? ''), 'nước'));
            if ($elec) {
                $electricMeter = [
                    'prev' => (int) $elec->PreviousReading,
                    'curr' => (int) $elec->CurrentReading,
                    'consumption' => (int) $elec->Consumption,
                ];
            }
            if ($water) {
                $waterMeter = [
                    'prev' => (int) $water->PreviousReading,
                    'curr' => (int) $water->CurrentReading,
                    'consumption' => (int) $water->Consumption,
                ];
            }
        }

        $unpaid = $apt->invoices->whereIn('Status', ['UNPAID', 'OVERDUE']);
        if ($unpaid->isNotEmpty()) {
            $totalDebt = $unpaid->sum('TotalAmount');
            $invoiceIds = $unpaid->pluck('InvoiceId')->join(', ');
            $statuses = $unpaid->pluck('Status')->unique()->join(', ');
            $debtNote = 'NỢ PHÍ: '.number_format($totalDebt, 0, ',', '.')." đ · InvoiceId {$invoiceIds} ({$statuses})";
        } else {
            $debtNote = 'Không có nợ phí phát sinh.';
        }

        $apartmentsJson[$apt->ApartmentId] = [
            'ApartmentId' => $apt->ApartmentId,
            'ApartmentNumber' => $apt->ApartmentNumber,
            'Area' => $apt->Area !== null ? (float) $apt->Area : null,
            'FloorId' => $apt->FloorId,
            'FloorNumber' => $apt->floor->FloorNumber ?? $apt->FloorId,
            'BuildingName' => $apt->floor->building->BuildingName ?? '—',
            'Status' => $apt->Status ?? 'VACANT',
            'StatusLabel' => $apt->status_label,
            'Description' => $apt->Description,
            'residents' => $residentsList,
            'vehicles' => $vehiclesList,
            'meterPeriod' => $meterPeriod,
            'electricMeter' => $electricMeter,
            'waterMeter' => $waterMeter,
            'debtNote' => $debtNote,
            'hasDebt' => $unpaid->isNotEmpty(),
            'auditInfo' => 'CreatedAt: '.($apt->CreatedAt ?? '—').' · UpdatedAt: '.($apt->UpdatedAt ?? '—').' · IsDeleted: '.(! empty($apt->IsDeleted) ? 'TRUE' : 'FALSE'),
        ];
    }
@endphp

<script>
    window.apartmentsMap = @json($apartmentsJson);

    function escapeAptDrawerHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function openApartmentDrawer(apartmentId) {
        const data = window.apartmentsMap ? window.apartmentsMap[apartmentId] : null;
        if (!data) return;

        document.getElementById('drawer-title').textContent = `Căn hộ ${data.ApartmentNumber}`;
        document.getElementById('drawer-subtitle').textContent =
            `ApartmentId = ${data.ApartmentId} · Tầng ${data.FloorNumber} (${data.BuildingName}) · ${data.StatusLabel}`;

        document.getElementById('drawer-apartment-number').textContent = data.ApartmentNumber;
        const areaEl = document.getElementById('drawer-apartment-area');
        if (areaEl) {
            areaEl.textContent = data.Area ? `${Number(data.Area).toFixed(1)} m²` : '—';
        }
        document.getElementById('drawer-apartment-desc').textContent = data.Description || '—';

        const resContainer = document.getElementById('drawer-residents-list');
        resContainer.textContent = '';
        const activeResidents = (data.residents || []).filter(r => r.status === 'ACTIVE');
        if (activeResidents.length > 0) {
            activeResidents.forEach(r => {
                const row = document.createElement('div');
                row.className = 'border-b last:border-b-0 border-[#E5E7EB] flex h-[44px] items-center text-[13px] text-[#374151]';

                const nameCol = document.createElement('div');
                nameCol.className = 'w-[260px] min-w-[260px] px-3 border-r border-[#E5E7EB] h-full flex items-center font-medium text-[#111827] truncate';
                nameCol.textContent = r.name || '—';

                const dateCol = document.createElement('div');
                dateCol.className = 'w-[190px] min-w-[190px] px-3 border-r border-[#E5E7EB] h-full flex items-center text-[#6B7280]';
                dateCol.textContent = r.startDate || '—';

                const statusCol = document.createElement('div');
                statusCol.className = 'flex-1 px-3 h-full flex items-center';
                const badge = document.createElement('span');
                badge.className = 'inline-block px-2 py-0.5 text-xs font-semibold rounded-[6px] ' + (r.status === 'ACTIVE' ? 'bg-[#E4EFE9] text-[#0E4D3C]' : 'bg-gray-100 text-[#6B7280]');
                badge.textContent = r.status === 'ACTIVE' ? 'Đang cư trú' : 'Đã rời đi';
                statusCol.appendChild(badge);

                row.appendChild(nameCol);
                row.appendChild(dateCol);
                row.appendChild(statusCol);
                resContainer.appendChild(row);
            });
        } else {
            const empty = document.createElement('div');
            empty.className = 'p-4 text-center text-[13px] text-[#6B7280]';
            empty.textContent = 'Chưa có cư dân liên kết';
            resContainer.appendChild(empty);
        }

        const vehContainer = document.getElementById('drawer-vehicles-list');
        vehContainer.textContent = '';
        if (data.vehicles && data.vehicles.length > 0) {
            const header = document.createElement('div');
            header.className = 'bg-[#F8FAF8] border-b border-[#E5E7EB] flex h-[38px] items-center text-[12px] font-semibold text-[#6B7280]';
            const hPlate = document.createElement('div');
            hPlate.className = 'w-[220px] min-w-[180px] px-3 border-r border-[#E5E7EB] h-full flex items-center';
            hPlate.textContent = 'Biển số';
            const hType = document.createElement('div');
            hType.className = 'flex-1 px-3 h-full flex items-center';
            hType.textContent = 'Loại phương tiện';
            header.appendChild(hPlate);
            header.appendChild(hType);
            vehContainer.appendChild(header);

            data.vehicles.forEach(v => {
                const row = document.createElement('div');
                row.className = 'border-b last:border-b-0 border-[#E5E7EB] flex h-[42px] items-center text-[13px] text-[#374151]';

                const plateCol = document.createElement('div');
                plateCol.className = 'w-[220px] min-w-[180px] px-3 border-r border-[#E5E7EB] h-full flex items-center font-mono font-semibold text-[#111827]';
                plateCol.textContent = v.plate || '—';

                const typeCol = document.createElement('div');
                typeCol.className = 'flex-1 px-3 h-full flex items-center';
                const badge = document.createElement('span');
                badge.className = 'inline-block px-2 py-0.5 text-xs font-semibold rounded-[6px] bg-[#E4EFE9] text-[#0E4D3C]';
                badge.textContent = v.typeLabel || v.type || '—';
                typeCol.appendChild(badge);

                row.appendChild(plateCol);
                row.appendChild(typeCol);
                vehContainer.appendChild(row);
            });
        } else {
            const emptyVeh = document.createElement('div');
            emptyVeh.className = 'p-4 text-center text-[13px] text-[#6B7280]';
            emptyVeh.textContent = 'Không có phương tiện đăng ký';
            vehContainer.appendChild(emptyVeh);
        }

        const meterTitle = document.getElementById('drawer-meter-title');
        const meterReadings = document.getElementById('drawer-meter-readings');
        meterTitle.textContent = data.meterPeriod && data.meterPeriod !== '—' ? `ĐIỆN / NƯỚC · Kỳ ${data.meterPeriod}` : 'ĐIỆN / NƯỚC';

        const elec = data.electricMeter || null;
        const water = data.waterMeter || null;
        if (elec || water) {
            let cards = '<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">';
            if (elec) {
                cards += `
                    <div class="p-3 bg-white border border-[#E5E7EB] rounded-[8px]">
                        <div class="flex items-center justify-between text-[12px] mb-1.5">
                            <span class="font-semibold text-[#0E4D3C]">Điện (kWh)</span>
                            <span class="font-mono font-bold text-[#0E4D3C]">+${Number(elec.consumption)} kWh</span>
                        </div>
                        <div class="text-[12.5px] text-[#6B7280] font-mono">
                            Cũ: <span class="text-[#111827] font-medium">${Number(elec.prev)}</span>
                            · Mới: <span class="text-[#111827] font-medium">${Number(elec.curr)}</span>
                        </div>
                    </div>
                `;
            }
            if (water) {
                cards += `
                    <div class="p-3 bg-white border border-[#E5E7EB] rounded-[8px]">
                        <div class="flex items-center justify-between text-[12px] mb-1.5">
                            <span class="font-semibold text-sky-700">Nước (m³)</span>
                            <span class="font-mono font-bold text-sky-700">+${Number(water.consumption)} m³</span>
                        </div>
                        <div class="text-[12.5px] text-[#6B7280] font-mono">
                            Cũ: <span class="text-[#111827] font-medium">${Number(water.prev)}</span>
                            · Mới: <span class="text-[#111827] font-medium">${Number(water.curr)}</span>
                        </div>
                    </div>
                `;
            }
            cards += '</div>';
            meterReadings.innerHTML = cards;
        } else {
            meterReadings.innerHTML = `<div class="p-4 border border-[#E5E7EB] rounded-[8px] bg-white text-center text-[13px] text-[#6B7280]">Chưa có chỉ số điện/nước.</div>`;
        }

        const debtNote = document.getElementById('drawer-debt-note');
        if (data.hasDebt) {
            debtNote.className = 'p-3.5 bg-[#FEF3C7] border border-[#FDE68A] rounded-[8px] text-[13px] text-[#92400E] font-medium';
        } else {
            debtNote.className = 'p-3.5 bg-[#E6F5EC] border border-[#C3E6CB] rounded-[8px] text-[13px] text-[#16734B] font-medium';
        }
        debtNote.textContent = data.debtNote;

        window.currentDrawerApartmentId = apartmentId;
        const backdrop = document.getElementById('drawer-backdrop');
        const drawer = document.getElementById('apartment-detail-drawer');
        backdrop.classList.remove('opacity-0', 'pointer-events-none');
        backdrop.classList.add('opacity-100', 'pointer-events-auto');
        drawer.classList.remove('translate-x-full');
        drawer.classList.add('translate-x-0');

        const currentUrl = new URL(window.location.href);
        currentUrl.searchParams.set('selected_id', apartmentId);
        window.history.replaceState({}, '', currentUrl);
    }

    function closeApartmentDrawer() {
        const backdrop = document.getElementById('drawer-backdrop');
        const drawer = document.getElementById('apartment-detail-drawer');
        if (!backdrop || !drawer) return;
        backdrop.classList.remove('opacity-100', 'pointer-events-auto');
        backdrop.classList.add('opacity-0', 'pointer-events-none');
        drawer.classList.remove('translate-x-0');
        drawer.classList.add('translate-x-full');

        const currentUrl = new URL(window.location.href);
        currentUrl.searchParams.delete('selected_id');
        window.history.replaceState({}, '', currentUrl);
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeApartmentDrawer();
            if (typeof closeCreateApartmentModal === 'function') closeCreateApartmentModal();
            if (typeof closeEditApartmentModal === 'function') closeEditApartmentModal();
            if (typeof closeStatusApartmentModal === 'function') closeStatusApartmentModal();
        }
    });
</script>
@endsection
