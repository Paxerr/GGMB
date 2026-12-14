<!DOCTYPE html>
<html lang="vi" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Đặt lại mật khẩu · GGMB</title>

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

    <div class="absolute inset-0 bg-gradient-to-r from-blue-950/55 via-sky-950/30 to-transparent pointer-events-none"></div>

    <!-- Top Left Branding -->
    <header class="relative z-20 w-full px-6 lg:px-12 pt-6 lg:pt-8 flex items-center justify-between">
        <a href="{{ route('login') }}" class="flex items-center gap-3 select-none group">
            <div class="w-10 h-10 flex items-center justify-center transition-transform duration-200 group-hover:scale-105">
                <svg class="w-10 h-10 drop-shadow-sm" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M10 33V18C10 13.5 13.5 11.5 16.5 14L24 21.5L31.5 14C34.5 11.5 38 13.5 38 18V33" stroke="url(#m_logo_gradient_rp)" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
                    <defs>
                        <linearGradient id="m_logo_gradient_rp" x1="10" y1="12" x2="38" y2="33" gradientUnits="userSpaceOnUse">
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

            <!-- Left Side -->
            <div class="lg:col-span-7 flex flex-col justify-between py-4 text-white login-hero-enter">
                <div class="space-y-3">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 backdrop-blur-md border border-white/25 text-[12px] font-semibold text-white/95 w-fit">
                        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                        <span>Xác thực mã bảo mật 6 chữ số</span>
                    </div>
                    <h1 class="text-[40px] sm:text-[54px] font-black text-white tracking-tight leading-[1.08] drop-shadow-md">
                        Đặt lại mật khẩu
                    </h1>
                    <p class="text-[14px] sm:text-[15px] text-white/90 font-normal max-w-[500px] leading-relaxed drop-shadow-xs">
                        Mã xác nhận đã được gửi về {{ ($channel ?? 'email') === 'phone' ? 'số điện thoại' : 'địa chỉ Email' }} <strong class="font-mono text-white">{{ $maskedTarget }}</strong>. Vui lòng nhập mã và thiết lập mật khẩu mới.
                    </p>
                    <div class="w-16 h-1 bg-white/80 rounded-full mt-4 shadow-sm"></div>
                </div>

                <!-- Step Indicator -->
                <div class="flex items-center gap-4 pt-10 text-[13px] text-white/90">
                    <div class="flex items-center gap-2 opacity-80">
                        <span class="w-7 h-7 rounded-full bg-emerald-400 text-[#0B2545] font-bold flex items-center justify-center text-xs">✓</span>
                        <span>Nhập Email / SĐT</span>
                    </div>
                    <div class="w-8 h-[2px] bg-white/70 rounded-full"></div>
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded-full bg-white text-[#0B2545] font-bold flex items-center justify-center text-xs shadow-sm">2</span>
                        <span class="font-semibold">Xác nhận OTP & Đổi mật khẩu</span>
                    </div>
                </div>
            </div>

            <!-- Right Side: White Card -->
            <div class="lg:col-span-5 w-full flex justify-center lg:justify-end login-card-enter">
                <div class="relative w-full max-w-[460px] bg-white/95 backdrop-blur-md rounded-[28px] shadow-2xl p-7 sm:p-9 border border-white/50 overflow-hidden">

                    <div class="absolute -top-10 -right-10 w-32 h-32 bg-blue-100/50 rounded-full blur-xl pointer-events-none"></div>

                    <div class="relative z-10 mb-5">
                        <div class="flex items-center justify-between mb-3">
                            <a href="{{ route('password.request') }}" class="inline-flex items-center gap-1.5 text-[12.5px] font-semibold text-[#4B5563] hover:text-[#2563EB] transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                <span>Đổi Email / SĐT</span>
                            </a>
                            <span class="text-[11px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-[#EFF6FF] text-[#2563EB]">Bước 2 / 2</span>
                        </div>
                        <h2 class="text-[22px] font-bold text-[#111827] tracking-tight">Nhập mã & mật khẩu mới</h2>
                        <p class="text-[12.5px] text-[#6B7280] mt-1">
                            Đã gửi tới: <strong class="font-mono text-[#111827]">{{ $maskedTarget }}</strong>
                        </p>
                    </div>

                    @if (session('status'))
                        <div class="mb-4 p-3 bg-blue-50 border border-blue-200 text-blue-700 text-[12.5px] rounded-[10px] font-medium">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if (! app()->isProduction() && session('demo_otp'))
                        <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-[12.5px] rounded-[10px] flex items-center justify-between">
                            <span>Mã OTP thử nghiệm:</span>
                            <strong class="font-mono text-[15px] tracking-widest">{{ session('demo_otp') }}</strong>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-600 text-[12.5px] rounded-[10px] font-medium">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form action="{{ route('password.update') }}" method="POST" class="space-y-4 relative z-10" id="resetPasswordForm">
                        @csrf
                        <input type="hidden" name="otp" id="otpHiddenInput" value="{{ old('otp') }}">

                        <!-- 6-digit OTP Boxes -->
                        <div class="space-y-1.5">
                            <label class="block text-[12.5px] font-semibold text-[#374151]">
                                Mã xác nhận (6 chữ số)
                            </label>
                            <div class="grid grid-cols-6 gap-2" id="otpBoxes">
                                @for ($i = 0; $i < 6; $i++)
                                    <input
                                        type="text"
                                        inputmode="numeric"
                                        maxlength="1"
                                        autocomplete="one-time-code"
                                        class="otp-digit h-[48px] text-center font-mono text-[18px] font-bold text-[#111827] bg-[#F9FAFB] border border-[#E5E7EB] rounded-[10px] focus:bg-white focus:outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20 transition-all"
                                        data-index="{{ $i }}"
                                    >
                                @endfor
                            </div>
                        </div>

                        <!-- Mật khẩu mới -->
                        <div class="space-y-1.5">
                            <label for="new_password" class="block text-[12.5px] font-semibold text-[#374151]">
                                Mật khẩu mới (tối thiểu 6 ký tự)
                            </label>
                            <input
                                type="password"
                                id="new_password"
                                name="password"
                                required
                                autocomplete="new-password"
                                placeholder="••••••••••••"
                                class="w-full h-[44px] px-3.5 bg-[#F9FAFB] border border-[#E5E7EB] rounded-[10px] text-[13.5px] text-[#111827] placeholder:text-[#9CA3AF] focus:bg-white focus:outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20 transition-all"
                            >
                        </div>

                        <!-- Xác nhận mật khẩu mới -->
                        <div class="space-y-1.5">
                            <label for="password_confirmation" class="block text-[12.5px] font-semibold text-[#374151]">
                                Xác nhận mật khẩu mới
                            </label>
                            <input
                                type="password"
                                id="password_confirmation"
                                name="password_confirmation"
                                required
                                autocomplete="new-password"
                                placeholder="••••••••••••"
                                class="w-full h-[44px] px-3.5 bg-[#F9FAFB] border border-[#E5E7EB] rounded-[10px] text-[13.5px] text-[#111827] placeholder:text-[#9CA3AF] focus:bg-white focus:outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20 transition-all"
                            >
                        </div>

                        <!-- Submit Button -->
                        <div class="pt-1">
                            <button
                                type="submit"
                                class="w-full h-[46px] bg-[#007BFF] hover:bg-[#0069D9] active:scale-[0.99] text-white font-semibold rounded-[12px] flex items-center justify-center gap-2 shadow-md shadow-blue-500/25 transition-all cursor-pointer text-[14px]"
                            >
                                <span>Xác nhận đặt lại mật khẩu</span>
                            </button>
                        </div>
                    </form>

                    <!-- Resend Code Form -->
                    <form action="{{ route('password.send') }}" method="POST" class="mt-4 pt-3.5 border-t border-[#F3F4F6] flex items-center justify-between text-[12.5px] relative z-10">
                        @csrf
                        <input type="hidden" name="channel" value="{{ $channel ?? 'email' }}">
                        <input type="hidden" name="identifier" value="{{ $identifier ?? '' }}">
                        <span class="text-[#6B7280]">Chưa nhận được mã?</span>
                        <button type="submit" class="font-semibold text-[#2563EB] hover:underline cursor-pointer">
                            Gửi lại mã xác nhận
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <script>
        (function() {
            const digits = Array.from(document.querySelectorAll('.otp-digit'));
            const hiddenInput = document.getElementById('otpHiddenInput');

            function syncOtp() {
                if (hiddenInput) {
                    hiddenInput.value = digits.map(d => d.value.trim()).join('');
                }
            }

            // Pre-fill if old('otp') exists
            const initialOtp = (hiddenInput?.value || '').replace(/\D/g, '').slice(0, 6);
            if (initialOtp.length > 0) {
                initialOtp.split('').forEach((ch, idx) => {
                    if (digits[idx]) digits[idx].value = ch;
                });
            }

            digits.forEach((input, idx) => {
                input.addEventListener('input', (e) => {
                    const val = e.target.value.replace(/\D/g, '');
                    e.target.value = val ? val[0] : '';
                    syncOtp();
                    if (val && idx < digits.length - 1) {
                        digits[idx + 1].focus();
                    }
                });

                input.addEventListener('keydown', (e) => {
                    if (e.key === 'Backspace' && !e.target.value && idx > 0) {
                        digits[idx - 1].focus();
                        digits[idx - 1].value = '';
                        syncOtp();
                    }
                });

                input.addEventListener('paste', (e) => {
                    e.preventDefault();
                    const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
                    pasted.split('').forEach((ch, i) => {
                        if (digits[i]) digits[i].value = ch;
                    });
                    syncOtp();
                    const nextIdx = Math.min(pasted.length, digits.length - 1);
                    if (digits[nextIdx]) digits[nextIdx].focus();
                });
            });

            if (digits[0] && !initialOtp) {
                digits[0].focus();
            }
        })();
    </script>
</body>
</html>
