@php
    $user = auth()->user();
    $userRole = strtoupper((string) ($user->Role ?? ''));
    $workspaceUrl = match ($userRole) {
        'RESIDENT' => route('portal.dashboard'),
        'TECHNICIAN' => route('tech.dashboard'),
        'MANAGER', 'SUPPORT', 'ADMIN' => route('dashboard'),
        default => route('login'),
    };
    $workspaceLabel = match ($userRole) {
        'RESIDENT' => 'Vào Cổng cư dân',
        'TECHNICIAN' => 'Vào Cổng kỹ thuật',
        'MANAGER', 'SUPPORT', 'ADMIN' => 'Vào Bảng điều khiển',
        default => 'Đăng nhập hệ thống',
    };
@endphp
<!DOCTYPE html>
<html lang="vi" class="scroll-smooth bg-[#f8faf8]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="GGMB Residence - Nền tảng quản lý vận hành tòa nhà chung cư thông minh, minh bạch tài chính, kết nối trực tuyến Ban quản lý, Cư dân và Kỹ thuật viên.">
    <title>GGMB Residence · Hệ sinh thái Quản lý Vận hành Chung cư Thông minh</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif

    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        @keyframes floatSlow {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-8px); }
        }
        .animate-float-slow {
            animation: floatSlow 5.5s ease-in-out infinite;
        }
        .animate-float-delayed {
            animation: floatSlow 6s ease-in-out 1.8s infinite;
        }
        .hero-grid-pattern {
            background-image: radial-gradient(rgba(14, 77, 60, 0.11) 1px, transparent 1px);
            background-size: 24px 24px;
        }
    </style>
