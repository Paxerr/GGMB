<!DOCTYPE html>
<html lang="vi" class="h-full bg-[#f8faf8]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'GGMB · Cổng cư dân' }}</title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        fontFamily: {
                            sans: ['Inter', 'sans-serif'],
                        },
                        colors: {
                            'ggmb-forest': '#0e4d3c',
                            'ggmb-sage': '#e4efe9',
                            'ggmb-canvas': '#f8faf8',
                            'ggmb-caramel': '#8f5316',
                            'ggmb-paid': '#115e43',
                            'ggmb-border': '#e5e7eb',
                            'ggmb-heading': '#111827',
                            'ggmb-body': '#374151',
                            'ggmb-muted': '#6b7280',
                        }
                    }
                }
            }
        </script>
    @endif

    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        @keyframes ggmbFadeInUp {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes ggmbScaleIn {
            from { opacity: 0; transform: scale(0.97) translateY(6px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }

        .ggmb-page-enter {
            animation: ggmbFadeInUp 0.36s cubic-bezier(0.16, 1, 0.3, 1) both;
        }
        .ggmb-stagger > * {
            animation: ggmbFadeInUp 0.38s cubic-bezier(0.16, 1, 0.3, 1) both;
        }
        .ggmb-stagger > *:nth-child(1) { animation-delay: 0.02s; }
        .ggmb-stagger > *:nth-child(2) { animation-delay: 0.06s; }
        .ggmb-stagger > *:nth-child(3) { animation-delay: 0.10s; }
        .ggmb-stagger > *:nth-child(4) { animation-delay: 0.14s; }
        .ggmb-stagger > *:nth-child(5) { animation-delay: 0.18s; }
        .ggmb-stagger > *:nth-child(6) { animation-delay: 0.22s; }

        .ggmb-card-hover {
            transition: transform 0.22s cubic-bezier(0.16, 1, 0.3, 1),
                        box-shadow 0.22s cubic-bezier(0.16, 1, 0.3, 1),
                        border-color 0.2s ease;
        }
        .ggmb-card-hover:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 26px -6px rgba(14, 77, 60, 0.09), 0 4px 10px -4px rgba(0, 0, 0, 0.04);
            border-color: #b8d5c7;
        }

        [id$="Modal"] > div {
            animation: ggmbScaleIn 0.24s cubic-bezier(0.16, 1, 0.3, 1) both;
        }
        button:not(:disabled), a[class*="rounded"] {
            transition: all 0.18s cubic-bezier(0.16, 1, 0.3, 1);
        }
        button:not(:disabled):active {
            transform: scale(0.98);
        }
        input[type="text"], input[type="email"], input[type="number"], textarea {
            transition: border-color 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease;
        }
        input[type="text"]:focus, input[type="email"]:focus, input[type="number"]:focus, textarea:focus {
            box-shadow: 0 0 0 3px rgba(14, 77, 60, 0.11);
        }

        .custom-select-menu::-webkit-scrollbar {
            width: 5px;
        }
        .custom-select-menu::-webkit-scrollbar-thumb {
            background-color: #e5e7eb;
            border-radius: 9999px;
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>
@php
    $isTech = ($portalType ?? 'resident') === 'tech';
@endphp
<body class="min-h-screen bg-[#F8FAF8] text-[#374151] antialiased flex flex-col justify-between selection:bg-[#E4EFE9] selection:text-[#0E4D3C]">
    <!-- Top Slim Progress Indicator -->
    <div id="ggmbTopProgressBar" class="fixed top-0 left-0 h-[2.5px] {{ $isTech ? 'bg-gradient-to-r from-[#0e4d3c] via-amber-500 to-[#0e4d3c]' : 'bg-gradient-to-r from-[#0e4d3c] via-[#16a34a] to-[#0066ff]' }} z-[120] transition-all duration-300 opacity-0 pointer-events-none" style="width: 0%;"></div>

    <!-- Top Modern Portal Header -->
    <header id="portalTopHeader" class="bg-white/95 backdrop-blur-md border-b border-[#E5E7EB] sticky top-0 z-30 select-none transition-all duration-200">
        @if ($isTech)
            <div class="h-[2px] w-full bg-gradient-to-r from-[#0E4D3C] via-amber-500/80 to-[#0E4D3C]"></div>
        @endif
        <div class="w-full max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 xl:px-10 h-[64px] flex items-center justify-between gap-4">
            <!-- Left: Brand + Role Badge + Navigation Tabs -->
            <div class="flex items-center gap-4 sm:gap-8 min-w-0">
                <!-- Brand / Portal Badge -->
                @if ($isTech)
                    <a href="{{ route('tech.tasks') }}" class="flex items-center gap-2.5 group shrink-0" title="GGMB Kỹ thuật hiện trường">
                        <div class="w-8 h-8 shrink-0 flex items-center justify-center transition-transform duration-200 group-hover:scale-105">
                            <svg class="w-8 h-8 drop-shadow-xs" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M10 33V18C10 13.5 13.5 11.5 16.5 14L24 21.5L31.5 14C34.5 11.5 38 13.5 38 18V33" stroke="url(#tech_portal_logo_grad)" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
                                <defs>
                                    <linearGradient id="tech_portal_logo_grad" x1="10" y1="12" x2="38" y2="33" gradientUnits="userSpaceOnUse">
                                        <stop stop-color="#00D2FF"/>
                                        <stop offset="0.5" stop-color="#0066FF"/>
                                        <stop offset="1" stop-color="#0040E0"/>
                                    </linearGradient>
                                </defs>
                            </svg>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-[19px] font-bold text-[#0E4D3C] tracking-tight">GGMB</span>
                            <span class="inline-flex items-center gap-1 text-[11px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200/80">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                Kỹ thuật
                            </span>
                        </div>
                    </a>
                @else
                    <a href="{{ route('portal.dashboard') }}" class="flex items-center gap-2.5 group shrink-0" title="GGMB Cổng cư dân">
                        <div class="w-8 h-8 shrink-0 flex items-center justify-center transition-transform duration-200 group-hover:scale-105">
                            <svg class="w-8 h-8 drop-shadow-xs" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M10 33V18C10 13.5 13.5 11.5 16.5 14L24 21.5L31.5 14C34.5 11.5 38 13.5 38 18V33" stroke="url(#res_portal_logo_grad)" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
                                <defs>
                                    <linearGradient id="res_portal_logo_grad" x1="10" y1="12" x2="38" y2="33" gradientUnits="userSpaceOnUse">
                                        <stop stop-color="#00D2FF"/>
                                        <stop offset="0.5" stop-color="#0066FF"/>
                                        <stop offset="1" stop-color="#0040E0"/>
                                    </linearGradient>
                                </defs>
                            </svg>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-[19px] font-bold text-[#0E4D3C] tracking-tight">GGMB</span>
                            <span class="inline-flex items-center gap-1 text-[11px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-[#E4EFE9] text-[#0E4D3C] border border-[#cde0d5]">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#0E4D3C]"></span>
                                Cư dân
                            </span>
                        </div>
                    </a>
                @endif

                <!-- Desktop Navigation Tabs (Segmented Pill Container) -->
                <nav class="hidden md:flex items-center gap-1 bg-[#F4F7F5] p-1 rounded-[11px] border border-[#E5E7EB]/80">
                    @if ($isTech)
                        <a href="{{ route('tech.tasks') }}" class="px-3.5 py-1.5 rounded-[8px] text-[13px] transition-all flex items-center gap-1.5 {{ ($activeTab ?? 'tasks') === 'tasks' ? 'bg-white text-[#0E4D3C] font-semibold shadow-2xs ring-1 ring-black/5' : 'text-[#4B5563] hover:text-[#111827] hover:bg-white/60 font-medium' }}">
                            <svg class="w-3.5 h-3.5 {{ ($activeTab ?? 'tasks') === 'tasks' ? 'text-[#0E4D3C]' : 'text-[#6B7280]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                            <span>Bàn việc</span>
                        </a>
                        <a href="{{ route('tech.utilities') }}" class="px-3.5 py-1.5 rounded-[8px] text-[13px] transition-all flex items-center gap-1.5 {{ ($activeTab ?? 'tasks') === 'utilities' ? 'bg-white text-[#0E4D3C] font-semibold shadow-2xs ring-1 ring-black/5' : 'text-[#4B5563] hover:text-[#111827] hover:bg-white/60 font-medium' }}">
                            <svg class="w-3.5 h-3.5 {{ ($activeTab ?? 'tasks') === 'utilities' ? 'text-[#0E4D3C]' : 'text-[#6B7280]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            <span>Ghi điện nước</span>
                        </a>
                    @else
                        <a href="{{ route('portal.dashboard') }}" class="px-3.5 py-1.5 rounded-[8px] text-[13px] transition-all {{ ($activeTab ?? 'dashboard') === 'dashboard' ? 'bg-white text-[#0E4D3C] font-semibold shadow-2xs ring-1 ring-black/5' : 'text-[#4B5563] hover:text-[#0E4D3C] hover:bg-white/60 font-medium' }}">
                            Trang chủ
                        </a>
                        <a href="{{ route('portal.invoices') }}" class="px-3.5 py-1.5 rounded-[8px] text-[13px] transition-all {{ ($activeTab ?? 'dashboard') === 'invoices' ? 'bg-white text-[#0E4D3C] font-semibold shadow-2xs ring-1 ring-black/5' : 'text-[#4B5563] hover:text-[#0E4D3C] hover:bg-white/60 font-medium' }}">
                            Hóa đơn & Phí
                        </a>
                        <a href="{{ route('portal.tickets') }}" class="px-3.5 py-1.5 rounded-[8px] text-[13px] transition-all {{ ($activeTab ?? 'dashboard') === 'tickets' ? 'bg-white text-[#0E4D3C] font-semibold shadow-2xs ring-1 ring-black/5' : 'text-[#4B5563] hover:text-[#0E4D3C] hover:bg-white/60 font-medium' }}">
                            Yêu cầu hỗ trợ
                        </a>
                        <a href="{{ route('portal.profile') }}" class="px-3.5 py-1.5 rounded-[8px] text-[13px] transition-all {{ ($activeTab ?? 'dashboard') === 'profile' ? 'bg-white text-[#0E4D3C] font-semibold shadow-2xs ring-1 ring-black/5' : 'text-[#4B5563] hover:text-[#0E4D3C] hover:bg-white/60 font-medium' }}">
                            Hồ sơ cá nhân
                        </a>
                        <a href="{{ route('portal.notifications') }}" class="px-3.5 py-1.5 rounded-[8px] text-[13px] transition-all {{ ($activeTab ?? 'dashboard') === 'notifications' ? 'bg-white text-[#0E4D3C] font-semibold shadow-2xs ring-1 ring-black/5' : 'text-[#4B5563] hover:text-[#0E4D3C] hover:bg-white/60 font-medium' }}">
                            Thông báo
                        </a>
                    @endif
                </nav>
            </div>

            <!-- Right: Identity & Quick Profile -->
            <div class="flex items-center gap-2.5 shrink-0">
                @if ($isTech)
                    @php
                        $techHeaderUser = Auth::user();
                        $techFullName = $techHeaderUser?->FullName ?? 'Kỹ thuật';
                        $techUserName = $techHeaderUser?->UserName ?? '';
                    @endphp
                    <div class="bg-[#F8FAF8] border border-[#E5E7EB] px-3 py-1.5 rounded-[10px] text-[13px] text-[#111827] font-medium flex items-center gap-2 shadow-2xs">
                        <div class="w-6 h-6 rounded-full bg-amber-100 text-amber-800 flex items-center justify-center font-bold text-[11px] border border-amber-200">
                            {{ mb_strtoupper(mb_substr($techFullName, 0, 1)) }}
                        </div>
                        <span class="hidden sm:inline font-semibold">{{ $techFullName }}</span>
                        @if ($techUserName !== '')
                            <span class="text-[11px] font-mono px-1.5 py-0.5 rounded bg-white border border-[#E5E7EB] text-[#6B7280]">{{ $techUserName }}</span>
                        @endif
                        <span class="sr-only">{{ $techFullName }} · {{ $techUserName }}</span>
                    </div>
                @else
                    @php
                        $headerUser = Auth::user();
                        $headerApartmentNums = isset($apartments) && $apartments->isNotEmpty()
                            ? $apartments->pluck('ApartmentNumber')->filter()->unique()->values()
                            : ($headerUser
                                ? \App\Models\ApartmentResident::with('apartment')
                                    ->where('UserId', $headerUser->UserId)
                                    ->where('Status', 'ACTIVE')
                                    ->where('IsDeleted', false)
                                    ->orderBy('ApartmentId')
                                    ->get()
                                    ->pluck('apartment.ApartmentNumber')
                                    ->filter()
                                    ->unique()
                                    ->values()
                                : collect([]));
                        $headerApartmentNum = $headerApartmentNums->isNotEmpty()
                            ? $headerApartmentNums->implode(', ')
                            : (isset($apartment) && $apartment?->ApartmentNumber ? $apartment->ApartmentNumber : null);
                    @endphp
                    <a href="{{ route('portal.profile') }}" class="group bg-[#F8FAF8] hover:bg-[#E4EFE9]/40 border border-[#E5E7EB] hover:border-[#B8D5C7] px-3 py-1.5 rounded-[10px] text-[13px] text-[#111827] font-medium flex items-center gap-2 transition-all shadow-2xs">
                        <div class="w-6 h-6 rounded-full bg-[#E4EFE9] text-[#0E4D3C] flex items-center justify-center font-bold text-[11px] group-hover:bg-[#0E4D3C] group-hover:text-white transition-colors">
                            {{ mb_strtoupper(mb_substr($headerUser->FullName ?? 'C', 0, 1)) }}
                        </div>
                        <span class="hidden sm:inline font-semibold text-[#111827] group-hover:text-[#0E4D3C] transition-colors">
                            {{ $headerUser->FullName ?? 'Cư dân' }}
                        </span>
                        <span class="text-[11px] font-mono font-semibold px-1.5 py-0.5 rounded bg-white border border-[#E5E7EB] text-[#0E4D3C]">
                            {{ $headerApartmentNum ?? '—' }}
                        </span>
                    </a>
                @endif

                <!-- Logout Button -->
                <form action="{{ route('logout') }}" method="POST" class="inline m-0">
                    @csrf
                    <button type="submit" class="h-9 px-2.5 text-[#6B7280] hover:text-[#B91C1C] bg-white hover:bg-rose-50 border border-[#E5E7EB] hover:border-rose-200 rounded-[10px] transition-all cursor-pointer flex items-center gap-1.5 text-[12px] font-medium shadow-2xs" title="Đăng xuất khỏi hệ thống">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                        </svg>
                        <span class="hidden lg:inline">Đăng xuất</span>
                    </button>
                </form>
            </div>
        </div>
    </header>

    <!-- Mobile Navigation Bar -->
    <div class="md:hidden bg-white border-b border-[#E5E7EB] px-4 py-2 flex items-center justify-start gap-1.5 overflow-x-auto text-[13px] shadow-2xs sticky top-[64px] z-20">
        @if ($isTech)
            <a href="{{ route('tech.tasks') }}" class="px-3 py-1.5 rounded-[8px] whitespace-nowrap {{ ($activeTab ?? 'tasks') === 'tasks' ? 'bg-[#E4EFE9] text-[#0E4D3C] font-semibold' : 'text-[#4B5563]' }}">Bàn việc</a>
            <a href="{{ route('tech.utilities') }}" class="px-3 py-1.5 rounded-[8px] whitespace-nowrap {{ ($activeTab ?? 'tasks') === 'utilities' ? 'bg-[#E4EFE9] text-[#0E4D3C] font-semibold' : 'text-[#4B5563]' }}">Ghi điện nước</a>
        @else
            <a href="{{ route('portal.dashboard') }}" class="px-3 py-1.5 rounded-[8px] whitespace-nowrap {{ ($activeTab ?? 'dashboard') === 'dashboard' ? 'bg-[#E4EFE9] text-[#0E4D3C] font-semibold' : 'text-[#4B5563]' }}">Trang chủ</a>
            <a href="{{ route('portal.invoices') }}" class="px-3 py-1.5 rounded-[8px] whitespace-nowrap {{ ($activeTab ?? 'dashboard') === 'invoices' ? 'bg-[#E4EFE9] text-[#0E4D3C] font-semibold' : 'text-[#4B5563]' }}">Hóa đơn</a>
            <a href="{{ route('portal.tickets') }}" class="px-3 py-1.5 rounded-[8px] whitespace-nowrap {{ ($activeTab ?? 'dashboard') === 'tickets' ? 'bg-[#E4EFE9] text-[#0E4D3C] font-semibold' : 'text-[#4B5563]' }}">Hỗ trợ</a>
            <a href="{{ route('portal.profile') }}" class="px-3 py-1.5 rounded-[8px] whitespace-nowrap {{ ($activeTab ?? 'dashboard') === 'profile' ? 'bg-[#E4EFE9] text-[#0E4D3C] font-semibold' : 'text-[#4B5563]' }}">Hồ sơ</a>
            <a href="{{ route('portal.notifications') }}" class="px-3 py-1.5 rounded-[8px] whitespace-nowrap {{ ($activeTab ?? 'dashboard') === 'notifications' ? 'bg-[#E4EFE9] text-[#0E4D3C] font-semibold' : 'text-[#4B5563]' }}">Thông báo</a>
        @endif
    </div>

    <!-- Main Container -->
    <main class="relative flex-1 w-full max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 xl:px-10 py-6 sm:py-8 ggmb-page-enter">
        <!-- Content Loading Overlay (Chỉ phủ vùng nội dung chính) -->
        <div
            id="ggmbGlobalLoadingOverlay"
            class="hidden absolute inset-0 z-[40] items-center justify-center bg-[#f8faf8]/70 backdrop-blur-[2px] rounded-[16px] transition-opacity duration-200"
            aria-live="polite"
            aria-busy="true"
        >
            <div class="px-5 py-3.5 rounded-[14px] bg-white border border-[#e5e7eb] shadow-[0_14px_34px_-8px_rgba(14,77,60,0.18)] flex items-center gap-3">
                <svg class="w-5 h-5 text-[#0e4d3c] animate-spin shrink-0" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                    <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span class="text-[13.5px] font-semibold text-[#111827]">Đang tải dữ liệu...</span>
            </div>
        </div>
        @if (session('success'))
            <div class="mb-6 p-4 bg-[#E4EFE9] border border-[#B8D5C7] text-[#0E4D3C] text-[13.5px] rounded-[12px] flex items-center justify-between shadow-2xs">
                <div class="flex items-center gap-2.5">
                    <svg class="w-5 h-5 text-[#0E4D3C] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-[#0E4D3C] font-bold text-lg leading-none cursor-pointer hover:opacity-75">&times;</button>
            </div>
        @endif

        @if (session('error'))
            <div class="mb-6 p-4 bg-rose-50 border border-rose-200 text-rose-700 text-[13.5px] rounded-[12px] flex items-center justify-between shadow-2xs">
                <div class="flex items-center gap-2.5">
                    <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('error') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-rose-700 font-bold text-lg leading-none cursor-pointer hover:opacity-75">&times;</button>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Role-Aware Modern Footer -->
    @if ($isTech)
        <footer class="bg-white border-t border-[#E5E7EB] mt-10 py-6 px-4 sm:px-6 lg:px-8 xl:px-10 select-none">
            <div class="w-full max-w-[1600px] mx-auto flex flex-col sm:flex-row items-center justify-between gap-4 text-[12.5px] text-[#6B7280]">
                <div class="flex items-center gap-2.5">
                    <span class="inline-block w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span class="font-semibold text-[#111827]">GGMB Field Operations</span>
                    <span>·</span>
                    <span>Phân hệ Kỹ thuật hiện trường</span>
                </div>
                <div class="flex items-center gap-4">
                    <span>Trực điều phối BQL: <strong class="text-[#0E4D3C] font-mono">1900 8888</strong></span>
                    <span class="hidden sm:inline">·</span>
                    <span class="hidden sm:inline">© 2026 GGMB Residence</span>
                </div>
            </div>
        </footer>
    @else
        <footer class="bg-white border-t border-[#E5E7EB] mt-12 pt-10 pb-8 px-4 sm:px-6 lg:px-8 xl:px-10 select-none">
            <div class="w-full max-w-[1600px] mx-auto">
                <!-- 4-column Links Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-8 pb-8 border-b border-[#F3F4F6] text-[13px]">
                    <!-- Col 1: BQL Chung cư GGMB -->
                    <div>
                        <div class="flex items-center gap-2 mb-3">
                            <div class="w-6 h-6 shrink-0 flex items-center justify-center">
                                <svg class="w-6 h-6 drop-shadow-xs" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M10 33V18C10 13.5 13.5 11.5 16.5 14L24 21.5L31.5 14C34.5 11.5 38 13.5 38 18V33" stroke="url(#portal_footer_logo_grad)" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
                                    <defs>
                                        <linearGradient id="portal_footer_logo_grad" x1="10" y1="12" x2="38" y2="33" gradientUnits="userSpaceOnUse">
                                            <stop stop-color="#00D2FF"/>
                                            <stop offset="0.5" stop-color="#0066FF"/>
                                            <stop offset="1" stop-color="#0040E0"/>
                                        </linearGradient>
                                    </defs>
                                </svg>
                            </div>
                            <span class="text-[16px] font-bold text-[#0E4D3C]">GGMB Residence</span>
                        </div>
                        <p class="text-[#6B7280] leading-relaxed text-[12.5px]">
                            Không gian sống văn minh, an toàn và tiện nghi dành cho mọi cư dân.
                        </p>
                        <div class="mt-3 text-[12.5px] text-[#374151] space-y-1">
                            <div>Văn phòng BQL: Tầng 1, Tòa A</div>
                            <div>Hotline 24/7: <strong class="text-[#0E4D3C] font-mono">1900 8888</strong></div>
                        </div>
                    </div>

                    <!-- Col 2: Dịch vụ & Tiện ích -->
                    <div>
                        <h3 class="font-bold text-[#111827] mb-3 text-[13.5px]">Dịch vụ & Tiện ích</h3>
                        <ul class="space-y-2 text-[#6B7280]">
                            <li><a href="{{ route('portal.invoices') }}" class="hover:text-[#0E4D3C] transition-colors">Tra cứu hóa đơn & công nợ</a></li>
                            <li><a href="{{ route('portal.tickets') }}" class="hover:text-[#0E4D3C] transition-colors">Gửi yêu cầu kỹ thuật & hỗ trợ</a></li>
                            <li><a href="{{ route('portal.profile') }}" class="hover:text-[#0E4D3C] transition-colors">Thông tin căn hộ & xe</a></li>
                            <li><a href="{{ route('portal.dashboard') }}" class="hover:text-[#0E4D3C] transition-colors">Bảng tin thông báo chung</a></li>
                        </ul>
                    </div>

                    <!-- Col 3: Hướng dẫn & Quy định -->
                    <div>
                        <h3 class="font-bold text-[#111827] mb-3 text-[13.5px]">Hướng dẫn & Quy định</h3>
                        <ul class="space-y-2 text-[#6B7280]">
                            <li><span class="hover:text-[#0E4D3C] transition-colors cursor-pointer">Nội quy sinh hoạt tòa nhà</span></li>
                            <li><span class="hover:text-[#0E4D3C] transition-colors cursor-pointer">Quy trình đăng ký gửi xe</span></li>
                            <li><span class="hover:text-[#0E4D3C] transition-colors cursor-pointer">Hướng dẫn đóng tiền điện nước</span></li>
                            <li><span class="hover:text-[#0E4D3C] transition-colors cursor-pointer">Số điện thoại khẩn cấp (PCCC)</span></li>
                        </ul>
                    </div>

                    <!-- Col 4: Thời gian làm việc -->
                    <div>
                        <h3 class="font-bold text-[#111827] mb-3 text-[13.5px]">Thời gian làm việc BQL</h3>
                        <div class="space-y-2 text-[#6B7280] text-[12.5px]">
                            <div>Thứ 2 – Thứ 6: 08:00 – 17:30</div>
                            <div>Thứ 7: 08:00 – 12:00</div>
                            <div>Chủ nhật & Ngày lễ: Trực kỹ thuật</div>
                            <div class="pt-1 text-[#0E4D3C] font-medium">Bảo vệ & Kỹ thuật khẩn cấp: 24/7</div>
                        </div>
                    </div>
                </div>

                <!-- Bottom Row: Copyright -->
                <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-[12px] text-[#6B7280]">
                    <div>
                        © 2026 GGMB Residence · Hệ thống quản lý chung cư
                    </div>
                    <div class="flex items-center gap-4">
                        <span>Phiên bản Cổng cư dân 2.0</span>
                        <span>·</span>
                        <span class="text-[#0E4D3C] font-medium">Kết nối trực tiếp Ban Quản Lý</span>
                    </div>
                </div>

                <div class="sr-only">
                    © 2026 GGMB · Hệ thống quản lý chung cư
                </div>
            </div>
        </footer>
    @endif

    <!-- Global Toast Notification Container -->
    <div id="globalToastContainer" class="fixed bottom-5 right-5 z-[110] flex flex-col gap-2.5 pointer-events-none"></div>

    <script>
        let loadingShownAt = 0;
        let hideLoadingTimer = null;
        let safetyLoadingTimer = null;
        let activeProgressCount = 0;

        window.showLoadingOverlay = function(targetEl = null) {
            clearTimeout(hideLoadingTimer);
            const globalOverlay = document.getElementById('ggmbGlobalLoadingOverlay');

            if (targetEl && targetEl instanceof HTMLElement) {
                if (getComputedStyle(targetEl).position === 'static') {
                    targetEl.classList.add('relative');
                }
                let tableOverlay = document.getElementById('ggmbTableLoadingOverlay');
                if (!tableOverlay) {
                    tableOverlay = document.createElement('div');
                    tableOverlay.id = 'ggmbTableLoadingOverlay';
                    tableOverlay.className = 'hidden absolute inset-0 z-[30] items-center justify-center bg-[#f8faf8]/75 backdrop-blur-[2px] rounded-[inherit] transition-opacity duration-200';
                    tableOverlay.setAttribute('aria-live', 'polite');
                    tableOverlay.setAttribute('aria-busy', 'true');
                    tableOverlay.innerHTML = `
                        <div class="px-5 py-3.5 rounded-[14px] bg-white border border-[#e5e7eb] shadow-[0_14px_34px_-8px_rgba(14,77,60,0.18)] flex items-center gap-3">
                            <svg class="w-5 h-5 text-[#0e4d3c] animate-spin shrink-0" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span class="text-[13.5px] font-semibold text-[#111827]">Đang tải dữ liệu...</span>
                        </div>
                    `;
                }
                if (tableOverlay.parentElement !== targetEl) {
                    targetEl.appendChild(tableOverlay);
                }
                if (tableOverlay.classList.contains('hidden')) {
                    loadingShownAt = Date.now();
                }
                tableOverlay.classList.remove('hidden');
                tableOverlay.classList.add('flex');
                if (globalOverlay) {
                    globalOverlay.classList.add('hidden');
                    globalOverlay.classList.remove('flex');
                }
                return;
            }

            if (globalOverlay) {
                if (globalOverlay.classList.contains('hidden')) {
                    loadingShownAt = Date.now();
                }
                globalOverlay.classList.remove('hidden');
                globalOverlay.classList.add('flex');
            }
        };

        window.hideLoadingOverlay = function() {
            const globalOverlay = document.getElementById('ggmbGlobalLoadingOverlay');
            const tableOverlay = document.getElementById('ggmbTableLoadingOverlay');
            const elapsed = Date.now() - loadingShownAt;
            const remaining = Math.max(0, 220 - elapsed);
            clearTimeout(hideLoadingTimer);
            hideLoadingTimer = setTimeout(() => {
                if (activeProgressCount > 0) return;
                if (globalOverlay) {
                    globalOverlay.classList.add('hidden');
                    globalOverlay.classList.remove('flex');
                }
                if (tableOverlay) {
                    tableOverlay.classList.add('hidden');
                    tableOverlay.classList.remove('flex');
                }
            }, remaining);
        };

        window.resetTopProgress = function() {
            activeProgressCount = 0;
            clearTimeout(hideLoadingTimer);
            clearTimeout(safetyLoadingTimer);
            const globalOverlay = document.getElementById('ggmbGlobalLoadingOverlay');
            const tableOverlay = document.getElementById('ggmbTableLoadingOverlay');
            const bar = document.getElementById('ggmbTopProgressBar');
            if (globalOverlay) {
                globalOverlay.classList.add('hidden');
                globalOverlay.classList.remove('flex');
            }
            if (tableOverlay) {
                tableOverlay.classList.add('hidden');
                tableOverlay.classList.remove('flex');
            }
            if (bar) {
                bar.classList.add('opacity-0');
                bar.style.width = '0%';
            }
        };

        window.addEventListener('pageshow', window.resetTopProgress);

        window.startTopProgress = function(targetEl = null) {
            activeProgressCount++;
            window.showLoadingOverlay(targetEl);
            clearTimeout(safetyLoadingTimer);
            safetyLoadingTimer = setTimeout(() => {
                window.resetTopProgress();
            }, 12000);
            const bar = document.getElementById('ggmbTopProgressBar');
            if (!bar) return;
            bar.style.transition = 'none';
            bar.style.width = '0%';
            bar.classList.remove('opacity-0');
            requestAnimationFrame(() => {
                bar.style.transition = 'width 0.45s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.25s ease';
                bar.style.width = '78%';
            });
        };

        window.doneTopProgress = function() {
            activeProgressCount = Math.max(0, activeProgressCount - 1);
            if (activeProgressCount > 0) return;
            clearTimeout(safetyLoadingTimer);
            window.hideLoadingOverlay();
            const bar = document.getElementById('ggmbTopProgressBar');
            if (!bar) return;
            bar.style.width = '100%';
            setTimeout(() => {
                bar.classList.add('opacity-0');
                setTimeout(() => { bar.style.width = '0%'; }, 250);
            }, 180);
        };

        window.showToast = function(message, type = 'success') {
            const container = document.getElementById('globalToastContainer');
            if (!container) return;

            const existing = Array.from(container.children).find(el => el.dataset.toastMessage === message);
            if (existing) {
                existing.remove();
            }

            const toast = document.createElement('div');
            toast.dataset.toastMessage = message;
            toast.className = 'pointer-events-auto flex items-center justify-between gap-3 px-4 py-3 rounded-[12px] shadow-[0_12px_28px_-6px_rgba(0,0,0,0.12)] border text-[13px] font-medium transition-all duration-300 transform translate-y-4 scale-95 opacity-0 max-w-sm backdrop-blur-md';

            let iconSvg = '<svg class="w-4 h-4 shrink-0 text-[#0E4D3C]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>';

            if (type === 'danger' || type === 'error') {
                toast.classList.add('bg-white/95', 'border-rose-200', 'text-rose-700');
                iconSvg = '<svg class="w-4 h-4 shrink-0 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>';
            } else {
                toast.classList.add('bg-white/95', 'border-[#B8D5C7]', 'text-[#0E4D3C]');
            }

            const contentWrap = document.createElement('div');
            contentWrap.className = 'flex items-center gap-2.5 min-w-0';
            contentWrap.innerHTML = iconSvg;

            const msgSpan = document.createElement('span');
            msgSpan.className = 'leading-snug';
            msgSpan.textContent = String(message ?? '');
            contentWrap.appendChild(msgSpan);

            const closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.className = 'text-gray-400 hover:text-gray-700 cursor-pointer font-bold text-base leading-none p-0.5 rounded transition-colors';
            closeBtn.setAttribute('aria-label', 'Đóng');
            closeBtn.textContent = '×';
            closeBtn.addEventListener('click', () => {
                toast.classList.remove('opacity-100', 'translate-y-0', 'scale-100');
                toast.classList.add('opacity-0', 'translate-y-4', 'scale-95');
                setTimeout(() => toast.remove(), 250);
            });

            toast.appendChild(contentWrap);
            toast.appendChild(closeBtn);

            container.appendChild(toast);

            requestAnimationFrame(() => {
                toast.classList.remove('opacity-0', 'translate-y-4', 'scale-95');
                toast.classList.add('opacity-100', 'translate-y-0', 'scale-100');
            });

            setTimeout(() => {
                if (toast.parentElement) {
                    toast.classList.remove('opacity-100', 'translate-y-0', 'scale-100');
                    toast.classList.add('opacity-0', 'translate-y-4', 'scale-95');
                    setTimeout(() => toast.remove(), 250);
                }
            }, 4000);
        };
    </script>

    @if (session('success'))
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                if (window.showToast) {
                    window.showToast(@json(session('success')), 'success');
                }
            });
        </script>
    @endif

    @if (session('error'))
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                if (window.showToast) {
                    window.showToast(@json(session('error')), 'error');
                }
            });
        </script>
    @endif

    @if ($errors->any())
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                if (window.showToast) {
                    @foreach ($errors->all() as $err)
                        window.showToast(@json($err), 'error');
                    @endforeach
                }
            });
        </script>
    @endif

    <!-- Portal Scroll Elevation, Escape & Custom Dropdowns -->
    <script>
        (function() {
            const header = document.getElementById('portalTopHeader');
            if (header) {
                window.addEventListener('scroll', function() {
                    if (window.scrollY > 8) {
                        header.classList.add('shadow-[0_4px_20px_-4px_rgba(0,0,0,0.06)]');
                    } else {
                        header.classList.remove('shadow-[0_4px_20px_-4px_rgba(0,0,0,0.06)]');
                    }
                }, { passive: true });
            }

            document.addEventListener('click', function(e) {
                if (e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
                const link = e.target.closest('a[href]');
                if (!link || link.hasAttribute('download')) return;
                const href = link.getAttribute('href');
                if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:') || link.target === '_blank') return;
                if (window.startTopProgress) window.startTopProgress();
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    document.querySelectorAll('[id$="Modal"]:not(.hidden)').forEach(function(el) {
                        const closeFn = 'close' + el.id.charAt(0).toUpperCase() + el.id.slice(1);
                        if (typeof window[closeFn] === 'function') {
                            window[closeFn]();
                        } else {
                            el.classList.add('hidden');
                        }
                    });
                }
            });

            function initPortalDropdowns() {
                document.querySelectorAll('select:not([data-customized]):not([multiple])').forEach(function(select) {
                    if (select.closest('.custom-select-wrapper')) return;
                    select.setAttribute('data-customized', 'true');
                    const parent = select.parentElement;
                    if (!parent) return;

                    const wrapper = document.createElement('div');
                    wrapper.className = 'custom-select-wrapper relative w-full select-none';

                    const getSelectedText = () => {
                        const opt = select.options[select.selectedIndex] || select.options[0];
                        return opt ? opt.textContent.replace(/▾/g, '').trim() : '';
                    };

                    let portalSelectSeq = window.__ggmbPortalSelectSeq || 0;
                    portalSelectSeq += 1;
                    window.__ggmbPortalSelectSeq = portalSelectSeq;
                    const menuId = 'ggmb-portal-select-menu-' + portalSelectSeq;

                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'w-full h-[40px] pl-3.5 pr-3 bg-white hover:bg-[#fafafa] border border-[#E5E7EB] hover:border-[#cbd5e1] rounded-[10px] text-[13.5px] text-[#111827] font-medium flex items-center justify-between gap-2 transition-all cursor-pointer shadow-2xs focus:outline-none focus:border-[#0E4D3C] focus:ring-2 focus:ring-[#0E4D3C]/15 text-left';
                    btn.setAttribute('aria-haspopup', 'listbox');
                    btn.setAttribute('aria-expanded', 'false');
                    btn.setAttribute('aria-controls', menuId);

                    const labelSpan = document.createElement('span');
                    labelSpan.className = 'truncate flex-1';
                    labelSpan.textContent = getSelectedText();

                    const chevron = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                    chevron.setAttribute('class', 'w-4 h-4 text-[#9ca3af] shrink-0 transition-transform duration-200 pointer-events-none');
                    chevron.setAttribute('fill', 'none');
                    chevron.setAttribute('stroke', 'currentColor');
                    chevron.setAttribute('viewBox', '0 0 24 24');
                    chevron.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />';

                    btn.appendChild(labelSpan);
                    btn.appendChild(chevron);

                    const menu = document.createElement('div');
                    menu.id = menuId;
                    menu.className = 'hidden fixed bg-white border border-[#E5E7EB] rounded-[12px] shadow-[0_14px_32px_-6px_rgba(0,0,0,0.12)] p-1.5 z-[95] overflow-y-auto overscroll-contain custom-select-menu transition-opacity duration-150 opacity-0';
                    menu.setAttribute('role', 'listbox');
                    menu.style.maxHeight = '260px';

                    let activeIndex = -1;
                    let optionEntries = [];

                    function setActiveOption(idx) {
                        if (!optionEntries.length) {
                            activeIndex = -1;
                            btn.removeAttribute('aria-activedescendant');
                            return;
                        }
                        activeIndex = ((idx % optionEntries.length) + optionEntries.length) % optionEntries.length;
                        optionEntries.forEach(function(entry, i) {
                            entry.item.classList.toggle('ring-2', i === activeIndex);
                            entry.item.classList.toggle('ring-[#0E4D3C]/25', i === activeIndex);
                            entry.item.classList.toggle('bg-[#F4F7F5]', i === activeIndex && !entry.opt.selected);
                        });
                        const activeEntry = optionEntries[activeIndex];
                        btn.setAttribute('aria-activedescendant', activeEntry.item.id);
                        activeEntry.item.scrollIntoView({ block: 'nearest' });
                    }

                    function positionMenu() {
                        const rect = btn.getBoundingClientRect();
                        const vpW = window.visualViewport ? window.visualViewport.width : window.innerWidth;
                        const vpH = window.visualViewport ? window.visualViewport.height : window.innerHeight;
                        const pad = 8;
                        const gap = 6;

                        if (rect.bottom < 0 || rect.top > vpH || rect.right < 0 || rect.left > vpW) {
                            closeMenu(false);
                            return;
                        }

                        const maxWidth = Math.max(120, vpW - pad * 2);
                        const width = Math.min(Math.max(rect.width, 160), Math.min(360, maxWidth));
                        let left = Math.max(pad, Math.min(rect.left, vpW - width - pad));

                        const spaceBelow = Math.max(0, vpH - rect.bottom - gap - pad);
                        const spaceAbove = Math.max(0, rect.top - gap - pad);
                        const openUpward = spaceBelow < 180 && spaceAbove > spaceBelow;
                        const availableHeight = openUpward ? spaceAbove : spaceBelow;
                        const maxHeight = Math.min(280, Math.max(64, availableHeight));

                        menu.style.left = left + 'px';
                        menu.style.width = width + 'px';
                        menu.style.maxHeight = maxHeight + 'px';
                        if (openUpward) {
                            menu.style.top = 'auto';
                            menu.style.bottom = (vpH - rect.top + gap) + 'px';
                        } else {
                            menu.style.bottom = 'auto';
                            menu.style.top = (rect.bottom + gap) + 'px';
                        }
                    }

                    function selectEntry(entry) {
                        select.value = entry.opt.value;
                        labelSpan.textContent = entry.text;
                        closeMenu(true);
                        renderOptions();
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                    }

                    function renderOptions() {
                        menu.innerHTML = '';
                        optionEntries = [];
                        Array.from(select.options).forEach(function(opt, idx) {
                            if (opt.disabled) return;
                            const optText = opt.textContent.replace(/▾/g, '').trim();
                            const isSelected = opt.selected;

                            const item = document.createElement('div');
                            item.id = menuId + '-opt-' + idx;
                            item.setAttribute('role', 'option');
                            item.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                            item.className = 'px-3 py-2 rounded-[8px] text-[13.5px] cursor-pointer transition-colors flex items-center justify-between ' +
                                (isSelected ? 'bg-[#E4EFE9] text-[#0E4D3C] font-semibold' : 'text-[#374151] hover:text-[#0E4D3C] hover:bg-[#F4F7F5] font-medium');

                            const textSpan = document.createElement('span');
                            textSpan.className = 'truncate';
                            textSpan.textContent = optText;
                            item.appendChild(textSpan);

                            if (isSelected) {
                                const check = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                                check.setAttribute('class', 'w-4 h-4 text-[#0E4D3C] shrink-0 ml-2');
                                check.setAttribute('fill', 'none');
                                check.setAttribute('stroke', 'currentColor');
                                check.setAttribute('viewBox', '0 0 24 24');
                                check.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />';
                                item.appendChild(check);
                            }

                            const entry = { opt: opt, item: item, text: optText };
                            optionEntries.push(entry);

                            item.addEventListener('click', function(e) {
                                e.stopPropagation();
                                selectEntry(entry);
                            });

                            menu.appendChild(item);
                        });
                    }

                    renderOptions();

                    function openMenu() {
                        document.querySelectorAll('.custom-select-menu').forEach(function(m) {
                            if (m !== menu && typeof m.__ggmbClose === 'function') {
                                m.__ggmbClose(false);
                            }
                        });
                        if (menu.parentElement !== document.body) {
                            document.body.appendChild(menu);
                        }
                        menu.classList.remove('hidden');
                        positionMenu();
                        requestAnimationFrame(() => {
                            menu.classList.remove('opacity-0');
                            menu.classList.add('opacity-100');
                        });
                        chevron.classList.add('rotate-180');
                        btn.setAttribute('aria-expanded', 'true');

                        const selectedIdx = optionEntries.findIndex(function(entry) { return entry.opt.selected; });
                        if (selectedIdx >= 0) {
                            setActiveOption(selectedIdx);
                        }
                    }

                    function closeMenu(restoreFocus) {
                        menu.classList.remove('opacity-100');
                        menu.classList.add('opacity-0');
                        chevron.classList.remove('rotate-180');
                        btn.setAttribute('aria-expanded', 'false');
                        btn.removeAttribute('aria-activedescendant');
                        menu.classList.add('hidden');
                        if (menu.parentElement === document.body) {
                            wrapper.appendChild(menu);
                        }
                        if (restoreFocus) {
                            btn.focus();
                        }
                    }

                    menu.__ggmbClose = closeMenu;
                    menu.__ggmbReposition = function(e) {
                        if (menu.classList.contains('hidden')) return;
                        if (e && e.target === menu) return;
                        positionMenu();
                    };

                    btn.addEventListener('click', function(e) {
                        e.stopPropagation();
                        if (menu.classList.contains('hidden')) openMenu();
                        else closeMenu(false);
                    });

                    btn.addEventListener('keydown', function(e) {
                        const isOpen = !menu.classList.contains('hidden');
                        if (e.key === 'ArrowDown') {
                            e.preventDefault();
                            if (!isOpen) openMenu();
                            else setActiveOption(activeIndex + 1);
                        } else if (e.key === 'ArrowUp') {
                            e.preventDefault();
                            if (!isOpen) openMenu();
                            else setActiveOption(activeIndex - 1);
                        } else if (e.key === 'Enter' || e.key === ' ') {
                            e.preventDefault();
                            if (!isOpen) openMenu();
                            else if (activeIndex >= 0 && optionEntries[activeIndex]) selectEntry(optionEntries[activeIndex]);
                        } else if (e.key === 'Escape' && isOpen) {
                            e.preventDefault();
                            e.stopPropagation();
                            closeMenu(true);
                        } else if (e.key === 'Tab' && isOpen) {
                            closeMenu(false);
                        }
                    });

                    select.addEventListener('change', function() {
                        labelSpan.textContent = getSelectedText();
                        renderOptions();
                    });

                    select.style.position = 'absolute';
                    select.style.opacity = '0';
                    select.style.pointerEvents = 'none';
                    select.style.width = '1px';
                    select.style.height = '1px';

                    parent.insertBefore(wrapper, select);
                    wrapper.appendChild(select);
                    wrapper.appendChild(btn);
                    wrapper.appendChild(menu);
                });
            }

            if (!window.__ggmbPortalSelectGlobalBound) {
                window.__ggmbPortalSelectGlobalBound = true;
                const closeAllPortalSelects = function(restoreFocus) {
                    document.querySelectorAll('.custom-select-menu').forEach(function(m) {
                        if (typeof m.__ggmbClose === 'function') m.__ggmbClose(restoreFocus);
                        else m.classList.add('hidden');
                    });
                };
                const repositionOpenPortalSelects = function(e) {
                    document.querySelectorAll('.custom-select-menu:not(.hidden)').forEach(function(m) {
                        if (typeof m.__ggmbReposition === 'function') m.__ggmbReposition(e);
                    });
                };
                document.addEventListener('click', function(e) {
                    if (!e.target.closest('.custom-select-wrapper') && !e.target.closest('.custom-select-menu')) {
                        closeAllPortalSelects(false);
                    }
                });
                document.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape') closeAllPortalSelects(false);
                });
                window.addEventListener('resize', repositionOpenPortalSelects);
                window.addEventListener('scroll', repositionOpenPortalSelects, true);
                if (window.visualViewport) {
                    window.visualViewport.addEventListener('resize', repositionOpenPortalSelects);
                    window.visualViewport.addEventListener('scroll', repositionOpenPortalSelects);
                }
            }
            document.addEventListener('DOMContentLoaded', initPortalDropdowns);
            window.initPortalDropdowns = initPortalDropdowns;
        })();
    </script>

    <script>
        (function() {
            const GGMB_COMPRESSIBLE_TYPES = ['image/png', 'image/jpeg', 'image/webp'];
            const GGMB_SAFE_UPLOAD_BYTES = 1.5 * 1024 * 1024;
            const GGMB_B64_FALLBACK_THRESHOLD = 1.8 * 1024 * 1024;
            const GGMB_B64_MAX_BYTES = 5.6 * 1024 * 1024;
            const GGMB_MAX_FILE_BYTES = 10 * 1024 * 1024;

            window.ggmbCompressImageFile = function(file) {
                return new Promise((resolve) => {
                    if (!file || !GGMB_COMPRESSIBLE_TYPES.includes(file.type) || file.size <= GGMB_SAFE_UPLOAD_BYTES) {
                        return resolve(file);
                    }
                    const objectUrl = URL.createObjectURL(file);
                    const img = new Image();
                    img.onload = function() {
                        URL.revokeObjectURL(objectUrl);
                        let w = img.naturalWidth || img.width;
                        let h = img.naturalHeight || img.height;
                        const maxDim = 1920;
                        if (w > maxDim || h > maxDim) {
                            const ratio = Math.min(maxDim / w, maxDim / h);
                            w = Math.round(w * ratio);
                            h = Math.round(h * ratio);
                        }
                        const canvas = document.createElement('canvas');
                        canvas.width = w;
                        canvas.height = h;
                        const ctx = canvas.getContext('2d');
                        if (!ctx) return resolve(file);
                        ctx.fillStyle = '#FFFFFF';
                        ctx.fillRect(0, 0, w, h);
                        ctx.drawImage(img, 0, 0, w, h);
                        canvas.toBlob(function(blob) {
                            if (!blob || blob.size >= file.size) {
                                return resolve(file);
                            }
                            const baseName = file.name.replace(/\.[^.]+$/, '') || 'attachment';
                            const optimized = new File([blob], baseName + '.jpg', {
                                type: 'image/jpeg',
                                lastModified: Date.now()
                            });
                            resolve(optimized);
                        }, 'image/jpeg', 0.88);
                    };
                    img.onerror = function() {
                        URL.revokeObjectURL(objectUrl);
                        resolve(file);
                    };
                    img.src = objectUrl;
                });
            };

            function fileToDataUrl(file) {
                return new Promise((resolve, reject) => {
                    const reader = new FileReader();
                    reader.onload = () => resolve(reader.result);
                    reader.onerror = () => reject(new Error('Không thể đọc tệp đính kèm.'));
                    reader.readAsDataURL(file);
                });
            }

            async function optimizeInputFiles(input) {
                if (!input || !input.files || input.files.length === 0 || typeof DataTransfer === 'undefined') return;
                let changed = false;
                const dt = new DataTransfer();
                for (const f of Array.from(input.files)) {
                    const next = await window.ggmbCompressImageFile(f);
                    if (next !== f) changed = true;
                    dt.items.add(next);
                }
                if (changed) {
                    input.files = dt.files;
                }
            }

            document.addEventListener('change', function(e) {
                if (e.target && e.target.tagName === 'INPUT' && e.target.type === 'file') {
                    optimizeInputFiles(e.target);
                }
            });

            window.ggmbBuildUploadFormData = async function(form) {
                const fileInputs = Array.from(form.querySelectorAll('input[type="file"][name]'));
                for (const input of fileInputs) {
                    await optimizeInputFiles(input);
                }

                const formData = new FormData(form);

                for (const input of fileInputs) {
                    const file = input.files && input.files[0];
                    if (!file) continue;

                    if (file.size > GGMB_MAX_FILE_BYTES) {
                        throw new Error('Dung lượng tệp đính kèm không được vượt quá 10MB.');
                    }

                    if (file.size > GGMB_B64_FALLBACK_THRESHOLD && file.size <= GGMB_B64_MAX_BYTES) {
                        const dataUrl = await fileToDataUrl(file);
                        formData.delete(input.name);
                        formData.append(`_ggmb_b64_files[${input.name}]`, JSON.stringify({
                            name: file.name,
                            type: file.type || 'application/octet-stream',
                            data: dataUrl
                        }));
                    }
                }

                return formData;
            };

            document.addEventListener('submit', async function(e) {
                if (e.defaultPrevented) return;
                const form = e.target;
                if (!form || form.tagName !== 'FORM') return;

                const methodAttr = (form.getAttribute('method') || 'GET').toUpperCase();
                if (methodAttr === 'GET' && !form.dataset.ajax) {
                    if (window.startTopProgress) window.startTopProgress();
                    return;
                }

                const isModalOrDrawer = form.closest('[role="dialog"]') ||
                                        form.closest('[id$="Modal"]') ||
                                        form.closest('[id$="Drawer"]') ||
                                        form.dataset.ajax === 'true';

                if (!isModalOrDrawer) {
                    if (window.startTopProgress) window.startTopProgress();
                    return;
                }

                e.preventDefault();
                if (form.dataset.submitting === 'true') return;
                form.dataset.submitting = 'true';
                if (window.startTopProgress) window.startTopProgress();

                const submitBtn = form.querySelector('button[type="submit"]');
                const originalBtnHtml = submitBtn ? submitBtn.innerHTML : '';

                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.classList.add('opacity-75', 'cursor-not-allowed');
                }

                try {
                    const action = form.getAttribute('action') || window.location.href;
                    const method = (form.querySelector('input[name="_method"]')?.value || methodAttr || 'POST').toUpperCase();
                    const formData = await window.ggmbBuildUploadFormData(form);
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

                    const response = await fetch(action, {
                        method: method === 'GET' ? 'GET' : 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken || '',
                        },
                        body: formData
                    });

                    let data = {};
                    const contentType = response.headers.get('content-type') || '';
                    if (contentType.includes('application/json')) {
                        data = await response.json();
                    } else {
                        data = { success: response.ok, message: 'Thao tác thành công!' };
                    }

                    if (!response.ok) {
                        if (response.status === 422 && data.errors) {
                            const errorList = Object.values(data.errors).flat();
                            errorList.forEach(err => {
                                if (window.showToast) window.showToast(err, 'error');
                            });
                        } else {
                            if (window.showToast) {
                                window.showToast(data.message || 'Thao tác không thành công.', 'error');
                            }
                        }
                        return;
                    }

                    const modalEl = form.closest('[id$="Modal"]');
                    if (modalEl && modalEl.id) {
                        const closeFnName = 'close' + modalEl.id.charAt(0).toUpperCase() + modalEl.id.slice(1);
                        if (typeof window[closeFnName] === 'function') {
                            window[closeFnName]();
                        } else {
                            modalEl.classList.add('hidden');
                        }
                    }

                    if (window.showToast) {
                        window.showToast(data.message || 'Thao tác thành công!', 'success');
                    }

                    if (!form.querySelector('input[name="_method"]')) {
                        form.reset();
                    }

                    const res = await fetch(window.location.href, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    if (res.ok) {
                        const htmlText = await res.text();
                        const parser = new DOMParser();
                        const doc = parser.parseFromString(htmlText, 'text/html');
                        const currentMain = document.querySelector('main');
                        const newMain = doc.querySelector('main');
                        if (currentMain && newMain) {
                            currentMain.innerHTML = newMain.innerHTML;
                            if (window.initPortalDropdowns) window.initPortalDropdowns();
                            if (window.initTechUtilitiesInputs) window.initTechUtilitiesInputs();
                        }
                    }

                } catch (err) {
                    console.error('Portal AJAX Submit Error:', err);
                    if (window.showToast) {
                        window.showToast(err.message || 'Lỗi kết nối máy chủ.', 'error');
                    }
                } finally {
                    delete form.dataset.submitting;
                    if (window.doneTopProgress) window.doneTopProgress();
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.classList.remove('opacity-75', 'cursor-not-allowed');
                        submitBtn.innerHTML = originalBtnHtml;
                    }
                }
            });
        })();
    </script>
    @stack('modals')
</body>
</html>
