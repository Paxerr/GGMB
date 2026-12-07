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
        default => 'Đăng nhập',
    };
@endphp
<!DOCTYPE html>
<html lang="vi" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="GGMB Residence — Chuẩn mực sống tinh tế và nghệ thuật vận hành khu căn hộ hiện đại.">
    <title>GGMB Residence — Chuẩn Mực Không Gian Sống</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500;1,600&family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif

    <style>
        :root {
            --ivory: #F7F5F0;
            --forest: #0E3A2F;
            --brass: #C29B59;
            --ink: #18201D;
        }

        body {
            background-color: var(--ivory);
            color: var(--ink);
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            overflow: hidden;
            user-select: none;
        }

        .font-serif-luxury {
            font-family: 'Cormorant Garamond', Georgia, serif;
        }

        .font-sans-clean {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        }

        /* Cinematic Slow Slide Transitions (1.25s) */
        .deck-slide {
            position: absolute;
            inset: 0;
            opacity: 0;
            pointer-events: none;
            transform: scale(1.03);
            transition:
                opacity 1.25s cubic-bezier(0.22, 1, 0.36, 1),
                transform 1.4s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .deck-slide.is-active {
            opacity: 1;
            pointer-events: auto;
            transform: scale(1);
            z-index: 10;
        }

        .deck-slide.is-prev {
            opacity: 0;
            transform: scale(0.98);
            z-index: 5;
        }

        /* Staggered Editorial Entrance */
        .deck-slide .slide-anim {
            opacity: 0;
            transform: translateY(24px);
            transition:
                opacity 1.05s cubic-bezier(0.22, 1, 0.36, 1),
                transform 1.05s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .deck-slide.is-active .slide-anim {
            opacity: 1;
            transform: translateY(0);
        }

        .deck-slide.is-active .slide-d1 { transition-delay: 0.16s; }
        .deck-slide.is-active .slide-d2 { transition-delay: 0.34s; }
        .deck-slide.is-active .slide-d3 { transition-delay: 0.52s; }
        .deck-slide.is-active .slide-d4 { transition-delay: 0.70s; }

        /* Ultra-Slow Ken Burns Photography */
        .deck-slide .slide-photo {
            transform: scale(1.01);
            transition: transform 1.2s ease;
        }
        .deck-slide.is-active .slide-photo {
            transform: scale(1.08);
            transition: transform 18s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }
    </style>
</head>
<body class="h-screen w-screen overflow-hidden relative selection:bg-[#0E3A2F] selection:text-[#F7F5F0]">

    <!-- ========================================================= -->
    <!-- EDGE-TO-EDGE MINIMALIST HEADER                            -->
    <!-- ========================================================= -->
    <header class="fixed top-0 inset-x-0 z-30 px-6 sm:px-10 lg:px-14 h-20 flex items-center justify-between pointer-events-none">
        <a href="{{ route('home') }}" class="pointer-events-auto inline-flex items-center gap-3 px-4 py-2 rounded-full bg-white/90 backdrop-blur-md border border-[#18201D]/10 shadow-sm hover:border-[#C29B59] transition-all">
            <span class="w-6 h-6 rounded-full bg-[#0E3A2F] flex items-center justify-center">
                <svg class="w-3.5 h-3.5" viewBox="0 0 48 48" fill="none">
                    <path d="M10 33V18C10 13.5 13.5 11.5 16.5 14L24 21.5L31.5 14C34.5 11.5 38 13.5 38 18V33" stroke="#F7F5F0" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </span>
            <span class="font-sans-clean font-bold text-[13.5px] tracking-tight text-[#18201D]">GGMB Residence</span>
        </a>

        <div class="pointer-events-auto flex items-center gap-3">
            <span id="slideCounterBadge" class="hidden sm:inline-flex px-3.5 py-2 rounded-full bg-white/90 backdrop-blur-md border border-[#18201D]/10 font-sans-clean text-[11.5px] font-semibold tracking-widest text-[#18201D]">
                01 / 05
            </span>
            <a
                href="{{ auth()->check() ? $workspaceUrl : route('login') }}"
                class="h-[40px] px-6 rounded-full bg-[#0E3A2F] hover:bg-[#09261E] text-[#F7F5F0] font-sans-clean font-semibold text-[13px] inline-flex items-center gap-2 shadow-lg transition-all"
            >
                <span>{{ $workspaceLabel }}</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                </svg>
            </a>
        </div>
    </header>

    <!-- ========================================================= -->
    <!-- FULL-BLEED PRESENTATION STAGE (CLICK TO ADVANCE)          -->
    <!-- ========================================================= -->
    <main id="presentationStage" class="relative h-full w-full cursor-pointer" title="Click để chuyển sang chặng tiếp theo">

        <!-- ===================================================== -->
        <!-- SLIDE 1: FULL-BLEED EXTERIOR (KHỞI NGUYÊN)            -->
        <!-- ===================================================== -->
        <section class="deck-slide is-active" data-slide="0">
            <img src="{{ asset('images/landing-1-exterior.jpg') }}" alt="Kiến trúc GGMB Residence lúc bình minh" class="slide-photo absolute inset-0 w-full h-full object-cover" />
            <div class="absolute inset-0 bg-gradient-to-r from-[#091F19]/90 via-[#091F19]/55 to-transparent"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-[#091F19]/80 via-transparent to-[#091F19]/30"></div>

            <div class="relative z-10 h-full w-full flex flex-col justify-end pb-28 sm:pb-32 px-6 sm:px-14 lg:px-20">
                <div class="max-w-3xl space-y-5">
                    <div class="slide-anim slide-d1 flex items-center gap-3">
                        <span class="h-[1px] w-10 bg-[#D4B475]"></span>
                        <span class="font-sans-clean text-[11px] font-bold uppercase tracking-[0.25em] text-[#D4B475]">
                            01 · KHÔNG GIAN SỐNG ĐÍCH THỰC
                        </span>
                    </div>

                    <h1 class="slide-anim slide-d2 font-serif-luxury font-semibold text-[44px] sm:text-[64px] lg:text-[78px] leading-[1.02] text-[#F7F5F0]">
                        Nhà không phải là
                        <span class="italic font-medium text-[#E5C98E]">bốn bức tường.</span>
                    </h1>

                    <p class="slide-anim slide-d3 text-[16px] sm:text-[18.5px] text-[#E6ECE9]/90 leading-relaxed max-w-xl">
                        Nhà là nơi mọi âu lo dừng lại ngoài cánh cửa. Là nơi {{ $metrics['apartments'] ?? 80 }} căn hộ vận hành êm ái từng giây, để bạn chỉ cần tận hưởng cuộc sống.
                    </p>

                    <div class="slide-anim slide-d4 pt-2 flex items-center gap-5">
                        <button
                            type="button"
                            onclick="event.stopPropagation(); window.nextSlide();"
                            class="h-[48px] px-7 rounded-full bg-[#F7F5F0] hover:bg-[#E5C98E] text-[#0E3A2F] font-sans-clean font-bold text-[13.5px] inline-flex items-center gap-2.5 shadow-xl transition-all cursor-pointer"
                        >
                            <span>Bước vào sảnh chính</span>
                            <span>&rarr;</span>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===================================================== -->
        <!-- SLIDE 2: EDGE-TO-EDGE 50/50 SPLIT (LOBBY & BQL)       -->
        <!-- ===================================================== -->
        <section class="deck-slide grid grid-cols-1 lg:grid-cols-12 h-full w-full bg-[#0E3A2F] text-[#F7F5F0]" data-slide="1">
            <!-- Left Text Half -->
            <div class="lg:col-span-6 h-full flex flex-col justify-center px-6 sm:px-14 lg:px-20 pt-20 pb-24">
                <div class="space-y-6 max-w-xl">
                    <div class="slide-anim slide-d1 flex items-center gap-3">
                        <span class="h-[1px] w-10 bg-[#D4B475]"></span>
                        <span class="font-sans-clean text-[11px] font-bold uppercase tracking-[0.25em] text-[#D4B475]">
                            02 · NGHỆ THUẬT ĐIỀU PHỐI
                        </span>
                    </div>

                    <h2 class="slide-anim slide-d2 font-serif-luxury font-semibold text-[40px] sm:text-[56px] lg:text-[64px] leading-[1.04] text-white">
                        Mọi sự cố được giải quyết
                        <span class="italic text-[#E5C98E] block">trước khi bạn kịp bận tâm.</span>
                    </h2>

                    <p class="slide-anim slide-d3 text-[15.5px] sm:text-[17px] text-[#D2DFDA] leading-relaxed">
                        Thay thế sổ sách rời rạc bằng bảng điều phối Kanban thời gian thực. Từ lúc cư dân gửi một tấm ảnh sự cố đến khi kỹ thuật viên có mặt chỉ tính bằng phút — không cuộc gọi nhỡ, không giấy tờ thất lạc.
                    </p>

                    <div class="slide-anim slide-d4 pt-4 grid grid-cols-2 gap-6 border-t border-white/15">
                        <div>
                            <div class="font-serif-luxury text-[34px] font-semibold text-[#E5C98E] leading-none">5 Bước</div>
                            <div class="text-[12.5px] text-[#D2DFDA]/80 mt-1.5">Kiểm soát tiến độ khép kín</div>
                        </div>
                        <div>
                            <div class="font-serif-luxury text-[34px] font-semibold text-white leading-none">Zero-F5</div>
                            <div class="text-[12.5px] text-[#D2DFDA]/80 mt-1.5">Phản hồi tức thì không độ trễ</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Full-Height Photo Half (No Outer Padding) -->
            <div class="hidden lg:block lg:col-span-6 h-full relative overflow-hidden">
                <img src="{{ asset('images/landing-2-lobby.jpg') }}" alt="Sảnh lễ tân GGMB Residence" class="slide-photo w-full h-full object-cover" />
                <div class="absolute inset-0 bg-gradient-to-r from-[#0E3A2F] via-transparent to-transparent w-24"></div>
            </div>
        </section>

        <!-- ===================================================== -->
        <!-- SLIDE 3: EDGE-TO-EDGE 50/50 SPLIT (ENGINEERING)       -->
        <!-- ===================================================== -->
        <section class="deck-slide grid grid-cols-1 lg:grid-cols-12 h-full w-full bg-[#F7F5F0] text-[#18201D]" data-slide="2">
            <!-- Left Full-Height Photo Half (No Outer Padding) -->
            <div class="hidden lg:block lg:col-span-6 h-full relative overflow-hidden">
                <img src="{{ asset('images/landing-3-engineering.jpg') }}" alt="Hành lang kỹ thuật thông minh" class="slide-photo w-full h-full object-cover" />
                <div class="absolute inset-0 bg-gradient-to-l from-[#F7F5F0] via-transparent to-transparent w-24 right-0 left-auto"></div>
            </div>

            <!-- Right Text Half -->
            <div class="lg:col-span-6 h-full flex flex-col justify-center px-6 sm:px-14 lg:px-20 pt-20 pb-24">
                <div class="space-y-6 max-w-xl">
                    <div class="slide-anim slide-d1 flex items-center gap-3">
                        <span class="h-[1px] w-10 bg-[#B89352]"></span>
                        <span class="font-sans-clean text-[11px] font-bold uppercase tracking-[0.25em] text-[#B89352]">
                            03 · SỰ CHÍNH XÁC THẦM LẶNG
                        </span>
                    </div>

                    <h2 class="slide-anim slide-d2 font-serif-luxury font-semibold text-[40px] sm:text-[56px] lg:text-[64px] leading-[1.04] text-[#18201D]">
                        Từng kWh điện. Từng m³ nước.
                        <span class="italic text-[#0E3A2F] block">Là lời cam kết minh bạch.</span>
                    </h2>

                    <p class="slide-anim slide-d3 text-[15.5px] sm:text-[17px] text-[#4C5853] leading-relaxed">
                        Kỹ sư hiện trường chốt đồng hồ Điện và Nước trực tiếp theo từng tầng. Hệ thống tự động đối chiếu số kỳ trước, chặn đứng sai sót trước khi hóa đơn chạm tay cư dân.
                    </p>

                    <div class="slide-anim slide-d4 pt-4 grid grid-cols-2 gap-6 border-t border-[#18201D]/10">
                        <div>
                            <div class="font-serif-luxury text-[34px] font-semibold text-[#0E3A2F] leading-none">Điện kWh</div>
                            <div class="text-[12.5px] text-[#5C6863] mt-1.5">Kiểm soát sản lượng từng căn</div>
                        </div>
                        <div>
                            <div class="font-serif-luxury text-[34px] font-semibold text-[#B89352] leading-none">Nước m³</div>
                            <div class="text-[12.5px] text-[#5C6863] mt-1.5">Chốt số song song trên di động</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===================================================== -->
        <!-- SLIDE 4: FULL-BLEED INTERIOR (RESIDENT EXPERIENCE)    -->
        <!-- ===================================================== -->
        <section class="deck-slide" data-slide="3">
            <img src="{{ asset('images/apartment-interior.jpg') }}" alt="Không gian căn hộ GGMB Residence" class="slide-photo absolute inset-0 w-full h-full object-cover" />
            <div class="absolute inset-0 bg-gradient-to-r from-[#111916]/90 via-[#111916]/60 to-transparent"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-[#111916]/85 via-transparent to-[#111916]/25"></div>

            <div class="relative z-10 h-full w-full flex flex-col justify-end pb-28 sm:pb-32 px-6 sm:px-14 lg:px-20">
                <div class="max-w-3xl space-y-5">
                    <div class="slide-anim slide-d1 flex items-center gap-3">
                        <span class="h-[1px] w-10 bg-[#D4B475]"></span>
                        <span class="font-sans-clean text-[11px] font-bold uppercase tracking-[0.25em] text-[#D4B475]">
                            04 · TRẢI NGHIỆM CƯ DÂN
                        </span>
                    </div>

                    <h2 class="slide-anim slide-d2 font-serif-luxury font-semibold text-[42px] sm:text-[60px] lg:text-[72px] leading-[1.04] text-[#F7F5F0]">
                        Minh bạch từng đồng phí.
                        <span class="italic font-medium text-[#E5C98E] block">Trọn vẹn niềm tin khi trở về.</span>
                    </h2>

                    <p class="slide-anim slide-d3 text-[16px] sm:text-[18px] text-[#E6ECE9]/90 leading-relaxed max-w-xl">
                        Không còn chờ giấy báo hay xếp hàng đóng tiền. Hóa đơn chi tiết, mã QR thanh toán và mọi thông báo tòa nhà đều nằm gọn trong Cổng Cư Dân Trực Tuyến.
                    </p>
                </div>
            </div>
        </section>

        <!-- ===================================================== -->
        <!-- SLIDE 5: FULL-BLEED DEEP FOREST (3 ROLE PORTALS)      -->
        <!-- ===================================================== -->
        <section class="deck-slide flex items-center bg-[#0E3A2F] text-[#F7F5F0]" data-slide="4">
            <div class="w-full px-6 sm:px-14 lg:px-20 pt-16 pb-20">
                <div class="max-w-3xl mb-10 space-y-3">
                    <div class="slide-anim slide-d1 flex items-center gap-3">
                        <span class="h-[1px] w-10 bg-[#D4B475]"></span>
                        <span class="font-sans-clean text-[11px] font-bold uppercase tracking-[0.25em] text-[#D4B475]">
                            05 · MỞ CÁNH CỬA GGMB
                        </span>
                    </div>
                    <h2 class="slide-anim slide-d2 font-serif-luxury font-semibold text-[40px] sm:text-[54px] text-white leading-tight">
                        Bạn thuộc vai trò nào hôm nay?
                    </h2>
                    <p class="slide-anim slide-d3 text-[14.5px] text-[#D2DFDA]">
                        Chọn cổng làm việc để đăng nhập nhanh (mật khẩu chung cho tài khoản mẫu: <code class="px-2 py-0.5 rounded bg-white/15 text-[#E5C98E] font-semibold">password123</code>).
                    </p>
                </div>

                <div class="slide-anim slide-d4 grid grid-cols-1 md:grid-cols-3 gap-6" onclick="event.stopPropagation()">
                    <!-- Role 1 -->
                    <a href="{{ route('login', ['role_hint' => 'manager']) }}" class="group rounded-[22px] bg-[#F7F5F0] text-[#18201D] p-7 hover:-translate-y-1.5 transition-all duration-500 shadow-2xl flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider text-[#B89352] mb-4">
                                <span>Ban Quản Lý</span>
                                <span class="text-[#6B7280] lowercase font-medium">user: manager</span>
                            </div>
                            <h3 class="font-serif-luxury text-[28px] font-semibold text-[#18201D] group-hover:text-[#0E3A2F] transition-colors">
                                Trung tâm Điều hành
                            </h3>
                            <p class="mt-2 text-[13.5px] text-[#4C5853] leading-relaxed">
                                Quản trị tòa nhà, căn hộ, cư dân, sổ cái hóa đơn và điều phối bảng Kanban.
                            </p>
                        </div>
                        <div class="mt-7 pt-4 border-t border-[#18201D]/10 flex items-center justify-between text-[13.5px] font-semibold text-[#0E3A2F]">
                            <span>Đăng nhập Quản lý</span>
                            <span class="group-hover:translate-x-1 transition-transform">&rarr;</span>
                        </div>
                    </a>

                    <!-- Role 2 -->
                    <a href="{{ route('login', ['role_hint' => 'resident']) }}" class="group rounded-[22px] bg-[#F7F5F0] text-[#18201D] p-7 hover:-translate-y-1.5 transition-all duration-500 shadow-2xl flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider text-[#B89352] mb-4">
                                <span>Cư Dân Tòa Nhà</span>
                                <span class="text-[#6B7280] lowercase font-medium">user: resident</span>
                            </div>
                            <h3 class="font-serif-luxury text-[28px] font-semibold text-[#18201D] group-hover:text-[#0E3A2F] transition-colors">
                                Cổng Cư Dân Số
                            </h3>
                            <p class="mt-2 text-[13.5px] text-[#4C5853] leading-relaxed">
                                Xem hóa đơn hàng tháng, quét QR thanh toán và gửi yêu cầu hỗ trợ.
                            </p>
                        </div>
                        <div class="mt-7 pt-4 border-t border-[#18201D]/10 flex items-center justify-between text-[13.5px] font-semibold text-[#0E3A2F]">
                            <span>Đăng nhập Cư dân</span>
                            <span class="group-hover:translate-x-1 transition-transform">&rarr;</span>
                        </div>
                    </a>

                    <!-- Role 3 -->
                    <a href="{{ route('login', ['role_hint' => 'tech']) }}" class="group rounded-[22px] bg-[#F7F5F0] text-[#18201D] p-7 hover:-translate-y-1.5 transition-all duration-500 shadow-2xl flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider text-[#B89352] mb-4">
                                <span>Đội Ngũ Kỹ Thuật</span>
                                <span class="text-[#6B7280] lowercase font-medium">user: tech</span>
                            </div>
                            <h3 class="font-serif-luxury text-[28px] font-semibold text-[#18201D] group-hover:text-[#0E3A2F] transition-colors">
                                Cổng Kỹ Thuật Viên
                            </h3>
                            <p class="mt-2 text-[13.5px] text-[#4C5853] leading-relaxed">
                                Tiếp nhận phiếu bảo trì hiện trường và chốt đồng hồ Điện (kWh) &amp; Nước (m³).
                            </p>
                        </div>
                        <div class="mt-7 pt-4 border-t border-[#18201D]/10 flex items-center justify-between text-[13.5px] font-semibold text-[#0E3A2F]">
                            <span>Đăng nhập Kỹ thuật</span>
                            <span class="group-hover:translate-x-1 transition-transform">&rarr;</span>
                        </div>
                    </a>
                </div>
            </div>
        </section>

    </main>

    <!-- ========================================================= -->
    <!-- BOTTOM PRESENTATION CONTROLS                              -->
    <!-- ========================================================= -->
    <div class="fixed bottom-6 inset-x-0 z-30 px-4 flex justify-center pointer-events-none">
        <div class="pointer-events-auto px-3 py-2 rounded-full bg-white/90 backdrop-blur-xl border border-[#18201D]/10 shadow-xl flex items-center gap-3">
            <button
                type="button"
                id="prevSlideBtn"
                onclick="window.prevSlide()"
                class="w-9 h-9 rounded-full bg-[#F7F5F0] hover:bg-[#E5E0D5] text-[#18201D] flex items-center justify-center transition-all cursor-pointer disabled:opacity-35 disabled:cursor-not-allowed"
                title="Chặng trước"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
            </button>

            <div class="flex items-center gap-2 px-2">
                <button type="button" onclick="window.goToSlide(0)" class="deck-dot h-2 w-7 rounded-full bg-[#0E3A2F] transition-all duration-500 cursor-pointer" title="01 · Không gian sống"></button>
                <button type="button" onclick="window.goToSlide(1)" class="deck-dot h-2 w-2 rounded-full bg-[#18201D]/20 hover:bg-[#18201D]/45 transition-all duration-500 cursor-pointer" title="02 · Điều phối"></button>
                <button type="button" onclick="window.goToSlide(2)" class="deck-dot h-2 w-2 rounded-full bg-[#18201D]/20 hover:bg-[#18201D]/45 transition-all duration-500 cursor-pointer" title="03 · Kỹ thuật"></button>
                <button type="button" onclick="window.goToSlide(3)" class="deck-dot h-2 w-2 rounded-full bg-[#18201D]/20 hover:bg-[#18201D]/45 transition-all duration-500 cursor-pointer" title="04 · Cư dân"></button>
                <button type="button" onclick="window.goToSlide(4)" class="deck-dot h-2 w-2 rounded-full bg-[#18201D]/20 hover:bg-[#18201D]/45 transition-all duration-500 cursor-pointer" title="05 · Đăng nhập"></button>
            </div>

            <button
                type="button"
                id="nextSlideBtn"
                onclick="window.nextSlide()"
                class="h-9 px-5 rounded-full bg-[#0E3A2F] hover:bg-[#09261E] text-[#F7F5F0] font-sans-clean font-semibold text-[12.5px] flex items-center gap-1.5 transition-all cursor-pointer"
                title="Chặng tiếp theo"
            >
                <span id="nextBtnLabel">Tiếp theo</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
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
                        dot.className = 'deck-dot h-2 w-7 rounded-full bg-[#0E3A2F] transition-all duration-500 cursor-pointer';
                    } else {
                        dot.className = 'deck-dot h-2 w-2 rounded-full bg-[#18201D]/20 hover:bg-[#18201D]/45 transition-all duration-500 cursor-pointer';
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

            if (stage) {
                stage.addEventListener('click', function(e) {
                    if (e.target.closest('a, button')) return;
                    if (currentIdx < slides.length - 1) {
                        window.nextSlide();
                    }
                });
            }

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
