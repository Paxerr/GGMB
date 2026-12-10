@extends('layouts.portal', [
    'title' => 'Cổng cư dân · GGMB',
    'portalType' => 'resident',
    'activeTab' => 'dashboard'
])

@section('content')
@php
    $aptNum = $apartment?->ApartmentNumber ?? '—';
    $buildingName = $apartment?->floor?->building?->BuildingName ?? 'Chưa gán tòa';
    $residentCount = $apartment?->residents?->count() ?? 0;
    $vehicleList = $apartment?->vehicles ?? collect([]);
    $vehicleCount = $vehicleList->count();
    $firstPlate = $vehicleList->first()?->LicensePlate;
    $unpaidPeriods = $unpaidInvoices->pluck('BillingPeriod')->filter()->unique()->join(' và ');
    $unreadCount = $notifications->where('IsRead', false)->count();
@endphp

<div class="space-y-8 sm:space-y-10">
    <!-- Clean Resident Top Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-6 border-b border-[#E5E7EB]">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-[22px] sm:text-[26px] font-bold text-[#111827] tracking-tight">
                    Xin chào, {{ $user->FullName }}
                </h1>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[12px] font-semibold bg-[#E4EFE9] text-[#0E4D3C]">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#0E4D3C]"></span>
                    Căn {{ $aptNum }} · {{ $buildingName }}
                </span>
            </div>
            <p class="text-[13.5px] text-[#6B7280] mt-1.5">
                Khu căn hộ GGMB Residence · Thông tin dịch vụ và hóa đơn cho căn hộ của bạn
            </p>
        </div>
        <div class="flex items-center gap-2.5 shrink-0">
            <a href="{{ route('portal.tickets') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-[13px] font-semibold rounded-[8px] transition-colors shadow-2xs">
                <span>+ Gửi yêu cầu hỗ trợ</span>
            </a>
            <a href="{{ route('portal.invoices') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-white hover:bg-[#F9FBFA] border border-[#E5E7EB] text-[#374151] text-[13px] font-semibold rounded-[8px] transition-colors shadow-2xs">
                <span>Tra cứu hóa đơn</span>
            </a>
        </div>
    </div>

    <!-- 3 Stat KPI Cards (Bento-style clean typography + Staggered Entrance) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 ggmb-stagger">
        <!-- Stat Card 1: Hóa đơn & Công nợ -->
        <div class="ggmb-card-hover bg-white border border-[#E5E7EB] rounded-[16px] p-5 sm:p-6 shadow-2xs flex flex-col justify-between">
            <div>
                <div class="text-[12px] font-semibold text-[#6B7280] uppercase tracking-wider">
                    Hóa đơn chờ thanh toán
                </div>
                <span class="sr-only">HÓA ĐƠN CHỜ THANH TOÁN</span>
                <div class="text-[28px] sm:text-[30px] font-bold text-[#111827] mt-2.5 font-mono tracking-tight">
                    {{ number_format((float) $unpaidTotal, 0, ',', '.') }} đ
                </div>
            </div>
            <div class="mt-5 pt-4 border-t border-[#F3F4F6] flex items-center justify-between text-[12.5px]">
                <span class="text-[#6B7280]">
                    {{ $unpaidPeriods ? "Kỳ {$unpaidPeriods}" : 'Đã thanh toán đầy đủ' }}
                </span>
                <a href="{{ route('portal.invoices') }}" class="font-semibold text-[#0E4D3C] hover:underline inline-flex items-center gap-1">
                    Thanh toán →
                </a>
            </div>
        </div>

        <!-- Stat Card 2: Căn hộ & Xe -->
        <div class="ggmb-card-hover bg-white border border-[#E5E7EB] rounded-[16px] p-5 sm:p-6 shadow-2xs flex flex-col justify-between">
            <div>
                <div class="text-[12px] font-semibold text-[#6B7280] uppercase tracking-wider">
                    Hồ sơ căn hộ {{ $aptNum }}
                </div>
                <span class="sr-only">HỒ SƠ CĂN HỘ {{ $aptNum }}</span>
                <div class="text-[28px] sm:text-[30px] font-bold text-[#111827] mt-2.5 tracking-tight">
                    {{ $residentCount }} cư dân · {{ $vehicleCount }} xe
                </div>
            </div>
            <div class="mt-5 pt-4 border-t border-[#F3F4F6] flex items-center justify-between text-[12.5px]">
                <span class="text-[#6B7280] truncate pr-2">
                    {{ $user->FullName }}{{ $firstPlate ? " · {$firstPlate}" : '' }}
                </span>
                <a href="{{ route('portal.profile') }}" class="font-semibold text-[#0E4D3C] hover:underline inline-flex items-center gap-1 shrink-0">
                    Chi tiết →
                </a>
            </div>
        </div>

        <!-- Stat Card 3: Yêu cầu hỗ trợ -->
        <div class="ggmb-card-hover bg-white border border-[#E5E7EB] rounded-[16px] p-5 sm:p-6 shadow-2xs flex flex-col justify-between sm:col-span-2 lg:col-span-1">
            <div>
                <div class="text-[12px] font-semibold text-[#6B7280] uppercase tracking-wider">
                    Yêu cầu đang mở
                </div>
                <span class="sr-only">YÊU CẦU ĐANG MỞ</span>
                <div class="text-[28px] sm:text-[30px] font-bold text-[#111827] mt-2.5 tracking-tight">
                    {{ $openTicketsCount }} yêu cầu
                </div>
            </div>
            <div class="mt-5 pt-4 border-t border-[#F3F4F6] flex items-center justify-between text-[12.5px]">
                <span class="text-[#6B7280]">
                    {{ $openTicketsCount > 0 ? 'Đang chờ tiếp nhận / xử lý' : 'Không có yêu cầu mở' }}
                </span>
                <a href="{{ route('portal.tickets') }}" class="font-semibold text-[#0E4D3C] hover:underline inline-flex items-center gap-1">
                    Xem danh sách →
                </a>
            </div>
        </div>
    </div>

    <!-- Main Content 2 Columns: Bảng tin (left) + Thông tin ban quản lý (right) -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-8 items-start">
        <!-- Left: Bảng tin của bạn (8 cols on xl) -->
        <div class="xl:col-span-8 bg-white border border-[#E5E7EB] rounded-[16px] p-6 sm:p-8 shadow-2xs space-y-6">
            <div class="flex items-center justify-between pb-4 border-b border-[#F3F4F6]">
                <h2 class="text-[17px] font-bold text-[#111827] tracking-tight">
                    Bảng tin của bạn
                </h2>
                <span class="text-[12px] text-[#0E4D3C] font-semibold bg-[#E4EFE9] px-2.5 py-1 rounded-[6px]">
                    {{ $unreadCount }} thông báo chưa đọc
                </span>
            </div>

            <div class="space-y-3.5 ggmb-stagger">
                @forelse ($notifications as $recipient)
                    @php
                        $notif = $recipient->notification;
                    @endphp
                    @if ($notif)
                        <div class="ggmb-card-hover border border-[#E5E7EB] hover:border-[#B8D5C7] rounded-[14px] p-5 sm:p-6 bg-white transition-all">
                            <div class="flex items-center justify-between">
                                <span class="inline-flex items-center gap-1.5 text-[11.5px] font-semibold px-2 py-0.5 rounded-[6px] {{ $recipient->IsRead ? 'text-[#6B7280] bg-[#F3F4F6]' : 'text-rose-700 bg-rose-50' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $recipient->IsRead ? 'bg-[#9CA3AF]' : 'bg-rose-500' }}"></span>
                                    {{ $notif->CreatedAt ? \Carbon\Carbon::parse($notif->CreatedAt)->format('d/m/Y') : '—' }} · {{ $recipient->IsRead ? 'Đã đọc' : 'Chưa đọc' }}
                                </span>
                                <span class="text-[12px] text-[#6B7280]">Ban Quản Lý</span>
                            </div>
                            <h3 class="font-bold text-[#111827] text-[15px] mt-2.5">
                                {{ $notif->Title }}
                            </h3>
                            <p class="text-[13px] text-[#4B5563] mt-1.5 leading-relaxed line-clamp-2">
                                {{ $notif->Content }}
                            </p>
                            <div class="mt-4 pt-3.5 border-t border-[#F3F4F6] flex items-center justify-between text-[12.5px]">
                                <a href="{{ route('portal.notifications.show', $notif->NotificationId) }}" class="inline-flex items-center gap-1 text-[#0E4D3C] font-semibold hover:underline">
                                    <span>Xem thông báo</span>
                                    <span>→</span>
                                </a>
                                <span class="text-[12px] text-[#9CA3AF]">Mã tin #{{ $notif->NotificationId }}</span>
                            </div>
                        </div>
                    @endif
                @empty
                    <div class="p-8 text-center bg-[#F8FAF8] border border-dashed border-[#E5E7EB] rounded-[12px] text-[13.5px] text-[#6B7280]">
                        Hiện chưa có thông báo mới nào gửi tới bạn.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Right: Phương tiện & Tiêu thụ Điện Nước (4 cols on xl) -->
        <div class="xl:col-span-4 space-y-6">
            <!-- Box 1: Phương tiện căn hộ -->
            <div class="bg-white border border-[#E5E7EB] rounded-[16px] p-6 shadow-2xs">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-[15px] font-bold text-[#111827]">Phương tiện căn hộ</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-[11.5px] font-semibold bg-[#E4EFE9] text-[#0E4D3C]">
                        {{ $vehicles->count() }} xe
                    </span>
                </div>

                @if ($vehicles->isNotEmpty())
                    <div class="space-y-2.5">
                        @foreach ($vehicles as $v)
                            @php
                                $vTypeLabel = match (strtoupper((string) $v->VehicleType)) {
                                    'CAR' => 'Ô tô',
                                    'MOTORBIKE' => 'Xe máy',
                                    'BICYCLE', 'ELECTRIC_BIKE' => 'Xe đạp / Điện',
                                    default => $v->VehicleType,
                                };
                            @endphp
                            <div class="flex items-center justify-between p-3 rounded-[10px] bg-[#F8FAF8] border border-[#E5E7EB]/80">
                                <span class="font-mono font-bold text-[13.5px] text-[#111827]">{{ $v->LicensePlate }}</span>
                                <span class="text-[12px] font-medium text-[#6B7280]">{{ $vTypeLabel }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="py-6 text-center text-[13px] text-[#6B7280]">
                        Chưa có phương tiện nào đăng ký.
                    </div>
                @endif
            </div>

            <!-- Box 2: Tiêu thụ Điện & Nước gần đây -->
            <div class="bg-white border border-[#E5E7EB] rounded-[16px] p-6 shadow-2xs">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-[15px] font-bold text-[#111827]">Tiêu thụ Điện &amp; Nước</h2>
                    <span class="text-[11.5px] text-[#6B7280]">Các kỳ gần nhất</span>
                </div>

                @if ($utilityPeriods->isNotEmpty())
                    @php
                        $maxElec = max(1, $utilityPeriods->max('electric'));
                        $maxWater = max(1, $utilityPeriods->max('water'));
                    @endphp
                    <div class="space-y-3.5">
                        @foreach ($utilityPeriods as $up)
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-[12px]">
                                    <span class="font-semibold text-[#374151]">Kỳ {{ $up->period }}</span>
                                    <span class="text-[#6B7280] font-mono">
                                        {{ number_format($up->electric, 0) }} kWh · {{ number_format($up->water, 0) }} m³
                                    </span>
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <div class="h-2 bg-[#F3F4F6] rounded-full overflow-hidden" title="Điện: {{ $up->electric }} kWh">
                                        <div class="h-full bg-[#0E4D3C] rounded-full" style="width: {{ min(100, round(($up->electric / $maxElec) * 100)) }}%"></div>
                                    </div>
                                    <div class="h-2 bg-[#F3F4F6] rounded-full overflow-hidden" title="Nước: {{ $up->water }} m³">
                                        <div class="h-full bg-sky-500 rounded-full" style="width: {{ min(100, round(($up->water / $maxWater) * 100)) }}%"></div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                        <div class="pt-2 flex items-center gap-4 text-[11.5px] text-[#6B7280]">
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#0E4D3C]"></span> Điện (kWh)</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-sky-500"></span> Nước (m³)</span>
                        </div>
                    </div>
                @else
                    <div class="py-6 text-center text-[13px] text-[#6B7280]">
                        Chưa có dữ liệu chỉ số điện nước.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
