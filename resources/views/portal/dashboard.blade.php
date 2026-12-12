@extends('layouts.portal', [
    'title' => 'Trang chủ Cư dân · GGMB',
    'portalType' => 'resident',
    'activeTab' => 'dashboard'
])

@section('content')
@php
    $ticketStatusMap = [
        'WAITING' => ['label' => 'Chờ xử lý', 'class' => 'bg-[#E4EFE9] text-[#0E4D3C]'],
        'ASSIGNED' => ['label' => 'Đã tiếp nhận', 'class' => 'bg-sky-50 text-sky-700'],
        'PROCESSING' => ['label' => 'Đang xử lý', 'class' => 'bg-amber-50 text-amber-700'],
        'RESOLVED' => ['label' => 'Đã xử lý', 'class' => 'bg-emerald-50 text-emerald-700'],
        'CLOSED' => ['label' => 'Đã đóng', 'class' => 'bg-gray-100 text-gray-600'],
        'CANCELLED' => ['label' => 'Đã hủy', 'class' => 'bg-rose-50 text-rose-700'],
    ];
@endphp

<div class="space-y-6">
    @php
        $residentApartments = isset($apartments) && $apartments->isNotEmpty()
            ? $apartments
            : ($apartment ? collect([$apartment]) : collect([]));
        $aptCount = $residentApartments->count();
    @endphp
    <!-- Hero Welcome Banner -->
    <div class="bg-white border border-[#E5E7EB] rounded-[16px] p-6 sm:p-7 shadow-2xs flex flex-col md:flex-row md:items-center md:justify-between gap-5">
        <div class="space-y-1.5">
            <div class="flex flex-wrap items-center gap-2">
                @forelse ($residentApartments as $aptItem)
                    @php
                        $isCurrentApt = $apartment && (int) $aptItem->ApartmentId === (int) $apartment->ApartmentId;
                        $aptBuilding = $aptItem->floor?->building?->BuildingName ?? 'GGMB Residence';
                        $aptFloor = $aptItem->floor?->FloorNumber;
                    @endphp
                    @if ($aptCount > 1)
                        <a
                            href="{{ route('portal.dashboard', ['apartment_id' => $aptItem->ApartmentId]) }}"
                            class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full text-[11.5px] font-semibold transition-colors {{ $isCurrentApt ? 'bg-[#0E4D3C] text-white' : 'bg-[#E4EFE9] text-[#0E4D3C] hover:bg-[#D1E5DB]' }}"
                            title="Xem biểu đồ điện nước căn {{ $aptItem->ApartmentNumber }}"
                        >
                            <span class="w-1.5 h-1.5 rounded-full {{ $isCurrentApt ? 'bg-white' : 'bg-[#0E4D3C]' }}"></span>
                            <span>{{ $aptBuilding }}@if ($aptFloor !== null) · Tầng {{ $aptFloor }} @endif · Căn hộ {{ $aptItem->ApartmentNumber }}</span>
                        </a>
                    @else
                        <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-[#E4EFE9] text-[#0E4D3C] text-[11.5px] font-semibold">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#0E4D3C]"></span>
                            <span>{{ $aptBuilding }}@if ($aptFloor !== null) · Tầng {{ $aptFloor }} @endif · Căn hộ {{ $aptItem->ApartmentNumber }}</span>
                        </div>
                    @endif
                @empty
                    <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-[#E4EFE9] text-[#0E4D3C] text-[11.5px] font-semibold">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#0E4D3C]"></span>
                        <span>GGMB Residence · Căn hộ —</span>
                    </div>
                @endforelse
            </div>
            <h1 class="text-[24px] sm:text-[26px] font-bold text-[#111827] tracking-tight">
                Xin chào, {{ $user->FullName }}
            </h1>
            <p class="text-[13.5px] text-[#6B7280]">
                Theo dõi công nợ, biểu đồ điện nước hàng tháng, thành viên, phương tiện và yêu cầu hỗ trợ.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <a href="{{ route('portal.invoices') }}" class="inline-flex items-center gap-2 h-[40px] px-4 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-[13px] font-semibold rounded-[10px] transition-colors shadow-2xs">
                <span>Thanh toán hóa đơn</span>
            </a>
            <a href="{{ route('portal.tickets') }}" class="inline-flex items-center gap-2 h-[40px] px-4 bg-white hover:bg-[#F8FAF8] border border-[#E5E7EB] text-[#374151] text-[13px] font-semibold rounded-[10px] transition-colors">
                <span>Gửi yêu cầu hỗ trợ</span>
            </a>
        </div>
    </div>

    <!-- 3 KPI Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 ggmb-stagger">
        <a href="{{ route('portal.invoices') }}" class="ggmb-card-hover bg-white border border-[#E5E7EB] rounded-[16px] p-5 sm:p-6 flex flex-col justify-between focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0E4D3C]/40">
            <div class="flex items-center justify-between">
                <span class="text-[11.5px] font-bold uppercase tracking-wider text-[#6B7280]">HÓA ĐƠN CHỜ THANH TOÁN</span>
                <span class="w-8 h-8 rounded-[8px] bg-amber-50 text-amber-700 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/></svg>
                </span>
            </div>
            <div class="mt-3">
                <div class="text-[24px] font-bold text-[#111827] font-mono">{{ number_format($unpaidTotal, 0, ',', '.') }} đ</div>
                <div class="text-[12.5px] text-[#6B7280] mt-1">
                    {{ $unpaidInvoices->count() > 0 ? $unpaidInvoices->count() . ' hóa đơn chưa thanh toán' : 'Đã thanh toán đầy đủ' }}
                </div>
            </div>
        </a>

        <a href="{{ route('portal.profile') }}" class="ggmb-card-hover bg-white border border-[#E5E7EB] rounded-[16px] p-5 sm:p-6 flex flex-col justify-between focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0E4D3C]/40">
            <div class="flex items-center justify-between">
                <span class="text-[11.5px] font-bold uppercase tracking-wider text-[#6B7280]">
                    @if($aptCount > 1)
                        HỒ SƠ CĂN HỘ ({{ $aptCount }} CĂN)
                    @else
                        HỒ SƠ CĂN HỘ {{ $apartment?->ApartmentNumber ?? '—' }}
                    @endif
                </span>
                <span class="w-8 h-8 rounded-[8px] bg-[#E4EFE9] text-[#0E4D3C] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                </span>
            </div>
            <div class="mt-3">
                @if($aptCount > 1)
                    <div class="text-[18px] font-bold text-[#111827] truncate" title="{{ $apartments->pluck('ApartmentNumber')->implode(', ') }}">
                        Căn {{ $apartments->pluck('ApartmentNumber')->implode(', ') }}
                    </div>
                    <div class="text-[12.5px] text-[#6B7280] mt-1">
                        Tổng {{ number_format((float) $apartments->sum('Area'), 1) }} m² · {{ $vehicles->count() }} phương tiện
                    </div>
                @else
                    <div class="text-[20px] font-bold text-[#111827]">
                        {{ $apartment?->Area ? number_format((float) $apartment->Area, 1) . ' m²' : 'Đang cư trú' }}
                    </div>
                    <div class="text-[12.5px] text-[#6B7280] mt-1">
                        {{ $members->count() }} thành viên · {{ $vehicles->count() }} phương tiện
                    </div>
                @endif
            </div>
        </a>

        <a href="{{ route('portal.tickets') }}" class="ggmb-card-hover bg-white border border-[#E5E7EB] rounded-[16px] p-5 sm:p-6 flex flex-col justify-between focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0E4D3C]/40">
            <div class="flex items-center justify-between">
                <span class="text-[11.5px] font-bold uppercase tracking-wider text-[#6B7280]">YÊU CẦU ĐANG MỞ</span>
                <span class="w-8 h-8 rounded-[8px] bg-sky-50 text-sky-700 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
                </span>
            </div>
            <div class="mt-3">
                <div class="text-[24px] font-bold text-[#111827]">{{ $openTicketsCount }} yêu cầu</div>
                <div class="text-[12.5px] text-[#6B7280] mt-1">
                    {{ $openTicketsCount > 0 ? 'Đang chờ tiếp nhận / xử lý' : 'Không có yêu cầu mở' }}
                </div>
            </div>
        </a>
    </div>

    <!-- Row 1: Biểu đồ Điện Nước hàng tháng (7 cols) & Thành viên + Phương tiện (5 cols) -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <!-- Biểu đồ thống kê điện nước hàng tháng -->
        <div class="xl:col-span-7 bg-white border border-[#E5E7EB] rounded-[16px] p-6 shadow-2xs flex flex-col justify-between">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-[#F3F4F6]">
                <div>
                    <h2 class="text-[16px] font-bold text-[#111827]">Thống kê Điện &amp; Nước hàng tháng</h2>
                    <p class="text-[12.5px] text-[#6B7280] mt-0.5">So sánh sản lượng tiêu thụ theo từng kỳ hóa đơn</p>
                </div>
                <div class="flex items-center gap-4 text-[12px] text-[#4B5563]">
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-[#0E4D3C]"></span> Điện (kWh)</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-sky-500"></span> Nước (m³)</span>
                </div>
            </div>

            @if ($utilityPeriods->isNotEmpty())
                @php
                    $chartPeriods = $utilityPeriods->reverse()->values();
                    $maxElec = max(1, $chartPeriods->max('electric'));
                    $maxWater = max(1, $chartPeriods->max('water'));
                @endphp
                <div class="pt-6 pb-2">
                    <div class="relative">
                        <div class="pointer-events-none absolute inset-0 flex flex-col justify-between pb-2">
                            <div class="border-b border-dashed border-[#E5E7EB]/70"></div>
                            <div class="border-b border-dashed border-[#E5E7EB]/70"></div>
                            <div class="border-b border-dashed border-[#E5E7EB]/70"></div>
                        </div>
                        <div class="relative grid gap-4 items-end h-[180px] border-b border-[#E5E7EB] pb-2" style="grid-template-columns: repeat({{ max(1, $chartPeriods->count()) }}, minmax(0, 1fr));">
                            @foreach ($chartPeriods as $cp)
                                @php
                                    $ePct = max(8, min(100, round(($cp->electric / $maxElec) * 100)));
                                    $wPct = max(8, min(100, round(($cp->water / $maxWater) * 100)));
                                @endphp
                                <div class="flex flex-col items-center justify-end h-full gap-2 min-w-0">
                                    <div class="flex items-end justify-center gap-2 h-full w-full px-1 sm:px-2">
                                        <div class="flex flex-col items-center justify-end h-full flex-1 max-w-[34px]">
                                            <span class="text-[10.5px] font-mono font-semibold text-[#0E4D3C] mb-1">{{ number_format($cp->electric, 0) }}</span>
                                            <div class="w-full bg-[#0E4D3C] rounded-t-[6px] transition-all" style="height: {{ $ePct }}%" title="Điện: {{ $cp->electric }} kWh"></div>
                                        </div>
                                        <div class="flex flex-col items-center justify-end h-full flex-1 max-w-[34px]">
                                            <span class="text-[10.5px] font-mono font-semibold text-sky-600 mb-1">{{ number_format($cp->water, 0) }}</span>
                                            <div class="w-full bg-sky-500 rounded-t-[6px] transition-all" style="height: {{ $wPct }}%" title="Nước: {{ $cp->water }} m³"></div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="grid gap-4 pt-2.5 text-center" style="grid-template-columns: repeat({{ max(1, $chartPeriods->count()) }}, minmax(0, 1fr));">
                        @foreach ($chartPeriods as $cp)
                            <div class="text-[12px] font-semibold text-[#374151] truncate">Kỳ {{ $cp->period }}</div>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="py-12 text-center text-[13px] text-[#6B7280]">
                    Chưa có dữ liệu chỉ số điện nước hàng tháng.
                </div>
            @endif
        </div>

        <!-- Thành viên & Phương tiện căn hộ -->
        <div class="xl:col-span-5 bg-white border border-[#E5E7EB] rounded-[16px] p-6 shadow-2xs space-y-5">
            <!-- Thành viên -->
            <div>
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-[15px] font-bold text-[#111827]">Thành viên căn hộ</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-[11.5px] font-semibold bg-[#E4EFE9] text-[#0E4D3C]">
                        {{ $members->count() }} người
                    </span>
                </div>
                @if ($members->isNotEmpty())
                    <div class="space-y-2">
                        @foreach ($members as $m)
                            <div class="flex items-center justify-between gap-2 p-2.5 rounded-[10px] bg-[#F8FAF8] border border-[#E5E7EB]/80">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="text-[13px] font-semibold text-[#111827] truncate">{{ $m->user?->FullName ?? 'Cư dân' }}</span>
                                    @if ($aptCount > 1 && $m->apartment?->ApartmentNumber)
                                        <span class="px-1.5 py-0.5 rounded bg-[#E4EFE9] text-[#0E4D3C] text-[10.5px] font-mono font-semibold shrink-0">Căn {{ $m->apartment->ApartmentNumber }}</span>
                                    @endif
                                </div>
                                <span class="text-[12px] font-mono text-[#6B7280] shrink-0">{{ $m->user?->Phone ?? '—' }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="py-3 text-[12.5px] text-[#6B7280]">Chưa có thông tin thành viên.</div>
                @endif
            </div>

            <!-- Phương tiện -->
            <div class="pt-4 border-t border-[#F3F4F6]">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-[15px] font-bold text-[#111827]">Phương tiện đăng ký</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-[11.5px] font-semibold bg-[#F3F4F6] text-[#374151]">
                        {{ $vehicles->count() }} xe
                    </span>
                </div>
                @if ($vehicles->isNotEmpty())
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        @foreach ($vehicles as $v)
                            @php
                                $vTypeLabel = match (strtoupper((string) $v->VehicleType)) {
                                    'CAR' => 'Ô tô',
                                    'MOTORBIKE' => 'Xe máy',
                                    'BICYCLE', 'ELECTRIC_BIKE' => 'Xe đạp / Điện',
                                    default => $v->VehicleType,
                                };
                            @endphp
                            <div class="flex items-center justify-between gap-2 p-2.5 rounded-[10px] bg-[#F8FAF8] border border-[#E5E7EB]/80">
                                <div class="min-w-0">
                                    <div class="font-mono font-bold text-[12.5px] text-[#111827] truncate">{{ $v->LicensePlate }}</div>
                                    @if ($aptCount > 1 && $v->apartment?->ApartmentNumber)
                                        <div class="text-[10.5px] font-mono text-[#0E4D3C] font-semibold">Căn {{ $v->apartment->ApartmentNumber }}</div>
                                    @endif
                                </div>
                                <span class="text-[11.5px] text-[#6B7280] shrink-0">{{ $vTypeLabel }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="py-3 text-[12.5px] text-[#6B7280]">Chưa có phương tiện nào đăng ký.</div>
                @endif
            </div>
        </div>
    </div>

    <!-- Row 2: Ticket mới cập nhật (6 cols) & Thông báo từ BQL (6 cols) -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <!-- Ticket mới cập nhật -->
        <div class="xl:col-span-6 bg-white border border-[#E5E7EB] rounded-[16px] p-6 shadow-2xs flex flex-col">
            <div class="flex items-center justify-between pb-4 border-b border-[#F3F4F6]">
                <div>
                    <h2 class="text-[16px] font-bold text-[#111827]">Yêu cầu hỗ trợ mới cập nhật</h2>
                    <p class="text-[12.5px] text-[#6B7280] mt-0.5">Theo dõi tiến độ xử lý các phiếu gần nhất</p>
                </div>
                <a href="{{ route('portal.tickets') }}" class="text-[12.5px] font-semibold text-[#0E4D3C] hover:underline">
                    Xem tất cả →
                </a>
            </div>

            <div class="divide-y divide-[#F3F4F6] mt-2 flex-1">
                @forelse ($recentTickets as $t)
                    @php
                        $tst = $ticketStatusMap[$t->Status] ?? ['label' => $t->Status, 'class' => 'bg-gray-100 text-gray-600'];
                    @endphp
                    <a href="{{ route('portal.tickets.show', $t->TicketId) }}" class="py-3.5 flex items-center justify-between gap-3 group hover:bg-[#F8FAF8] -mx-3 px-3 rounded-[10px] transition-colors">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-[12px] font-bold text-[#0E4D3C]">#{{ $t->TicketId }}</span>
                                <h3 class="text-[13.5px] font-semibold text-[#111827] group-hover:text-[#0E4D3C] truncate">{{ $t->Subject }}</h3>
                            </div>
                            <div class="text-[11.5px] text-[#6B7280] mt-0.5">
                                Cập nhật: {{ $t->UpdatedAt ? \Carbon\Carbon::parse($t->UpdatedAt)->format('d/m/Y H:i') : ($t->CreatedAt ? \Carbon\Carbon::parse($t->CreatedAt)->format('d/m/Y H:i') : '—') }}
                            </div>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold shrink-0 {{ $tst['class'] }}">
                            {{ $tst['label'] }}
                        </span>
                    </a>
                @empty
                    <div class="py-10 text-center text-[13px] text-[#6B7280]">
                        Bạn chưa có yêu cầu hỗ trợ nào.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Thông báo từ BQL -->
        <div class="xl:col-span-6 bg-white border border-[#E5E7EB] rounded-[16px] p-6 shadow-2xs flex flex-col">
            <div class="flex items-center justify-between pb-4 border-b border-[#F3F4F6]">
                <div>
                    <h2 class="text-[16px] font-bold text-[#111827]">Thông báo từ Ban quản lý</h2>
                    <p class="text-[12.5px] text-[#6B7280] mt-0.5">Tin tức vận hành, lịch bảo trì và nhắc phí</p>
                </div>
                <span class="px-2.5 py-0.5 rounded-full text-[11.5px] font-semibold bg-[#F3F4F6] text-[#374151]">
                    {{ $notifications->count() }} tin
                </span>
            </div>

            <div class="divide-y divide-[#F3F4F6] mt-2 flex-1">
                @forelse ($notifications as $nr)
                    @php $notif = $nr->notification; @endphp
                    @if ($notif)
                        <a href="{{ route('portal.notifications.show', $notif->NotificationId) }}" class="py-3.5 flex items-start justify-between gap-4 group hover:bg-[#F8FAF8] -mx-3 px-3 rounded-[10px] transition-colors">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    @if (! $nr->IsRead)
                                        <span class="w-2 h-2 rounded-full bg-[#0E4D3C] shrink-0"></span>
                                    @endif
                                    <h3 class="text-[13.5px] font-semibold text-[#111827] group-hover:text-[#0E4D3C] truncate">
                                        {{ $notif->Title }}
                                    </h3>
                                </div>
                                <p class="text-[12px] text-[#6B7280] mt-1 line-clamp-1">
                                    {{ \Illuminate\Support\Str::limit(strip_tags((string) $notif->Content), 90) }}
                                </p>
                            </div>
                            <span class="text-[11.5px] text-[#9CA3AF] shrink-0 mt-0.5">
                                {{ $notif->CreatedAt ? \Carbon\Carbon::parse($notif->CreatedAt)->format('d/m/Y') : '—' }}
                            </span>
                        </a>
                    @endif
                @empty
                    <div class="py-10 text-center text-[13px] text-[#6B7280]">
                        Chưa có thông báo nào từ Ban quản lý.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