</head>
<body class="text-[#374151] bg-[#f8faf8] antialiased selection:bg-[#e4efe9] selection:text-[#0e4d3c] overflow-x-hidden">

    <!-- ========================================================= -->
    <!-- 1. STICKY GLASSMORPHISM NAVBAR                            -->
    <!-- ========================================================= -->
    <header id="landingNavbar" class="fixed top-0 inset-x-0 z-50 transition-all duration-300 bg-white/85 backdrop-blur-md border-b border-[#e5e7eb]/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-[72px] flex items-center justify-between gap-4">
            <!-- Brand Logo -->
            <a href="{{ route('home') }}" class="flex items-center gap-3 group shrink-0">
                <div class="w-10 h-10 rounded-xl bg-[#f2f7f4] border border-[#dceadf] flex items-center justify-center transition-transform duration-200 group-hover:scale-105">
                    <svg class="w-7 h-7" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M10 33V18C10 13.5 13.5 11.5 16.5 14L24 21.5L31.5 14C34.5 11.5 38 13.5 38 18V33" stroke="url(#landing_logo_grad)" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
                        <defs>
                            <linearGradient id="landing_logo_grad" x1="10" y1="12" x2="38" y2="33" gradientUnits="userSpaceOnUse">
                                <stop stop-color="#00D2FF"/>
                                <stop offset="0.5" stop-color="#0066FF"/>
                                <stop offset="1" stop-color="#0E4D3C"/>
                            </linearGradient>
                        </defs>
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-1.5">
                        <span class="text-[20px] font-black text-[#111827] tracking-tight leading-none">GGMB</span>
                        <span class="text-[10px] font-bold uppercase tracking-wider px-1.5 py-0.5 rounded bg-[#e4efe9] text-[#0e4d3c]">Residence</span>
                    </div>
                    <span class="block text-[11px] font-medium text-[#6b7280] mt-0.5">Smart Building Ecosystem</span>
                </div>
            </a>

            <!-- Desktop Navigation Links -->
            <nav class="hidden md:flex items-center gap-7 text-[13.5px] font-semibold text-[#4b5563]">
                <a href="#tinh-nang" class="hover:text-[#0e4d3c] transition-colors">Tính năng</a>
                <a href="#phan-he" class="hover:text-[#0e4d3c] transition-colors">Hệ sinh thái 3 Cổng</a>
                <a href="#quy-trinh" class="hover:text-[#0e4d3c] transition-colors">Quy trình vận hành</a>
                <a href="#khong-gian" class="hover:text-[#0e4d3c] transition-colors">Không gian sống</a>
            </nav>

            <!-- CTA Actions -->
            <div class="flex items-center gap-2.5 shrink-0">
                @auth
                    <a
                        href="{{ $workspaceUrl }}"
                        class="h-[42px] px-5 bg-[#0e4d3c] hover:bg-[#0a3d2f] text-white text-[13.5px] font-semibold rounded-[11px] inline-flex items-center gap-2 shadow-sm shadow-[#0e4d3c]/20 transition-all"
                    >
                        <span>{{ $workspaceLabel }}</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </a>
                @else
                    <a
                        href="#phan-he"
                        class="hidden sm:inline-flex h-[42px] px-4 bg-white hover:bg-[#f3f4f6] border border-[#e5e7eb] text-[#374151] text-[13.5px] font-semibold rounded-[11px] items-center transition-colors"
                    >
                        Khám phá cổng
                    </a>
                    <a
                        href="{{ route('login') }}"
                        class="h-[42px] px-5 bg-[#0e4d3c] hover:bg-[#0a3d2f] active:scale-[0.99] text-white text-[13.5px] font-semibold rounded-[11px] inline-flex items-center gap-2 shadow-md shadow-[#0e4d3c]/20 transition-all"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                        </svg>
                        <span>Đăng nhập</span>
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <!-- ========================================================= -->
    <!-- 2. HERO SECTION                                           -->
    <!-- ========================================================= -->
    <section class="relative pt-28 pb-16 sm:pt-36 sm:pb-24 overflow-hidden hero-grid-pattern">
        <!-- Decorative Ambient Glows -->
        <div class="absolute -top-24 -left-24 w-96 h-96 bg-emerald-200/40 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute top-32 -right-24 w-96 h-96 bg-sky-200/40 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-10 items-center">
                <!-- Left Copy -->
                <div class="lg:col-span-7 space-y-6">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white border border-[#cfe3d8] shadow-2xs">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span class="text-[12px] font-bold text-[#0e4d3c] tracking-wide uppercase">
                            Nền tảng số hóa vận hành tòa nhà thế hệ mới
                        </span>
                    </div>

                    <h1 class="text-[36px] sm:text-[50px] lg:text-[56px] font-black text-[#111827] leading-[1.12] tracking-tight">
                        Vận hành thông minh,
                        <span class="bg-gradient-to-r from-[#0e4d3c] via-emerald-600 to-[#0066ff] bg-clip-text text-transparent">
                            nâng tầm chuẩn sống
                        </span>
                        tại GGMB Residence.
                    </h1>

                    <p class="text-[15.5px] sm:text-[17px] text-[#4b5563] leading-relaxed max-w-2xl">
                        Giải pháp hợp nhất toàn diện cho <strong>Ban quản lý</strong>, <strong>Cư dân</strong> và <strong>Đội ngũ kỹ thuật</strong>. Minh bạch hóa đơn điện nước, điều phối sự cố theo chuẩn Kanban trực quan và tương tác tức thì không độ trễ.
                    </p>

                    <!-- Primary & Secondary CTA -->
                    <div class="pt-2 flex flex-col sm:flex-row items-stretch sm:items-center gap-3.5">
                        <a
                            href="{{ auth()->check() ? $workspaceUrl : route('login') }}"
                            class="h-[52px] px-7 bg-[#0e4d3c] hover:bg-[#0a3d2f] text-white text-[15px] font-bold rounded-[14px] inline-flex items-center justify-center gap-2.5 shadow-lg shadow-[#0e4d3c]/25 transition-all hover:-translate-y-0.5"
                        >
                            <span>{{ auth()->check() ? $workspaceLabel : 'Đăng nhập hệ thống ngay' }}</span>
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </a>

                        <a
                            href="#phan-he"
                            class="h-[52px] px-6 bg-white hover:bg-[#f3f7f5] border border-[#d1dbd5] text-[#111827] text-[14.5px] font-semibold rounded-[14px] inline-flex items-center justify-center gap-2 transition-all"
                        >
                            <svg class="w-4 h-4 text-[#0e4d3c]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                            </svg>
                            <span>Xem 3 cổng phân quyền</span>
                        </a>
                    </div>

                    <!-- Trust Highlights -->
                    <div class="pt-4 grid grid-cols-3 gap-4 max-w-lg border-t border-[#e5e7eb]">
                        <div>
                            <div class="text-[24px] sm:text-[28px] font-black text-[#111827]">{{ $metrics['buildings'] ?? 2 }} Tòa</div>
                            <div class="text-[12px] font-medium text-[#6b7280]">Quy hoạch đồng bộ</div>
                        </div>
                        <div>
                            <div class="text-[24px] sm:text-[28px] font-black text-[#0e4d3c]">{{ $metrics['apartments'] ?? 80 }}+ Căn</div>
                            <div class="text-[12px] font-medium text-[#6b7280]">Quản lý thời gian thực</div>
                        </div>
                        <div>
                            <div class="text-[24px] sm:text-[28px] font-black text-[#0066ff]">24/7</div>
                            <div class="text-[12px] font-medium text-[#6b7280]">Hỗ trợ & trực kỹ thuật</div>
                        </div>
                    </div>
                </div>

                <!-- Right Interactive Visual Preview -->
                <div class="lg:col-span-5 relative">
                    <!-- Main Architectural Card -->
                    <div class="relative rounded-[26px] overflow-hidden border-4 border-white shadow-[0_25px_60px_-15px_rgba(14,77,60,0.22)] bg-slate-900">
                        <img
                            src="{{ asset('images/anh.png') }}"
                            alt="Toàn cảnh khu căn hộ GGMB Residence"
                            class="w-full h-[430px] object-cover opacity-95"
                        />
                        <div class="absolute inset-0 bg-gradient-to-t from-[#07241c]/90 via-[#07241c]/25 to-transparent"></div>

                        <!-- Overlay Bottom Summary -->
                        <div class="absolute bottom-0 inset-x-0 p-6 text-white">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <span class="px-2.5 py-1 rounded-md bg-emerald-500/25 border border-emerald-400/40 text-emerald-200 text-[11px] font-bold uppercase tracking-wider">
                                        Trạng thái vận hành: Ổn định
                                    </span>
                                    <h3 class="mt-2 text-[20px] font-bold">Khu phức hợp GGMB Residence</h3>
                                    <p class="text-[12.5px] text-white/80">Tòa A & Tòa B · Hệ thống điện nước & an ninh thông minh</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Floating Glass Card 1: Kanban Ticket Status -->
                    <div class="hidden sm:flex animate-float-slow absolute -left-8 top-8 bg-white/95 backdrop-blur-md border border-[#e5e7eb] rounded-[16px] p-3.5 shadow-xl items-center gap-3 max-w-[250px]">
                        <div class="w-10 h-10 rounded-xl bg-[#e4efe9] text-[#0e4d3c] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <div class="text-[11px] font-bold text-[#0e4d3c] uppercase">Kanban Sự cố</div>
                            <div class="text-[13px] font-bold text-[#111827] truncate">{{ $metrics['resolved_tickets'] ?? 15 }}+ yêu cầu hoàn tất</div>
                            <div class="text-[11px] text-[#6b7280]">Kéo thả điều phối tức thì</div>
                        </div>
                    </div>

                    <!-- Floating Glass Card 2: Smart Utility & Billing -->
                    <div class="hidden sm:flex animate-float-delayed absolute -right-6 bottom-28 bg-white/95 backdrop-blur-md border border-[#e5e7eb] rounded-[16px] p-3.5 shadow-xl items-center gap-3 max-w-[255px]">
                        <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <div class="text-[11px] font-bold text-sky-700 uppercase">Chốt Điện & Nước</div>
                            <div class="text-[13px] font-bold text-[#111827] truncate">Đồng bộ kWh & m³</div>
                            <div class="text-[11px] text-[#6b7280]">Tự động tính hóa đơn kỳ</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ========================================================= -->
    <!-- 3. CORE FEATURES (6 MODULE NGHIỆP VỤ TRỌNG TÂM)           -->
    <!-- ========================================================= -->
    <section id="tinh-nang" class="py-20 bg-white border-y border-[#e5e7eb]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto space-y-3">
                <span class="text-[12px] font-bold text-[#0e4d3c] uppercase tracking-widest">Giải pháp toàn diện</span>
                <h2 class="text-[28px] sm:text-[36px] font-black text-[#111827] tracking-tight">
                    Mọi nghiệp vụ quản lý chung cư trên một nền tảng duy nhất
                </h2>
                <p class="text-[15px] text-[#6b7280]">
                    Thiết kế chuẩn hóa từ cấu trúc vật lý tòa nhà đến dòng tiền hóa đơn và chăm sóc cư dân hàng ngày.
                </p>
            </div>

            <div class="mt-14 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <!-- Feature 1 -->
                <div class="group p-6 rounded-[20px] bg-[#f8faf8] hover:bg-white border border-[#e5e7eb] hover:border-[#b8d5c7] hover:shadow-xl transition-all duration-300">
                    <div class="w-12 h-12 rounded-2xl bg-[#e4efe9] text-[#0e4d3c] flex items-center justify-center mb-5 group-hover:scale-110 transition-transform">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                    </div>
                    <h3 class="text-[17px] font-bold text-[#111827]">Quản lý Tòa nhà · Tầng · Căn hộ</h3>
                    <p class="mt-2 text-[13.5px] text-[#6b7280] leading-relaxed">
                        Kiểm soát chặt chẽ sơ đồ mặt bằng tầng, diện tích căn hộ, trạng thái bàn giao và ràng buộc an toàn dữ liệu khi điều chỉnh cấu trúc.
                    </p>
                </div>

                <!-- Feature 2 -->
                <div class="group p-6 rounded-[20px] bg-[#f8faf8] hover:bg-white border border-[#e5e7eb] hover:border-[#b8d5c7] hover:shadow-xl transition-all duration-300">
                    <div class="w-12 h-12 rounded-2xl bg-sky-50 text-sky-700 flex items-center justify-center mb-5 group-hover:scale-110 transition-transform">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <h3 class="text-[17px] font-bold text-[#111827]">Hồ sơ Cư dân & Thẻ phương tiện</h3>
                    <p class="mt-2 text-[13.5px] text-[#6b7280] leading-relaxed">
                        Lưu trữ lịch sử cư trú, tự động chuyển đổi căn hộ trong 1 giao dịch và quản lý đăng ký biển số ô tô, xe máy độc nhất toàn khu.
                    </p>
                </div>

                <!-- Feature 3 -->
                <div class="group p-6 rounded-[20px] bg-[#f8faf8] hover:bg-white border border-[#e5e7eb] hover:border-[#b8d5c7] hover:shadow-xl transition-all duration-300">
                    <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-700 flex items-center justify-center mb-5 group-hover:scale-110 transition-transform">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </div>
                    <h3 class="text-[17px] font-bold text-[#111827]">Ghi chỉ số Điện & Nước hiện trường</h3>
                    <p class="mt-2 text-[13.5px] text-[#6b7280] leading-relaxed">
                        Kỹ thuật viên ghi nhận trực tiếp chỉ số Điện (kWh) và Nước (m³) theo từng tầng, tự động kiểm tra chênh lệch và tính sản lượng tiêu thụ.
                    </p>
                </div>

                <!-- Feature 4 -->
                <div class="group p-6 rounded-[20px] bg-[#f8faf8] hover:bg-white border border-[#e5e7eb] hover:border-[#b8d5c7] hover:shadow-xl transition-all duration-300">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-700 flex items-center justify-center mb-5 group-hover:scale-110 transition-transform">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                        </svg>
                    </div>
                    <h3 class="text-[17px] font-bold text-[#111827]">Hóa đơn & Biểu phí minh bạch</h3>
                    <p class="mt-2 text-[13.5px] text-[#6b7280] leading-relaxed">
                        Cấu hình lịch sử đơn giá linh hoạt, phát hành hóa đơn định kỳ chống trùng lặp, hỗ trợ in phiếu báo phí chuẩn A4 và theo dõi công nợ quá hạn.
                    </p>
                </div>

                <!-- Feature 5 -->
                <div class="group p-6 rounded-[20px] bg-[#f8faf8] hover:bg-white border border-[#e5e7eb] hover:border-[#b8d5c7] hover:shadow-xl transition-all duration-300">
                    <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-700 flex items-center justify-center mb-5 group-hover:scale-110 transition-transform">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2" />
                        </svg>
                    </div>
                    <h3 class="text-[17px] font-bold text-[#111827]">Điều phối Sự cố Kanban (Jira-like)</h3>
                    <p class="mt-2 text-[13.5px] text-[#6b7280] leading-relaxed">
                        Kéo thả thẻ yêu cầu mượt mà qua 5 bước xử lý từ lúc tiếp nhận, giao kỹ thuật viên hiện trường cho đến khi nghiệm thu đóng phiếu.
                    </p>
                </div>

                <!-- Feature 6 -->
                <div class="group p-6 rounded-[20px] bg-[#f8faf8] hover:bg-white border border-[#e5e7eb] hover:border-[#b8d5c7] hover:shadow-xl transition-all duration-300">
                    <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center mb-5 group-hover:scale-110 transition-transform">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                    </div>
                    <h3 class="text-[17px] font-bold text-[#111827]">Bảng tin đa phạm vi & Phân quyền RBAC</h3>
                    <p class="mt-2 text-[13.5px] text-[#6b7280] leading-relaxed">
                        Phát thông báo chính xác đến toàn chung cư, từng tòa, từng tầng hoặc riêng từng căn hộ; thống kê chi tiết tỷ lệ cư dân đã đọc.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- ========================================================= -->
    <!-- 4. HỆ SINH THÁI 3 CỔNG TRUY CẬP (3 ROLE PORTALS)         -->
    <!-- ========================================================= -->
    <section id="phan-he" class="py-20 bg-[#f8faf8]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-12">
                <div class="max-w-2xl space-y-2.5">
                    <span class="text-[12px] font-bold text-[#0e4d3c] uppercase tracking-widest">Phân quyền chuyên biệt</span>
                    <h2 class="text-[28px] sm:text-[36px] font-black text-[#111827] tracking-tight">
                        3 Cổng làm việc tối ưu cho từng vai trò
                    </h2>
                    <p class="text-[15px] text-[#6b7280]">
                        Đăng nhập một lần, hệ thống tự động nhận diện vai trò và điều hướng bạn đến đúng không gian làm việc tương ứng.
                    </p>
                </div>
                <a
                    href="{{ route('login') }}"
                    class="self-start md:self-auto h-[44px] px-5 bg-white hover:bg-[#e4efe9]/50 border border-[#cde0d5] text-[#0e4d3c] text-[13.5px] font-bold rounded-[12px] inline-flex items-center gap-2 transition-colors"
                >
                    <span>Đi tới cổng đăng nhập</span>
                    <span>&rarr;</span>
                </a>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-7">
                <!-- Portal 1: Ban Quản Lý -->
                <div class="bg-white border border-[#e5e7eb] rounded-[22px] p-7 shadow-xs hover:shadow-xl transition-all flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-5">
                            <span class="px-3 py-1 rounded-full bg-[#e4efe9] text-[#0e4d3c] text-[11.5px] font-bold uppercase tracking-wide">
                                Quản lý & Hỗ trợ
                            </span>
                            <span class="text-[12px] font-mono text-[#6b7280]">MANAGER · SUPPORT</span>
                        </div>
                        <h3 class="text-[21px] font-extrabold text-[#111827]">Trung tâm Điều hành BQL</h3>
                        <p class="mt-2 text-[13.5px] text-[#6b7280] leading-relaxed">
                            Dashboard thống kê doanh thu thời gian thực, quản lý căn hộ, cư dân, phát hành hóa đơn và điều phối toàn bộ hoạt động tòa nhà.
                        </p>
                        <ul class="mt-5 space-y-2.5 text-[13px] text-[#374151]">
                            <li class="flex items-center gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-[#e4efe9] text-[#0e4d3c] flex items-center justify-center text-xs font-bold">✓</span>
                                <span>Biểu đồ doanh thu & cảnh báo nợ quá hạn</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-[#e4efe9] text-[#0e4d3c] flex items-center justify-center text-xs font-bold">✓</span>
                                <span>Lọc tức thì Zero-F5 trên mọi danh sách</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-[#e4efe9] text-[#0e4d3c] flex items-center justify-center text-xs font-bold">✓</span>
                                <span>Quản trị phân quyền nhân sự nội bộ</span>
                            </li>
                        </ul>
                    </div>

                    <div class="mt-7 pt-5 border-t border-[#f3f4f6]">
                        <a
                            href="{{ route('login', ['role_hint' => 'manager']) }}"
                            class="w-full h-[44px] bg-[#0e4d3c] hover:bg-[#0a3d2f] text-white text-[13.5px] font-semibold rounded-[11px] inline-flex items-center justify-center gap-2 transition-colors"
                        >
                            <span>Đăng nhập vai trò Quản lý</span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                </div>

                <!-- Portal 2: Cổng Cư Dân -->
                <div class="bg-white border-2 border-[#0e4d3c]/20 rounded-[22px] p-7 shadow-md hover:shadow-xl transition-all flex flex-col justify-between relative">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-5">
                            <span class="px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-[11.5px] font-bold uppercase tracking-wide">
                                Dành cho Cư dân
                            </span>
                            <span class="text-[12px] font-mono text-[#6b7280]">RESIDENT</span>
                        </div>
                        <h3 class="text-[21px] font-extrabold text-[#111827]">Cổng Cư dân Trực tuyến</h3>
                        <p class="mt-2 text-[13.5px] text-[#6b7280] leading-relaxed">
                            Tra cứu chi tiết thông báo phí hàng tháng, gửi yêu cầu sửa chữa kèm ảnh minh chứng và nhận thông báo quan trọng từ Ban quản lý.
                        </p>
                        <ul class="mt-5 space-y-2.5 text-[13px] text-[#374151]">
                            <li class="flex items-center gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-blue-50 text-blue-700 flex items-center justify-center text-xs font-bold">✓</span>
                                <span>Xem chi tiết từng khoản phí & mã QR thanh toán</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-blue-50 text-blue-700 flex items-center justify-center text-xs font-bold">✓</span>
                                <span>Theo dõi tiến trình xử lý sự cố 4 bước</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-blue-50 text-blue-700 flex items-center justify-center text-xs font-bold">✓</span>
                                <span>Quản lý hồ sơ căn hộ & danh sách xe đăng ký</span>
                            </li>
                        </ul>
                    </div>

                    <div class="mt-7 pt-5 border-t border-[#f3f4f6]">
                        <a
                            href="{{ route('login', ['role_hint' => 'resident']) }}"
                            class="w-full h-[44px] bg-[#0066ff] hover:bg-[#0052cc] text-white text-[13.5px] font-semibold rounded-[11px] inline-flex items-center justify-center gap-2 transition-colors"
                        >
                            <span>Đăng nhập Cổng cư dân</span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                </div>

                <!-- Portal 3: Cổng Kỹ Thuật -->
                <div class="bg-white border border-[#e5e7eb] rounded-[22px] p-7 shadow-xs hover:shadow-xl transition-all flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-5">
                            <span class="px-3 py-1 rounded-full bg-amber-50 text-amber-800 text-[11.5px] font-bold uppercase tracking-wide">
                                Đội ngũ Hiện trường
                            </span>
                            <span class="text-[12px] font-mono text-[#6b7280]">TECHNICIAN</span>
                        </div>
                        <h3 class="text-[21px] font-extrabold text-[#111827]">Cổng Kỹ thuật Hiện trường</h3>
                        <p class="mt-2 text-[13.5px] text-[#6b7280] leading-relaxed">
                            Giao diện tinh gọn tối ưu cho di động & máy tính bảng giúp kỹ thuật viên nhận việc, báo cáo nghiệm thu và chốt số đồng hồ nhanh chóng.
                        </p>
                        <ul class="mt-5 space-y-2.5 text-[13px] text-[#374151]">
                            <li class="flex items-center gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-amber-50 text-amber-800 flex items-center justify-center text-xs font-bold">✓</span>
                                <span>Bàn việc cá nhân hóa theo phiếu được giao</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-amber-50 text-amber-800 flex items-center justify-center text-xs font-bold">✓</span>
                                <span>Ghi đồng hồ Điện (kWh) & Nước (m³) theo tầng</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-amber-50 text-amber-800 flex items-center justify-center text-xs font-bold">✓</span>
                                <span>Gửi báo cáo hoàn thành kèm hình ảnh thực tế</span>
                            </li>
                        </ul>
                    </div>

                    <div class="mt-7 pt-5 border-t border-[#f3f4f6]">
                        <a
                            href="{{ route('login', ['role_hint' => 'tech']) }}"
                            class="w-full h-[44px] bg-[#111827] hover:bg-[#1f2937] text-white text-[13.5px] font-semibold rounded-[11px] inline-flex items-center justify-center gap-2 transition-colors"
                        >
                            <span>Đăng nhập Cổng kỹ thuật</span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ========================================================= -->
    <!-- 5. QUY TRÌNH KHÉP KÍN & HÌNH ẢNH KHÔNG GIAN SỐNG         -->
    <!-- ========================================================= -->
    <section id="quy-trinh" class="py-20 bg-white border-t border-[#e5e7eb]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                <!-- Left Steps -->
                <div class="lg:col-span-6 space-y-6">
                    <span class="text-[12px] font-bold text-[#0e4d3c] uppercase tracking-widest">Vận hành khép kín</span>
                    <h2 class="text-[28px] sm:text-[34px] font-black text-[#111827] tracking-tight leading-tight">
                        Kết nối liền mạch từ phản ánh cư dân đến nghiệm thu thực tế
                    </h2>

                    <div class="space-y-4 pt-2">
                        <div class="flex items-start gap-4 p-4 rounded-[16px] bg-[#f8faf8] border border-[#e5e7eb]">
                            <div class="w-9 h-9 rounded-xl bg-[#0e4d3c] text-white font-bold text-[14px] flex items-center justify-center shrink-0">01</div>
                            <div>
                                <h4 class="text-[15px] font-bold text-[#111827]">Cư dân gửi yêu cầu trực tuyến</h4>
                                <p class="text-[13px] text-[#6b7280] mt-0.5">Chọn nhóm sự cố, mô tả chi tiết và đính kèm hình ảnh ngay trên Cổng cư dân.</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-4 p-4 rounded-[16px] bg-[#f8faf8] border border-[#e5e7eb]">
                            <div class="w-9 h-9 rounded-xl bg-[#0e4d3c] text-white font-bold text-[14px] flex items-center justify-center shrink-0">02</div>
                            <div>
                                <h4 class="text-[15px] font-bold text-[#111827]">Ban quản lý phân công trên bảng Kanban</h4>
                                <p class="text-[13px] text-[#6b7280] mt-0.5">Kéo thả phiếu và chỉ định kỹ thuật viên phụ trách theo đúng chuyên môn.</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-4 p-4 rounded-[16px] bg-[#f8faf8] border border-[#e5e7eb]">
                            <div class="w-9 h-9 rounded-xl bg-[#0e4d3c] text-white font-bold text-[14px] flex items-center justify-center shrink-0">03</div>
                            <div>
                                <h4 class="text-[15px] font-bold text-[#111827]">Kỹ thuật xử lý & BQL nghiệm thu đóng phiếu</h4>
                                <p class="text-[13px] text-[#6b7280] mt-0.5">Cập nhật biên bản hoàn thành, thông báo kết quả minh bạch tới cư dân.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Living Space Gallery -->
                <div id="khong-gian" class="lg:col-span-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="rounded-[20px] overflow-hidden border border-[#e5e7eb] shadow-md group">
                        <img
                            src="{{ asset('images/apartment-interior.jpg') }}"
                            alt="Không gian nội thất căn hộ GGMB"
                            class="w-full h-[250px] sm:h-[310px] object-cover group-hover:scale-105 transition-transform duration-500"
                        />
                        <div class="p-4 bg-white">
                            <div class="text-[11px] font-bold text-[#0e4d3c] uppercase">Không gian căn hộ</div>
                            <div class="text-[14.5px] font-bold text-[#111827] mt-0.5">Thiết kế hiện đại, tối ưu ánh sáng</div>
                        </div>
                    </div>

                    <div class="rounded-[20px] overflow-hidden border border-[#e5e7eb] shadow-md group sm:mt-8">
                        <img
                            src="{{ asset('images/hallway-maintenance.jpg') }}"
                            alt="Bảo trì kỹ thuật tiêu chuẩn cao"
                            class="w-full h-[250px] sm:h-[310px] object-cover group-hover:scale-105 transition-transform duration-500"
                        />
                        <div class="p-4 bg-white">
                            <div class="text-[11px] font-bold text-sky-700 uppercase">Dịch vụ kỹ thuật</div>
                            <div class="text-[14.5px] font-bold text-[#111827] mt-0.5">Bảo trì định kỳ & phản ứng nhanh</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ========================================================= -->
    <!-- 6. BOTTOM CTA BANNER                                      -->
    <!-- ========================================================= -->
    <section class="py-16 px-4 sm:px-6 lg:px-8">
        <div class="max-w-6xl mx-auto rounded-[28px] bg-gradient-to-br from-[#0e4d3c] via-[#0b3d30] to-[#082920] p-8 sm:p-12 lg:p-14 text-white shadow-2xl relative overflow-hidden">
            <div class="absolute -right-16 -top-16 w-72 h-72 rounded-full bg-emerald-400/15 blur-2xl pointer-events-none"></div>
            <div class="absolute -left-16 -bottom-16 w-72 h-72 rounded-full bg-sky-400/15 blur-2xl pointer-events-none"></div>

            <div class="relative z-10 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-8">
                <div class="max-w-2xl space-y-3">
                    <span class="inline-block px-3 py-1 rounded-full bg-white/15 text-emerald-200 text-[11.5px] font-bold uppercase tracking-wider">
                        Sẵn sàng trải nghiệm
                    </span>
                    <h2 class="text-[26px] sm:text-[34px] font-black tracking-tight leading-tight">
                        Truy cập hệ thống quản lý chung cư GGMB Residence ngay hôm nay
                    </h2>
                    <p class="text-[14.5px] text-white/80 leading-relaxed">
                        Sử dụng tài khoản được Ban quản lý cấp để đăng nhập vào Cổng Quản trị, Cổng Cư dân hoặc Cổng Kỹ thuật viên.
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 w-full lg:w-auto shrink-0">
                    <a
                        href="{{ auth()->check() ? $workspaceUrl : route('login') }}"
                        class="h-[50px] px-7 bg-white hover:bg-emerald-50 text-[#0e4d3c] text-[14.5px] font-extrabold rounded-[13px] inline-flex items-center justify-center gap-2 shadow-lg transition-all"
                    >
                        <span>{{ auth()->check() ? $workspaceLabel : 'Đăng nhập hệ thống' }}</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- ========================================================= -->
    <!-- 7. FOOTER                                                 -->
    <!-- ========================================================= -->
    <footer class="bg-white border-t border-[#e5e7eb] py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-[13px] text-[#6b7280]">
            <div class="flex items-center gap-2.5">
                <span class="font-extrabold text-[#0e4d3c]">GGMB Residence</span>
                <span>·</span>
                <span>Hệ thống quản lý vận hành chung cư thông minh</span>
            </div>
            <div class="flex items-center gap-5">
                <a href="#tinh-nang" class="hover:text-[#0e4d3c] transition-colors">Tính năng</a>
                <a href="#phan-he" class="hover:text-[#0e4d3c] transition-colors">Phân hệ</a>
                <a href="{{ route('login') }}" class="font-semibold text-[#0e4d3c] hover:underline">Đăng nhập</a>
            </div>
        </div>
    </footer>

</body>
</html>
