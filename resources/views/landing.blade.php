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
<html lang="vi" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="GGMB Residence — Trải nghiệm không gian vận hành chung cư thông minh.">
    <title>GGMB Residence — Spatial Presentation</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@1,600;1,700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif

    <style>
        body {
            background-color: #060A09;
            color: #EEF3F0;
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            overflow: hidden;
            user-select: none;
        }

        .font-display {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        }

        .font-editorial {
            font-family: 'Cormorant Garamond', Georgia, serif;
        }

        .font-mono-code {
            font-family: 'JetBrains Mono', monospace;
        }

        /* Film Grain */
        .film-grain {
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.8' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.035'/%3E%3C/svg%3E");
        }

        /* PowerPoint-like Spatial Slide Transitions */
        .deck-slide {
            position: absolute;
            inset: 0;
            opacity: 0;
            pointer-events: none;
            transform: scale(1.06);
            filter: blur(6px);
            transition:
                opacity 0.65s cubic-bezier(0.16, 1, 0.3, 1),
                transform 0.75s cubic-bezier(0.16, 1, 0.3, 1),
                filter 0.65s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .deck-slide.is-active {
            opacity: 1;
            pointer-events: auto;
            transform: scale(1);
            filter: blur(0px);
            z-index: 10;
        }

        .deck-slide.is-prev {
            opacity: 0;
            transform: scale(0.95);
            filter: blur(4px);
            z-index: 5;
        }

        /* Staggered Slide Content Entrance */
        .deck-slide .slide-anim {
            opacity: 0;
            transform: translateY(22px);
            transition: opacity 0.6s cubic-bezier(0.16, 1, 0.3, 1), transform 0.6s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .deck-slide.is-active .slide-anim {
            opacity: 1;
            transform: translateY(0);
        }

        .deck-slide.is-active .slide-d1 { transition-delay: 0.08s; }
        .deck-slide.is-active .slide-d2 { transition-delay: 0.16s; }
        .deck-slide.is-active .slide-d3 { transition-delay: 0.24s; }
        .deck-slide.is-active .slide-d4 { transition-delay: 0.32s; }

        /* Background Image Slow Ken Burns */
        .deck-slide.is-active .slide-bg-img {
            transform: scale(1.04);
            transition: transform 8s ease-out;
        }
        .deck-slide .slide-bg-img {
            transform: scale(1);
            transition: transform 0.8s ease;
        }

        /* Glass Card */
        .glass-hud {
            background: rgba(11, 17, 15, 0.72);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border: 1px solid rgba(255, 255, 255, 0.11);
            box-shadow: 0 24px 60px -15px rgba(0, 0, 0, 0.75);
        }
    </style>
</head>
<body class="h-screen w-screen overflow-hidden relative selection:bg-emerald-300 selection:text-zinc-950">

    <!-- Subtle Film Grain -->
    <div class="fixed inset-0 film-grain pointer-events-none z-40"></div>

    <!-- ========================================================= -->
    <!-- TOP FLOATING HEADER                                       -->
    <!-- ========================================================= -->
    <header class="fixed top-5 inset-x-0 z-30 px-4 sm:px-8 flex items-center justify-between pointer-events-none">
        <!-- Brand -->
        <a href="{{ route('home') }}" class="pointer-events-auto flex items-center gap-2.5 px-3.5 py-2 rounded-full bg-zinc-950/70 backdrop-blur-xl border border-white/10 hover:border-emerald-400/40 transition-all">
            <div class="w-7 h-7 rounded-full bg-emerald-400/15 border border-emerald-400/35 flex items-center justify-center">
                <svg class="w-3.5 h-3.5" viewBox="0 0 48 48" fill="none">
                    <path d="M10 33V18C10 13.5 13.5 11.5 16.5 14L24 21.5L31.5 14C34.5 11.5 38 13.5 38 18V33" stroke="#34D399" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <span class="font-display font-bold text-[14px] text-white tracking-tight">GGMB Residence</span>
        </a>

        <!-- Right Login Button -->
        <div class="pointer-events-auto flex items-center gap-2.5">
            <span id="slideCounterBadge" class="hidden sm:inline-flex px-3 py-1.5 rounded-full bg-zinc-950/70 backdrop-blur-xl border border-white/10 font-mono-code text-[11.5px] text-zinc-300">
                01 / 05
            </span>
            <a
                href="{{ auth()->check() ? $workspaceUrl : route('login') }}"
                class="h-[38px] px-5 rounded-full bg-white hover:bg-emerald-300 text-zinc-950 font-display font-bold text-[13px] inline-flex items-center gap-2 shadow-lg transition-all"
            >
                <span>{{ auth()->check() ? $workspaceLabel : 'Đăng nhập' }}</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                </svg>
            </a>
        </div>
    </header>

    <!-- ========================================================= -->
    <!-- PRESENTATION STAGE (CLICK ANYWHERE TO ADVANCE)            -->
    <!-- ========================================================= -->
    <main id="presentationStage" class="relative h-full w-full cursor-pointer" title="Click để chuyển sang chặng tiếp theo">

        <!-- ===================================================== -->
        <!-- SLIDE 1: PROLOGUE — TOÀN CẢNH KIẾN TRÚC               -->
        <!-- ===================================================== -->
        <section class="deck-slide is-active flex items-center" data-slide="0">
            <div class="absolute inset-0 z-0">
                <img src="{{ asset('images/anh.png') }}" alt="Toàn cảnh GGMB Residence" class="slide-bg-img w-full h-full object-cover opacity-55" />
                <div class="absolute inset-0 bg-gradient-to-r from-[#060A09] via-[#060A09]/75 to-[#060A09]/30"></div>
                <div class="absolute inset-0 bg-gradient-to-t from-[#060A09] via-transparent to-[#060A09]/50"></div>
            </div>

            <div class="relative z-10 max-w-6xl mx-auto px-6 sm:px-10 w-full">
                <div class="max-w-3xl space-y-6">
                    <div class="slide-anim slide-d1 inline-flex items-center gap-2.5 px-3.5 py-1.5 rounded-full bg-emerald-950/70 border border-emerald-400/30">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span class="font-mono-code text-[11px] uppercase tracking-[0.18em] text-emerald-300">
                            CHẶNG 01 // 06:30 AM · TOÀN CẢNH TÒA NHÀ
                        </span>
                    </div>

                    <h1 class="slide-anim slide-d2 font-display font-extrabold text-[38px] sm:text-[58px] lg:text-[70px] leading-[1.06] tracking-[-0.03em] text-white">
                        Một khu căn hộ
                        <span class="font-editorial italic font-semibold text-emerald-300 text-[46px] sm:text-[68px] lg:text-[82px] px-1">
                            bình yên
                        </span>
                        bắt đầu từ vận hành chuẩn xác.
                    </h1>

                    <p class="slide-anim slide-d3 text-[15.5px] sm:text-[18px] text-zinc-300 max-w-2xl leading-relaxed">
                        Chào mừng bạn bước vào hành trình khám phá hệ điều hành <strong>GGMB Residence</strong> — nơi kết nối <strong>{{ $metrics['buildings'] ?? 2 }} Tòa tháp</strong>, <strong>{{ $metrics['apartments'] ?? 80 }} Căn hộ</strong> và <strong>{{ $metrics['residents'] ?? 39 }} Cư dân</strong> trên một nền tảng duy nhất.
                    </p>

                    <div class="slide-anim slide-d4 pt-2 flex flex-wrap items-center gap-4">
                        <button
                            type="button"
                            onclick="event.stopPropagation(); window.nextSlide();"
                            class="h-[48px] px-7 rounded-full bg-emerald-400 hover:bg-emerald-300 text-zinc-950 font-display font-bold text-[14.5px] inline-flex items-center gap-2.5 shadow-[0_0_35px_-5px_rgba(52,211,153,0.65)] transition-all cursor-pointer"
                        >
                            <span>Bước vào bên trong</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </button>
                        <span class="font-mono-code text-[12px] text-zinc-400">
                            Hoặc click vào màn hình / bấm phím &rarr;
                        </span>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===================================================== -->
        <!-- SLIDE 2: PHÒNG ĐIỀU HÀNH BQL (KANBAN & ZERO-F5)       -->
        <!-- ===================================================== -->
        <section class="deck-slide flex items-center" data-slide="1">
            <div class="absolute inset-0 z-0">
                <img src="{{ asset('images/backgroundlogin.png') }}" alt="Trung tâm điều hành BQL" class="slide-bg-img w-full h-full object-cover opacity-30" />
                <div class="absolute inset-0 bg-gradient-to-br from-[#060A09]/95 via-[#071511]/85 to-[#060A09]/95"></div>
            </div>

            <div class="relative z-10 max-w-6xl mx-auto px-6 sm:px-10 w-full grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-6 space-y-5">
                    <div class="slide-anim slide-d1 font-mono-code text-[11.5px] uppercase tracking-[0.2em] text-emerald-400">
                        CHẶNG 02 // 09:30 AM · TRUNG TÂM ĐIỀU HÀNH BQL
                    </div>
                    <h2 class="slide-anim slide-d2 font-display font-extrabold text-[32px] sm:text-[46px] text-white leading-[1.1] tracking-tight">
                        Điều phối sự cố bằng một cú kéo thả Kanban.
                    </h2>
                    <p class="slide-anim slide-d3 text-[15px] sm:text-[16.5px] text-zinc-300 leading-relaxed">
                        Mọi phản ánh từ cư dân tự động hiển thị trên bảng Kanban 5 trạng thái. Ban quản lý chỉ cần kéo thẻ để phân công đúng kỹ thuật viên, mọi thay đổi đồng bộ tức thì <strong>Zero-F5</strong>.
                    </p>
                    <div class="slide-anim slide-d4 grid grid-cols-2 gap-3 pt-2 font-mono-code text-[12px]">
                        <div class="p-3.5 rounded-xl glass-hud">
                            <div class="text-zinc-400 text-[10.5px]">LỌC DỮ LIỆU</div>
                            <div class="text-emerald-300 font-bold mt-1">Tức thì không cần nút</div>
                        </div>
                        <div class="p-3.5 rounded-xl glass-hud">
                            <div class="text-zinc-400 text-[10.5px]">HIỆU SUẤT</div>
                            <div class="text-white font-bold mt-1">Smart Cache &lt;5ms</div>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-6 slide-anim slide-d3">
                    <div class="glass-hud rounded-[24px] p-6 space-y-4">
                        <div class="flex items-center justify-between border-b border-white/10 pb-3">
                            <span class="font-mono-code text-[11px] text-emerald-300">KANBAN WORKFLOW // LIVE</span>
                            <span class="px-2 py-0.5 rounded bg-emerald-400/15 text-emerald-300 font-mono-code text-[10.5px]">Drag &amp; Drop</span>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="p-3.5 rounded-xl bg-white/[0.03] border border-white/10 space-y-2">
                                <div class="font-mono-code text-[10.5px] text-zinc-400">CHỜ PHÂN CÔNG</div>
                                <div class="p-2.5 rounded-lg bg-zinc-900/80 border border-white/10 text-[12px] text-zinc-300">
                                    #109 · Kiểm tra thẻ xe 30K-889.99
                                </div>
                            </div>
                            <div class="p-3.5 rounded-xl bg-emerald-950/40 border border-emerald-400/40 space-y-2">
                                <div class="font-mono-code text-[10.5px] text-emerald-300">ĐANG XỬ LÝ</div>
                                <div class="p-2.5 rounded-lg bg-zinc-900 border border-emerald-400/30 text-[12px] text-white font-semibold">
                                    #108 · Đèn phòng khách Căn 0101
                                    <div class="text-[10.5px] text-emerald-300 font-normal mt-1">Giao cho: Vũ Hoàng (tech03)</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===================================================== -->
        <!-- SLIDE 3: HÀNH LANG KỸ THUẬT & CHỐT ĐIỆN NƯỚC          -->
        <!-- ===================================================== -->
        <section class="deck-slide flex items-center" data-slide="2">
            <div class="absolute inset-0 z-0">
                <img src="{{ asset('images/hallway-maintenance.jpg') }}" alt="Hành lang kỹ thuật GGMB" class="slide-bg-img w-full h-full object-cover opacity-50" />
                <div class="absolute inset-0 bg-gradient-to-r from-[#060A09] via-[#060A09]/80 to-[#060A09]/35"></div>
            </div>

            <div class="relative z-10 max-w-6xl mx-auto px-6 sm:px-10 w-full grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-6 space-y-5">
                    <div class="slide-anim slide-d1 font-mono-code text-[11.5px] uppercase tracking-[0.2em] text-sky-400">
                        CHẶNG 03 // 14:00 PM · HÀNH LANG KỸ THUẬT TẦNG 1
                    </div>
                    <h2 class="slide-anim slide-d2 font-display font-extrabold text-[32px] sm:text-[46px] text-white leading-[1.1] tracking-tight">
                        Chốt đồng hồ Điện &amp; Nước chính xác từng con số.
                    </h2>
                    <p class="slide-anim slide-d3 text-[15px] sm:text-[16.5px] text-zinc-300 leading-relaxed">
                        Kỹ thuật viên chuyển đổi tức thì giữa 2 chế độ <strong>Ghi Điện (kWh)</strong> và <strong>Ghi Nước (m³)</strong> ngay trên thiết bị di động. Hệ thống tự động đối chiếu số kỳ trước và chặn mọi sai sót nhập liệu.
                    </p>
                </div>

                <div class="lg:col-span-6 slide-anim slide-d3">
                    <div class="glass-hud rounded-[24px] p-6 space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="font-mono-code text-[11px] text-sky-300">DUAL METERING // TẦNG 1</span>
                            <div class="flex gap-1.5 font-mono-code text-[11px]">
                                <span class="px-2.5 py-1 rounded bg-emerald-400/20 text-emerald-300">⚡ Điện kWh</span>
                                <span class="px-2.5 py-1 rounded bg-sky-400/20 text-sky-300">💧 Nước m³</span>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3 font-mono-code">
                            <div class="p-4 rounded-xl bg-zinc-950/75 border border-emerald-400/30">
                                <div class="text-[11px] text-zinc-400">CĂN 0101 · ĐIỆN</div>
                                <div class="text-[20px] font-bold text-emerald-300 mt-1">+76 kWh</div>
                                <div class="text-[11px] text-zinc-500 mt-1">142 &rarr; 218</div>
                            </div>
                            <div class="p-4 rounded-xl bg-zinc-950/75 border border-sky-400/30">
                                <div class="text-[11px] text-zinc-400">CĂN 0101 · NƯỚC</div>
                                <div class="text-[20px] font-bold text-sky-300 mt-1">+9 m³</div>
                                <div class="text-[11px] text-zinc-500 mt-1">24 &rarr; 33</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===================================================== -->
        <!-- SLIDE 4: KHÔNG GIAN CĂN HỘ & MINH BẠCH HÓA ĐƠN        -->
        <!-- ===================================================== -->
        <section class="deck-slide flex items-center" data-slide="3">
            <div class="absolute inset-0 z-0">
                <img src="{{ asset('images/apartment-interior.jpg') }}" alt="Không gian căn hộ GGMB" class="slide-bg-img w-full h-full object-cover opacity-55" />
                <div class="absolute inset-0 bg-gradient-to-r from-[#060A09] via-[#060A09]/80 to-[#060A09]/35"></div>
            </div>

            <div class="relative z-10 max-w-6xl mx-auto px-6 sm:px-10 w-full grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-6 space-y-5">
                    <div class="slide-anim slide-d1 font-mono-code text-[11.5px] uppercase tracking-[0.2em] text-amber-300">
                        CHẶNG 04 // 19:45 PM · KHÔNG GIAN CĂN HỘ
                    </div>
                    <h2 class="slide-anim slide-d2 font-display font-extrabold text-[32px] sm:text-[46px] text-white leading-[1.1] tracking-tight">
                        Minh bạch từng khoản phí, an tâm nơi trở về.
                    </h2>
                    <p class="slide-anim slide-d3 text-[15px] sm:text-[16.5px] text-zinc-300 leading-relaxed">
                        Cư dân theo dõi chi tiết phiếu báo phí hàng tháng kèm mã QR thanh toán trực tuyến, gửi phản ánh kèm ảnh minh chứng và nhận thông báo riêng theo từng tòa, từng tầng.
                    </p>
                </div>

                <div class="lg:col-span-6 slide-anim slide-d3">
                    <div class="glass-hud rounded-[24px] p-6 flex items-center gap-5">
                        <div class="flex-1 space-y-2.5 text-[13px]">
                            <div class="font-mono-code text-[11px] text-amber-300">HÓA ĐƠN KỲ 02/2026 · CĂN 0101</div>
                            <div class="flex justify-between text-zinc-300 border-b border-white/10 pb-1.5">
                                <span>Phí quản lý</span>
                                <span class="font-mono-code">479.500 đ</span>
                            </div>
                            <div class="flex justify-between text-zinc-300 border-b border-white/10 pb-1.5">
                                <span>Điện &amp; Nước</span>
                                <span class="font-mono-code">363.000 đ</span>
                            </div>
                            <div class="flex justify-between text-[16px] font-bold text-white pt-1">
                                <span>Tổng cộng</span>
                                <span class="font-mono-code text-emerald-300">842.500 đ</span>
                            </div>
                        </div>
                        <div class="hidden sm:flex p-3 rounded-2xl bg-white shrink-0 flex-col items-center">
                            <img src="{{ asset('images/qr-pay.svg') }}" alt="QR Pay" class="w-20 h-20" />
                            <span class="mt-1 font-mono-code text-[9px] font-bold text-zinc-800">QR PAY</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===================================================== -->
        <!-- SLIDE 5: CỔNG ĐĂNG NHẬP 3 VAI TRÒ (FINAL ACTION)      -->
        <!-- ===================================================== -->
        <section class="deck-slide flex items-center" data-slide="4">
            <div class="absolute inset-0 z-0 bg-[radial-gradient(ellipse_at_top,_rgba(16,185,129,0.16),_transparent_65%)]"></div>

            <div class="relative z-10 max-w-6xl mx-auto px-6 sm:px-10 w-full">
                <div class="text-center max-w-2xl mx-auto mb-10 space-y-3">
                    <div class="slide-anim slide-d1 font-mono-code text-[11.5px] uppercase tracking-[0.2em] text-emerald-400">
                        CHẶNG 05 // BẮT ĐẦU TRẢI NGHIỆM
                    </div>
                    <h2 class="slide-anim slide-d2 font-display font-extrabold text-[32px] sm:text-[48px] text-white tracking-tight">
                        Chọn vai trò của bạn để đăng nhập
                    </h2>
                    <p class="slide-anim slide-d3 text-[14.5px] text-zinc-400">
                        Mật khẩu dùng chung cho tài khoản mẫu: <code class="px-2 py-0.5 rounded bg-white/10 text-emerald-300 font-mono-code">password123</code>
                    </p>
                </div>

                <div class="slide-anim slide-d4 grid grid-cols-1 md:grid-cols-3 gap-5" onclick="event.stopPropagation()">
                    <!-- Role 1 -->
                    <a href="{{ route('login', ['role_hint' => 'manager']) }}" class="glass-hud group rounded-[22px] p-6 hover:border-emerald-400/50 transition-all flex flex-col justify-between">
                        <div>
                            <div class="flex justify-between items-center font-mono-code text-[11px] mb-4">
                                <span class="px-2.5 py-1 rounded-full bg-emerald-400/15 text-emerald-300">BAN QUẢN LÝ</span>
                                <span class="text-zinc-400">user: manager</span>
                            </div>
                            <h3 class="font-display font-bold text-[20px] text-white group-hover:text-emerald-300 transition-colors">
                                Điều hành &amp; Quản trị
                            </h3>
                            <p class="mt-2 text-[13px] text-zinc-400">Quản lý tòa, căn hộ, cư dân, hóa đơn, biểu phí và điều phối Kanban.</p>
                        </div>
                        <div class="mt-6 pt-4 border-t border-white/10 flex justify-between items-center text-[13px] font-semibold text-white">
                            <span>Đăng nhập Quản lý</span>
                            <span class="text-emerald-400">&rarr;</span>
                        </div>
                    </a>

                    <!-- Role 2 -->
                    <a href="{{ route('login', ['role_hint' => 'resident']) }}" class="glass-hud group rounded-[22px] p-6 hover:border-amber-300/50 transition-all flex flex-col justify-between">
                        <div>
                            <div class="flex justify-between items-center font-mono-code text-[11px] mb-4">
                                <span class="px-2.5 py-1 rounded-full bg-amber-400/15 text-amber-200">CƯ DÂN</span>
                                <span class="text-zinc-400">user: resident</span>
                            </div>
                            <h3 class="font-display font-bold text-[20px] text-white group-hover:text-amber-200 transition-colors">
                                Cổng Cư dân số
                            </h3>
                            <p class="mt-2 text-[13px] text-zinc-400">Xem hóa đơn, quét QR thanh toán và gửi yêu cầu hỗ trợ trực tuyến.</p>
                        </div>
                        <div class="mt-6 pt-4 border-t border-white/10 flex justify-between items-center text-[13px] font-semibold text-white">
                            <span>Đăng nhập Cư dân</span>
                            <span class="text-amber-300">&rarr;</span>
                        </div>
                    </a>

                    <!-- Role 3 -->
                    <a href="{{ route('login', ['role_hint' => 'tech']) }}" class="glass-hud group rounded-[22px] p-6 hover:border-sky-400/50 transition-all flex flex-col justify-between">
                        <div>
                            <div class="flex justify-between items-center font-mono-code text-[11px] mb-4">
                                <span class="px-2.5 py-1 rounded-full bg-sky-400/15 text-sky-300">KỸ THUẬT</span>
                                <span class="text-zinc-400">user: tech</span>
                            </div>
                            <h3 class="font-display font-bold text-[20px] text-white group-hover:text-sky-300 transition-colors">
                                Cổng Kỹ thuật viên
                            </h3>
                            <p class="mt-2 text-[13px] text-zinc-400">Nhận phiếu hiện trường và ghi chỉ số Điện (kWh) &amp; Nước (m³).</p>
                        </div>
                        <div class="mt-6 pt-4 border-t border-white/10 flex justify-between items-center text-[13px] font-semibold text-white">
                            <span>Đăng nhập Kỹ thuật</span>
                            <span class="text-sky-300">&rarr;</span>
                        </div>
                    </a>
                </div>
            </div>
        </section>

    </main>

    <!-- ========================================================= -->
    <!-- BOTTOM POWERPOINT-STYLE CONTROL BAR                       -->
    <!-- ========================================================= -->
    <div class="fixed bottom-5 inset-x-0 z-30 px-4 flex justify-center pointer-events-none">
        <div class="pointer-events-auto px-3 py-2 rounded-full bg-zinc-950/80 backdrop-blur-xl border border-white/12 shadow-2xl flex items-center gap-3">
            <!-- Prev Button -->
            <button
                type="button"
                id="prevSlideBtn"
                onclick="window.prevSlide()"
                class="w-9 h-9 rounded-full bg-white/[0.06] hover:bg-white/15 text-zinc-200 flex items-center justify-center transition-all cursor-pointer disabled:opacity-30 disabled:cursor-not-allowed"
                title="Chặng trước (Mũi tên trái)"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 19l-7-7 7-7" />
                </svg>
            </button>

            <!-- Slide Dots -->
            <div class="flex items-center gap-2 px-2">
                <button type="button" onclick="window.goToSlide(0)" class="deck-dot h-2 w-7 rounded-full bg-emerald-400 transition-all cursor-pointer" title="01 · Toàn cảnh"></button>
                <button type="button" onclick="window.goToSlide(1)" class="deck-dot h-2 w-2 rounded-full bg-white/25 hover:bg-white/50 transition-all cursor-pointer" title="02 · Ban quản lý"></button>
                <button type="button" onclick="window.goToSlide(2)" class="deck-dot h-2 w-2 rounded-full bg-white/25 hover:bg-white/50 transition-all cursor-pointer" title="03 · Kỹ thuật"></button>
                <button type="button" onclick="window.goToSlide(3)" class="deck-dot h-2 w-2 rounded-full bg-white/25 hover:bg-white/50 transition-all cursor-pointer" title="04 · Căn hộ"></button>
                <button type="button" onclick="window.goToSlide(4)" class="deck-dot h-2 w-2 rounded-full bg-white/25 hover:bg-white/50 transition-all cursor-pointer" title="05 · Đăng nhập"></button>
            </div>

            <!-- Next Button -->
            <button
                type="button"
                id="nextSlideBtn"
                onclick="window.nextSlide()"
                class="h-9 px-4 rounded-full bg-emerald-400 hover:bg-emerald-300 text-zinc-950 font-display font-bold text-[12.5px] flex items-center gap-1.5 transition-all cursor-pointer"
                title="Chặng tiếp theo (Click hoặc Mũi tên phải)"
            >
                <span id="nextBtnLabel">Tiếp theo</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M9 5l7 7-7 7" />
                </svg>
            </button>
        </div>
    </div>

    <script>
        (function() {
            const slides = Array.from(document.querySelectorAll('.deck-slide'));
            const dots = Array.from(document.querySelectorAll('.deck-dot'));
            const counterBadge = document.getElementById('slideCounterBadge');
            const prevBtn = document.getElementById('prevSlideBtn');
            const nextBtnLabel = document.getElementById('nextBtnLabel');
            const stage = document.getElementById('presentationStage');
            let currentIdx = 0;

            function renderDeck() {
                slides.forEach((slide, i) => {
                    slide.classList.remove('is-active', 'is-prev');
                    if (i === currentIdx) {
                        slide.classList.add('is-active');
                    } else if (i < currentIdx) {
                        slide.classList.add('is-prev');
                    }
                });

                dots.forEach((dot, i) => {
                    if (i === currentIdx) {
                        dot.className = 'deck-dot h-2 w-7 rounded-full bg-emerald-400 transition-all cursor-pointer';
                    } else {
                        dot.className = 'deck-dot h-2 w-2 rounded-full bg-white/25 hover:bg-white/50 transition-all cursor-pointer';
                    }
                });

                if (counterBadge) {
                    counterBadge.textContent = `0${currentIdx + 1} / 0${slides.length}`;
                }
                if (prevBtn) {
                    prevBtn.disabled = currentIdx === 0;
                }
                if (nextBtnLabel) {
                    nextBtnLabel.textContent = currentIdx === slides.length - 1 ? 'Về đầu' : 'Tiếp theo';
                }
            }

            window.goToSlide = function(idx) {
                if (idx < 0) idx = 0;
                if (idx >= slides.length) idx = 0;
                currentIdx = idx;
                renderDeck();
            };

            window.nextSlide = function() {
                window.goToSlide(currentIdx + 1 >= slides.length ? 0 : currentIdx + 1);
            };

            window.prevSlide = function() {
                if (currentIdx > 0) {
                    window.goToSlide(currentIdx - 1);
                }
            };

            // Click anywhere on presentation stage to advance (like PowerPoint)
            if (stage) {
                stage.addEventListener('click', function(e) {
                    if (e.target.closest('a, button')) return;
                    if (currentIdx < slides.length - 1) {
                        window.nextSlide();
                    }
                });
            }

            // Keyboard navigation (ArrowRight, ArrowLeft, Space)
            document.addEventListener('keydown', function(e) {
                if (e.key === 'ArrowRight' || e.key === ' ') {
                    e.preventDefault();
                    window.nextSlide();
                } else if (e.key === 'ArrowLeft') {
                    e.preventDefault();
                    window.prevSlide();
                }
            });

            renderDeck();
        })();
    </script>
</body>
</html>
