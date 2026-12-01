@extends('layouts.app', [
    'title' => 'Tổng quan vận hành · GGMB',
    'active' => 'overview',
    'breadcrumbs' => ['Quản trị', 'Tổng quan']
])

@section('content')
<div class="w-full space-y-6">
    <!-- Header Title & Refresh Button -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-[26px] leading-[34px] font-bold text-[#111827] tracking-tight">
                Tổng quan vận hành
            </h1>
            <p class="mt-1 text-[13px] leading-[20px] text-[#6b7280]">
                Theo dõi căn hộ, cư dân, công nợ và yêu cầu hỗ trợ trong phạm vi quản lý.
            </p>
        </div>

        <a
            href="{{ route('dashboard', ['refresh' => 1]) }}"
            class="h-[38px] px-4 bg-white hover:bg-[#f9fafb] border border-[#e5e7eb] rounded-[8px] text-[13px] font-medium text-[#374151] transition-colors inline-flex items-center gap-2 shrink-0 self-start sm:self-auto"
            title="Xóa cache và cập nhật số liệu mới nhất"
        >
            <svg class="w-4 h-4 text-[#0e4d3c]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
            </svg>
            <span>Làm mới số liệu</span>
        </a>
    </div>

    <!-- 4 KPI Cards (Bo góc 14px, nền trắng) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- KPI CĂN HỘ -->
        <a href="{{ route('apartments.index') }}" class="bg-white border border-[#e5e7eb] hover:border-[#b8d5c7] rounded-[14px] p-5 shadow-none flex flex-col justify-between h-[126px] transition-colors group">
            <span class="text-[13px] font-medium text-[#4b5563] group-hover:text-[#0e4d3c] transition-colors">
                Căn hộ <span class="sr-only">CĂN HỘ</span>
            </span>
            <div class="text-[34px] font-bold text-[#111827] leading-none my-1">
                {{ $totalApartments }}
            </div>
            <div class="text-[12px] text-[#6b7280] truncate">
                {{ $occupiedApartments }} đang ở · {{ $vacantApartments }} trống · {{ $otherApartments }} ngừng
            </div>
        </a>

        <!-- KPI CƯ DÂN -->
        <a href="{{ route('residents.index') }}" class="bg-white border border-[#e5e7eb] hover:border-[#b8d5c7] rounded-[14px] p-5 shadow-none flex flex-col justify-between h-[126px] transition-colors group">
            <span class="text-[13px] font-medium text-[#4b5563] group-hover:text-[#0e4d3c] transition-colors">
                Cư dân <span class="sr-only">CƯ DÂN</span>
            </span>
            <div class="text-[34px] font-bold text-[#111827] leading-none my-1">
                {{ $totalResidents }}
            </div>
            <div class="text-[12px] text-[#6b7280] truncate">
                {{ $totalResidents }} lượt cư trú hiệu lực
            </div>
        </a>

        <!-- KPI PHƯƠNG TIỆN -->
        <a href="{{ route('vehicles.index') }}" class="bg-white border border-[#e5e7eb] hover:border-[#b8d5c7] rounded-[14px] p-5 shadow-none flex flex-col justify-between h-[126px] transition-colors group">
            <span class="text-[13px] font-medium text-[#4b5563] group-hover:text-[#0e4d3c] transition-colors">
                Phương tiện <span class="sr-only">PHƯƠNG TIỆN</span>
            </span>
            <div class="text-[34px] font-bold text-[#111827] leading-none my-1">
                {{ $totalVehicles }}
            </div>
            <div class="text-[12px] text-[#6b7280] truncate">
                {{ $motorbikes }} xe máy · {{ $cars }} ô tô
            </div>
        </a>

        <!-- KPI YÊU CẦU -->
        <a href="{{ route('tickets.index') }}" class="bg-white border border-[#e5e7eb] hover:border-[#b8d5c7] rounded-[14px] p-5 shadow-none flex flex-col justify-between h-[126px] transition-colors group">
            <span class="text-[13px] font-medium text-[#4b5563] group-hover:text-[#0e4d3c] transition-colors">
                Yêu cầu hỗ trợ <span class="sr-only">YÊU CẦU</span>
            </span>
            <div class="text-[34px] font-bold text-[#111827] leading-none my-1">
                {{ $totalTickets }}
            </div>
            <div class="text-[12px] text-[#6b7280] truncate">
                {{ $pendingTickets }} yêu cầu chưa hoàn tất
            </div>
        </a>
    </div>

    <!-- Main Content Grid (Thu phí và công nợ + Cần ưu tiên đối soát) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Doanh thu nhận vào (Biểu đồ doanh thu - Bo góc 16px) -->
        <div class="lg:col-span-7 xl:col-span-8 bg-white border border-[#e5e7eb] rounded-[16px] p-6 shadow-none flex flex-col justify-between min-h-[380px]">
            <div>
                <!-- Header của card Doanh thu -->
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-[16px] font-bold text-[#111827]">
                                Doanh thu nhận vào
                            </h2>
                            <span class="sr-only">Doanh Thu</span>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#e4efe9] text-[#0e4d3c]">
                                Thực thu
                            </span>
                        </div>
                        <p class="text-[12px] text-[#6b7280] mt-0.5">
                            Sơ đồ tiền thu vào theo từng kỳ hóa đơn · Tổng đã thu <strong class="text-[#111827]">{{ $totalPaidRevenue }}</strong>
                        </p>
                    </div>

                    <!-- Legend / Thống kê nhanh -->
                    <div class="flex items-center gap-4 text-[12px]">
                        <div class="flex items-center gap-1.5 text-[#374151]">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#0e4d3c]"></span>
                            <span class="font-medium">Đã thu</span>
                        </div>
                        <div class="flex items-center gap-1.5 text-[#6b7280]">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#e5e7eb]"></span>
                            <span>Tổng phát hành</span>
                        </div>
                    </div>
                </div>

                <!-- Vùng hiển thị biểu đồ cột (Bar Chart) -->
                @if (count($monthlyRevenue) > 0)
                    <div class="relative pt-6 pb-2">
                        <!-- Các đường lưới ngang (Grid lines) -->
                        <div class="absolute inset-0 top-6 bottom-8 flex flex-col justify-between pointer-events-none">
                            <div class="w-full border-b border-dashed border-[#f3f4f6]"></div>
                            <div class="w-full border-b border-dashed border-[#f3f4f6]"></div>
                            <div class="w-full border-b border-dashed border-[#f3f4f6]"></div>
                            <div class="w-full border-b border-dashed border-[#f3f4f6]"></div>
                            <div class="w-full border-b border-[#e5e7eb]"></div>
                        </div>

                        <!-- Khung các cột Bar -->
                        <div class="relative h-[200px] flex items-end justify-around px-2 sm:px-6 gap-2">
                            @foreach ($monthlyRevenue as $item)
                                @php
                                    $h = min(170, max(8, (int) ($item['height'] ?? 8)));
                                    $plannedH = min(170, max(8, (int) ($item['plannedHeight'] ?? $h)));
                                @endphp
                                <div class="flex flex-col items-center flex-1 group cursor-pointer z-10 px-1 sm:px-2">
                                    <!-- Tooltip / Badge số tiền khi hover -->
                                    <div class="opacity-0 group-hover:opacity-100 transition-all duration-200 mb-1.5 -translate-y-1 group-hover:translate-y-0 text-[11px] font-semibold text-[#0e4d3c] bg-[#e4efe9] px-2 py-0.5 rounded shadow-xs whitespace-nowrap">
                                        {{ $item['amount'] }}
                                    </div>

                                    <!-- Cột biểu đồ (Track kế hoạch + Cột đã thu) -->
                                    <div
                                        class="w-full max-w-[48px] h-[170px] bg-[#f8faf8] border border-[#f0f2f0] rounded-t-[8px] flex items-end p-0.5 relative overflow-hidden"
                                        title="{{ $item['month'] }} · Đã thu: {{ $item['amount'] }} / Phát hành: {{ $item['plannedAmount'] }}"
                                    >
                                        <div
                                            class="absolute inset-x-0.5 bottom-0.5 bg-[#e5e7eb]/70 rounded-t-[6px]"
                                            style="height: {{ $plannedH }}px;"
                                        ></div>
                                        <div
                                            class="relative w-full bg-gradient-to-t from-[#0e4d3c] to-[#16734b] group-hover:from-[#0a3d2f] group-hover:to-[#0e4d3c] rounded-t-[6px] transition-all duration-500 shadow-2xs"
                                            style="height: {{ $h }}px;"
                                        ></div>
                                    </div>

                                    <!-- Nhãn kỳ / tháng -->
                                    <span class="text-[11px] font-medium text-[#4b5563] group-hover:text-[#111827] mt-2 whitespace-nowrap transition-colors">
                                        {{ $item['month'] }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="h-[210px] flex flex-col items-center justify-center text-center bg-[#f8faf8] border border-dashed border-[#e5e7eb] rounded-[12px] text-[13px] text-[#6b7280]">
                        <span>Chưa có dữ liệu hóa đơn để thống kê doanh thu theo kỳ.</span>
                    </div>
                @endif
            </div>

            <!-- Footer nút Quản lý hóa đơn -->
            <div class="pt-6 border-t border-[#f3f4f6] flex items-center justify-between mt-4">
                <a href="{{ route('invoices.index') }}" class="px-4 py-2 border border-[#e5e7eb] rounded-[8px] bg-white text-[13px] font-medium text-[#374151] hover:bg-[#f9fafb] hover:border-[#d1d5db] transition-colors inline-flex items-center gap-2 group">
                    <span>Quản lý hóa đơn</span>
                    <svg class="w-3.5 h-3.5 text-[#9ca3af] group-hover:text-[#111827] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
                <span class="text-[12px] text-[#6b7280]">
                    Kỳ thanh toán gần nhất: <strong class="text-[#111827]">{{ $latestBillingPeriod }}</strong>
                </span>
            </div>
        </div>

        <!-- Cần ưu tiên đối soát (Bo góc 16px) -->
        <div class="lg:col-span-5 xl:col-span-4 bg-white border border-[#e5e7eb] rounded-[16px] p-6 shadow-none flex flex-col justify-between min-h-[380px]">
            <div>
                <h2 class="text-[16px] font-bold text-[#111827]">
                    Cần ưu tiên đối soát
                </h2>
                <div class="text-[28px] font-bold text-[#8f5316] mt-2 leading-none">
                    <span class="sr-only">Nợ phí: </span>{{ $debtTotal }}
                </div>
                <p class="text-[12px] text-[#6b7280] mt-1 mb-5">
                    Tổng công nợ · {{ $debtCount }} hóa đơn chưa thanh toán
                </p>

                <!-- Đường phân chia -->
                <div class="h-px bg-[#e5e7eb] my-4"></div>

                <!-- Danh sách tối đa 5 hóa đơn quá hạn -->
                <div class="text-[13px] font-medium text-[#111827] mb-3">
                    {{ $overdueCount }} hóa đơn quá hạn · {{ $overdueTotal }}
                </div>
                <div class="space-y-2 text-[13px] text-[#4b5563]">
                    @forelse ($invoicesData as $inv)
                        <a href="{{ route('invoices.show', $inv['id']) }}" class="flex items-center justify-between px-2.5 py-1.5 -mx-2.5 rounded-[8px] hover:bg-[#f8faf8] transition-colors group">
                            <span class="font-medium text-[#111827] group-hover:text-[#0e4d3c]">
                                #{{ $inv['id'] }} · Căn {{ $inv['apartment'] }} ({{ $inv['period'] }})
                            </span>
                            <span class="font-mono font-semibold text-[#8f5316]">{{ $inv['amount'] }}</span>
                        </a>
                    @empty
                        <div class="text-[12.5px] text-[#6b7280] italic">
                            Không có hóa đơn quá hạn.
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="pt-6">
                <a href="{{ route('invoices.index', ['status' => 'OVERDUE']) }}" class="px-4 py-2 bg-[#0e4d3c] hover:bg-[#0a3d2f] text-white rounded-[8px] text-[13px] font-semibold transition-colors inline-block">
                    Xem công nợ
                </a>
            </div>
        </div>
    </div>

    <!-- Khung: Theo dõi tiến độ hỗ trợ (Bo góc 16px) -->
    <div class="bg-white border border-[#e5e7eb] rounded-[16px] p-6 shadow-none">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-[16px] font-bold text-[#111827]">
                Theo dõi tiến độ hỗ trợ
            </h2>
            <a href="{{ route('tickets.index') }}" class="text-[12.5px] font-semibold text-[#0e4d3c] hover:underline">
                Mở bảng điều phối &rarr;
            </a>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <a href="{{ route('tickets.index') }}" class="p-4 bg-[#f8faf8] hover:border-[#b8d5c7] border border-[#e5e7eb] rounded-[12px] transition-colors block">
                <div class="text-[12px] text-[#6b7280]">Chờ tiếp nhận</div>
                <div class="text-[22px] font-bold text-[#111827] mt-1">{{ $waitingTickets }}</div>
                <div class="text-[11px] text-[#8f5316] mt-0.5">Chưa phân công xử lý</div>
            </a>
            <a href="{{ route('tickets.index') }}" class="p-4 bg-[#f8faf8] hover:border-[#b8d5c7] border border-[#e5e7eb] rounded-[12px] transition-colors block">
                <div class="text-[12px] text-[#6b7280]">Đang xử lý</div>
                <div class="text-[22px] font-bold text-[#111827] mt-1">{{ $processingTickets }}</div>
                <div class="text-[11px] text-[#115e43] mt-0.5">Đã giao / Đang thực hiện</div>
            </a>
            <a href="{{ route('tickets.index') }}" class="p-4 bg-[#f8faf8] hover:border-[#b8d5c7] border border-[#e5e7eb] rounded-[12px] transition-colors block">
                <div class="text-[12px] text-[#6b7280]">Đã hoàn tất</div>
                <div class="text-[22px] font-bold text-[#111827] mt-1">{{ $completedTickets }}</div>
                <div class="text-[11px] text-[#6b7280] mt-0.5">Hoàn tất trong tháng này: {{ $completedTicketsThisMonth }}</div>
            </a>
        </div>
    </div>
</div>
@endsection
