@extends('layouts.portal', [
    'title' => 'Trang chủ Cư dân · GGMB',
    'portalType' => 'resident',
    'activeTab' => 'dashboard'
])

@section('content')
<div class="space-y-6">
    <!-- Hero Welcome Banner -->
    <div class="bg-white border border-[#E5E7EB] rounded-[16px] p-6 sm:p-7 shadow-2xs flex flex-col md:flex-row md:items-center md:justify-between gap-5">
        <div class="space-y-1.5">
            <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-[#E4EFE9] text-[#0E4D3C] text-[11.5px] font-semibold">
                <span class="w-1.5 h-1.5 rounded-full bg-[#0E4D3C]"></span>
                <span>{{ $apartment?->floor?->building?->BuildingName ?? 'GGMB Residence' }} · Căn hộ {{ $apartment?->ApartmentNumber ?? '—' }}</span>
            </div>
            <h1 class="text-[24px] sm:text-[26px] font-bold text-[#111827] tracking-tight">
                Xin chào, {{ $user->FullName }}
            </h1>
            <p class="text-[13.5px] text-[#6B7280]">
                Theo dõi công nợ, chỉ số điện nước, phương tiện và thông báo mới nhất từ Ban quản lý.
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
        <!-- KPI 1: Hóa đơn chờ thanh toán -->
        <a href="{{ route('portal.invoices') }}" class="ggmb-card-hover bg-white border border-[#E5E7EB] rounded-[16px] p-5.5 flex flex-col justify-between">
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

        <!-- KPI 2: Hồ sơ căn hộ -->
        <a href="{{ route('portal.profile') }}" class="ggmb-card-hover bg-white border border-[#E5E7EB] rounded-[16px] p-5.5 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[11.5px] font-bold uppercase tracking-wider text-[#6B7280]">HỒ SƠ CĂN HỘ {{ $apartment?->ApartmentNumber ?? '—' }}</span>
                <span class="w-8 h-8 rounded-[8px] bg-[#E4EFE9] text-[#0E4D3C] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                </span>
            </div>
            <div class="mt-3">
                <div class="text-[20px] font-bold text-[#111827]">
                    {{ $apartment?->Area ? number_format((float) $apartment->Area, 1) . ' m²' : 'Đang cư trú' }}
                </div>
                <div class="text-[12.5px] text-[#6B7280] mt-1">
                    Tầng {{ $apartment?->floor?->FloorNumber ?? '—' }} · {{ $vehicles->count() }} phương tiện đăng ký
                </div>
            </div>
        </a>

        <!-- KPI 3: Yêu cầu đang mở -->
        <a href="{{ route('portal.tickets') }}" class="ggmb-card-hover bg-white border border-[#E5E7EB] rounded-[16px] p-5.5 flex flex-col justify-between">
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

    <!-- Main 12-Col Grid -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <!-- Left (7 cols): Thông báo từ BQL -->
        <div class="xl:col-span-7 bg-white border border-[#E5E7EB] rounded-[16px] p-6 shadow-2xs flex flex-col">
            <div class="flex items-center justify-between pb-4 border-b border-[#F3F4F6]">
                <div>
                    <h2 class="text-[16px] font-bold text-[#111827]">Thông báo từ Ban quản lý</h2>
                    <p class="text-[12.5px] text-[#6B7280] mt-0.5">Tin tức vận hành, lịch bảo trì và nhắc phí mới nhất</p>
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
                                <p class="text-[12.5px] text-[#6B7280] mt-1 line-clamp-1">
                                    {{ \Illuminate\Support\Str::limit(strip_tags((string) $notif->Content), 110) }}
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

        <!-- Right (5 cols): Phương tiện & Tiêu thụ Điện Nước -->
        <div class="xl:col-span-5 space-y-6">
            <!-- Box 1: Phương tiện căn hộ -->
            <div class="bg-white border border-[#E5E7EB] rounded-[16px] p-6 shadow-2xs">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-[15px] font-bold text-[#111827]">Phương tiện căn hộ</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-[11.5px] font-semibold bg-[#E4EFE9] text-[#0E4D3C]">
                        {{ $vehicles->count() }} xe
                    </span>
                </div>

                @if ($vehicles->isNotEmpty())
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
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
                                <span class="font-mono font-bold text-[13px] text-[#111827]">{{ $v->LicensePlate }}</span>
                                <span class="text-[11.5px] font-medium text-[#6B7280]">{{ $vTypeLabel }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="py-5 text-center text-[13px] text-[#6B7280]">
                        Chưa có phương tiện nào đăng ký.
                    </div>
                @endif
            </div>

            <!-- Box 2: Tiêu thụ Điện & Nước -->
            <div class="bg-white border border-[#E5E7EB] rounded-[16px] p-6 shadow-2xs">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-[15px] font-bold text-[#111827]">Tiêu thụ Điện &amp; Nước</h2>
                    <span class="text-[11.5px] text-[#6B7280]">4 kỳ gần nhất</span>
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
                                    <div class="h-2 bg-[#F3F4F6] rounded-full overflow-hidden">
                                        <div class="h-full bg-[#0E4D3C] rounded-full" style="width: {{ min(100, round(($up->electric / $maxElec) * 100)) }}%"></div>
                                    </div>
                                    <div class="h-2 bg-[#F3F4F6] rounded-full overflow-hidden">
                                        <div class="h-full bg-sky-500 rounded-full" style="width: {{ min(100, round(($up->water / $maxWater) * 100)) }}%"></div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                        <div class="pt-1 flex items-center gap-4 text-[11.5px] text-[#6B7280]">
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#0E4D3C]"></span> Điện (kWh)</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-sky-500"></span> Nước (m³)</span>
                        </div>
                    </div>
                @else
                    <div class="py-5 text-center text-[13px] text-[#6B7280]">
                        Chưa có dữ liệu chỉ số điện nước.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
