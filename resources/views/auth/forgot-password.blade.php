<!DOCTYPE html>
<html lang="vi" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Quên mật khẩu · GGMB</title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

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
        @keyframes loginFadeUp {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes loginCardPop {
            from { opacity: 0; transform: scale(0.96) translateY(12px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }
        .login-hero-enter {
            animation: loginFadeUp 0.55s cubic-bezier(0.16, 1, 0.3, 1) both;
        }
        .login-card-enter {
            animation: loginCardPop 0.5s cubic-bezier(0.16, 1, 0.3, 1) 0.08s both;
        }
    </style>
</head>
<body class="min-h-screen relative flex flex-col justify-between overflow-x-hidden antialiased bg-slate-900 bg-cover bg-center bg-no-repeat selection:bg-blue-500 selection:text-white"
      style="background-image: url('{{ asset('images/backgroundlogin.png') }}');">

    <!-- Subtle Blue Overlay -->
    <div class="absolute inset-0 bg-gradient-to-r from-blue-950/55 via-sky-950/30 to-transparent pointer-events-none"></div>

    <!-- Top Left Branding -->
    <header class="relative z-20 w-full px-6 lg:px-12 pt-6 lg:pt-8 flex items-center justify-between">
        <a href="{{ route('login') }}" class="flex items-center gap-3 select-none group">
            <div class="w-10 h-10 flex items-center justify-center transition-transform duration-200 group-hover:scale-105">
                <svg class="w-10 h-10 drop-shadow-sm" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M10 33V18C10 13.5 13.5 11.5 16.5 14L24 21.5L31.5 14C34.5 11.5 38 13.5 38 18V33" stroke="url(#m_logo_gradient_fp)" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
                    <defs>
                        <linearGradient id="m_logo_gradient_fp" x1="10" y1="12" x2="38" y2="33" gradientUnits="userSpaceOnUse">
                            <stop stop-color="#00D2FF"/>
                            <stop offset="0.5" stop-color="#0066FF"/>
                            <stop offset="1" stop-color="#0040E0"/>
                        </linearGradient>
                    </defs>
                </svg>
            </div>
            <div>
                <div class="text-[20px] font-black text-white tracking-tight leading-none drop-shadow-xs">GGMB</div>
                <div class="text-[10px] font-semibold text-white/80 tracking-wider uppercase mt-0.5">Management System</div>
            </div>
        </a>
    </header>

    <!-- Main Section: 2 Columns Layout -->
    <main class="relative z-10 flex-1 flex items-center justify-center px-6 lg:px-16 py-8">
        <div class="w-full max-w-[1240px] grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-8 items-center">

            <!-- Left Side: Recovery Info -->
            <div class="lg:col-span-7 flex flex-col justify-between py-4 text-white login-hero-enter">
                <div class="space-y-3">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 backdrop-blur-md border border-white/25 text-[12px] font-semibold text-white/95 w-fit">
                        <span class="w-2 h-2 rounded-full bg-sky-300"></span>
                        <span>Khôi phục quyền truy cập tài khoản</span>
                    </div>
                    <h1 class="text-[40px] sm:text-[54px] font-black text-white tracking-tight leading-[1.08] drop-shadow-md">
                        Quên mật khẩu?
                    </h1>
                    <p class="text-[14px] sm:text-[15px] text-white/90 font-normal max-w-[500px] leading-relaxed drop-shadow-xs">
                        Chọn nhận mã xác thực 6 chữ số qua <strong class="font-semibold text-white">Email</strong> hoặc <strong class="font-semibold text-white">Số điện thoại</strong> đã liên kết với tài khoản cư dân hoặc nhân sự GGMB của bạn.
                    </p>
                    <div class="w-16 h-1 bg-white/80 rounded-full mt-4 shadow-sm"></div>
                </div>

                <!-- Step Indicator -->
                <div class="flex items-center gap-4 pt-10 text-[13px] text-white/90">
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded-full bg-white text-[#0B2545] font-bold flex items-center justify-center text-xs shadow-sm">1</span>
                        <span class="font-semibold">Nhập Email / SĐT</span>
                    </div>
                    <div class="w-8 h-[2px] bg-white/40 rounded-full"></div>
                    <div class="flex items-center gap-2 opacity-70">
                        <span class="w-7 h-7 rounded-full bg-white/20 border border-white/40 text-white font-bold flex items-center justify-center text-xs">2</span>
                        <span>Xác nhận OTP & Đổi mật khẩu</span>
                    </div>
                </div>
            </div>

            <!-- Right Side: White Card -->
            <div class="lg:col-span-5 w-full flex justify-center lg:justify-end login-card-enter">
                <div class="relative w-full max-w-[450px] bg-white/95 backdrop-blur-md rounded-[28px] shadow-2xl p-7 sm:p-9 border border-white/50 overflow-hidden">

                    <div class="absolute -top-10 -right-10 w-32 h-32 bg-blue-100/50 rounded-full blur-xl pointer-events-none"></div>

                    <div class="relative z-10 mb-6">
                        <div class="flex items-center justify-between mb-4">
                            <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-[12.5px] font-semibold text-[#4B5563] hover:text-[#2563EB] transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                <span>Quay lại đăng nhập</span>
                            </a>
                            <span class="text-[11px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-[#EFF6FF] text-[#2563EB]">Bước 1 / 2</span>
                        </div>
                        <h2 class="text-[22px] font-bold text-[#111827] tracking-tight">Khôi phục mật khẩu</h2>
                        <p class="text-[13px] text-[#6B7280] mt-1">Chọn kênh nhận mã xác thực đã liên kết với tài khoản.</p>
                    </div>

                    @if ($errors->any())
                        <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-600 text-[12.5px] rounded-[10px] font-medium">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form action="{{ route('password.send') }}" method="POST" class="space-y-5 relative z-10" id="forgotPasswordForm">
                        @csrf
                        <input type="hidden" name="channel" id="channelInput" value="{{ old('channel', 'email') }}">

                        <!-- Segmented Channel Selector: Email vs Số điện thoại -->
                        <div class="grid grid-cols-2 gap-1.5 p-1 bg-[#F3F4F6] rounded-[12px] border border-[#E5E7EB]">
                            <button
                                type="button"
                                onclick="switchChannel('email')"
                                id="tab-email"
                                class="py-2 px-3 rounded-[9px] text-[13px] font-semibold transition-all flex items-center justify-center gap-1.5 cursor-pointer"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                <span>Email liên kết</span>
                            </button>
                            <button
                                type="button"
                                onclick="switchChannel('phone')"
                                id="tab-phone"
                                class="py-2 px-3 rounded-[9px] text-[13px] font-semibold transition-all flex items-center justify-center gap-1.5 cursor-pointer"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                <span>Số điện thoại</span>
                            </button>
                        </div>

                        <!-- Input Field -->
                        <div class="space-y-1.5">
                            <label for="identifier" id="identifierLabel" class="flex items-center gap-1.5 text-[12.5px] font-semibold text-[#374151]">
                                <span>Địa chỉ Email liên kết</span>
                            </label>
                            <input
                                type="email"
                                id="identifier"
                                name="identifier"
                                value="{{ old('identifier') }}"
                                required
                                autofocus
                                placeholder="nguyenan123@gmail.com"
                                class="w-full h-[46px] px-3.5 bg-[#F9FAFB] border border-[#E5E7EB] rounded-[10px] text-[13.5px] text-[#111827] placeholder:text-[#9CA3AF] focus:bg-white focus:outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20 transition-all"
                            >
                            <p class="text-[11.5px] text-[#6B7280]" id="identifierHint">
                                Hệ thống sẽ gửi mã xác nhận gồm 6 chữ số (hiệu lực 10 phút).
                            </p>
                        </div>

                        <!-- Submit Button -->
                        <div class="pt-1">
                            <button
                                type="submit"
                                class="w-full h-[46px] bg-[#007BFF] hover:bg-[#0069D9] active:scale-[0.99] text-white font-semibold rounded-[12px] flex items-center justify-center gap-2 shadow-md shadow-blue-500/25 transition-all cursor-pointer text-[14px]"
                            >
                                <span>Gửi mã xác nhận</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                                </svg>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <script>
        function switchChannel(channel) {
            const channelInput = document.getElementById('channelInput');
            const tabEmail = document.getElementById('tab-email');
            const tabPhone = document.getElementById('tab-phone');
            const identifierInput = document.getElementById('identifier');
            const identifierLabel = document.getElementById('identifierLabel');

            channelInput.value = channel;

            const activeCls = 'py-2 px-3 rounded-[9px] text-[13px] font-semibold transition-all flex items-center justify-center gap-1.5 cursor-pointer bg-white text-[#2563EB] shadow-xs';
            const inactiveCls = 'py-2 px-3 rounded-[9px] text-[13px] font-medium transition-all flex items-center justify-center gap-1.5 cursor-pointer text-[#6B7280] hover:text-[#111827]';

            if (channel === 'phone') {
                tabPhone.className = activeCls;
                tabEmail.className = inactiveCls;
                identifierInput.type = 'tel';
                identifierInput.placeholder = '0910000010';
                identifierLabel.innerHTML = '<span>Số điện thoại liên kết</span>';
            } else {
                tabEmail.className = activeCls;
                tabPhone.className = inactiveCls;
                identifierInput.type = 'email';
                identifierInput.placeholder = 'nguyenan123@gmail.com';
                identifierLabel.innerHTML = '<span>Địa chỉ Email liên kết</span>';
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            switchChannel(@json(old('channel', 'email')));
        });
    </script>
</body>
</html>
