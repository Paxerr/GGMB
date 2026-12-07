@props(['breadcrumbs' => ['GGMB', 'Tổng quan']])

@php
    $roleCode = strtoupper(Auth::user()->Role ?? 'MANAGER');
    $roleLabel = match ($roleCode) {
        'ADMIN' => 'Quản trị viên',
        'MANAGER' => 'Ban quản lý',
        'SUPPORT' => 'Hỗ trợ cư dân',
        'TECHNICIAN' => 'Kỹ thuật',
        default => 'Quản lý',
    };
@endphp

<header id="adminTopHeader" class="h-[58px] min-h-[58px] bg-white/95 backdrop-blur-md border-b border-[#eaeaea] px-4 sm:px-6 lg:px-8 flex items-center justify-between shrink-0 select-none sticky top-0 z-20 transition-shadow duration-200">
    <!-- Left: Mobile Hamburger + Breadcrumb -->
    <div class="flex items-center gap-3 text-[13.5px] font-medium text-[#111827] min-w-0">
        <!-- Mobile Menu Toggle -->
        <button type="button" onclick="window.toggleSidebar && window.toggleSidebar()" class="lg:hidden p-2 -ml-1 text-[#4b5563] hover:text-[#111827] hover:bg-[#f3f4f6] rounded-[8px] transition-colors cursor-pointer" aria-label="Mở menu">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>

        <!-- Breadcrumb Navigation on Header -->
        <nav class="flex items-center gap-1.5 text-[13px] overflow-hidden" aria-label="Breadcrumb">
            @foreach ($breadcrumbs as $index => $crumb)
                @if ($index > 0)
                    <svg class="w-3.5 h-3.5 text-[#9ca3af] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                @endif
                @if ($loop->last)
                    <span class="font-semibold text-[#111827] truncate">{{ $crumb }}</span>
                @else
                    <span class="text-[#6b7280] truncate">{{ $crumb }}</span>
                @endif
            @endforeach
        </nav>
    </div>

    <!-- Right: Quick Actions & User Profile -->
    <div class="flex items-center gap-2.5 sm:gap-3.5 shrink-0">
        @auth
            <!-- Quick Bell Link to Notifications -->
            <a href="{{ route('notifications.index') }}" class="w-8 h-8 rounded-[9px] bg-[#f8faf8] hover:bg-[#e4efe9] border border-[#e5e7eb] hover:border-[#cde0d5] text-[#4b5563] hover:text-[#0e4d3c] flex items-center justify-center transition-all relative" title="Bảng tin & Thông báo">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
                <span class="sr-only">Thông báo</span>
            </a>

            <!-- Tên & Vai trò người đăng nhập -->
            @php
                $canAccessAccountsPage = in_array($roleCode, ['MANAGER', 'ADMIN'], true);
            @endphp
            <a
                href="{{ route('accounts.index') }}"
                @if (! $canAccessAccountsPage)
                    onclick="event.preventDefault(); window.showPermissionAlertModal && window.showPermissionAlertModal('Quản trị tài khoản', 'Quản lý (Manager)');"
                @endif
                class="flex items-center gap-2.5 py-1 px-2.5 rounded-[10px] bg-[#f8faf8] hover:bg-[#e4efe9]/50 border border-[#e5e7eb] hover:border-[#cde0d5] transition-all group"
                title="Tài khoản"
            >
                <div class="w-7 h-7 rounded-full bg-[#0e4d3c] text-white flex items-center justify-center font-bold text-[11px] shrink-0 shadow-2xs">
                    {{ strtoupper(substr(Auth::user()->FullName ?? Auth::user()->UserName ?? 'Q', 0, 1)) }}
                </div>
                <div class="hidden sm:flex flex-col text-left leading-none">
                    <span class="text-[12.5px] font-semibold text-[#111827] group-hover:text-[#0e4d3c] transition-colors truncate max-w-[150px]">
                        {{ Auth::user()->FullName ?? Auth::user()->UserName ?? 'Nguyễn Văn Quản Lý' }}
                    </span>
                    <span class="text-[10px] font-semibold text-[#0e4d3c] tracking-wide mt-1 truncate max-w-[150px]">
                        {{ $roleLabel }}
                    </span>
                </div>
                <span class="sr-only">Tài khoản</span>
            </a>

            <!-- Nút Đăng xuất -->
            <form action="{{ route('logout') }}" method="POST" class="inline-flex items-center m-0">
                @csrf
                <button type="submit" class="h-8 px-2.5 sm:px-3 bg-white hover:bg-[#fef2f2] border border-[#e5e7eb] hover:border-[#fecaca] text-[#4b5563] hover:text-[#b91c1c] rounded-[9px] text-[12px] font-medium transition-all flex items-center gap-1.5 cursor-pointer group shadow-2xs" title="Đăng xuất khỏi hệ thống">
                    <svg class="w-3.5 h-3.5 text-[#6b7280] group-hover:text-[#b91c1c] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    <span class="hidden md:inline">Đăng xuất</span>
                </button>
            </form>
        @else
            <a href="{{ route('login') }}" class="px-3.5 py-1.5 bg-[#0e4d3c] text-white hover:bg-[#0b3d30] rounded-[8px] text-[12px] font-medium transition-colors">
                Đăng nhập
                <span class="sr-only">Tài khoản</span>
            </a>
        @endauth
    </div>
</header>
