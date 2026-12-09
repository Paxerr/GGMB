@php
    $user = auth()->user();
    $roleCode = strtoupper((string) ($user->Role ?? 'GUEST'));

    $roleName = match ($roleCode) {
        'ADMIN' => 'Quản trị viên hệ thống',
        'MANAGER' => 'Ban quản lý',
        'SUPPORT' => 'Nhân viên hỗ trợ',
        'TECHNICIAN' => 'Nhân viên kỹ thuật',
        'RESIDENT' => 'Cư dân tòa nhà',
        default => 'Khách',
    };

    $homeRoute = match ($roleCode) {
        'RESIDENT' => route('portal.dashboard'),
        'TECHNICIAN' => route('tech.dashboard'),
        'MANAGER', 'SUPPORT', 'ADMIN' => route('dashboard'),
        default => route('login'),
    };

    $homeLabel = match ($roleCode) {
        'RESIDENT' => 'Về Cổng cư dân',
        'TECHNICIAN' => 'Về Cổng kỹ thuật',
        'MANAGER', 'SUPPORT', 'ADMIN' => 'Về Trang tổng quan',
        default => 'Đi tới Đăng nhập',
    };

    $errorMessage = isset($exception) && $exception->getMessage()
        ? $exception->getMessage()
        : 'Tài khoản của bạn không được cấp quyền truy cập vào khu vực hoặc chức năng này.';
@endphp
<!DOCTYPE html>
<html lang="vi" class="h-full bg-[#f8faf8]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 · Không có quyền truy cập · GGMB</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif

    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
    </style>
</head>
<body class="min-h-full bg-[#f8faf8] text-[#374151] antialiased flex flex-col items-center justify-center p-4 sm:p-6">
    <!-- Top Brand Header -->
    <div class="mb-6 flex items-center gap-2.5 select-none">
        <svg class="w-9 h-9 drop-shadow-xs" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M10 33V18C10 13.5 13.5 11.5 16.5 14L24 21.5L31.5 14C34.5 11.5 38 13.5 38 18V33" stroke="url(#err403_logo_grad)" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
            <defs>
                <linearGradient id="err403_logo_grad" x1="10" y1="12" x2="38" y2="33" gradientUnits="userSpaceOnUse">
                    <stop stop-color="#00D2FF"/>
                    <stop offset="0.5" stop-color="#0066FF"/>
                    <stop offset="1" stop-color="#0040E0"/>
                </linearGradient>
            </defs>
        </svg>
        <div>
            <div class="text-[18px] font-bold text-[#0e4d3c] leading-none tracking-tight">GGMB Residence</div>
            <div class="text-[11px] font-medium text-[#6b7280] mt-0.5">Hệ thống quản lý vận hành chung cư</div>
        </div>
    </div>

    <!-- Main Forbidden Card -->
    <div class="w-full max-w-[520px] bg-white border border-[#e5e7eb] rounded-[20px] shadow-[0_18px_40px_-12px_rgba(0,0,0,0.08)] overflow-hidden">
        <!-- Accent Top Strip -->
        <div class="h-1.5 w-full bg-gradient-to-r from-rose-500 via-amber-500 to-[#0e4d3c]"></div>

        <div class="p-6 sm:p-8 text-center">
            <!-- Shield Lock Icon -->
            <div class="mx-auto w-16 h-16 rounded-2xl bg-rose-50 border border-rose-100 flex items-center justify-center text-rose-600 mb-5 shadow-2xs">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
            </div>

            <!-- Status Badge -->
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-rose-50 border border-rose-200 text-rose-700 text-[11.5px] font-bold tracking-wide uppercase">
                Mã lỗi 403 · Truy cập bị hạn chế
            </span>

            <!-- Heading -->
            <h1 class="mt-3.5 text-[22px] sm:text-[24px] font-bold text-[#111827] tracking-tight">
                Không có quyền truy cập
            </h1>

            <!-- Description -->
            <p class="mt-2 text-[13.5px] leading-relaxed text-[#6b7280]">
                {{ $errorMessage }}
            </p>

            <!-- Current User Role Box -->
            @if ($user)
                <div class="mt-6 p-4 bg-[#f8faf8] border border-[#e5e7eb] rounded-[14px] text-left flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-full bg-[#e4efe9] text-[#0e4d3c] font-bold text-[14px] flex items-center justify-center shrink-0">
                            {{ strtoupper(substr($user->FullName ?? $user->UserName ?? 'U', 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <div class="text-[13.5px] font-semibold text-[#111827] truncate">
                                {{ $user->FullName ?? $user->UserName }}
                            </div>
                            <div class="text-[12px] text-[#6b7280] truncate">
                                Tài khoản: <span class="font-mono text-[#374151]">{{ $user->UserName }}</span>
                            </div>
                        </div>
                    </div>
                    <span class="shrink-0 px-2.5 py-1 rounded-[8px] bg-[#e4efe9] text-[#0e4d3c] text-[11.5px] font-semibold">
                        {{ $roleName }}
                    </span>
                </div>
            @endif

            <!-- Guidance Alert -->
            <div class="mt-4 p-3.5 bg-amber-50/80 border border-amber-200/80 rounded-[12px] text-left flex items-start gap-2.5 text-[12.5px] text-amber-900">
                <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>
                    Nếu bạn cần quyền truy cập chức năng này, vui lòng liên hệ <strong>Quản lý tòa nhà (Manager)</strong> hoặc đăng nhập bằng tài khoản có phân quyền phù hợp.
                </span>
            </div>

            <!-- Action Buttons -->
            <div class="mt-6 flex flex-col sm:flex-row items-center justify-center gap-3">
                <button
                    type="button"
                    onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href = '{{ $homeRoute }}'; }"
                    class="w-full sm:w-auto h-[42px] px-5 bg-white hover:bg-[#f9fafb] border border-[#e5e7eb] text-[#374151] text-[13.5px] font-semibold rounded-[10px] transition-colors cursor-pointer inline-flex items-center justify-center gap-2"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Quay lại trang trước
                </button>

                <a
                    href="{{ $homeRoute }}"
                    class="w-full sm:w-auto h-[42px] px-5 bg-[#0e4d3c] hover:bg-[#0a3d2f] text-white text-[13.5px] font-semibold rounded-[10px] transition-colors inline-flex items-center justify-center gap-2 shadow-xs"
                >
                    {{ $homeLabel }}
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </a>
            </div>

            @if ($user)
                <div class="mt-5 pt-4 border-t border-[#f3f4f6]">
                    <form action="{{ route('logout') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="text-[12.5px] font-medium text-[#6b7280] hover:text-rose-600 transition-colors cursor-pointer underline-offset-4 hover:underline">
                            Đăng xuất để chuyển sang tài khoản khác
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>

    <p class="mt-6 text-[12px] text-[#9ca3af]">
        &copy; {{ date('Y') }} GGMB Residence · Bảo mật phân quyền theo vai trò (RBAC)
    </p>
</body>
</html>
