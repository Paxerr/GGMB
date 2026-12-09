@props(['active' => 'overview'])

@php
    $currentUserRole = strtoupper((string) (Auth::user()->Role ?? 'MANAGER'));
    $canManageAccounts = in_array($currentUserRole, ['MANAGER', 'ADMIN'], true);

    $menuItems = [
        ['id' => 'overview', 'name' => 'Tổng quan', 'route' => route('dashboard'), 'icon' => 'grid', 'allowed' => true],
        ['id' => 'buildings', 'name' => 'Tòa & tầng', 'route' => route('buildings.index'), 'icon' => 'building', 'allowed' => true],
        ['id' => 'apartments', 'name' => 'Căn hộ', 'route' => route('apartments.index'), 'icon' => 'home', 'allowed' => true],
        ['id' => 'residents', 'name' => 'Cư dân', 'route' => route('residents.index'), 'icon' => 'users', 'allowed' => true],
        ['id' => 'vehicles', 'name' => 'Xe & đăng ký', 'route' => route('vehicles.index'), 'icon' => 'car', 'allowed' => true],
        ['id' => 'utilities', 'name' => 'Điện & nước', 'route' => route('utilities.index'), 'icon' => 'bolt', 'allowed' => true],
        ['id' => 'invoices', 'name' => 'Hóa đơn', 'route' => route('invoices.index'), 'icon' => 'receipt', 'allowed' => true],
        ['id' => 'tickets', 'name' => 'Yêu cầu hỗ trợ', 'route' => route('tickets.index'), 'icon' => 'headset', 'allowed' => true],
        ['id' => 'notifications', 'name' => 'Thông báo', 'route' => route('notifications.index'), 'icon' => 'bell', 'allowed' => true],
        ['id' => 'fee-rates', 'name' => 'Biểu phí', 'route' => route('fee-rates.index'), 'icon' => 'credit-card', 'allowed' => true],
        ['id' => 'accounts', 'name' => 'Tài khoản', 'route' => route('accounts.index'), 'icon' => 'user', 'allowed' => $canManageAccounts, 'required_role' => 'Quản lý (Manager)'],
    ];
@endphp

