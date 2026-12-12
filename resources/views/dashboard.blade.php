@extends('layouts.app', [
    'title' => 'Tổng quan vận hành · GGMB',
    'active' => 'overview',
    'breadcrumbs' => ['Quản trị', 'Tổng quan']
])

@section('content')
<div class="w-full space-y-6">
    <!-- Header Title, Live Status Pill & Refresh Button -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-[26px] leading-[34px] font-bold text-[#111827] tracking-tight">
                Tổng quan vận hành
            </h1>
            <p class="mt-1 text-[13.5px] leading-[20px] text-[#6b7280]">
                Theo dõi căn hộ, cư dân, công nợ và yêu cầu hỗ trợ trong phạm vi quản lý.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 self-start sm:self-auto">
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 bg-white border border-[#e5e7eb] rounded-full text-[12px] text-[#374151] font-medium shadow-2xs">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span>Vận hành trực tuyến · Kỳ <strong class="text-[#111827] font-mono">{{ $latestBillingPeriod }}</strong></span>
            </div>

            <a
                href="{{ route('dashboard', ['refresh' => 1]) }}"
                class="h-[36px] px-3.5 bg-white hover:bg-[#f9fafb] border border-[#e5e7eb] rounded-full text-[12.5px] font-medium text-[#374151] transition-colors inline-flex items-center gap-1.5 shrink-0 shadow-2xs"
                title="Xóa cache và cập nhật số liệu mới nhất"
            >
                <svg class="w-3.5 h-3.5 text-[#0e4d3c]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <span>Làm mới số liệu</span>
            </a>
        </div>
    </div>

    <!-- 4 KPI Cards (Interactive Links + Staggered Entrance + Tabular Numerals) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 ggmb-stagger">
        <!-- KPI CĂN HỘ -->
        <a href="{{ route('apartments.index') }}" class="ggmb-card-hover group bg-white border border-[#e5e7eb] rounded-[16px] p-5 shadow-2xs flex flex-col justify-between min-h-[132px]">
            <div class="flex items-center justify-between">
                <span class="text-[12.5px] font-semibold text-[#4b5563] uppercase tracking-wider">
                    Căn hộ <span class="sr-only">CĂN HỘ</span>
                </span>
                <div class="w-8 h-8 rounded-[9px] bg-[#f4f7f5] group-hover:bg-[#e4efe9] text-[#0e4d3c] flex items-center justify-center transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                </div>
            </div>
            <div class="text-[32px] font-extrabold text-[#111827] font-mono tracking-tight leading-none my-2">
                {{ $totalApartments }}
            </div>
            <div class="text-[12px] text-[#6b7280] truncate flex items-center gap-1.5">
                <span class="w-1.5 h-1.5 rounded-full bg-[#0e4d3c] shrink-0"></span>
                <span class="truncate">{{ $occupiedApartments }} đang ở · {{ $vacantApartments }} trống · {{ $otherApartments }} ngừng</span>
            </div>
        </a>

        <!-- KPI CƯ DÂN -->
        <a href="{{ route('residents.index') }}" class="ggmb-card-hover group bg-white border border-[#e5e7eb] rounded-[16px] p-5 shadow-2xs flex flex-col justify-between min-h-[132px]">
            <div class="flex items-center justify-between">
                <span class="text-[12.5px] font-semibold text-[#4b5563] uppercase tracking-wider">
                    Cư dân <span class="sr-only">CƯ DÂN</span>
                </span>
                <div class="w-8 h-8 rounded-[9px] bg-[#f4f7f5] group-hover:bg-[#e4efe9] text-[#0e4d3c] flex items-center justify-center transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </div>
            </div>
            <div class="text-[32px] font-extrabold text-[#111827] font-mono tracking-tight leading-none my-2">
                {{ $totalResidents }}
            </div>
            <div class="text-[12px] text-[#6b7280] truncate">
                {{ $totalResidents }} lượt cư trú hiệu lực
            </div>
        </a>

        <!-- KPI PHƯƠNG TIỆN -->
        <a href="{{ route('vehicles.index') }}" class="ggmb-card-hover group bg-white border border-[#e5e7eb] rounded-[16px] p-5 shadow-2xs flex flex-col justify-between min-h-[132px]">
            <div class="flex items-center justify-between">
                <span class="text-[12.5px] font-semibold text-[#4b5563] uppercase tracking-wider">
                    Phương tiện <span class="sr-only">PHƯƠNG TIỆN</span>
                </span>
                <div class="w-8 h-8 rounded-[9px] bg-[#f4f7f5] group-hover:bg-[#e4efe9] text-[#0e4d3c] flex items-center justify-center transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h2"/></svg>
                </div>
            </div>
            <div class="text-[32px] font-extrabold text-[#111827] font-mono tracking-tight leading-none my-2">
                {{ $totalVehicles }}
            </div>
            <div class="text-[12px] text-[#6b7280] truncate">
                {{ $motorbikes }} xe máy · {{ $cars }} ô tô@if (($otherVehicles ?? 0) > 0) · {{ $otherVehicles }} khác @endif
            </div>
        </a>

        <!-- KPI YÊU CẦU -->
        <a href="{{ route('tickets.index') }}" class="ggmb-card-hover group bg-white border border-[#e5e7eb] rounded-[16px] p-5 shadow-2xs flex flex-col justify-between min-h-[132px]">
            <div class="flex items-center justify-between">
                <span class="text-[12.5px] font-semibold text-[#4b5563] uppercase tracking-wider">
                    Yêu cầu hỗ trợ <span class="sr-only">YÊU CẦU</span>
                </span>
                <div class="w-8 h-8 rounded-[9px] bg-amber-50 group-hover:bg-amber-100 text-amber-700 flex items-center justify-center transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                </div>
            </div>
            <div class="text-[32px] font-extrabold text-[#111827] font-mono tracking-tight leading-none my-2">
                {{ $totalTickets }}
            </div>
            <div class="text-[12px] text-amber-700 font-medium truncate">
                {{ $pendingTickets }} yêu cầu chưa hoàn tất
            </div>
        </a>
    </div>

    <!-- Main Content Grid (Doanh thu nhận vào + Cần ưu tiên đối soát) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
        <!-- Doanh thu nhận vào (Biểu đồ doanh thu) -->
        <div class="lg:col-span-7 xl:col-span-8 bg-white border border-[#e5e7eb] rounded-[16px] p-6 shadow-2xs flex flex-col justify-between min-h-[390px]">
            <div>
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-[16px] font-bold text-[#111827]">
                                Doanh thu nhận vào
                            </h2>
                            <span class="sr-only">Doanh Thu</span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#e4efe9] text-[#0e4d3c]">
                                Thực thu
                            </span>
                        </div>
                        <p class="text-[12.5px] text-[#6b7280] mt-0.5">
                            Sơ đồ tiền thu vào theo từng kỳ hóa đơn · Tổng đã thu <strong class="text-[#111827] font-mono">{{ $totalPaidRevenue }}</strong>
                        </p>
                    </div>

                    <!-- Legend -->
                    <div class="flex items-center gap-4 text-[12px]">
                        <div class="flex items-center gap-1.5 text-[#374151]">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#0e4d3c]"></span>
                            <span class="font-medium">Doanh thu đã thu</span>
                        </div>
                    </div>
                </div>

                <!-- Vùng hiển thị biểu đồ cột (Animated Bar Chart) -->
                @if (count($monthlyRevenue) > 0)
                    @php
                        $ticks = $revenueTicks ?? ['1 tr', '750k', '500k', '250k', '0 đ'];
                    @endphp
                    <div class="pt-4 pb-1">
                        <div class="flex items-stretch gap-3">
                            <!-- Mốc trục tung (Y-axis labels) -->
                            <div class="w-[54px] shrink-0 h-[180px] flex flex-col justify-between text-right pr-1 select-none">
                                @foreach ($ticks as $tick)
                                    <span class="text-[11px] font-mono text-[#6b7280] leading-none">{{ $tick }}</span>
                                @endforeach
                            </div>

                            <!-- Vùng lưới ngang + các cột đã thu -->
                            <div class="relative flex-1 h-[180px]">
                                <!-- Các đường mốc ngang -->
                                <div class="absolute inset-0 flex flex-col justify-between pointer-events-none">
                                    @foreach ($ticks as $tIdx => $tick)
                                        <div class="w-full {{ $loop->last ? 'border-b border-[#d1d5db]' : 'border-b border-dashed border-[#e5e7eb]' }}"></div>
                                    @endforeach
                                </div>

                                <!-- Các cột Bar -->
                                <div class="relative h-full flex items-end justify-around px-2 sm:px-5 gap-3">
                                    @foreach ($monthlyRevenue as $idx => $item)
                                        @php
                                            $h = min(180, max(0, (int) ($item['height'] ?? 0)));
                                        @endphp
                                        <div class="flex flex-col items-center justify-end flex-1 h-full group cursor-pointer z-10">
                                            <!-- Cột doanh thu đã thu + Tooltip nổi phía trên đỉnh cột -->
                                            <div
                                                class="relative w-full max-w-[44px] flex items-end"
                                                style="height: {{ $h }}px;"
                                                title="{{ $item['month'] }} · Đã thu: {{ $item['amount'] }}"
                                            >
                                                <div class="pointer-events-none absolute bottom-full left-1/2 -translate-x-1/2 mb-1.5 opacity-0 group-hover:opacity-100 transition-all duration-200 translate-y-1 group-hover:translate-y-0 text-[11px] font-mono font-bold text-white bg-[#0e4d3c] px-2 py-0.5 rounded-[6px] shadow-sm whitespace-nowrap z-20">
                                                    {{ $item['amount'] }}
                                                </div>
                                                <div
                                                    class="ggmb-bar-grow w-full h-full bg-gradient-to-t from-[#0e4d3c] to-[#16734b] group-hover:from-[#0a3d2f] group-hover:to-[#15803d] rounded-t-[7px] transition-all duration-500 shadow-2xs"
                                                    style="animation-delay: {{ $idx * 0.06 }}s;"
                                                ></div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- Nhãn kỳ / tháng trục hoành (căn thẳng hàng dưới từng cột) -->
                        <div class="flex items-center gap-3 mt-2.5">
                            <div class="w-[54px] shrink-0"></div>
                            <div class="flex-1 flex items-center justify-around px-2 sm:px-5 gap-3">
                                @foreach ($monthlyRevenue as $item)
                                    <span class="flex-1 text-center text-[11.5px] font-medium text-[#4b5563] whitespace-nowrap truncate">
                                        {{ $item['month'] }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @else
                    <div class="h-[210px] flex flex-col items-center justify-center text-center bg-[#f8faf8] border border-dashed border-[#e5e7eb] rounded-[12px] text-[13px] text-[#6b7280]">
                        <span>Chưa có dữ liệu hóa đơn để thống kê doanh thu theo kỳ.</span>
                    </div>
                @endif
            </div>

            <div class="pt-5 border-t border-[#f3f4f6] flex items-center justify-between mt-4">
                <a href="{{ route('invoices.index') }}" class="px-4 py-2 border border-[#e5e7eb] rounded-[10px] bg-white text-[13px] font-semibold text-[#374151] hover:text-[#0e4d3c] hover:bg-[#f8faf8] hover:border-[#cde0d5] transition-all inline-flex items-center gap-2 group shadow-2xs">
                    <span>Quản lý hóa đơn</span>
                    <svg class="w-3.5 h-3.5 text-[#9ca3af] group-hover:text-[#0e4d3c] group-hover:translate-x-0.5 transition-all" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
                <span class="text-[12px] text-[#6b7280]">
                    Kỳ thanh toán gần nhất: <strong class="text-[#111827] font-mono">{{ $latestBillingPeriod }}</strong>
                </span>
            </div>
        </div>

        <!-- Cần ưu tiên đối soát -->
        <div class="lg:col-span-5 xl:col-span-4 bg-white border border-[#e5e7eb] rounded-[16px] p-6 shadow-2xs flex flex-col justify-between min-h-[390px]">
            <div>
                <div class="flex items-center justify-between">
                    <h2 class="text-[16px] font-bold text-[#111827]">
                        Cần ưu tiên đối soát
                    </h2>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200/70">
                        Công nợ
                    </span>
                </div>

                <div class="text-[28px] font-extrabold text-[#8f5316] font-mono tracking-tight mt-2.5 leading-none">
                    <span class="sr-only">Nợ phí: </span>{{ $debtTotal }}
                </div>
                <p class="text-[12px] text-[#6b7280] mt-1.5">
                    Tổng công nợ · {{ $debtCount }} hóa đơn chưa thanh toán
                </p>

                <div class="h-px bg-[#f3f4f6] my-4"></div>

                <!-- Danh sách tối đa 5 hóa đơn quá hạn -->
                <div class="text-[13px] font-semibold text-[#111827] mb-3">
                    {{ $overdueCount }} hóa đơn quá hạn · {{ $overdueTotal }}
                </div>
                <div class="space-y-2 text-[13px] text-[#4b5563]">
                    @forelse ($invoicesData as $inv)
                        <a href="{{ route('invoices.show', $inv['id']) }}" class="flex items-center justify-between px-3 py-2 rounded-[10px] bg-[#f8faf8] hover:bg-amber-50/60 border border-[#e5e7eb]/70 hover:border-amber-200 transition-all group">
                            <span class="font-medium text-[#111827] group-hover:text-[#0e4d3c]">
                                #{{ $inv['id'] }} · Căn {{ $inv['apartment'] ?? '—' }} ({{ $inv['period'] ?? '—' }})
                            </span>
                            <span class="font-mono font-bold text-[#8f5316]">{{ $inv['amount'] }}</span>
                        </a>
                    @empty
                        <div class="text-[12.5px] text-[#6b7280] italic">
                            Không có hóa đơn quá hạn.
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="pt-5">
                <a href="{{ route('invoices.index', ['status' => 'OVERDUE']) }}" class="w-full py-2.5 px-4 bg-[#0e4d3c] hover:bg-[#0a3d2f] text-white rounded-[10px] text-[13px] font-semibold transition-all inline-flex items-center justify-center gap-1.5 shadow-xs">
                    <span>Xem công nợ</span>
                    <span>→</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Khung: Theo dõi tiến độ hỗ trợ -->
    <div class="bg-white border border-[#e5e7eb] rounded-[16px] p-6 shadow-2xs">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-[16px] font-bold text-[#111827]">
                Theo dõi tiến độ hỗ trợ
            </h2>
            <a href="{{ route('tickets.index') }}" class="text-[12.5px] font-semibold text-[#0e4d3c] hover:underline inline-flex items-center gap-1">
                <span>Xem tất cả yêu cầu</span>
                <span>→</span>
            </a>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 ggmb-stagger">
            <a href="{{ route('tickets.index', ['status' => 'WAITING']) }}" class="ggmb-card-hover p-4 bg-[#f8faf8] border border-[#e5e7eb] rounded-[12px] block">
                <div class="flex items-center justify-between">
                    <span class="text-[12px] font-medium text-[#6b7280]">Chờ xử lý</span>
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                </div>
                <div class="text-[24px] font-extrabold font-mono text-[#111827] mt-1">{{ $waitingTickets }}</div>
                <div class="text-[11.5px] text-[#8f5316] font-medium mt-0.5">Chưa phân công xử lý</div>
            </a>
            <a href="{{ route('tickets.index', ['status' => 'ASSIGNED,PROCESSING']) }}" class="ggmb-card-hover p-4 bg-[#f8faf8] border border-[#e5e7eb] rounded-[12px] block">
                <div class="flex items-center justify-between">
                    <span class="text-[12px] font-medium text-[#6b7280]">Đang xử lý</span>
                    <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                </div>
                <div class="text-[24px] font-extrabold font-mono text-[#111827] mt-1">{{ $processingTickets }}</div>
                <div class="text-[11.5px] text-[#115e43] font-medium mt-0.5">Đã giao / Đang thực hiện</div>
            </a>
            <a href="{{ route('tickets.index', ['status' => 'RESOLVED']) }}" class="ggmb-card-hover p-4 bg-[#f8faf8] border border-[#e5e7eb] rounded-[12px] block">
                <div class="flex items-center justify-between">
                    <span class="text-[12px] font-medium text-[#6b7280]">Đã xử lý</span>
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                </div>
                <div class="text-[24px] font-extrabold font-mono text-[#111827] mt-1">{{ $resolvedTickets ?? 0 }}</div>
                <div class="text-[11.5px] text-emerald-700 font-medium mt-0.5">Chờ nghiệm thu &amp; đóng</div>
            </a>
            <a href="{{ route('tickets.index', ['status' => 'CLOSED']) }}" class="ggmb-card-hover p-4 bg-[#f8faf8] border border-[#e5e7eb] rounded-[12px] block">
                <div class="flex items-center justify-between">
                    <span class="text-[12px] font-medium text-[#6b7280]">Đã đóng</span>
                    <span class="w-2 h-2 rounded-full bg-[#0e4d3c]"></span>
                </div>
                <div class="text-[24px] font-extrabold font-mono text-[#111827] mt-1">{{ $closedTickets ?? 0 }}</div>
                <div class="text-[11.5px] text-[#6b7280] mt-0.5">Đóng trong tháng này: {{ $closedTicketsThisMonth ?? 0 }}</div>
            </a>
            <a href="{{ route('tickets.index', ['status' => 'CANCELLED']) }}" class="ggmb-card-hover p-4 bg-[#f8faf8] border border-[#e5e7eb] rounded-[12px] block">
                <div class="flex items-center justify-between">
                    <span class="text-[12px] font-medium text-[#6b7280]">Đã hủy</span>
                    <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                </div>
                <div class="text-[24px] font-extrabold font-mono text-[#111827] mt-1">{{ $cancelledTickets ?? 0 }}</div>
                <div class="text-[11.5px] text-rose-700 font-medium mt-0.5">Dừng xử lý · lưu lịch sử</div>
            </a>
        </div>
    </div>
</div>
@endsection
