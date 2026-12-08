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
    <meta name="description" content="GGMB Residence — Nền tảng quản lý chung cư thông minh, kết nối Ban Quản Lý, Đội ngũ Kỹ thuật và Cư dân: điều phối Kanban, chốt chỉ số điện nước minh bạch và thanh toán QR trực tuyến.">
    <meta name="keywords" content="GGMB Residence, phần mềm quản lý chung cư, cổng cư dân số, quản lý tòa nhà, thanh toán phí chung cư QR, chốt chỉ số điện nước, quản lý căn hộ">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ url('/') }}">

    <!-- Open Graph / Social SEO -->
    <meta property="og:type" content="website">
    <meta property="og:locale" content="vi_VN">
    <meta property="og:title" content="GGMB Residence — Hệ Thống Quản Lý Chung Cư & Cổng Cư Dân Thông Minh">
    <meta property="og:description" content="Vận hành {{ $metrics['apartments'] ?? 80 }} căn hộ chuẩn mực: điều phối sự cố Kanban thời gian thực, chốt chỉ số điện nước chính xác và Cổng cư dân thanh toán QR một chạm.">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:image" content="{{ asset('images/landing-1-exterior.jpg') }}">

    <title>GGMB Residence — Quản Lý Chung Cư Thông Minh &amp; Cổng Cư Dân Số</title>

    <script type="application/ld+json">
        {
            "@@context": "https://schema.org",
            "@@type": "SoftwareApplication",
            "name": "GGMB Residence",
            "applicationCategory": "BusinessApplication",
            "operatingSystem": "Web",
            "description": "Hệ thống quản lý vận hành chung cư toàn diện dành cho Ban Quản Lý, Kỹ thuật viên và Cư dân.",
            "url": "{{ url('/') }}"
        }
    </script>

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
        <a href="{{ route('home') }}" class="pointer-events-auto inline-flex items-center gap-3 px-4 py-2 rounded-full bg-white/90 backdrop-blur-md border border-[#18201D]/10 shadow-sm hover:border-[#C29B59] transition-all" aria-label="GGMB Residence Trang chủ">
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
    <main id="presentationStage" class="relative h-full w-full cursor-pointer" title="Nhấp chuột hoặc nhấn phím mũi tên để chuyển chặng">

        <!-- ===================================================== -->
        <!-- CHẶNG 1: KIẾN TRÚC & KHÔNG GIAN SỐNG                  -->
        <!-- ===================================================== -->
        <section class="deck-slide is-active" data-slide="0" aria-label="Chặng 1: Không gian sống GGMB Residence">
            <img src="{{ asset('images/landing-1-exterior.jpg') }}" alt="Kiến trúc xanh khu căn hộ cao cấp GGMB Residence lúc bình minh" class="slide-photo absolute inset-0 w-full h-full object-cover" />
            <div class="absolute inset-0 bg-gradient-to-r from-[#091F19]/90 via-[#091F19]/55 to-transparent"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-[#091F19]/80 via-transparent to-[#091F19]/30"></div>

            <div class="relative z-10 h-full w-full flex flex-col justify-end pb-28 sm:pb-32 px-6 sm:px-14 lg:px-20">
                <div class="max-w-3xl space-y-5">
                    <div class="slide-anim slide-d1 flex items-center gap-3">
                        <span class="h-[1px] w-10 bg-[#D4B475]"></span>
                        <span class="font-sans-clean text-[11px] font-bold uppercase tracking-[0.25em] text-[#D4B475]">
                            01 · KHÔNG GIAN SỐNG &amp; VẬN HÀNH CHUẨN MỰC
                        </span>
                    </div>

                    <h1 class="slide-anim slide-d2 font-serif-luxury font-semibold text-[44px] sm:text-[64px] lg:text-[76px] leading-[1.03] text-[#F7F5F0]">
                        Nhà không chỉ là
                        <span class="italic font-medium text-[#E5C98E]">bốn bức tường.</span>
                    </h1>

                    <p class="slide-anim slide-d3 text-[16px] sm:text-[18px] text-[#E6ECE9]/90 leading-relaxed max-w-xl">
                        GGMB Residence kết nối {{ $metrics['apartments'] ?? 80 }} căn hộ tại {{ $metrics['buildings'] ?? 2 }} tòa nhà trên một nền tảng quản lý chung cư thông minh — nơi mọi dịch vụ vận hành êm ái để bạn an tâm tận hưởng tổ ấm.
                    </p>

                    <div class="slide-anim slide-d4 pt-2 flex items-center gap-5">
                        <button
                            type="button"
                            onclick="event.stopPropagation(); window.nextSlide();"
                            class="h-[48px] px-7 rounded-full bg-[#F7F5F0] hover:bg-[#E5C98E] text-[#0E3A2F] font-sans-clean font-bold text-[13.5px] inline-flex items-center gap-2.5 shadow-xl transition-all cursor-pointer"
                        >
                            <span>Khám phá hệ sinh thái GGMB</span>
                            <span>&rarr;</span>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===================================================== -->
        <!-- CHẶNG 2: ĐIỀU PHỐI BAN QUẢN LÝ & KANBAN               -->
        <!-- ===================================================== -->
        <section class="deck-slide grid grid-cols-1 lg:grid-cols-12 h-full w-full bg-[#0E3A2F] text-[#F7F5F0]" data-slide="1" aria-label="Chặng 2: Điều phối Ban Quản Lý">
            <div class="lg:col-span-6 h-full flex flex-col justify-center px-6 sm:px-14 lg:px-20 pt-20 pb-24">
                <div class="space-y-6 max-w-xl">
                    <div class="slide-anim slide-d1 flex items-center gap-3">
                        <span class="h-[1px] w-10 bg-[#D4B475]"></span>
                        <span class="font-sans-clean text-[11px] font-bold uppercase tracking-[0.25em] text-[#D4B475]">
                            02 · ĐIỀU PHỐI BAN QUẢN LÝ THỜI GIAN THỰC
                        </span>
                    </div>

                    <h2 class="slide-anim slide-d2 font-serif-luxury font-semibold text-[40px] sm:text-[54px] lg:text-[62px] leading-[1.05] text-white">
                        Mọi sự cố được xử lý
                        <span class="italic text-[#E5C98E] block">trước khi bạn kịp bận tâm.</span>
                    </h2>

                    <p class="slide-anim slide-d3 text-[15.5px] sm:text-[17px] text-[#D2DFDA] leading-relaxed">
                        Thay thế sổ sách rời rạc bằng bảng điều phối Kanban trực quan. Từ lúc cư dân gửi ảnh sự cố đến khi kỹ thuật viên hoàn tất nghiệm thu đều được theo dõi minh bạch từng phút — không thất lạc thông tin.
                    </p>

                    <div class="slide-anim slide-d4 pt-4 grid grid-cols-2 gap-6 border-t border-white/15">
                        <div>
                            <div class="font-serif-luxury text-[34px] font-semibold text-[#E5C98E] leading-none">5 Bước</div>
                            <div class="text-[12.5px] text-[#D2DFDA]/80 mt-1.5">Quy trình tiếp nhận &amp; nghiệm thu khép kín</div>
                        </div>
                        <div>
                            <div class="font-serif-luxury text-[34px] font-semibold text-white leading-none">{{ $metrics['resolved_tickets'] ?? 24 }}+ Phiếu</div>
                            <div class="text-[12.5px] text-[#D2DFDA]/80 mt-1.5">Đã xử lý &amp; cập nhật trạng thái tức thì</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="hidden lg:block lg:col-span-6 h-full relative overflow-hidden">
                <img src="{{ asset('images/landing-2-lobby.jpg') }}" alt="Sảnh lễ tân và trung tâm điều hành Ban Quản Lý GGMB Residence" class="slide-photo w-full h-full object-cover" />
                <div class="absolute inset-0 bg-gradient-to-r from-[#0E3A2F] via-transparent to-transparent w-24"></div>
            </div>
        </section>

        <!-- ===================================================== -->
        <!-- CHẶNG 3: KỸ THUẬT HIỆN TRƯỜNG & CHỈ SỐ ĐIỆN NƯỚC      -->
        <!-- ===================================================== -->
        <section class="deck-slide grid grid-cols-1 lg:grid-cols-12 h-full w-full bg-[#F7F5F0] text-[#18201D]" data-slide="2" aria-label="Chặng 3: Kỹ thuật và chốt chỉ số điện nước">
            <div class="hidden lg:block lg:col-span-6 h-full relative overflow-hidden">
                <img src="{{ asset('images/landing-3-engineering.jpg') }}" alt="Hành lang kỹ thuật và hệ thống công tơ điện nước chung cư GGMB" class="slide-photo w-full h-full object-cover" />
                <div class="absolute inset-0 bg-gradient-to-l from-[#F7F5F0] via-transparent to-transparent w-24 right-0 left-auto"></div>
            </div>

            <div class="lg:col-span-6 h-full flex flex-col justify-center px-6 sm:px-14 lg:px-20 pt-20 pb-24">
                <div class="space-y-6 max-w-xl">
                    <div class="slide-anim slide-d1 flex items-center gap-3">
                        <span class="h-[1px] w-10 bg-[#B89352]"></span>
                        <span class="font-sans-clean text-[11px] font-bold uppercase tracking-[0.25em] text-[#B89352]">
                            03 · CHỐT CHỈ SỐ ĐIỆN NƯỚC MINH BẠCH
                        </span>
                    </div>

                    <h2 class="slide-anim slide-d2 font-serif-luxury font-semibold text-[40px] sm:text-[54px] lg:text-[62px] leading-[1.05] text-[#18201D]">
                        Từng kWh điện. Từng m³ nước.
                        <span class="italic text-[#0E3A2F] block">Chuẩn xác đến từng con số.</span>
                    </h2>

                    <p class="slide-anim slide-d3 text-[15.5px] sm:text-[17px] text-[#4C5853] leading-relaxed">
                        Kỹ thuật viên hiện trường ghi chỉ số điện nước trực tiếp theo từng tầng trên thiết bị di động. Hệ thống tự động đối chiếu số kỳ trước, chặn đứng sai sót trước khi phát hành thông báo phí hàng tháng.
                    </p>

                    <div class="slide-anim slide-d4 pt-4 grid grid-cols-2 gap-6 border-t border-[#18201D]/10">
                        <div>
                            <div class="font-serif-luxury text-[34px] font-semibold text-[#0E3A2F] leading-none">Điện kWh</div>
                            <div class="text-[12.5px] text-[#5C6863] mt-1.5">Đối chiếu sản lượng tiêu thụ từng căn hộ</div>
                        </div>
                        <div>
                            <div class="font-serif-luxury text-[34px] font-semibold text-[#B89352] leading-none">Nước m³</div>
                            <div class="text-[12.5px] text-[#5C6863] mt-1.5">Kiểm tra bất thường &amp; chốt số nhanh gọn</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===================================================== -->
        <!-- CHẶNG 4: FULL-BLEED INTERIOR (TRẢI NGHIỆM CƯ DÂN)     -->
        <!-- ===================================================== -->
        <section class="deck-slide" data-slide="3" aria-label="Chặng 4: Trải nghiệm Cổng Cư Dân Số">
            <img src="{{ asset('images/apartment-interior.jpg') }}" alt="Không gian nội thất căn hộ hiện đại kết nối Cổng Cư Dân Số GGMB" class="slide-photo absolute inset-0 w-full h-full object-cover" />
            <div class="absolute inset-0 bg-gradient-to-r from-[#111916]/90 via-[#111916]/60 to-transparent"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-[#111916]/85 via-transparent to-[#111916]/25"></div>

            <div class="relative z-10 h-full w-full flex flex-col justify-end pb-28 sm:pb-32 px-6 sm:px-14 lg:px-20">
                <div class="max-w-3xl space-y-5">
                    <div class="slide-anim slide-d1 flex items-center gap-3">
                        <span class="h-[1px] w-10 bg-[#D4B475]"></span>
                        <span class="font-sans-clean text-[11px] font-bold uppercase tracking-[0.25em] text-[#D4B475]">
                            04 · TRẢI NGHIỆM CƯ DÂN SỐ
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
        <!-- CHẶNG 5: HỆ SINH THÁI 3 CỔNG TRUY CẬP THEO VAI TRÒ    -->
        <!-- ===================================================== -->
        <section class="deck-slide relative flex items-center bg-[#091F19] text-[#F7F5F0]" data-slide="4" aria-label="Chặng 5: Cổng đăng nhập theo vai trò">
            <img src="{{ asset('images/landing-1-exterior.jpg') }}" alt="Toàn cảnh GGMB Residence" class="absolute inset-0 w-full h-full object-cover opacity-15 pointer-events-none" />
            <div class="absolute inset-0 bg-gradient-to-br from-[#0E3A2F]/95 via-[#091F19]/90 to-[#061511]/95 pointer-events-none"></div>

            <div class="relative z-10 w-full max-w-[1360px] mx-auto px-6 sm:px-14 lg:px-20 pt-16 pb-20">
                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-10">
                    <div class="max-w-2xl space-y-3">
                        <div class="slide-anim slide-d1 flex items-center gap-3">
                            <span class="h-[1px] w-10 bg-[#D4B475]"></span>
                            <span class="font-sans-clean text-[11px] font-bold uppercase tracking-[0.25em] text-[#D4B475]">
                                05 · MỞ CÁNH CỬA GGMB RESIDENCE
                            </span>
                        </div>
                        <h2 class="slide-anim slide-d2 font-serif-luxury font-semibold text-[40px] sm:text-[52px] text-white leading-tight">
                            Chọn không gian làm việc của bạn
                        </h2>
                        <p class="slide-anim slide-d3 text-[14.5px] text-[#D2DFDA]/90 leading-relaxed">
                            Hệ sinh thái phân quyền 3 cổng chuyên biệt — đồng bộ dữ liệu thời gian thực giữa Ban Quản Lý, Cư dân và Kỹ thuật viên.
                        </p>
                    </div>

                    <!-- Live Building Trust Strip -->
                    <div class="slide-anim slide-d3 inline-flex flex-wrap items-center gap-4 px-5 py-3 rounded-[16px] bg-white/10 backdrop-blur-md border border-white/15 text-[12px] text-[#F7F5F0] shrink-0">
                        <div>
                            <span class="font-bold text-[#E5C98E] font-mono text-[15px]">{{ $metrics['buildings'] ?? 2 }}</span>
                            <span class="text-[#D2DFDA] ml-1">Tòa nhà</span>
                        </div>
                        <span class="text-white/25">·</span>
                        <div>
                            <span class="font-bold text-[#E5C98E] font-mono text-[15px]">{{ $metrics['apartments'] ?? 80 }}</span>
                            <span class="text-[#D2DFDA] ml-1">Căn hộ</span>
                        </div>
                        <span class="text-white/25">·</span>
                        <div>
                            <span class="font-bold text-[#E5C98E] font-mono text-[15px]">{{ $metrics['residents'] ?? 35 }}+</span>
                            <span class="text-[#D2DFDA] ml-1">Cư dân</span>
                        </div>
                        <span class="text-white/25">·</span>
                        <div>
                            <span class="font-bold text-white font-mono text-[15px]">{{ $metrics['resolved_tickets'] ?? 24 }}+</span>
                            <span class="text-[#D2DFDA] ml-1">Phiếu hoàn tất</span>
                        </div>
                    </div>
                </div>

                <div class="slide-anim slide-d4 grid grid-cols-1 md:grid-cols-3 gap-6" onclick="event.stopPropagation()">
                    <!-- Role 1: Ban Quản Lý -->
                    <a href="{{ route('login', ['role_hint' => 'manager']) }}" class="group rounded-[22px] bg-[#F7F5F0] text-[#18201D] p-7 border-2 border-transparent hover:border-[#E5C98E] hover:-translate-y-1.5 transition-all duration-500 shadow-2xl flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-5">
                                <div class="w-11 h-11 rounded-[12px] bg-[#0E3A2F] text-[#E5C98E] flex items-center justify-center shadow-sm">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                </div>
                                <span class="text-[11px] font-bold uppercase tracking-wider text-[#0E3A2F] bg-[#E4EFE9] px-2.5 py-1 rounded-full">Ban Quản Lý</span>
                            </div>
                            <h3 class="font-serif-luxury text-[28px] font-semibold text-[#18201D] group-hover:text-[#0E3A2F] transition-colors">
                                Trung tâm Điều hành
                            </h3>
                            <p class="mt-2 text-[13.5px] text-[#4C5853] leading-relaxed">
                                Quản trị tòa nhà, căn hộ, cư dân, sổ cái hóa đơn, biểu phí và điều phối bảng Kanban.
                            </p>
                            <div class="mt-4 flex flex-wrap gap-1.5 text-[11px] font-semibold text-[#0E3A2F]">
                                <span class="px-2 py-0.5 rounded bg-[#E4EFE9]/70">Kanban</span>
                                <span class="px-2 py-0.5 rounded bg-[#E4EFE9]/70">Công nợ</span>
                                <span class="px-2 py-0.5 rounded bg-[#E4EFE9]/70">Biểu phí</span>
                            </div>
                        </div>
                        <div class="mt-6 pt-4 border-t border-[#18201D]/10 flex items-center justify-between text-[13.5px] font-bold text-[#0E3A2F]">
                            <span>Đăng nhập Quản lý</span>
                            <span class="group-hover:translate-x-1.5 transition-transform">&rarr;</span>
                        </div>
                    </a>

                    <!-- Role 2: Cư Dân -->
                    <a href="{{ route('login', ['role_hint' => 'resident']) }}" class="group rounded-[22px] bg-[#F7F5F0] text-[#18201D] p-7 border-2 border-transparent hover:border-[#E5C98E] hover:-translate-y-1.5 transition-all duration-500 shadow-2xl flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-5">
                                <div class="w-11 h-11 rounded-[12px] bg-[#0E3A2F] text-[#E5C98E] flex items-center justify-center shadow-sm">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                                </div>
                                <span class="text-[11px] font-bold uppercase tracking-wider text-[#0E3A2F] bg-[#E4EFE9] px-2.5 py-1 rounded-full">Cư Dân Tòa Nhà</span>
                            </div>
                            <h3 class="font-serif-luxury text-[28px] font-semibold text-[#18201D] group-hover:text-[#0E3A2F] transition-colors">
                                Cổng Cư Dân Số
                            </h3>
                            <p class="mt-2 text-[13.5px] text-[#4C5853] leading-relaxed">
                                Tra cứu hóa đơn hàng tháng, quét QR thanh toán trực tuyến và gửi yêu cầu hỗ trợ.
                            </p>
                            <div class="mt-4 flex flex-wrap gap-1.5 text-[11px] font-semibold text-[#0E3A2F]">
                                <span class="px-2 py-0.5 rounded bg-[#E4EFE9]/70">QR Pay</span>
                                <span class="px-2 py-0.5 rounded bg-[#E4EFE9]/70">Bảng tin</span>
                                <span class="px-2 py-0.5 rounded bg-[#E4EFE9]/70">Hỗ trợ 24/7</span>
                            </div>
                        </div>
                        <div class="mt-6 pt-4 border-t border-[#18201D]/10 flex items-center justify-between text-[13.5px] font-bold text-[#0E3A2F]">
                            <span>Đăng nhập Cư dân</span>
                            <span class="group-hover:translate-x-1.5 transition-transform">&rarr;</span>
                        </div>
                    </a>

                    <!-- Role 3: Kỹ Thuật -->
                    <a href="{{ route('login', ['role_hint' => 'tech']) }}" class="group rounded-[22px] bg-[#F7F5F0] text-[#18201D] p-7 border-2 border-transparent hover:border-[#E5C98E] hover:-translate-y-1.5 transition-all duration-500 shadow-2xl flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-5">
                                <div class="w-11 h-11 rounded-[12px] bg-amber-900 text-amber-200 flex items-center justify-center shadow-sm">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                </div>
                                <span class="text-[11px] font-bold uppercase tracking-wider text-[#8F5316] bg-[#FFF4DB] px-2.5 py-1 rounded-full">Đội Ngũ Kỹ Thuật</span>
                            </div>
                            <h3 class="font-serif-luxury text-[28px] font-semibold text-[#18201D] group-hover:text-[#0E3A2F] transition-colors">
                                Cổng Kỹ Thuật Viên
                            </h3>
                            <p class="mt-2 text-[13.5px] text-[#4C5853] leading-relaxed">
                                Tiếp nhận phiếu bảo trì hiện trường và chốt chỉ số Điện (kWh) &amp; Nước (m³) theo tầng.
                            </p>
                            <div class="mt-4 flex flex-wrap gap-1.5 text-[11px] font-semibold text-[#8F5316]">
                                <span class="px-2 py-0.5 rounded bg-[#FFF4DB]">Bàn việc</span>
                                <span class="px-2 py-0.5 rounded bg-[#FFF4DB]">Ghi điện nước</span>
                                <span class="px-2 py-0.5 rounded bg-[#FFF4DB]">Hiện trường</span>
                            </div>
                        </div>
                        <div class="mt-6 pt-4 border-t border-[#18201D]/10 flex items-center justify-between text-[13.5px] font-bold text-[#0E3A2F]">
                            <span>Đăng nhập Kỹ thuật</span>
                            <span class="group-hover:translate-x-1.5 transition-transform">&rarr;</span>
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
                aria-label="Chặng trước"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
            </button>

            <div class="flex items-center gap-2 px-2">
                <button type="button" onclick="window.goToSlide(0)" class="deck-dot h-2 w-7 rounded-full bg-[#0E3A2F] transition-all duration-500 cursor-pointer" title="01 · Không gian sống & Kiến trúc" aria-label="Chặng 1: Không gian sống"></button>
                <button type="button" onclick="window.goToSlide(1)" class="deck-dot h-2 w-2 rounded-full bg-[#18201D]/20 hover:bg-[#18201D]/45 transition-all duration-500 cursor-pointer" title="02 · Điều phối Ban Quản Lý" aria-label="Chặng 2: Điều phối"></button>
                <button type="button" onclick="window.goToSlide(2)" class="deck-dot h-2 w-2 rounded-full bg-[#18201D]/20 hover:bg-[#18201D]/45 transition-all duration-500 cursor-pointer" title="03 · Chốt chỉ số Điện Nước" aria-label="Chặng 3: Kỹ thuật"></button>
                <button type="button" onclick="window.goToSlide(3)" class="deck-dot h-2 w-2 rounded-full bg-[#18201D]/20 hover:bg-[#18201D]/45 transition-all duration-500 cursor-pointer" title="04 · Cổng Cư Dân Số" aria-label="Chặng 4: Cổng cư dân"></button>
                <button type="button" onclick="window.goToSlide(4)" class="deck-dot h-2 w-2 rounded-full bg-[#18201D]/20 hover:bg-[#18201D]/45 transition-all duration-500 cursor-pointer" title="05 · Cổng đăng nhập" aria-label="Chặng 5: Đăng nhập"></button>
            </div>

            <button
                type="button"
                id="nextSlideBtn"
                onclick="window.nextSlide()"
                class="h-9 px-5 rounded-full bg-[#0E3A2F] hover:bg-[#09261E] text-[#F7F5F0] font-sans-clean font-semibold text-[12.5px] flex items-center gap-1.5 transition-all cursor-pointer"
                title="Chặng tiếp theo"
                aria-label="Chặng tiếp theo"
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