<aside id="mainSidebar" class="fixed lg:sticky inset-y-0 left-0 -translate-x-full lg:translate-x-0 w-[244px] min-w-[244px] bg-white border-r border-[#eaeaea] flex flex-col shrink-0 select-none h-screen top-0 py-5 px-3.5 transition-all duration-300 z-40 lg:z-20 overflow-hidden shadow-xl lg:shadow-none">
    <!-- Brand / Header with Logo & Toggle Button -->
    <div class="px-1 pt-0.5 pb-2 shrink-0">
        <!-- Khi mở rộng: Logo + Tên thương hiệu + Nút thu gọn bên phải -->
        <div class="sidebar-full-only flex items-center justify-between gap-2">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 group min-w-0" title="GGMB Quản lý chung cư">
                <div class="w-9 h-9 shrink-0 flex items-center justify-center transition-transform duration-200 group-hover:scale-105">
                    <svg class="w-9 h-9 drop-shadow-xs" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M10 33V18C10 13.5 13.5 11.5 16.5 14L24 21.5L31.5 14C34.5 11.5 38 13.5 38 18V33" stroke="url(#sidebar_logo_grad)" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
                        <defs>
                            <linearGradient id="sidebar_logo_grad" x1="10" y1="12" x2="38" y2="33" gradientUnits="userSpaceOnUse">
                                <stop stop-color="#00D2FF"/>
                                <stop offset="0.5" stop-color="#0066FF"/>
                                <stop offset="1" stop-color="#0040E0"/>
                            </linearGradient>
                        </defs>
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <h1 class="text-[19px] leading-none font-bold text-[#0e4d3c] tracking-tight truncate">
                            GGMB
                        </h1>
                        <span class="text-[10px] font-bold uppercase tracking-wider px-1.5 py-0.5 rounded bg-[#e4efe9] text-[#0e4d3c]">BQL</span>
                    </div>
                    <p class="text-[11px] leading-normal font-medium text-[#6b7280] mt-1 truncate">
                        Quản lý chung cư
                    </p>
                    <span class="sr-only">QUẢN LÝ CHUNG CƯ</span>
                </div>
            </a>
            <button type="button" class="js-sidebar-toggle p-1.5 text-[#6b7280] hover:text-[#111827] hover:bg-[#f3f4f6] rounded-[8px] transition-colors cursor-pointer shrink-0" title="Thu gọn thanh bên">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
                </svg>
                <span class="sr-only">Thu gọn thanh bên</span>
            </button>
        </div>

        <!-- Khi thu gọn: Logo và Nút mở rộng căn giữa -->
        <div class="sidebar-collapsed-only flex-col items-center gap-2" style="display: none;">
            <a href="{{ route('dashboard') }}" class="w-9 h-9 flex items-center justify-center group mb-0.5 transition-transform duration-200 hover:scale-105" title="GGMB Quản lý chung cư">
                <svg class="w-9 h-9 drop-shadow-xs" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M10 33V18C10 13.5 13.5 11.5 16.5 14L24 21.5L31.5 14C34.5 11.5 38 13.5 38 18V33" stroke="url(#sidebar_logo_grad_col)" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
                    <defs>
                        <linearGradient id="sidebar_logo_grad_col" x1="10" y1="12" x2="38" y2="33" gradientUnits="userSpaceOnUse">
                            <stop stop-color="#00D2FF"/>
                            <stop offset="0.5" stop-color="#0066FF"/>
                            <stop offset="1" stop-color="#0040E0"/>
                        </linearGradient>
                    </defs>
                </svg>
            </a>
            <button type="button" class="js-sidebar-toggle p-1.5 text-[#6b7280] hover:text-[#111827] hover:bg-[#f3f4f6] rounded-[8px] transition-colors cursor-pointer flex items-center justify-center w-8 h-8" title="Mở rộng thanh bên">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M5 5l7 7-7 7" />
                </svg>
                <span class="sr-only">Mở rộng thanh bên</span>
            </button>
        </div>
    </div>

    <!-- Image Card (ảnh anh.png - có overlay tinh tế hiển thị tòa nhà) -->
    <div class="sidebar-full-only my-3 rounded-[12px] overflow-hidden border border-[#E5E7EB] shadow-2xs shrink-0 relative group">
        <img src="{{ asset('images/anh.png') }}" alt="GGMB Residence" class="w-full h-[108px] object-cover transition-transform duration-500 group-hover:scale-105" />
        <div class="absolute inset-0 bg-gradient-to-t from-black/65 via-black/15 to-transparent flex flex-col justify-end p-2.5">
            <div class="text-[12px] font-bold text-white leading-tight">GGMB Residence</div>
            <div class="text-[10.5px] text-white/85 font-medium">Tòa A · 5 tầng · 40 căn hộ</div>
        </div>
        <span class="sr-only">GGMB Residence Tòa A · 5 tầng · 40 căn hộ</span>
    </div>

    <!-- VẬN HÀNH Section Label / Divider -->
    <div class="sidebar-full-only text-[10.5px] font-bold text-[#9ca3af] tracking-wider uppercase px-2.5 mb-2 mt-1 shrink-0">
        VẬN HÀNH HỆ THỐNG
    </div>
    <div class="sidebar-collapsed-only border-t border-[#e5e7eb] my-2 w-8 mx-auto shrink-0"></div>

    <!-- Navigation List -->
    <nav class="flex-1 space-y-1 overflow-y-auto min-h-0 pr-0.5">
        @foreach ($menuItems as $item)
            @php
                $isActive = ($active === $item['id']);
                $isAllowed = $item['allowed'] ?? true;
            @endphp

            @if ($isActive)
                <div class="sidebar-nav-item relative h-[38px] bg-[#e4efe9] text-[#0e4d3c] font-semibold rounded-[10px] px-3 flex items-center gap-3 text-[13.5px] cursor-default shadow-2xs" data-name="Đang xem" title="{{ $item['name'] }}">
                    <span class="sidebar-full-only absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full bg-[#0e4d3c]"></span>
                    @include('layouts.partials.sidebar-icon', ['icon' => $item['icon'], 'class' => 'text-[#0e4d3c]'])
                    <span class="truncate sidebar-full-only">{{ $item['name'] }}</span>
                </div>
            @elseif (! $isAllowed)
                <a
                    href="{{ $item['route'] }}"
                    onclick="event.preventDefault(); window.showPermissionAlertModal && window.showPermissionAlertModal('{{ addslashes($item['name']) }}', '{{ addslashes($item['required_role'] ?? 'Quản lý') }}');"
                    class="sidebar-nav-item group h-[38px] text-[#9ca3af] hover:text-rose-700 hover:bg-rose-50/70 font-medium rounded-[10px] px-3 flex items-center justify-between gap-2 text-[13.5px] transition-all cursor-pointer"
                    title="{{ $item['name'] }} (Chỉ dành cho {{ $item['required_role'] ?? 'Quản lý' }})"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        @include('layouts.partials.sidebar-icon', ['icon' => $item['icon'], 'class' => 'text-[#9ca3af] group-hover:text-rose-600 transition-colors'])
                        <span class="truncate sidebar-full-only">{{ $item['name'] }}</span>
                    </div>
                    <svg class="w-3.5 h-3.5 text-[#9ca3af] group-hover:text-rose-500 shrink-0 sidebar-full-only" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </a>
            @else
                <a href="{{ $item['route'] }}" class="sidebar-nav-item group h-[38px] text-[#4b5563] hover:text-[#0e4d3c] hover:bg-[#f4f7f5] font-medium rounded-[10px] px-3 flex items-center gap-3 text-[13.5px] transition-all" title="{{ $item['name'] }}">
                    @include('layouts.partials.sidebar-icon', ['icon' => $item['icon'], 'class' => 'text-[#6b7280] group-hover:text-[#0e4d3c] transition-colors'])
                    <span class="truncate sidebar-full-only group-hover:translate-x-0.5 transition-transform duration-150">{{ $item['name'] }}</span>
                </a>
            @endif
        @endforeach
    </nav>
</aside>
