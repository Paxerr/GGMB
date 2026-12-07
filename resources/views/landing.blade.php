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
    <meta name="description" content="GGMB Residence — Chuẩn mực sống tinh tế và nghệ thuật vận hành khu căn hộ hiện đại.">
    <title>GGMB Residence — Nghệ Thuật Vận Hành Không Gian Sống</title>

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
            --ivory-warm: #EFECE4;
            --forest: #0E3A2F;
            --forest-deep: #09261E;
            --brass: #B89352;
            --ink: #1C2421;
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
            transform: scale(1.035);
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
            transform: scale(0.975);
            z-index: 5;
        }

        /* Staggered Editorial Entrance (Slow & Graceful) */
        .deck-slide .slide-anim {
            opacity: 0;
            transform: translateY(26px);
            transition:
                opacity 1.05s cubic-bezier(0.22, 1, 0.36, 1),
                transform 1.05s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .deck-slide.is-active .slide-anim {
            opacity: 1;
            transform: translateY(0);
        }

        .deck-slide.is-active .slide-d1 { transition-delay: 0.18s; }
        .deck-slide.is-active .slide-d2 { transition-delay: 0.36s; }
        .deck-slide.is-active .slide-d3 { transition-delay: 0.54s; }
        .deck-slide.is-active .slide-d4 { transition-delay: 0.72s; }

        /* Ultra-Slow Ken Burns Photography */
        .deck-slide .slide-photo {
            transform: scale(1.02);
            transition: transform 1.2s ease;
        }
        .deck-slide.is-active .slide-photo {
            transform: scale(1.09);
            transition: transform 16s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }
    </style>
</head>
<body class="h-screen w-screen overflow-hidden relative selection:bg-[#0E3A2F] selection:text-[#F7F5F0]">

    <!-- ========================================================= -->
    <!-- TOP ARCHITECTURAL HEADER                                  -->
    <!-- ========================================================= -->
    <header class="fixed top-6 inset-x-0 z-30 px-6 sm:px-12 flex items-center justify-between pointer-events-none">
        <!-- Brand -->
        <a href="{{ route('home') }}" class="pointer-events-auto flex items-center gap-3 px-4 py-2 rounded-full bg-white/85 backdrop-blur-md border border-[#1C2421]/10 shadow-sm hover:border-[#B89352] transition-all">
            <div class="w-7 h-7 rounded-full bg-[#0E3A2F] flex items-center justify-center">
                <svg class="w-3.5 h-3.5" viewBox="0 0 48 48" fill="none">
                    <path d="M10 33V18C10 13.5 13.5 11.5 16.5 14L24 21.5L31.5 14C34.5 11.5 38 13.5 38 18V33" stroke="#E8DFCE" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <div class="leading-none">
                <span class="font-sans-clean font-bold text-[13.5px] tracking-tight text-[#1C2421]">GGMB Residence</span>
            </div>
        </a>

        <!-- Right Action -->
        <div class="pointer-events-auto flex items-center gap-3">
            <span id="slideCounterBadge" class="hidden sm:inline-flex px-3.5 py-2 rounded-full bg-white/85 backdrop-blur-md border border-[#1C2421]/10 font-sans-clean text-[11.5px] font-semibold tracking-widest text-[#1C2421]">
                01 / 05
            </span>
            <a
                href="{{ auth()->check() ? $workspaceUrl : route('login') }}"
                class="h-[40px] px-6 rounded-full bg-[#0E3A2F] hover:bg-[#09261E] text-[#F7F5F0] font-sans-clean font-semibold text-[13px] inline-flex items-center gap-2 shadow-md transition-all"
            >
                <span>{{ auth()->check() ? $workspaceLabel : 'Đăng nhập' }}</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                </svg>
            </a>
        </div>
    </header>

    <!-- ========================================================= -->
    <!-- PRESENTATION STAGE (CLICK TO ADVANCE)                     -->
    <!-- ========================================================= -->
    <main id="presentationStage" class="relative h-full w-full cursor-pointer" title="Click để chuyển sang chặng tiếp theo">

        <!-- ===================================================== -->
        <!-- SLIDE 1: KHỞI NGUYÊN KHÔNG GIAN (WARM IVORY EDITORIAL) -->
        <!-- ===================================================== -->
        <section class="deck-slide is-active flex items-center bg-[#F7F5F0]" data-slide="0">
            <div class="max-w-7xl mx-auto px-6 sm:px-12 w-full grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                <!-- Left Editorial Copy -->
                <div class="lg:col-span-6 space-y-6">
                    <div class="slide-anim slide-d1 flex items-center gap-3">
                        <span class="h-[1px] w-10 bg-[#B89352]"></span>
                        <span class="font-sans-clean text-[11px] font-bold uppercase tracking-[0.22em] text-[#B89352]">
                            CHẶNG I · KHỞI NGUYÊN KHÔNG GIAN
                        </span>
                    </div>

                    <h1 class="slide-anim slide-d2 font-serif-luxury font-semibold text-[42px] sm:text-[58px] lg:text-[68px] leading-[1.06] text-[#1C2421] tracking-tight">
                        Kiến trúc tạo nên hình hài.
                        <span class="italic font-medium text-[#0E3A2F] block mt-1">
                            Sự tận tâm tạo nên tổ ấm.
                        </span>
                    </h1>

                    <p class="slide-anim slide-d3 text-[15.5px] sm:text-[17px] text-[#4E5A55] leading-relaxed max-w-xl">
                        Tại <strong>GGMB Residence</strong>, công nghệ không phô trương ồn ào — công nghệ đứng sau để giữ cho từng hành lang luôn sáng, từng hóa đơn luôn rành mạch và từng phút giây trở về nhà của {{ $metrics['residents'] ?? 39 }} gia đình luôn trọn vẹn bình yên.
                    </p>

                    <div class="slide-anim slide-d4 pt-3 flex flex-wrap items-center gap-5">
                        <button
                            type="button"
                            onclick="event.stopPropagation(); window.nextSlide();"
                            class="h-[48px] px-7 rounded-full bg-[#0E3A2F] hover:bg-[#09261E] text-[#F7F5F0] font-sans-clean font-semibold text-[14px] inline-flex items-center gap-2.5 shadow-lg shadow-[#0E3A2F]/20 transition-all cursor-pointer"
                        >
                            <span>Khám phá câu chuyện</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                            </svg>
                        </button>
                        <span class="text-[12.5px] text-[#7A8580] font-medium">
                            Click vào màn hình để tiếp tục &rarr;
                        </span>
                    </div>
                </div>

                <!-- Right Framed Architectural Photography -->
                <div class="lg:col-span-6 slide-anim slide-d2">
                    <div class="relative rounded-[28px] overflow-hidden shadow-[0_30px_70px_-20px_rgba(14,58,47,0.22)] border border-[#1C2421]/10 aspect-[4/3]">
                        <img src="{{ asset('images/anh.png') }}" alt="Toàn cảnh kiến trúc GGMB Residence" class="slide-photo w-full h-full object-cover" />
                        <div class="absolute inset-0 bg-gradient-to-t from-[#09261E]/75 via-transparent to-transparent"></div>
                        <div class="absolute bottom-6 left-6 right-6 flex items-end justify-between text-[#F7F5F0]">
                            <div>
                                <div class="text-[11px] uppercase tracking-[0.18em] text-[#E8DFCE]/80 font-semibold">TỔ HỢP CĂN HỘ</div>
                                <div class="font-serif-luxury text-[24px] font-semibold leading-tight mt-0.5">GGMB Residence · Tòa A &amp; B</div>
                            </div>
                            <div class="text-right font-sans-clean">
                                <div class="text-[22px] font-bold leading-none">{{ $metrics['apartments'] ?? 80 }}</div>
                                <div class="text-[11px] text-[#E8DFCE]/80 mt-1">Căn hộ chuẩn mực</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===================================================== -->
        <!-- SLIDE 2: NGHỆ THUẬT ĐIỀU PHỐI (DEEP ARCHITECTURAL FOREST) -->
        <!-- ===================================================== -->
        <section class="deck-slide flex items-center bg-[#0E3A2F] text-[#F7F5F0]" data-slide="1">
            <div class="max-w-7xl mx-auto px-6 sm:px-12 w-full grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                <!-- Left Copy -->
                <div class="lg:col-span-6 space-y-6">
                    <div class="slide-anim slide-d1 flex items-center gap-3">
                        <span class="h-[1px] w-10 bg-[#D4B475]"></span>
                        <span class="font-sans-clean text-[11px] font-bold uppercase tracking-[0.22em] text-[#D4B475]">
                            CHẶNG II · 09:30 SÁNG · BAN QUẢN LÝ
                        </span>
                    </div>

                    <h2 class="slide-anim slide-d2 font-serif-luxury font-semibold text-[38px] sm:text-[52px] lg:text-[60px] leading-[1.08] text-white">
                        Vận hành hoàn hảo là khi mọi việc được xử lý
                        <span class="italic text-[#D4B475]">trước khi cư dân kịp bận tâm.</span>
                    </h2>

                    <p class="slide-anim slide-d3 text-[15.5px] text-[#D5E2DD] leading-relaxed max-w-xl">
                        Không còn những xấp giấy bàn giao thất lạc hay tin nhắn trôi mất. Mọi yêu cầu từ cư dân được đưa lên bảng điều phối trực quan — nơi Ban quản lý chỉ cần một thao tác chạm để giao đúng người, đúng việc và kiểm soát tiến độ theo thời gian thực.
                    </p>

                    <div class="slide-anim slide-d4 grid grid-cols-2 gap-4 pt-2 max-w-md">
                        <div class="p-4 rounded-2xl bg-white/[0.06] border border-white/10">
                            <div class="font-serif-luxury text-[28px] font-semibold text-[#D4B475]">5 Bước</div>
                            <div class="text-[12.5px] text-[#D5E2DD]/80 mt-0.5">Chu trình xử lý khép kín</div>
                        </div>
                        <div class="p-4 rounded-2xl bg-white/[0.06] border border-white/10">
                            <div class="font-serif-luxury text-[28px] font-semibold text-white">Tức thì</div>
                            <div class="text-[12.5px] text-[#D5E2DD]/80 mt-0.5">Cập nhật không cần tải lại</div>
                        </div>
                    </div>
                </div>

                <!-- Right Editorial Card -->
                <div class="lg:col-span-6 slide-anim slide-d3">
                    <div class="rounded-[26px] bg-[#F7F5F0] text-[#1C2421] p-7 sm:p-8 shadow-2xl space-y-5">
                        <div class="flex items-center justify-between border-b border-[#1C2421]/10 pb-4">
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-widest text-[#B89352]">BẢNG ĐIỀU PHỐI CÔNG VIỆC</div>
                                <div class="font-serif-luxury text-[24px] font-semibold text-[#1C2421]">Nhịp đập phòng vận hành</div>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-[#0E3A2F]/10 text-[#0E3A2F] text-[11.5px] font-semibold">
                                Đang đồng bộ
                            </span>
                        </div>

                        <div class="space-y-3">
                            <div class="p-4 rounded-2xl bg-white border border-[#1C2421]/10 flex items-center justify-between gap-4">
                                <div>
                                    <div class="text-[11px] font-semibold text-[#B89352]">CĂN HỘ 0101 · KỸ THUẬT</div>
                                    <div class="text-[14.5px] font-semibold text-[#1C2421] mt-0.5">Kiểm tra hệ thống chiếu sáng phòng khách</div>
                                </div>
                                <span class="shrink-0 px-3 py-1 rounded-full bg-[#0E3A2F] text-white text-[11.5px] font-medium">
                                    Đã giao · Vũ Hoàng
                                </span>
                            </div>

                            <div class="p-4 rounded-2xl bg-white border border-[#1C2421]/10 flex items-center justify-between gap-4 opacity-80">
                                <div>
                                    <div class="text-[11px] font-semibold text-[#6B7280]">TÒA A · BẢO TRÌ</div>
                                    <div class="text-[14.5px] font-semibold text-[#1C2421] mt-0.5">Bảo dưỡng định kỳ thang máy sảnh chính</div>
                                </div>
                                <span class="shrink-0 px-3 py-1 rounded-full bg-emerald-100 text-[#0E3A2F] text-[11.5px] font-semibold">
                                    Đã nghiệm thu
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===================================================== -->
        <!-- SLIDE 3: SỰ CHÍNH XÁC THẦM LẶNG (TECH & METERING)     -->
        <!-- ===================================================== -->
        <section class="deck-slide flex items-center bg-[#EFECE4]" data-slide="2">
            <div class="max-w-7xl mx-auto px-6 sm:px-12 w-full grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                <!-- Left Image -->
                <div class="lg:col-span-6 slide-anim slide-d2 order-2 lg:order-1">
                    <div class="relative rounded-[28px] overflow-hidden shadow-[0_30px_70px_-20px_rgba(28,36,33,0.2)] border border-[#1C2421]/10 aspect-[4/3]">
                        <img src="{{ asset('images/hallway-maintenance.jpg') }}" alt="Đội ngũ kỹ thuật tại hành lang tòa nhà" class="slide-photo w-full h-full object-cover" />
                        <div class="absolute inset-0 bg-gradient-to-t from-[#1C2421]/80 via-transparent to-transparent"></div>
                        <div class="absolute bottom-6 left-6 right-6 grid grid-cols-2 gap-3">
                            <div class="p-4 rounded-2xl bg-white/95 backdrop-blur-md text-[#1C2421]">
                                <div class="text-[11px] font-bold text-[#B89352] uppercase">ĐIỆN SINH HOẠT</div>
                                <div class="font-serif-luxury text-[24px] font-semibold mt-0.5">+76 kWh</div>
                                <div class="text-[11.5px] text-[#6B7280]">Đối soát tự động kỳ trước</div>
                            </div>
                            <div class="p-4 rounded-2xl bg-white/95 backdrop-blur-md text-[#1C2421]">
                                <div class="text-[11px] font-bold text-[#0E3A2F] uppercase">NƯỚC SẠCH</div>
                                <div class="font-serif-luxury text-[24px] font-semibold mt-0.5">+9 m³</div>
                                <div class="text-[11.5px] text-[#6B7280]">Chốt số chuẩn xác từng tầng</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Copy -->
                <div class="lg:col-span-6 space-y-6 order-1 lg:order-2">
                    <div class="slide-anim slide-d1 flex items-center gap-3">
                        <span class="h-[1px] w-10 bg-[#B89352]"></span>
                        <span class="font-sans-clean text-[11px] font-bold uppercase tracking-[0.22em] text-[#B89352]">
                            CHẶNG III · 14:00 CHIỀU · ĐỘI NGŨ KỸ THUẬT
                        </span>
                    </div>

                    <h2 class="slide-anim slide-d2 font-serif-luxury font-semibold text-[38px] sm:text-[52px] lg:text-[60px] leading-[1.08] text-[#1C2421]">
                        Từng con số đều là
                        <span class="italic text-[#0E3A2F]">lời cam kết minh bạch.</span>
                    </h2>

                    <p class="slide-anim slide-d3 text-[15.5px] text-[#4E5A55] leading-relaxed max-w-xl">
                        Mỗi buổi chiều dọc các tầng kỹ thuật, kỹ sư hiện trường ghi nhận đồng thời chỉ số <strong>Điện (kWh)</strong> và <strong>Nước (m³)</strong> trực tiếp trên thiết bị di động. Hệ thống tự động đối chiếu số kỳ trước, loại bỏ hoàn toàn nhầm lẫn thủ công trước khi phát hành hóa đơn.
                    </p>
                </div>
            </div>
        </section>

        <!-- ===================================================== -->
        <!-- SLIDE 4: TRẢI NGHIỆM SỐNG TRỌN VẸN (RESIDENT PORTAL)  -->
        <!-- ===================================================== -->
        <section class="deck-slide flex items-center bg-[#F7F5F0]" data-slide="3">
            <div class="max-w-7xl mx-auto px-6 sm:px-12 w-full grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                <!-- Left Copy -->
                <div class="lg:col-span-6 space-y-6">
                    <div class="slide-anim slide-d1 flex items-center gap-3">
                        <span class="h-[1px] w-10 bg-[#B89352]"></span>
                        <span class="font-sans-clean text-[11px] font-bold uppercase tracking-[0.22em] text-[#B89352]">
                            CHẶNG IV · 19:45 TỐI · KHÔNG GIAN CƯ DÂN
                        </span>
                    </div>

                    <h2 class="slide-anim slide-d2 font-serif-luxury font-semibold text-[38px] sm:text-[52px] lg:text-[60px] leading-[1.08] text-[#1C2421]">
                        Trở về nhà là gác lại mọi âu lo
                        <span class="italic text-[#0E3A2F]">sau cánh cửa.</span>
                    </h2>

                    <p class="slide-anim slide-d3 text-[15.5px] text-[#4E5A55] leading-relaxed max-w-xl">
                        Không cần xếp hàng đóng phí hay chờ đợi thông báo giấy. Cư dân tra cứu chi tiết từng khoản điện, nước, gửi xe, quét mã QR thanh toán và theo dõi mọi thông báo từ Ban quản lý ngay trong lòng bàn tay.
                    </p>

                    <div class="slide-anim slide-d4 p-5 rounded-2xl bg-white border border-[#1C2421]/10 shadow-sm flex items-center justify-between gap-4 max-w-md">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-[#B89352]">THÔNG BÁO PHÍ KỲ 02/2026</div>
                            <div class="font-serif-luxury text-[28px] font-semibold text-[#0E3A2F] leading-tight mt-0.5">842.500 đ</div>
                            <div class="text-[12px] text-[#6B7280]">Đã đối soát Điện · Nước · Phí quản lý</div>
                        </div>
                        <div class="p-2 rounded-xl bg-[#F7F5F0] border border-[#1C2421]/10 shrink-0">
                            <img src="{{ asset('images/qr-pay.svg') }}" alt="QR Thanh toán" class="w-14 h-14" />
                        </div>
                    </div>
                </div>

                <!-- Right Interior Photography -->
                <div class="lg:col-span-6 slide-anim slide-d2">
                    <div class="relative rounded-[28px] overflow-hidden shadow-[0_30px_70px_-20px_rgba(14,58,47,0.22)] border border-[#1C2421]/10 aspect-[4/3]">
                        <img src="{{ asset('images/apartment-interior.jpg') }}" alt="Không gian căn hộ ấm áp buổi tối" class="slide-photo w-full h-full object-cover" />
                        <div class="absolute inset-0 bg-gradient-to-t from-[#09261E]/65 via-transparent to-transparent"></div>
                        <div class="absolute bottom-6 left-6 right-6 text-[#F7F5F0]">
                            <div class="text-[11px] uppercase tracking-[0.18em] text-[#E8DFCE]/85 font-semibold">CĂN HỘ 0101 · TÒA A</div>
                            <div class="font-serif-luxury text-[24px] font-semibold mt-0.5">Ánh sáng ấm áp &amp; tiện nghi đồng bộ</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===================================================== -->
        <!-- SLIDE 5: MỞ CÁNH CỬA GGMB (3 VAI TRÒ ĐĂNG NHẬP)       -->
        <!-- ===================================================== -->
        <section class="deck-slide flex items-center bg-[#0E3A2F] text-[#F7F5F0]" data-slide="4">
            <div class="max-w-6xl mx-auto px-6 sm:px-12 w-full">
                <div class="text-center max-w-2xl mx-auto mb-12 space-y-3">
                    <div class="slide-anim slide-d1 font-sans-clean text-[11px] font-bold uppercase tracking-[0.22em] text-[#D4B475]">
                        CHẶNG V · TRẢI NGHIỆM HỆ THỐNG
                    </div>
                    <h2 class="slide-anim slide-d2 font-serif-luxury font-semibold text-[38px] sm:text-[52px] text-white leading-tight">
                        Chọn không gian của bạn để bắt đầu
                    </h2>
                    <p class="slide-anim slide-d3 text-[14.5px] text-[#D5E2DD]/85">
                        Mật khẩu dùng chung cho các tài khoản trải nghiệm: <code class="px-2 py-0.5 rounded bg-white/15 text-[#D4B475] font-semibold">password123</code>
                    </p>
                </div>

                <div class="slide-anim slide-d4 grid grid-cols-1 md:grid-cols-3 gap-6" onclick="event.stopPropagation()">
                    <!-- Role 1: Manager -->
                    <a href="{{ route('login', ['role_hint' => 'manager']) }}" class="group rounded-[24px] bg-[#F7F5F0] text-[#1C2421] p-7 hover:-translate-y-1.5 transition-all duration-500 shadow-xl flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider text-[#B89352] mb-4">
                                <span>Ban Quản Lý</span>
                                <span class="text-[#6B7280] lowercase font-medium">user: manager</span>
                            </div>
                            <h3 class="font-serif-luxury text-[28px] font-semibold text-[#1C2421] group-hover:text-[#0E3A2F] transition-colors">
                                Trung tâm Điều hành
                            </h3>
                            <p class="mt-2 text-[13.5px] text-[#4E5A55] leading-relaxed">
                                Quản trị tòa nhà, căn hộ, cư dân, sổ cái hóa đơn và bảng Kanban sự cố.
                            </p>
                        </div>
                        <div class="mt-7 pt-4 border-t border-[#1C2421]/10 flex items-center justify-between text-[13.5px] font-semibold text-[#0E3A2F]">
                            <span>Đăng nhập Quản lý</span>
                            <span class="group-hover:translate-x-1 transition-transform">&rarr;</span>
                        </div>
                    </a>

                    <!-- Role 2: Resident -->
                    <a href="{{ route('login', ['role_hint' => 'resident']) }}" class="group rounded-[24px] bg-[#F7F5F0] text-[#1C2421] p-7 hover:-translate-y-1.5 transition-all duration-500 shadow-xl flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider text-[#B89352] mb-4">
                                <span>Cư Dân Tòa Nhà</span>
                                <span class="text-[#6B7280] lowercase font-medium">user: resident</span>
                            </div>
                            <h3 class="font-serif-luxury text-[28px] font-semibold text-[#1C2421] group-hover:text-[#0E3A2F] transition-colors">
                                Cổng Cư Dân Số
                            </h3>
                            <p class="mt-2 text-[13.5px] text-[#4E5A55] leading-relaxed">
                                Xem hóa đơn hàng tháng, quét QR thanh toán và gửi yêu cầu hỗ trợ.
                            </p>
                        </div>
                        <div class="mt-7 pt-4 border-t border-[#1C2421]/10 flex items-center justify-between text-[13.5px] font-semibold text-[#0E3A2F]">
                            <span>Đăng nhập Cư dân</span>
                            <span class="group-hover:translate-x-1 transition-transform">&rarr;</span>
                        </div>
                    </a>

                    <!-- Role 3: Technician -->
                    <a href="{{ route('login', ['role_hint' => 'tech']) }}" class="group rounded-[24px] bg-[#F7F5F0] text-[#1C2421] p-7 hover:-translate-y-1.5 transition-all duration-500 shadow-xl flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider text-[#B89352] mb-4">
                                <span>Đội Ngũ Kỹ Thuật</span>
                                <span class="text-[#6B7280] lowercase font-medium">user: tech</span>
                            </div>
                            <h3 class="font-serif-luxury text-[28px] font-semibold text-[#1C2421] group-hover:text-[#0E3A2F] transition-colors">
                                Cổng Kỹ Thuật Viên
                            </h3>
                            <p class="mt-2 text-[13.5px] text-[#4E5A55] leading-relaxed">
                                Tiếp nhận phiếu bảo trì hiện trường và chốt đồng hồ Điện (kWh) &amp; Nước (m³).
                            </p>
                        </div>
                        <div class="mt-7 pt-4 border-t border-[#1C2421]/10 flex items-center justify-between text-[13.5px] font-semibold text-[#0E3A2F]">
                            <span>Đăng nhập Kỹ thuật</span>
                            <span class="group-hover:translate-x-1 transition-transform">&rarr;</span>
                        </div>
                    </a>
                </div>
            </div>
        </section>

    </main>

    <!-- ========================================================= -->
    <!-- BOTTOM EDITORIAL PRESENTATION CONTROLS                    -->
    <!-- ========================================================= -->
    <div class="fixed bottom-6 inset-x-0 z-30 px-4 flex justify-center pointer-events-none">
        <div class="pointer-events-auto px-3 py-2 rounded-full bg-white/90 backdrop-blur-xl border border-[#1C2421]/10 shadow-xl flex items-center gap-3">
            <button
                type="button"
                id="prevSlideBtn"
                onclick="window.prevSlide()"
                class="w-9 h-9 rounded-full bg-[#F7F5F0] hover:bg-[#E5E0D5] text-[#1C2421] flex items-center justify-center transition-all cursor-pointer disabled:opacity-35 disabled:cursor-not-allowed"
                title="Chặng trước"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
            </button>

            <div class="flex items-center gap-2 px-2">
                <button type="button" onclick="window.goToSlide(0)" class="deck-dot h-2 w-7 rounded-full bg-[#0E3A2F] transition-all duration-500 cursor-pointer" title="01 · Khởi nguyên"></button>
                <button type="button" onclick="window.goToSlide(1)" class="deck-dot h-2 w-2 rounded-full bg-[#1C2421]/20 hover:bg-[#1C2421]/45 transition-all duration-500 cursor-pointer" title="02 · Ban quản lý"></button>
                <button type="button" onclick="window.goToSlide(2)" class="deck-dot h-2 w-2 rounded-full bg-[#1C2421]/20 hover:bg-[#1C2421]/45 transition-all duration-500 cursor-pointer" title="03 · Kỹ thuật"></button>
                <button type="button" onclick="window.goToSlide(3)" class="deck-dot h-2 w-2 rounded-full bg-[#1C2421]/20 hover:bg-[#1C2421]/45 transition-all duration-500 cursor-pointer" title="04 · Cư dân"></button>
                <button type="button" onclick="window.goToSlide(4)" class="deck-dot h-2 w-2 rounded-full bg-[#1C2421]/20 hover:bg-[#1C2421]/45 transition-all duration-500 cursor-pointer" title="05 · Đăng nhập"></button>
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
                        dot.className = 'deck-dot h-2 w-2 rounded-full bg-[#1C2421]/20 hover:bg-[#1C2421]/45 transition-all duration-500 cursor-pointer';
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
