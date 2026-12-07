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
<html lang="vi" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="24 Giờ Trong Nhịp Đập GGMB Residence — Câu chuyện vận hành chung cư thông minh kết nối Cư dân, Kỹ thuật viên và Ban quản lý.">
    <title>GGMB Residence — Câu chuyện 24 giờ vận hành không độ trễ</title>

    <!-- Editorial Typography: Cormorant Garamond (Serif Editorial) + Plus Jakarta Sans + JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@1,600;1,700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif

    <style>
        :root {
            --bg-night: #070B0A;
            --accent-emerald: #34D399;
        }

        body {
            background-color: #070B0A;
            color: #EAEFEA;
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            overflow-x: hidden;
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

        /* Subtle Film Grain for Editorial Warmth */
        .film-grain {
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.8' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.04'/%3E%3C/svg%3E");
        }

        /* Top Scroll Progress Thread */
        #storyProgressBar {
            transform-origin: left;
            transition: transform 0.08s linear;
        }

        /* Chapter Text Blocks */
        .story-chapter {
            transition: opacity 0.45s ease, transform 0.45s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @media (min-width: 1024px) {
            .story-chapter {
                opacity: 0.28;
            }
            .story-chapter.is-active {
                opacity: 1;
            }
        }

        /* Sticky Stage Scene Transitions */
        .stage-scene {
            position: absolute;
            inset: 0;
            opacity: 0;
            transform: translateY(18px) scale(0.975);
            pointer-events: none;
            transition: opacity 0.55s cubic-bezier(0.16, 1, 0.3, 1),
                        transform 0.55s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .stage-scene.is-active {
            opacity: 1;
            transform: translateY(0) scale(1);
            pointer-events: auto;
        }

        /* Ambient Stage Mood Background */
        #stageAmbientGlow {
            transition: background 0.8s ease;
        }

        /* Character Portal Cards */
        .persona-card {
            background: linear-gradient(180deg, rgba(20, 28, 25, 0.85) 0%, rgba(10, 15, 13, 0.96) 100%);
            border: 1px solid rgba(255, 255, 255, 0.08);
            transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.3s ease, box-shadow 0.35s ease;
        }
        .persona-card:hover {
            transform: translateY(-4px);
            border-color: rgba(52, 211, 153, 0.38);
            box-shadow: 0 28px 60px -20px rgba(16, 185, 129, 0.22);
        }
    </style>
</head>
<body class="selection:bg-emerald-300 selection:text-zinc-950">

    <!-- Film Grain Texture -->
    <div class="fixed inset-0 film-grain pointer-events-none z-50"></div>

    <!-- Reading Progress Line -->
    <div class="fixed top-0 inset-x-0 h-[2px] bg-white/5 z-50">
        <div id="storyProgressBar" class="h-full w-full bg-gradient-to-r from-amber-300 via-emerald-400 to-cyan-400 scale-x-0"></div>
    </div>

    <!-- ========================================================= -->
    <!-- FLOATING EDITORIAL NAVIGATION                             -->
    <!-- ========================================================= -->
    <div class="fixed top-4 inset-x-0 z-40 px-4 flex justify-center pointer-events-none">
        <header class="pointer-events-auto w-full max-w-[1120px] h-[56px] px-4 sm:px-5 rounded-full bg-zinc-950/75 backdrop-blur-xl border border-white/10 shadow-[0_16px_40px_-10px_rgba(0,0,0,0.8)] flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 group shrink-0">
                <div class="w-8 h-8 rounded-full bg-emerald-400/15 border border-emerald-400/35 flex items-center justify-center group-hover:scale-105 transition-transform">
                    <svg class="w-4 h-4" viewBox="0 0 48 48" fill="none">
                        <path d="M10 33V18C10 13.5 13.5 11.5 16.5 14L24 21.5L31.5 14C34.5 11.5 38 13.5 38 18V33" stroke="#34D399" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
                <span class="font-display font-bold text-[15px] tracking-tight text-white">GGMB Residence</span>
                <span class="hidden sm:inline text-zinc-600">/</span>
                <span id="navClockIndicator" class="hidden sm:inline font-mono-code text-[11.5px] text-emerald-300">
                    PROLOGUE · 06:30 AM
                </span>
            </a>

            <!-- Story Chapter Quick Dots -->
            <nav class="hidden md:flex items-center gap-1.5 text-[12px] font-mono-code text-zinc-400">
                <a href="#chap-1" data-nav-chap="1" class="chap-pill px-3 py-1 rounded-full hover:text-white transition-colors">07:15</a>
                <a href="#chap-2" data-nav-chap="2" class="chap-pill px-3 py-1 rounded-full hover:text-white transition-colors">09:30</a>
                <a href="#chap-3" data-nav-chap="3" class="chap-pill px-3 py-1 rounded-full hover:text-white transition-colors">14:00</a>
                <a href="#chap-4" data-nav-chap="4" class="chap-pill px-3 py-1 rounded-full hover:text-white transition-colors">19:45</a>
                <a href="#epilogue" class="px-3 py-1 rounded-full hover:text-white transition-colors">Vai trò</a>
            </nav>

            <!-- Direct Login CTA -->
            <div class="flex items-center gap-2 shrink-0">
                <a
                    href="{{ auth()->check() ? $workspaceUrl : route('login') }}"
                    class="h-[36px] px-4 rounded-full bg-white hover:bg-emerald-300 text-zinc-950 font-display font-bold text-[12.5px] inline-flex items-center gap-1.5 transition-all"
                >
                    <span>{{ auth()->check() ? $workspaceLabel : 'Đăng nhập' }}</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.3" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </a>
            </div>
        </header>
    </div>

    <!-- ========================================================= -->
    <!-- PROLOGUE: CINEMATIC ARCHITECTURAL OPENING                 -->
    <!-- ========================================================= -->
    <section class="relative min-h-[94vh] flex items-center pt-28 pb-20 px-4 sm:px-6 lg:px-8 overflow-hidden">
        <!-- Background Architectural Image with Editorial Vignette -->
        <div class="absolute inset-0 z-0">
            <img
                src="{{ asset('images/anh.png') }}"
                alt="Bình minh tại GGMB Residence"
                class="w-full h-full object-cover object-center opacity-35 scale-105"
            />
            <div class="absolute inset-0 bg-gradient-to-b from-[#070B0A]/80 via-[#070B0A]/65 to-[#070B0A]"></div>
            <div class="absolute inset-0 bg-gradient-to-r from-[#070B0A] via-[#070B0A]/70 to-transparent"></div>
        </div>

        <div class="relative z-10 max-w-6xl mx-auto w-full">
            <div class="max-w-3xl space-y-7">
                <!-- Editorial Chapter Kicker -->
                <div class="inline-flex items-center gap-3">
                    <span class="h-[1px] w-10 bg-amber-300/70"></span>
                    <span class="font-mono-code text-[11.5px] uppercase tracking-[0.22em] text-amber-200/90">
                        CÂU CHUYỆN VẬN HÀNH // 06:30 SÁNG TẠI TÒA A &amp; B
                    </span>
                </div>

                <!-- Mixed Sans + Serif Italic Editorial Headline -->
                <h1 class="font-display font-extrabold text-[40px] sm:text-[60px] lg:text-[74px] leading-[1.05] tracking-[-0.03em] text-white">
                    Đằng sau một khu căn hộ
                    <span class="font-editorial italic font-semibold text-emerald-300 text-[46px] sm:text-[68px] lg:text-[84px] px-1">
                        bình yên
                    </span>
                    là cả một hệ thần kinh số không ngủ.
                </h1>

                <p class="text-[16px] sm:text-[18.5px] text-zinc-300/90 leading-relaxed max-w-2xl">
                    Một tòa chung cư không chỉ là bê tông và kính. Đó là hàng trăm yêu cầu kỹ thuật, hàng ngàn chỉ số điện nước và sự an tâm của <strong>{{ $metrics['apartments'] ?? 80 }} hộ gia đình</strong> mỗi ngày. Hãy cuộn xuống để theo dõi <strong>24 giờ vận hành thực tế</strong> bên trong GGMB Residence.
                </p>

                <!-- Prologue Actions -->
                <div class="pt-3 flex flex-col sm:flex-row items-stretch sm:items-center gap-4">
                    <a
                        href="#chap-1"
                        class="h-[50px] px-7 rounded-full bg-emerald-400 hover:bg-emerald-300 text-zinc-950 font-display font-bold text-[14.5px] inline-flex items-center justify-center gap-2.5 shadow-[0_0_40px_-8px_rgba(52,211,153,0.6)] transition-all"
                    >
                        <span>Bắt đầu hành trình 24 giờ</span>
                        <svg class="w-4 h-4 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.3" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                        </svg>
                    </a>

                    <a
                        href="{{ auth()->check() ? $workspaceUrl : route('login') }}"
                        class="h-[50px] px-6 rounded-full bg-white/[0.06] hover:bg-white/[0.12] backdrop-blur-md border border-white/15 text-white font-semibold text-[14px] inline-flex items-center justify-center gap-2 transition-all"
                    >
                        <span>{{ auth()->check() ? $workspaceLabel : 'Đi thẳng tới Đăng nhập' }}</span>
                        <span>&rarr;</span>
                    </a>
                </div>

                <!-- Live Building Pulse Strip -->
                <div class="pt-8 grid grid-cols-3 gap-6 max-w-lg border-t border-white/10 font-mono-code">
                    <div>
                        <div class="text-[10.5px] text-zinc-500 uppercase">QUY MÔ HIỆN TẠI</div>
                        <div class="text-[20px] font-bold text-white mt-0.5">{{ $metrics['buildings'] ?? 2 }} Tòa · {{ $metrics['apartments'] ?? 80 }} Căn</div>
                    </div>
                    <div>
                        <div class="text-[10.5px] text-zinc-500 uppercase">CƯ DÂN ĐỊNH DANH</div>
                        <div class="text-[20px] font-bold text-emerald-300 mt-0.5">{{ $metrics['residents'] ?? 39 }} Hồ sơ</div>
                    </div>
                    <div>
                        <div class="text-[10.5px] text-zinc-500 uppercase">ĐỘ TRỄ TƯƠNG TÁC</div>
                        <div class="text-[20px] font-bold text-amber-200 mt-0.5">Zero-F5</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ========================================================= -->
    <!-- CORE SCROLLYTELLING ENGINE: 4 CHAPTERS OF A DAY           -->
    <!-- Left: Narrative Timeline | Right: Sticky Morphing Stage   -->
    <!-- ========================================================= -->
    <section class="relative z-10 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-24">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-start">

            <!-- LEFT TRACK: 4 NARRATIVE CHAPTERS -->
            <div class="lg:col-span-5 space-y-20 lg:space-y-0 relative">
                <!-- Vertical Timeline Thread (Desktop) -->
                <div class="hidden lg:block absolute left-3 top-12 bottom-24 w-[1px] bg-gradient-to-b from-amber-300/40 via-emerald-400/40 to-cyan-400/40"></div>

                <!-- CHAPTER 1: 07:15 AM -->
                <article id="chap-1" data-chapter="1" class="story-chapter is-active lg:min-h-[82vh] flex flex-col justify-center lg:pl-11 relative">
                    <span class="hidden lg:flex w-6 h-6 rounded-full bg-zinc-950 border-2 border-amber-300 items-center justify-center absolute left-0 top-1/2 -translate-y-1/2">
                        <span class="w-2 h-2 rounded-full bg-amber-300"></span>
                    </span>

                    <div class="font-mono-code text-[12px] text-amber-300 tracking-widest uppercase mb-3">
                        CHƯƠNG I // 07:15 SÁNG · CĂN HỘ 0101
                    </div>
                    <h2 class="font-display font-extrabold text-[28px] sm:text-[36px] text-white leading-[1.15] tracking-tight">
                        Một sự cố nhỏ buổi sáng, không còn những cuộc gọi chờ máy.
                    </h2>
                    <p class="mt-4 text-[15.5px] text-zinc-400 leading-relaxed">
                        Trước giờ đi làm, anh <strong class="text-zinc-200">Nguyễn An (Căn 0101)</strong> phát hiện cụm đèn chùm phòng khách chập chờn. Thay vì phải xuống quầy lễ tân hay gọi hotline bận máy, anh mở <strong class="text-amber-200">Cổng cư dân</strong>, chụp một tấm ảnh và bấm gửi trong 15 giây.
                    </p>
                    <div class="mt-6 p-4 rounded-2xl bg-white/[0.03] border border-white/[0.08] text-[13px] text-zinc-300 space-y-1.5">
                        <div class="font-mono-code text-[11px] text-amber-300">ĐIỂM CHẠM NGHIỆP VỤ:</div>
                        <p>Phiếu yêu cầu tự động gắn mã căn hộ <code class="text-white">0101</code>, phân loại nhóm <code class="text-white">Kỹ thuật</code> và đẩy thẳng lên màn hình Ban quản lý mà không cần tải lại trang.</p>
                    </div>

                    <!-- Mobile Inline Preview Card -->
                    <div class="lg:hidden mt-6 p-5 rounded-2xl bg-zinc-900/90 border border-amber-300/25">
                        <div class="text-[11px] font-mono-code text-amber-300">TICKET #108 · CĂN 0101</div>
                        <div class="text-[15px] font-bold text-white mt-1">Đèn phòng khách chập chờn</div>
                        <div class="text-[12.5px] text-zinc-400 mt-1">Trạng thái: Đã tiếp nhận tức thì &rarr; Chờ phân công</div>
                    </div>
                </article>

                <!-- CHAPTER 2: 09:30 AM -->
                <article id="chap-2" data-chapter="2" class="story-chapter lg:min-h-[82vh] flex flex-col justify-center lg:pl-11 relative">
                    <span class="hidden lg:flex w-6 h-6 rounded-full bg-zinc-950 border-2 border-emerald-400 items-center justify-center absolute left-0 top-1/2 -translate-y-1/2">
                        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    </span>

                    <div class="font-mono-code text-[12px] text-emerald-400 tracking-widest uppercase mb-3">
                        CHƯƠNG II // 09:30 SÁNG · PHÒNG ĐIỀU HÀNH BQL
                    </div>
                    <h2 class="font-display font-extrabold text-[28px] sm:text-[36px] text-white leading-[1.15] tracking-tight">
                        Một cú kéo thả trên bảng Kanban, nhiệm vụ tới đúng người.
                    </h2>
                    <p class="mt-4 text-[15.5px] text-zinc-400 leading-relaxed">
                        Tại văn phòng Ban quản lý, Quản lý <strong class="text-zinc-200">Nguyễn Minh</strong> nhìn thấy thẻ sự cố mới nổi lên ở cột <em>Chờ xử lý</em>. Chỉ bằng một thao tác <strong class="text-emerald-300">kéo - thả (Jira-like Drag &amp; Drop)</strong> sang cột phân công, kỹ thuật viên <strong class="text-zinc-200">Vũ Hoàng</strong> lập tức nhận được lệnh điều động.
                    </p>
                    <div class="mt-6 p-4 rounded-2xl bg-white/[0.03] border border-white/[0.08] text-[13px] text-zinc-300 space-y-1.5">
                        <div class="font-mono-code text-[11px] text-emerald-400">RÀNG BUỘC AN TOÀN:</div>
                        <p>Máy trạng thái 5 bước tự động ghi nhận giờ hoàn thành, đồng thời khóa chặt không cho hủy các phiếu đã đóng nghiệm thu.</p>
                    </div>

                    <div class="lg:hidden mt-6 p-5 rounded-2xl bg-zinc-900/90 border border-emerald-400/25">
                        <div class="text-[11px] font-mono-code text-emerald-400">KANBAN DISPATCH · TECH03</div>
                        <div class="text-[15px] font-bold text-white mt-1">Đã giao cho Vũ Hoàng Kỹ thuật</div>
                        <div class="text-[12.5px] text-zinc-400 mt-1">Optimistic UI cập nhật tức thì không cần F5.</div>
                    </div>
                </article>

                <!-- CHAPTER 3: 14:00 PM -->
                <article id="chap-3" data-chapter="3" class="story-chapter lg:min-h-[82vh] flex flex-col justify-center lg:pl-11 relative">
                    <span class="hidden lg:flex w-6 h-6 rounded-full bg-zinc-950 border-2 border-sky-400 items-center justify-center absolute left-0 top-1/2 -translate-y-1/2">
                        <span class="w-2 h-2 rounded-full bg-sky-400"></span>
                    </span>

                    <div class="font-mono-code text-[12px] text-sky-400 tracking-widest uppercase mb-3">
                        CHƯƠNG III // 14:00 CHIỀU · HÀNH LANG KỸ THUẬT
                    </div>
                    <h2 class="font-display font-extrabold text-[28px] sm:text-[36px] text-white leading-[1.15] tracking-tight">
                        Chốt đồng hồ Điện &amp; Nước dọc hành lang mà không sai một con số.
                    </h2>
                    <p class="mt-4 text-[15.5px] text-zinc-400 leading-relaxed">
                        Buổi chiều sau khi xử lý xong sự cố đèn, kỹ thuật viên <strong class="text-zinc-200">Vũ Hoàng</strong> đi dọc hộp kỹ thuật Tầng 1. Trên máy tính bảng, anh chuyển mượt giữa 2 chế độ <strong class="text-emerald-300">Ghi Điện (kWh)</strong> và <strong class="text-sky-300">Ghi Nước (m³)</strong>.
                    </p>
                    <div class="mt-6 p-4 rounded-2xl bg-white/[0.03] border border-white/[0.08] text-[13px] text-zinc-300 space-y-1.5">
                        <div class="font-mono-code text-[11px] text-sky-400">CHỐNG SAI SÓT HIỆN TRƯỜNG:</div>
                        <p>Hệ thống đối chiếu trực tiếp chỉ số kỳ trước của từng căn hộ, cảnh báo đỏ ngay lập tức nếu nhập số mới thấp hơn số cũ.</p>
                    </div>

                    <div class="lg:hidden mt-6 p-5 rounded-2xl bg-zinc-900/90 border border-sky-400/25">
                        <div class="text-[11px] font-mono-code text-sky-400">DUAL METERING · kWh &amp; m³</div>
                        <div class="text-[15px] font-bold text-white mt-1">Căn 0101: +76 kWh Điện · +9 m³ Nước</div>
                        <div class="text-[12.5px] text-zinc-400 mt-1">Lưu trực tiếp vào sổ chỉ số trung tâm.</div>
                    </div>
                </article>

                <!-- CHAPTER 4: 19:45 PM -->
                <article id="chap-4" data-chapter="4" class="story-chapter lg:min-h-[82vh] flex flex-col justify-center lg:pl-11 relative">
                    <span class="hidden lg:flex w-6 h-6 rounded-full bg-zinc-950 border-2 border-purple-400 items-center justify-center absolute left-0 top-1/2 -translate-y-1/2">
                        <span class="w-2 h-2 rounded-full bg-purple-400"></span>
                    </span>

                    <div class="font-mono-code text-[12px] text-purple-300 tracking-widest uppercase mb-3">
                        CHƯƠNG IV // 19:45 TỐI · KHI ÁNH ĐÈN LÊN
                    </div>
                    <h2 class="font-display font-extrabold text-[28px] sm:text-[36px] text-white leading-[1.15] tracking-tight">
                        Minh bạch từng đồng phí, trọn vẹn niềm tin nơi trở về.
                    </h2>
                    <p class="mt-4 text-[15.5px] text-zinc-400 leading-relaxed">
                        Trở về nhà buổi tối, căn hộ của anh An đã sáng đèn ấm áp. Trên điện thoại, hóa đơn kỳ mới hiển thị rành mạch từng dòng điện, nước, phí gửi xe kèm mã QR thanh toán và thông báo bảo trì định kỳ riêng cho Tòa A.
                    </p>
                    <div class="mt-6 p-4 rounded-2xl bg-white/[0.03] border border-white/[0.08] text-[13px] text-zinc-300 space-y-1.5">
                        <div class="font-mono-code text-[11px] text-purple-300">KHÉP KÍN VÒNG LẶP 24H:</div>
                        <p>Mọi khoản thu khi xác nhận đều tự động làm mới bộ nhớ đệm (<code class="text-white">Cache Invalidation</code>) trên biểu đồ doanh thu của Ban quản lý.</p>
                    </div>

                    <div class="lg:hidden mt-6 p-5 rounded-2xl bg-zinc-900/90 border border-purple-400/25">
                        <div class="text-[11px] font-mono-code text-purple-300">INVOICE #2026-0101 · MINH BẠCH</div>
                        <div class="text-[15px] font-bold text-white mt-1">Tổng cộng: 842.500 đ · Đã đối soát</div>
                        <div class="text-[12.5px] text-zinc-400 mt-1">Sẵn sàng quét QR hoặc in phiếu báo phí A4.</div>
                    </div>
                </article>
            </div>

            <!-- RIGHT STICKY STAGE: MORPHING VISUAL CANVAS (DESKTOP) -->
            <div class="hidden lg:block lg:col-span-7 sticky top-24">
                <div class="relative rounded-[28px] p-[1px] bg-gradient-to-b from-white/20 via-white/[0.07] to-white/[0.02] shadow-[0_40px_100px_-20px_rgba(0,0,0,0.95)]">
                    <!-- Dynamic Mood Ambient Glow -->
                    <div id="stageAmbientGlow" class="absolute -inset-6 rounded-[36px] blur-3xl opacity-35 pointer-events-none" style="background: radial-gradient(circle, rgba(251,191,36,0.35) 0%, transparent 70%);"></div>

                    <div class="relative rounded-[27px] bg-[#0B110F]/95 backdrop-blur-2xl overflow-hidden min-h-[540px] flex flex-col">
                        <!-- Stage Top Telemetry Bar -->
                        <div class="h-12 px-6 border-b border-white/[0.07] flex items-center justify-between bg-white/[0.02]">
                            <div class="flex items-center gap-3">
                                <span id="stageTimeBadge" class="px-2.5 py-1 rounded-md bg-amber-400/15 text-amber-300 font-mono-code text-[11.5px] font-semibold">
                                    07:15 AM
                                </span>
                                <span id="stageLocationLabel" class="font-mono-code text-[12px] text-zinc-400">
                                    CỔNG CƯ DÂN // CĂN HỘ 0101
                                </span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                                <span class="font-mono-code text-[11px] text-zinc-400">LIVE STATE</span>
                            </div>
                        </div>

                        <!-- STAGE BODY CONTAINER -->
                        <div class="relative flex-1 p-7">

                            <!-- SCENE 1: 07:15 AM - RESIDENT SUBMITS TICKET -->
                            <div id="scene-1" class="stage-scene is-active p-7 flex flex-col justify-between">
                                <div class="grid grid-cols-12 gap-5 items-center">
                                    <div class="col-span-5 rounded-2xl overflow-hidden border border-white/10 h-[210px] relative">
                                        <img src="{{ asset('images/apartment-interior.jpg') }}" alt="Căn hộ 0101 buổi sáng" class="w-full h-full object-cover" />
                                        <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-transparent flex items-end p-3.5">
                                            <span class="font-mono-code text-[11px] text-amber-200">CĂN 0101 · TÒA A</span>
                                        </div>
                                    </div>
                                    <div class="col-span-7 space-y-3">
                                        <span class="inline-block px-2.5 py-1 rounded-full bg-amber-400/10 border border-amber-300/25 font-mono-code text-[10.5px] text-amber-200">
                                            YÊU CẦU HỖ TRỢ MỚI #108
                                        </span>
                                        <h3 class="font-display font-bold text-[20px] text-white">
                                            "Đèn chùm phòng khách nhấp nháy không sáng ổn định"
                                        </h3>
                                        <p class="text-[13px] text-zinc-400">
                                            Người gửi: <strong class="text-zinc-200">Nguyễn An</strong> · Nhóm: Kỹ thuật &amp; Sửa chữa · Đính kèm 1 ảnh minh chứng.
                                        </p>
                                    </div>
                                </div>

                                <!-- Stepper Preview -->
                                <div class="p-5 rounded-2xl bg-zinc-950/80 border border-white/[0.07] space-y-4">
                                    <div class="flex items-center justify-between text-[11.5px] font-mono-code">
                                        <span class="text-zinc-400">TIẾN TRÌNH TỰ ĐỘNG KHỞI TẠO</span>
                                        <span class="text-amber-300">07:15:12 AM</span>
                                    </div>
                                    <div class="grid grid-cols-4 gap-2.5 text-center font-mono-code text-[11px]">
                                        <div class="p-2.5 rounded-xl bg-amber-400/15 border border-amber-300/40 text-amber-200 font-semibold">
                                            ✓ 1. Đã tiếp nhận
                                        </div>
                                        <div class="p-2.5 rounded-xl bg-white/[0.03] border border-white/10 text-zinc-500">
                                            2. Phân công
                                        </div>
                                        <div class="p-2.5 rounded-xl bg-white/[0.03] border border-white/10 text-zinc-500">
                                            3. Xử lý
                                        </div>
                                        <div class="p-2.5 rounded-xl bg-white/[0.03] border border-white/10 text-zinc-500">
                                            4. Nghiệm thu
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- SCENE 2: 09:30 AM - MANAGER KANBAN DISPATCH -->
                            <div id="scene-2" class="stage-scene p-7 flex flex-col justify-between">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <span class="font-mono-code text-[11px] text-emerald-400">BAN QUẢN LÝ // KANBAN BOARD</span>
                                        <h3 class="font-display font-bold text-[20px] text-white mt-0.5">Kéo thả phân công kỹ thuật viên tức thì</h3>
                                    </div>
                                    <span class="px-3 py-1 rounded-full bg-emerald-400/15 border border-emerald-400/30 font-mono-code text-[11px] text-emerald-300">
                                        POST /tickets/108/move &rarr; 200 OK
                                    </span>
                                </div>

                                <div class="grid grid-cols-3 gap-3.5 my-4">
                                    <!-- Waiting -->
                                    <div class="p-3.5 rounded-2xl bg-zinc-950/70 border border-white/[0.06] space-y-2.5">
                                        <div class="flex justify-between font-mono-code text-[11px] text-zinc-500">
                                            <span>CHỜ XỬ LÝ</span>
                                            <span>01</span>
                                        </div>
                                        <div class="h-20 rounded-xl border border-dashed border-white/10 flex items-center justify-center text-[11px] font-mono-code text-zinc-600">
                                            Đã kéo thẻ đi &rarr;
                                        </div>
                                    </div>

                                    <!-- Assigned (Highlighted Drop Target) -->
                                    <div class="p-3.5 rounded-2xl bg-emerald-950/35 border-2 border-emerald-400/45 space-y-2.5 shadow-[0_0_30px_-8px_rgba(52,211,153,0.35)]">
                                        <div class="flex justify-between font-mono-code text-[11px] text-emerald-300">
                                            <span>ĐANG XỬ LÝ</span>
                                            <span>02</span>
                                        </div>
                                        <div class="p-3 rounded-xl bg-zinc-900 border border-emerald-400/30 space-y-2">
                                            <div class="flex justify-between items-center text-[10px] font-mono-code">
                                                <span class="text-amber-300">#108 · CĂN 0101</span>
                                                <span class="text-emerald-400">ASSIGNED</span>
                                            </div>
                                            <div class="text-[12.5px] font-bold text-white">Đèn chùm phòng khách nhấp nháy</div>
                                            <div class="pt-1 border-t border-white/10 text-[11px] text-zinc-300">
                                                Phụ trách: <strong>Vũ Hoàng (tech03)</strong>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Resolved -->
                                    <div class="p-3.5 rounded-2xl bg-zinc-950/70 border border-white/[0.06] space-y-2.5">
                                        <div class="flex justify-between font-mono-code text-[11px] text-zinc-500">
                                            <span>ĐÃ ĐÓNG</span>
                                            <span>{{ $metrics['resolved_tickets'] ?? 15 }}</span>
                                        </div>
                                        <div class="p-3 rounded-xl bg-white/[0.02] border border-white/[0.05] text-[11.5px] text-zinc-500">
                                            #104 · Bảo trì thang máy A2 hoàn tất
                                        </div>
                                    </div>
                                </div>

                                <div class="px-4 py-3 rounded-xl bg-emerald-400/10 border border-emerald-400/25 flex items-center justify-between text-[12.5px]">
                                    <span class="text-emerald-200">Thông báo đẩy đã gửi tới bàn việc hiện trường của <strong>tech03</strong></span>
                                    <span class="font-mono-code text-[11px] text-emerald-300">ZERO-F5</span>
                                </div>
                            </div>

                            <!-- SCENE 3: 14:00 PM - TECHNICIAN DUAL METERING -->
                            <div id="scene-3" class="stage-scene p-7 flex flex-col justify-between">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <span class="font-mono-code text-[11px] text-sky-400">HIỆN TRƯỜNG // TÒA A · TẦNG 1</span>
                                        <h3 class="font-display font-bold text-[20px] text-white mt-0.5">Ghi chỉ số Điện (kWh) &amp; Nước (m³) song song</h3>
                                    </div>
                                    <div class="inline-flex p-1 rounded-xl bg-zinc-950 border border-white/10 font-mono-code text-[11px]">
                                        <span class="px-2.5 py-1 rounded-lg bg-emerald-400/15 text-emerald-300">⚡ Điện kWh</span>
                                        <span class="px-2.5 py-1 rounded-lg bg-sky-400/20 text-sky-300 ml-1">💧 Nước m³</span>
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-4 my-4">
                                    <div class="p-4 rounded-2xl bg-zinc-950/85 border border-emerald-400/30 space-y-2.5">
                                        <div class="flex justify-between items-center">
                                            <span class="font-mono-code font-bold text-white text-[14px]">CĂN 0101 · ĐIỆN</span>
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-400/15 text-emerald-300 text-[10.5px] font-mono-code">Hợp lệ</span>
                                        </div>
                                        <div class="text-[12px] text-zinc-400 flex justify-between">
                                            <span>Kỳ trước: 142 kWh</span>
                                            <span class="text-white font-mono-code">Mới: 218 kWh</span>
                                        </div>
                                        <div class="pt-2 border-t border-white/10 flex justify-between font-mono-code text-[12.5px]">
                                            <span class="text-zinc-400">Sản lượng:</span>
                                            <span class="text-emerald-400 font-bold">+76 kWh</span>
                                        </div>
                                    </div>

                                    <div class="p-4 rounded-2xl bg-zinc-950/85 border border-sky-400/35 space-y-2.5">
                                        <div class="flex justify-between items-center">
                                            <span class="font-mono-code font-bold text-white text-[14px]">CĂN 0101 · NƯỚC</span>
                                            <span class="px-2 py-0.5 rounded-full bg-sky-400/15 text-sky-300 text-[10.5px] font-mono-code">Đã ghi</span>
                                        </div>
                                        <div class="text-[12px] text-zinc-400 flex justify-between">
                                            <span>Kỳ trước: 24 m³</span>
                                            <span class="text-white font-mono-code">Mới: 33 m³</span>
                                        </div>
                                        <div class="pt-2 border-t border-white/10 flex justify-between font-mono-code text-[12.5px]">
                                            <span class="text-zinc-400">Sản lượng:</span>
                                            <span class="text-sky-300 font-bold">+9 m³</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="rounded-2xl overflow-hidden border border-white/10 h-[125px] relative">
                                    <img src="{{ asset('images/hallway-maintenance.jpg') }}" alt="Kỹ thuật viên kiểm tra tầng" class="w-full h-full object-cover" />
                                    <div class="absolute inset-0 bg-gradient-to-r from-zinc-950/90 via-zinc-950/60 to-transparent flex items-center p-5">
                                        <div>
                                            <div class="font-mono-code text-[10.5px] text-sky-300">NGHIỆM THU #108 HOÀN TẤT</div>
                                            <div class="text-[14px] font-bold text-white mt-0.5">"Đã thay chấn lưu LED mới cho đèn phòng khách Căn 0101"</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- SCENE 4: 19:45 PM - EVENING BILLING & PEACE OF MIND -->
                            <div id="scene-4" class="stage-scene p-7 flex flex-col justify-between">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <span class="font-mono-code text-[11px] text-purple-300">TỔNG KẾT KỲ // MINH BẠCH TÀI CHÍNH</span>
                                        <h3 class="font-display font-bold text-[20px] text-white mt-0.5">Phiếu báo phí đối soát tự động &amp; QR Pay</h3>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-full bg-emerald-400/15 text-emerald-300 font-mono-code text-[11px]">
                                        VERIFIED LEDGER
                                    </span>
                                </div>

                                <div class="grid grid-cols-12 gap-4 my-4 items-center">
                                    <div class="col-span-8 p-4 rounded-2xl bg-zinc-950/85 border border-white/10 space-y-2.5 text-[12.5px]">
                                        <div class="flex justify-between py-1 border-b border-white/[0.06]">
                                            <span class="text-zinc-400">Phí quản lý căn hộ 0101</span>
                                            <span class="font-mono-code text-white">479.500 đ</span>
                                        </div>
                                        <div class="flex justify-between py-1 border-b border-white/[0.06]">
                                            <span class="text-zinc-400">Tiền điện (+76 kWh)</span>
                                            <span class="font-mono-code text-white">266.000 đ</span>
                                        </div>
                                        <div class="flex justify-between py-1 border-b border-white/[0.06]">
                                            <span class="text-zinc-400">Tiền nước sạch (+9 m³)</span>
                                            <span class="font-mono-code text-white">97.000 đ</span>
                                        </div>
                                        <div class="flex justify-between pt-1.5 text-[15px] font-bold">
                                            <span class="text-white">Tổng thanh toán</span>
                                            <span class="font-mono-code text-emerald-300">842.500 đ</span>
                                        </div>
                                    </div>

                                    <div class="col-span-4 p-4 rounded-2xl bg-white text-zinc-950 flex flex-col items-center justify-center text-center">
                                        <img src="{{ asset('images/qr-pay.svg') }}" alt="Mã QR Thanh toán" class="w-24 h-24 object-contain" />
                                        <span class="mt-2 font-mono-code text-[10px] font-bold uppercase tracking-wider text-zinc-700">Quét QR Thanh toán</span>
                                    </div>
                                </div>

                                <div class="p-4 rounded-2xl bg-purple-500/10 border border-purple-300/20 flex items-center justify-between">
                                    <div class="text-[13px] text-zinc-200">
                                        Cả 3 vai trò — <strong>Cư dân, Kỹ thuật, Quản lý</strong> — khép lại một ngày không giấy tờ.
                                    </div>
                                    <a href="{{ route('login') }}" class="shrink-0 px-4 py-2 rounded-xl bg-white text-zinc-950 font-bold text-[12px] hover:bg-emerald-300 transition-colors">
                                        Trải nghiệm ngay &rarr;
                                    </a>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <!-- ========================================================= -->
    <!-- EPILOGUE: STEP INTO YOUR CHARACTER (ROLE LOGIN DISPATCH)  -->
    <!-- ========================================================= -->
    <section id="epilogue" class="relative z-10 py-24 px-4 sm:px-6 lg:px-8 border-t border-white/[0.08]">
        <div class="max-w-6xl mx-auto">
            <div class="max-w-2xl mb-14 space-y-3">
                <div class="font-mono-code text-[11.5px] text-emerald-400 uppercase tracking-[0.2em]">
                    CHƯƠNG KẾT // BẠN LÀ AI TRONG CÂU CHUYỆN HÔM NAY?
                </div>
                <h2 class="font-display font-extrabold text-[32px] sm:text-[46px] text-white tracking-tight leading-[1.1]">
                    Bước vào không gian làm việc
                    <span class="font-editorial italic font-semibold text-emerald-300 text-[38px] sm:text-[52px]">của riêng bạn.</span>
                </h2>
                <p class="text-[15.5px] text-zinc-400">
                    Chọn nhân vật để chuyển thẳng tới cổng đăng nhập với tên tài khoản mẫu được điền sẵn (mật khẩu chung: <code class="px-2 py-0.5 rounded bg-white/10 text-emerald-300 font-mono-code text-[13px]">password123</code>).
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Character 1: Manager -->
                <a href="{{ route('login', ['role_hint' => 'manager']) }}" class="persona-card group rounded-[26px] p-7 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between font-mono-code text-[11px] mb-6">
                            <span class="px-2.5 py-1 rounded-full bg-emerald-400/15 text-emerald-300 border border-emerald-400/30">NHÂN VẬT 01</span>
                            <span class="text-zinc-500">user: manager</span>
                        </div>
                        <h3 class="font-display font-bold text-[23px] text-white group-hover:text-emerald-300 transition-colors">
                            Người Điều Hành Tòa Nhà
                        </h3>
                        <p class="text-[13px] font-mono-code text-emerald-400/80 mt-1">Ban quản lý &amp; Hỗ trợ (MANAGER / SUPPORT)</p>
                        <p class="mt-4 text-[14px] text-zinc-400 leading-relaxed">
                            Kiểm soát toàn cảnh 2 tòa tháp, cấu trúc tầng - căn hộ, sổ cái hóa đơn, biểu phí và điều phối bảng Kanban sự cố.
                        </p>
                    </div>
                    <div class="mt-8 pt-5 border-t border-white/[0.08] flex items-center justify-between text-[13.5px] font-semibold text-white">
                        <span>Đăng nhập vai trò Quản lý</span>
                        <span class="w-9 h-9 rounded-full bg-white/8 group-hover:bg-emerald-400 group-hover:text-zinc-950 flex items-center justify-center transition-all">&rarr;</span>
                    </div>
                </a>

                <!-- Character 2: Resident -->
                <a href="{{ route('login', ['role_hint' => 'resident']) }}" class="persona-card group rounded-[26px] p-7 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between font-mono-code text-[11px] mb-6">
                            <span class="px-2.5 py-1 rounded-full bg-amber-400/15 text-amber-200 border border-amber-300/30">NHÂN VẬT 02</span>
                            <span class="text-zinc-500">user: resident</span>
                        </div>
                        <h3 class="font-display font-bold text-[23px] text-white group-hover:text-amber-200 transition-colors">
                            Chủ Nhân Căn Hộ
                        </h3>
                        <p class="text-[13px] font-mono-code text-amber-300/80 mt-1">Cổng cư dân trực tuyến (RESIDENT)</p>
                        <p class="mt-4 text-[14px] text-zinc-400 leading-relaxed">
                            Tra cứu chi tiết thông báo phí hàng tháng, quét QR thanh toán, gửi yêu cầu sửa chữa và theo dõi phản hồi từ BQL.
                        </p>
                    </div>
                    <div class="mt-8 pt-5 border-t border-white/[0.08] flex items-center justify-between text-[13.5px] font-semibold text-white">
                        <span>Đăng nhập Cổng cư dân</span>
                        <span class="w-9 h-9 rounded-full bg-white/8 group-hover:bg-amber-300 group-hover:text-zinc-950 flex items-center justify-center transition-all">&rarr;</span>
                    </div>
                </a>

                <!-- Character 3: Technician -->
                <a href="{{ route('login', ['role_hint' => 'tech']) }}" class="persona-card group rounded-[26px] p-7 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between font-mono-code text-[11px] mb-6">
                            <span class="px-2.5 py-1 rounded-full bg-sky-400/15 text-sky-300 border border-sky-400/30">NHÂN VẬT 03</span>
                            <span class="text-zinc-500">user: tech</span>
                        </div>
                        <h3 class="font-display font-bold text-[23px] text-white group-hover:text-sky-300 transition-colors">
                            Kỹ Sư Hiện Trường
                        </h3>
                        <p class="text-[13px] font-mono-code text-sky-400/80 mt-1">Cổng kỹ thuật viên (TECHNICIAN)</p>
                        <p class="mt-4 text-[14px] text-zinc-400 leading-relaxed">
                            Nhận nhiệm vụ bảo trì tại hiện trường, báo cáo nghiệm thu bằng hình ảnh và ghi đồng hồ Điện (kWh) &amp; Nước (m³).
                        </p>
                    </div>
                    <div class="mt-8 pt-5 border-t border-white/[0.08] flex items-center justify-between text-[13.5px] font-semibold text-white">
                        <span>Đăng nhập Cổng kỹ thuật</span>
                        <span class="w-9 h-9 rounded-full bg-white/8 group-hover:bg-sky-400 group-hover:text-zinc-950 flex items-center justify-center transition-all">&rarr;</span>
                    </div>
                </a>
            </div>
        </div>
    </section>

    <!-- ========================================================= -->
    <!-- EDITORIAL FOOTER                                          -->
    <!-- ========================================================= -->
    <footer class="relative z-10 border-t border-white/[0.08] py-10 px-4 sm:px-6 lg:px-8 bg-black/40">
        <div class="max-w-6xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-4 text-[12.5px] text-zinc-500">
            <div class="flex items-center gap-3">
                <span class="font-display font-bold text-white">GGMB Residence</span>
                <span>·</span>
                <span class="font-mono-code text-[11.5px]">A 24-HOUR LIVING OPERATING STORY &copy; {{ date('Y') }}</span>
            </div>
            <div class="flex items-center gap-6">
                <a href="#chap-1" class="hover:text-zinc-200 transition-colors">Đọc lại từ đầu</a>
                <a href="#epilogue" class="hover:text-zinc-200 transition-colors">Chọn nhân vật</a>
                <a href="{{ route('login') }}" class="text-emerald-400 hover:text-emerald-300 font-semibold transition-colors">
                    Đăng nhập hệ thống &rarr;
                </a>
            </div>
        </div>
    </footer>

    <!-- ========================================================= -->
    <!-- SCROLLYTELLING DIRECTOR SCRIPT                            -->
    <!-- ========================================================= -->
    <script>
        (function() {
            const chapterMeta = {
                1: {
                    time: '07:15 AM',
                    navClock: 'CHƯƠNG I · 07:15 AM',
                    location: 'CỔNG CƯ DÂN // CĂN HỘ 0101',
                    badgeClass: 'px-2.5 py-1 rounded-md bg-amber-400/15 text-amber-300 font-mono-code text-[11.5px] font-semibold',
                    glow: 'radial-gradient(circle, rgba(251,191,36,0.34) 0%, transparent 70%)'
                },
                2: {
                    time: '09:30 AM',
                    navClock: 'CHƯƠNG II · 09:30 AM',
                    location: 'PHÒNG ĐIỀU HÀNH // KANBAN DISPATCH',
                    badgeClass: 'px-2.5 py-1 rounded-md bg-emerald-400/15 text-emerald-300 font-mono-code text-[11.5px] font-semibold',
                    glow: 'radial-gradient(circle, rgba(52,211,153,0.34) 0%, transparent 70%)'
                },
                3: {
                    time: '14:00 PM',
                    navClock: 'CHƯƠNG III · 14:00 PM',
                    location: 'HIỆN TRƯỜNG TẦNG 1 // GHI ĐIỆN & NƯỚC',
                    badgeClass: 'px-2.5 py-1 rounded-md bg-sky-400/15 text-sky-300 font-mono-code text-[11.5px] font-semibold',
                    glow: 'radial-gradient(circle, rgba(56,189,248,0.34) 0%, transparent 70%)'
                },
                4: {
                    time: '19:45 PM',
                    navClock: 'CHƯƠNG IV · 19:45 PM',
                    location: 'TỔNG KẾT KỲ // ĐỐI SOÁT HÓA ĐƠN',
                    badgeClass: 'px-2.5 py-1 rounded-md bg-purple-400/15 text-purple-300 font-mono-code text-[11.5px] font-semibold',
                    glow: 'radial-gradient(circle, rgba(192,132,252,0.32) 0%, transparent 70%)'
                }
            };

            const chapters = document.querySelectorAll('.story-chapter');
            const scenes = document.querySelectorAll('.stage-scene');
            const navPills = document.querySelectorAll('.chap-pill');
            const timeBadge = document.getElementById('stageTimeBadge');
            const locationLabel = document.getElementById('stageLocationLabel');
            const ambientGlow = document.getElementById('stageAmbientGlow');
            const navClock = document.getElementById('navClockIndicator');
            const progressBar = document.getElementById('storyProgressBar');

            function activateChapter(num) {
                const meta = chapterMeta[num];
                if (!meta) return;

                chapters.forEach(ch => {
                    ch.classList.toggle('is-active', ch.dataset.chapter === String(num));
                });

                scenes.forEach(sc => {
                    sc.classList.toggle('is-active', sc.id === 'scene-' + num);
                });

                navPills.forEach(pill => {
                    const active = pill.dataset.navChap === String(num);
                    pill.classList.toggle('bg-white/12', active);
                    pill.classList.toggle('text-white', active);
                });

                if (timeBadge) {
                    timeBadge.textContent = meta.time;
                    timeBadge.className = meta.badgeClass;
                }
                if (locationLabel) locationLabel.textContent = meta.location;
                if (ambientGlow) ambientGlow.style.background = meta.glow;
                if (navClock) navClock.textContent = meta.navClock;
            }

            // IntersectionObserver for smooth scroll-driven chapter switching (Zero scrolljacking)
            const chapterObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        activateChapter(entry.target.dataset.chapter);
                    }
                });
            }, {
                rootMargin: '-35% 0px -35% 0px',
                threshold: 0.05
            });

            chapters.forEach(ch => chapterObserver.observe(ch));

            // Top Reading Progress Thread
            window.addEventListener('scroll', () => {
                if (!progressBar) return;
                const docHeight = document.documentElement.scrollHeight - window.innerHeight;
                const progress = docHeight > 0 ? Math.min(1, Math.max(0, window.scrollY / docHeight)) : 0;
                progressBar.style.transform = `scaleX(${progress})`;
            }, { passive: true });
        })();
    </script>
</body>
</html>
