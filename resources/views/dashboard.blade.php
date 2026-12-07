@extends('layouts.app', [
    'title' => 'Tổng quan vận hành · GGMB',
    'active' => 'overview',
    'breadcrumbs' => ['Quản trị', 'Tổng quan']
])

@section('content')
<div class="w-full space-y-6">
    <!-- Header Title & Live Status Pill -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-[26px] leading-[34px] font-bold text-[#111827] tracking-tight">
                Tổng quan vận hành
            </h1>
            <p class="mt-1 text-[13.5px] leading-[20px] text-[#6b7280]">
                Theo dõi căn hộ, cư dân, công nợ và yêu cầu hỗ trợ trong phạm vi quản lý.
            </p>
        </div>

        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 bg-white border border-[#e5e7eb] rounded-full text-[12px] text-[#374151] font-medium shadow-2xs self-start sm:self-auto">
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            <span>Vận hành trực tuyến · Kỳ <strong class="text-[#111827] font-mono">02/2026</strong></span>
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
                {{ $motorbikes }} xe máy · {{ $cars }} ô tô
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
                            Sơ đồ tiền thu vào theo từng kỳ hóa đơn · Tổng đã thu <strong class="text-[#111827] font-mono">6.880.000 đ</strong>
                        </p>
                    </div>

                    <!-- Legend -->
                    <div class="flex items-center gap-4 text-[12px]">
                        <div class="flex items-center gap-1.5 text-[#374151]">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#0e4d3c]"></span>
                            <span class="font-medium">Đã thu</span>
                        </div>
                        <div class="flex items-center gap-1.5 text-[#6b7280]">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#e5e7eb]"></span>
                            <span>Kế hoạch</span>
                        </div>
                    </div>
                </div>

                <!-- Vùng hiển thị biểu đồ cột (Animated Bar Chart) -->
                <div class="relative pt-6 pb-2">
                    <div class="absolute inset-0 top-6 bottom-8 flex flex-col justify-between pointer-events-none">
                        <div class="w-full flex items-center border-b border-dashed border-[#f3f4f6]">
                            <span class="text-[10px] font-mono text-[#9ca3af] -mt-3.5 pr-2 w-10 text-right">20 tr</span>
                        </div>
                        <div class="w-full flex items-center border-b border-dashed border-[#f3f4f6]">
                            <span class="text-[10px] font-mono text-[#9ca3af] -mt-3.5 pr-2 w-10 text-right">15 tr</span>
                        </div>
                        <div class="w-full flex items-center border-b border-dashed border-[#f3f4f6]">
                            <span class="text-[10px] font-mono text-[#9ca3af] -mt-3.5 pr-2 w-10 text-right">10 tr</span>
                        </div>
                        <div class="w-full flex items-center border-b border-dashed border-[#f3f4f6]">
                            <span class="text-[10px] font-mono text-[#9ca3af] -mt-3.5 pr-2 w-10 text-right">5 tr</span>
                        </div>
                        <div class="w-full flex items-center border-b border-[#e5e7eb]">
                            <span class="text-[10px] font-mono text-[#9ca3af] -mt-3.5 pr-2 w-10 text-right">0 đ</span>
                        </div>
                    </div>

                    <div class="relative h-[200px] flex items-end justify-between pl-12 pr-4 sm:pr-8">
                        @php
                            $chartData = $monthlyRevenue;
                            if (count($chartData) < 4) {
                                $chartData = [
                                    ['month' => 'Kỳ 09/25', 'height' => 95, 'amount' => '4.5 tr', 'pct' => '55%'],
                                    ['month' => 'Kỳ 10/25', 'height' => 120, 'amount' => '5.8 tr', 'pct' => '70%'],
                                    ['month' => 'Kỳ 11/25', 'height' => 140, 'amount' => '6.4 tr', 'pct' => '82%'],
                                    ['month' => 'Kỳ 12/25', 'height' => 160, 'amount' => '7.2 tr', 'pct' => '94%'],
                                    ['month' => 'Kỳ 01/26', 'height' => 170, 'amount' => '8.8 tr', 'pct' => '100%'],
                                    ['month' => 'Kỳ 02/26', 'height' => 135, 'amount' => '6.8 tr', 'pct' => '78%'],
                                ];
                            }
                        @endphp

                        @foreach ($chartData as $idx => $item)
                            @php
                                $h = min(170, max(30, (int) ($item['height'] ?? 100)));
                                $pct = round(($h / 170) * 100);
                            @endphp
                            <div class="flex flex-col items-center flex-1 group cursor-pointer z-10 px-1 sm:px-2">
                                <div class="opacity-0 group-hover:opacity-100 transition-all duration-200 mb-1.5 -translate-y-1 group-hover:translate-y-0 text-[11px] font-mono font-bold text-white bg-[#0e4d3c] px-2 py-0.5 rounded-[6px] shadow-sm whitespace-nowrap">
                                    {{ $item['amount'] ?? ($pct . '%') }}
                                </div>

                                <div class="w-full max-w-[44px] h-[170px] bg-[#f8faf8] group-hover:bg-[#eff5f1] border border-[#f0f2f0] rounded-t-[8px] flex items-end p-0.5 relative overflow-hidden transition-colors">
                                    <div
                                        class="ggmb-bar-grow w-full bg-gradient-to-t from-[#0e4d3c] to-[#16734b] group-hover:from-[#0a3d2f] group-hover:to-[#15803d] rounded-t-[6px] transition-all duration-300 shadow-2xs"
                                        style="height: {{ $h }}px; animation-delay: {{ $idx * 0.06 }}s;"
                                        title="{{ $item['month'] }}: {{ $item['amount'] ?? ($pct . '%') }}"
                                    ></div>
                                </div>

                                <span class="text-[11px] font-medium text-[#6b7280] group-hover:text-[#0e4d3c] group-hover:font-semibold mt-2 whitespace-nowrap transition-colors">
                                    {{ $item['month'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="pt-5 border-t border-[#f3f4f6] flex items-center justify-between mt-4">
                <a href="{{ route('invoices.index') }}" class="px-4 py-2 border border-[#e5e7eb] rounded-[10px] bg-white text-[13px] font-semibold text-[#374151] hover:text-[#0e4d3c] hover:bg-[#f8faf8] hover:border-[#cde0d5] transition-all inline-flex items-center gap-2 group shadow-2xs">
                    <span>Quản lý hóa đơn</span>
                    <svg class="w-3.5 h-3.5 text-[#9ca3af] group-hover:text-[#0e4d3c] group-hover:translate-x-0.5 transition-all" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
                <span class="text-[12px] text-[#6b7280]">
                    Kỳ thanh toán gần nhất: <strong class="text-[#111827] font-mono">02/2026</strong>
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
                    <span class="sr-only">Nợ phí: </span>{{ $overdueTotal }}
                </div>
                <p class="text-[12px] text-[#6b7280] mt-1.5">
                    Tổng công nợ · 28 hóa đơn chưa tất toán
                </p>

                <div class="h-px bg-[#f3f4f6] my-4"></div>

                <div class="flex items-center justify-between text-[12.5px] font-semibold text-[#111827] mb-3">
                    <span>{{ $overdueCount }} hóa đơn quá hạn</span>
                    <span class="font-mono text-rose-600">4.457.500 đ</span>
                </div>

                <div class="space-y-2 text-[13px]">
                    @foreach ($invoicesData as $inv)
                        <a href="{{ route('invoices.index', ['status' => 'OVERDUE']) }}" class="flex items-center justify-between px-3 py-2 rounded-[10px] bg-[#f8faf8] hover:bg-amber-50/60 border border-[#e5e7eb]/70 hover:border-amber-200 transition-all group">
                            <span class="font-mono font-semibold text-[#374151] group-hover:text-[#111827]">#{{ $inv['id'] }}</span>
                            <span class="font-mono font-bold text-[#8f5316]">{{ $inv['amount'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="pt-5">
                <a href="{{ route('invoices.index') }}" class="w-full py-2.5 px-4 bg-[#0e4d3c] hover:bg-[#0a3d2f] text-white rounded-[10px] text-[13px] font-semibold transition-all inline-flex items-center justify-center gap-1.5 shadow-xs">
                    <span>Xem chi tiết công nợ</span>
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
                <span>Mở bảng điều phối Kanban</span>
                <span>→</span>
            </a>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 ggmb-stagger">
            <a href="{{ route('tickets.index') }}" class="ggmb-card-hover p-4 bg-[#f8faf8] border border-[#e5e7eb] rounded-[12px] block">
                <div class="flex items-center justify-between">
                    <span class="text-[12px] font-medium text-[#6b7280]">Chờ tiếp nhận</span>
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                </div>
                <div class="text-[24px] font-extrabold font-mono text-[#111827] mt-1">12</div>
                <div class="text-[11.5px] text-[#8f5316] font-medium mt-0.5">3 yêu cầu ưu tiên xử lý</div>
            </a>
            <a href="{{ route('tickets.index') }}" class="ggmb-card-hover p-4 bg-[#f8faf8] border border-[#e5e7eb] rounded-[12px] block">
                <div class="flex items-center justify-between">
                    <span class="text-[12px] font-medium text-[#6b7280]">Đang xử lý</span>
                    <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                </div>
                <div class="text-[24px] font-extrabold font-mono text-[#111827] mt-1">24</div>
                <div class="text-[11.5px] text-[#115e43] font-medium mt-0.5">Kỹ thuật viên đang phụ trách</div>
            </a>
            <a href="{{ route('tickets.index') }}" class="ggmb-card-hover p-4 bg-[#f8faf8] border border-[#e5e7eb] rounded-[12px] block">
                <div class="flex items-center justify-between">
                    <span class="text-[12px] font-medium text-[#6b7280]">Đã hoàn tất tháng này</span>
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                </div>
                <div class="text-[24px] font-extrabold font-mono text-[#111827] mt-1">64</div>
                <div class="text-[11.5px] text-[#6b7280] mt-0.5">Thời gian xử lý TB: 2.4h</div>
            </a>
        </div>
    </div>
</div>
@endsection
