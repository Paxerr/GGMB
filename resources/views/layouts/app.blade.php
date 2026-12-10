<!DOCTYPE html>
<html lang="vi" class="h-full bg-[#f8faf8]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'GGMB · Quản lý chung cư' }}</title>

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

        /* Animations & Micro-interactions (Fallback safe when CDN is active) */
        @keyframes ggmbFadeInUp {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes ggmbScaleIn {
            from { opacity: 0; transform: scale(0.97) translateY(6px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }
        @keyframes ggmbBarGrow {
            from { transform: scaleY(0); }
            to { transform: scaleY(1); }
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

        .ggmb-bar-grow {
            transform-origin: bottom;
            animation: ggmbBarGrow 0.65s cubic-bezier(0.16, 1, 0.3, 1) both;
        }

        .ggmb-card-hover {
            transition: transform 0.22s cubic-bezier(0.16, 1, 0.3, 1),
                        box-shadow 0.22s cubic-bezier(0.16, 1, 0.3, 1),
                        border-color 0.2s ease;
        }
        .ggmb-card-hover:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 24px -6px rgba(14, 77, 60, 0.08), 0 4px 10px -4px rgba(0, 0, 0, 0.04);
            border-color: #cde0d5;
        }

        /* Automatic polish for modals, buttons & table rows inside admin workspace */
        [role="dialog"] > div:not([id*="Backdrop"]) {
            animation: ggmbScaleIn 0.24s cubic-bezier(0.16, 1, 0.3, 1) both;
        }
        button:not(:disabled), a[class*="rounded"] {
            transition: all 0.18s cubic-bezier(0.16, 1, 0.3, 1);
        }
        button:not(:disabled):active {
            transform: scale(0.98);
        }
        input[type="text"], input[type="email"], input[type="number"], input[type="date"], input[type="password"], textarea {
            transition: border-color 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease;
        }
        input[type="text"]:focus, input[type="email"]:focus, input[type="number"]:focus, input[type="date"]:focus, input[type="password"]:focus, textarea:focus {
            box-shadow: 0 0 0 3px rgba(14, 77, 60, 0.11);
        }

        /* Collapsible Sidebar Styles */
        #mainSidebar {
            transition: width 0.28s cubic-bezier(0.16, 1, 0.3, 1), min-width 0.28s cubic-bezier(0.16, 1, 0.3, 1), padding 0.28s cubic-bezier(0.16, 1, 0.3, 1);
        }
        
        html.has-collapsed-sidebar #mainSidebar,
        #mainSidebar.is-collapsed {
            width: 72px !important;
            min-width: 72px !important;
            padding-left: 0.625rem !important;
            padding-right: 0.625rem !important;
        }
        
        html.has-collapsed-sidebar #mainSidebar .sidebar-full-only,
        #mainSidebar.is-collapsed .sidebar-full-only {
            display: none !important;
        }
        
        html.has-collapsed-sidebar #mainSidebar .sidebar-nav-item,
        #mainSidebar.is-collapsed .sidebar-nav-item {
            justify-content: center !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
            gap: 0 !important;
        }
        
        html.has-collapsed-sidebar #mainSidebar .sidebar-brand-link,
        #mainSidebar.is-collapsed .sidebar-brand-link {
            justify-content: center !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
            gap: 0 !important;
        }

        html.has-collapsed-sidebar #mainSidebar .sidebar-toggle-btn,
        #mainSidebar.is-collapsed .sidebar-toggle-btn {
            justify-content: center !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
        }

        .sidebar-collapsed-only {
            display: none !important;
        }

        html.has-collapsed-sidebar #mainSidebar .sidebar-collapsed-only,
        #mainSidebar.is-collapsed .sidebar-collapsed-only {
            display: flex !important;
        }

        html.has-collapsed-sidebar #mainSidebar .sidebar-icon-flip,
        #mainSidebar.is-collapsed .sidebar-icon-flip {
            transform: rotate(180deg);
        }

        /* Custom Modern Select Scrollbar */
        .custom-select-menu::-webkit-scrollbar {
            width: 5px;
        }
        .custom-select-menu::-webkit-scrollbar-track {
            background: transparent;
        }
        .custom-select-menu::-webkit-scrollbar-thumb {
            background-color: #e5e7eb;
            border-radius: 9999px;
        }
        .custom-select-menu::-webkit-scrollbar-thumb:hover {
            background-color: #cbd5e1;
        }

        /* Sleek Scrollbars for Main Scroll Container and Sidebar Nav */
        main::-webkit-scrollbar,
        #mainSidebar nav::-webkit-scrollbar,
        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        main::-webkit-scrollbar-track,
        #mainSidebar nav::-webkit-scrollbar-track,
        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }
        main::-webkit-scrollbar-thumb,
        #mainSidebar nav::-webkit-scrollbar-thumb,
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background-color: #d1d5db;
            border-radius: 9999px;
        }
        main::-webkit-scrollbar-thumb:hover,
        #mainSidebar nav::-webkit-scrollbar-thumb:hover,
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background-color: #9ca3af;
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>

    <script>
        if (localStorage.getItem('ggmb_sidebar_collapsed') === 'true') {
            document.documentElement.classList.add('has-collapsed-sidebar');
        }
    </script>
</head>
<body class="h-screen overflow-hidden bg-[#f8faf8] text-[#374151] antialiased flex flex-row selection:bg-[#e4efe9] selection:text-[#0e4d3c]">
    <!-- Top Slim Progress Indicator -->
    <div id="ggmbTopProgressBar" class="fixed top-0 left-0 h-[2.5px] bg-gradient-to-r from-[#0e4d3c] via-[#16a34a] to-[#0066ff] z-[120] transition-all duration-300 opacity-0 pointer-events-none" style="width: 0%;"></div>

    <!-- Mobile Sidebar Backdrop -->
    <div id="mobileSidebarBackdrop" onclick="closeMobileSidebar()" class="fixed inset-0 bg-black/35 backdrop-blur-xs z-30 hidden lg:hidden opacity-0 transition-opacity duration-200"></div>

    <!-- Reusable Sidebar (Cố định theo chiều dọc) -->
    @include('layouts.sidebar', ['active' => $active ?? 'overview'])

    <!-- Main Container (Khung chính cố định chiều cao màn hình) -->
    <div class="flex-1 min-w-0 flex flex-col h-screen overflow-hidden bg-[#f8faf8]">
        <!-- Reusable Header (Cố định ở trên cùng) -->
        @include('layouts.header', ['breadcrumbs' => $breadcrumbs ?? ['GGMB', 'Tổng quan']])

        <!-- Page Dynamic Body Content (Vùng duy nhất cuộn khi lăn chuột) -->
        <div class="relative flex-1 min-h-0 flex flex-col">
            <main id="adminMainScroll" class="flex-1 overflow-y-auto flex flex-col scroll-smooth">
                <div class="flex-1 p-4 sm:p-6 lg:p-7 ggmb-page-enter">
                    @if (isset($slot))
                        {{ $slot }}
                    @else
                        @yield('content')
                    @endif
                </div>

                <!-- Reusable Footer (Nằm ở cuối trang cuộn) -->
                @include('layouts.footer')
            </main>

            <!-- Content Loading Overlay (Chỉ phủ vùng nội dung chính, không che header/sidebar) -->
            <div
                id="ggmbGlobalLoadingOverlay"
                class="hidden absolute inset-0 z-[40] items-center justify-center bg-[#f8faf8]/70 backdrop-blur-[2px] transition-opacity duration-200"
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
        </div>
    </div>

    <!-- Global Toast Notification Container -->
    <div id="globalToastContainer" class="fixed bottom-5 right-5 z-[110] flex flex-col gap-2.5 pointer-events-none"></div>

    <!-- Global Permission Denied Alert Modal -->
    <div id="permissionAlertModal" class="hidden fixed inset-0 z-[115] items-center justify-center bg-[#111827]/45 backdrop-blur-xs p-4" role="dialog" aria-modal="true" aria-labelledby="permModalTitle">
        <div class="w-full max-w-[440px] bg-white border border-[#e5e7eb] rounded-[18px] shadow-2xl overflow-hidden transition-all transform scale-100" onclick="event.stopPropagation()">
            <div class="h-1.5 w-full bg-gradient-to-r from-rose-500 to-amber-500"></div>
            <div class="p-6 text-center">
                <div class="mx-auto w-12 h-12 rounded-xl bg-rose-50 border border-rose-100 text-rose-600 flex items-center justify-center mb-4">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </div>
                <span class="inline-block px-2.5 py-0.5 rounded-full bg-rose-50 border border-rose-200 text-rose-700 text-[11px] font-bold uppercase tracking-wider">
                    Giới hạn phân quyền
                </span>
                <h3 id="permModalTitle" class="mt-2.5 text-[18px] font-bold text-[#111827]">
                    Không đủ quyền truy cập
                </h3>
                <p id="permModalBody" class="mt-2 text-[13.5px] leading-relaxed text-[#6b7280]">
                    Chức năng này chỉ dành cho tài khoản Quản lý.
                </p>
                <div class="mt-5 flex items-center justify-center gap-2.5">
                    <button
                        type="button"
                        onclick="window.closePermissionAlertModal()"
                        class="w-full h-[40px] px-5 bg-[#0e4d3c] hover:bg-[#0a3d2f] text-white text-[13.5px] font-semibold rounded-[10px] transition-colors cursor-pointer"
                    >
                        Đã hiểu
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.showPermissionAlertModal = function(featureName, requiredRole) {
            const modal = document.getElementById('permissionAlertModal');
            const body = document.getElementById('permModalBody');
            if (body) {
                body.innerHTML = `Chức năng <strong>"${featureName}"</strong> yêu cầu quyền <strong>${requiredRole}</strong>. Tài khoản hiện tại của bạn không được cấp quyền truy cập mục này.`;
            }
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }
        };

        window.closePermissionAlertModal = function() {
            const modal = document.getElementById('permissionAlertModal');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        };

        document.getElementById('permissionAlertModal')?.addEventListener('click', function(e) {
            if (e.target === this) window.closePermissionAlertModal();
        });
        let loadingShownAt = 0;
        let hideLoadingTimer = null;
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

        window.startTopProgress = function(targetEl = null) {
            activeProgressCount++;
            window.showLoadingOverlay(targetEl);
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

            let iconSvg = '<svg class="w-4 h-4 shrink-0 text-[#115e43]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>';

            if (type === 'danger' || type === 'error') {
                toast.classList.add('bg-white/95', 'border-rose-200', 'text-rose-700');
                iconSvg = '<svg class="w-4 h-4 shrink-0 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>';
            } else if (type === 'info') {
                toast.classList.add('bg-white/95', 'border-[#b9d5ff]', 'text-[#0e4d3c]');
                iconSvg = '<svg class="w-4 h-4 shrink-0 text-[#0e4d3c]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>';
            } else {
                toast.classList.add('bg-white/95', 'border-[#b8d5c7]', 'text-[#0e4d3c]');
            }

            toast.innerHTML = `
                <div class="flex items-center gap-2.5 min-w-0">
                    ${iconSvg}
                    <span class="leading-snug">${message}</span>
                </div>
                <button type="button" class="text-gray-400 hover:text-gray-700 cursor-pointer font-bold text-base leading-none p-0.5 rounded transition-colors" aria-label="Đóng">&times;</button>
            `;

            toast.querySelector('button').onclick = () => {
                toast.classList.add('opacity-0', 'translate-y-2', 'scale-95');
                setTimeout(() => toast.remove(), 240);
            };

            container.appendChild(toast);
            requestAnimationFrame(() => {
                toast.classList.remove('opacity-0', 'translate-y-4', 'scale-95');
                toast.classList.add('opacity-100', 'translate-y-0', 'scale-100');
            });

            setTimeout(() => {
                if (toast.parentElement) {
                    toast.classList.add('opacity-0', 'translate-y-2', 'scale-95');
                    setTimeout(() => toast.remove(), 240);
                }
            }, 3800);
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

    <!-- Global UX Shortcuts (Escape to close modals/drawers, Header scroll elevation, Top progress on nav) -->
    <script>
        (function() {
            // Header subtle shadow on main scroll
            const mainScroll = document.getElementById('adminMainScroll');
            const topHeader = document.getElementById('adminTopHeader');
            if (mainScroll && topHeader) {
                mainScroll.addEventListener('scroll', function() {
                    if (mainScroll.scrollTop > 8) {
                        topHeader.classList.add('shadow-[0_4px_20px_-4px_rgba(0,0,0,0.05)]');
                    } else {
                        topHeader.classList.remove('shadow-[0_4px_20px_-4px_rgba(0,0,0,0.05)]');
                    }
                }, { passive: true });
            }

            // Trigger top progress bar on internal link navigation
            document.addEventListener('click', function(e) {
                if (e.defaultPrevented) return;
                const link = e.target.closest('a[href]');
                if (!link) return;
                const href = link.getAttribute('href');
                if (!href || href.startsWith('#') || href.startsWith('javascript:') || link.target === '_blank' || e.ctrlKey || e.metaKey) return;
                const tableTarget = form?.parentElement?.querySelector('.overflow-x-auto, table, [data-loading-target]')?.closest('.bg-white.border, .overflow-hidden, .overflow-x-auto')
                    || document.querySelector('#adminMainScroll table, #adminMainScroll .overflow-x-auto')?.closest('.bg-white.border, .overflow-hidden, .overflow-x-auto');
                if (window.startTopProgress) window.startTopProgress(tableTarget);
            });

            // Escape key closes any active Modal or Drawer
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    document.querySelectorAll('[id$="Modal"]:not(.hidden), [id$="Drawer"]:not(.hidden)').forEach(function(el) {
                        const closeFn = 'close' + el.id.charAt(0).toUpperCase() + el.id.slice(1);
                        if (typeof window[closeFn] === 'function') {
                            window[closeFn]();
                        } else {
                            el.classList.add('hidden');
                        }
                    });
                    if (typeof window.closeMobileSidebar === 'function') {
                        window.closeMobileSidebar();
                    }
                }

                // Quick focus search input on "/" key when not typing
                if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) {
                    const searchInput = document.querySelector('main input[type="text"]:not([readonly])');
                    if (searchInput && !document.querySelector('[id$="Modal"]:not(.hidden), [id$="Drawer"]:not(.hidden)')) {
                        e.preventDefault();
                        searchInput.focus();
                    }
                }
            });
        })();
    </script>

    <!-- Global AJAX Form Submission & Zero-F5 Page Content Refresh -->
    <script>
        (function() {
            window.refreshPageContent = async function() {
                try {
                    const res = await fetch(window.location.href, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    if (!res.ok) return;
                    const htmlText = await res.text();
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(htmlText, 'text/html');

                    const currentMainContent = document.querySelector('main > div');
                    const newMainContent = doc.querySelector('main > div');

                    if (currentMainContent && newMainContent) {
                        currentMainContent.innerHTML = newMainContent.innerHTML;

                        if (typeof window.initCustomDropdowns === 'function') {
                            window.initCustomDropdowns();
                        }

                        doc.querySelectorAll('script').forEach(s => {
                            const code = s.textContent;
                            if (
                                code.includes('window.ticketsMap') ||
                                code.includes('window.residentsMap') ||
                                code.includes('window.vehiclesMap') ||
                                code.includes('window.buildingFloorsMap') ||
                                code.includes('window.selectedBuildingContext') ||
                                code.includes('window.apartmentsMap') ||
                                code.includes('window.invoicesMap') ||
                                code.includes('window.notificationsMap') ||
                                code.includes('window.utilitiesMap')
                            ) {
                                try {
                                    eval(code);
                                } catch (e) {}
                            }
                        });

                        if (typeof window.initKanbanDragDrop === 'function') {
                            window.initKanbanDragDrop();
                        }
                    }
                } catch (e) {
                    console.error('Lỗi làm mới nội dung trang:', e);
                }
            };

            let liveFilterTimer = null;
            let liveFilterController = null;

            window.submitFilterFormAjax = async function(form) {
                if (!form) return;
                if (liveFilterController) {
                    liveFilterController.abort();
                }
                liveFilterController = new AbortController();

                const activeInput = document.activeElement;
                const activeInputName = (activeInput && form.contains(activeInput) && activeInput.tagName === 'INPUT')
                    ? activeInput.name
                    : null;
                const selStart = activeInputName ? activeInput.selectionStart : null;
                const selEnd = activeInputName ? activeInput.selectionEnd : null;

                const actionUrl = new URL(form.getAttribute('action') || window.location.href, window.location.origin);
                actionUrl.search = '';
                const formData = new FormData(form);
                for (const [key, val] of formData.entries()) {
                    const strVal = String(val).trim();
                    if (strVal !== '') {
                        actionUrl.searchParams.set(key, strVal);
                    }
                }

                const tableTarget = form?.parentElement?.querySelector('.overflow-x-auto, table, [data-loading-target]')?.closest('.bg-white.border, .overflow-hidden, .overflow-x-auto')
                    || document.querySelector('#adminMainScroll table, #adminMainScroll .overflow-x-auto')?.closest('.bg-white.border, .overflow-hidden, .overflow-x-auto');
                if (window.startTopProgress) window.startTopProgress(tableTarget);

                try {
                    const res = await fetch(actionUrl.toString(), {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        signal: liveFilterController.signal
                    });
                    if (!res.ok) return;

                    window.history.replaceState({}, '', actionUrl.toString());

                    const htmlText = await res.text();
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(htmlText, 'text/html');

                    const currentMainContent = document.querySelector('main > div');
                    const newMainContent = doc.querySelector('main > div');

                    if (currentMainContent && newMainContent) {
                        currentMainContent.innerHTML = newMainContent.innerHTML;

                        if (typeof window.initCustomDropdowns === 'function') {
                            window.initCustomDropdowns();
                        }

                        doc.querySelectorAll('script').forEach(s => {
                            const code = s.textContent;
                            if (
                                code.includes('window.ticketsMap') ||
                                code.includes('window.residentsMap') ||
                                code.includes('window.vehiclesMap') ||
                                code.includes('window.buildingFloorsMap') ||
                                code.includes('window.selectedBuildingContext') ||
                                code.includes('window.apartmentsMap') ||
                                code.includes('window.invoicesMap') ||
                                code.includes('window.notificationsMap') ||
                                code.includes('window.utilitiesMap')
                            ) {
                                try {
                                    eval(code);
                                } catch (e) {}
                            }
                        });

                        if (typeof window.initKanbanDragDrop === 'function') {
                            window.initKanbanDragDrop();
                        }

                        if (activeInputName) {
                            const restoredInput = currentMainContent.querySelector(`form[method="GET"] input[name="${activeInputName}"], form[method="get"] input[name="${activeInputName}"]`);
                            if (restoredInput) {
                                restoredInput.focus();
                                try {
                                    if (selStart !== null && selEnd !== null) {
                                        restoredInput.setSelectionRange(selStart, selEnd);
                                    }
                                } catch (e) {}
                            }
                        }
                    }
                } catch (err) {
                    if (err.name !== 'AbortError') {
                        window.location.href = actionUrl.toString();
                    }
                } finally {
                    delete form.dataset.submitting;
                    if (window.doneTopProgress) window.doneTopProgress();
                }
            };

            // Live Auto-Filter for GET filter forms (Select change & Text input debounce)
            document.addEventListener('change', function(e) {
                const target = e.target;
                if (!target || target.tagName !== 'SELECT') return;
                const form = target.closest('form');
                if (!form) return;
                const method = (form.getAttribute('method') || 'GET').toUpperCase();
                if (method !== 'GET') return;

                window.submitFilterFormAjax(form);
            });

            document.addEventListener('input', function(e) {
                const target = e.target;
                if (!target || target.tagName !== 'INPUT') return;
                if (!['text', 'search'].includes((target.type || 'text').toLowerCase())) return;
                const form = target.closest('form');
                if (!form) return;
                const method = (form.getAttribute('method') || 'GET').toUpperCase();
                if (method !== 'GET') return;

                clearTimeout(liveFilterTimer);
                liveFilterTimer = setTimeout(() => {
                    window.submitFilterFormAjax(form);
                }, 320);
            });

            document.addEventListener('change', function(e) {
                if (e.target && e.target.tagName === 'INPUT' && e.target.type === 'file' && window.ggmbOptimizeInputFiles) {
                    window.ggmbOptimizeInputFiles(e.target);
                }
            });

            (function initUploadHelpers() {
                const COMPRESSIBLE = ['image/png', 'image/jpeg', 'image/webp'];
                const SAFE_BYTES = 1.5 * 1024 * 1024;
                const B64_THRESHOLD = 1.8 * 1024 * 1024;
                const B64_MAX = 5.6 * 1024 * 1024;
                const MAX_FILE = 10 * 1024 * 1024;

                function compressImg(file) {
                    return new Promise((resolve) => {
                        if (!file || !COMPRESSIBLE.includes(file.type) || file.size <= SAFE_BYTES) {
                            return resolve(file);
                        }
                        const url = URL.createObjectURL(file);
                        const img = new Image();
                        img.onload = function() {
                            URL.revokeObjectURL(url);
                            let w = img.naturalWidth || img.width;
                            let h = img.naturalHeight || img.height;
                            const maxDim = 1920;
                            if (w > maxDim || h > maxDim) {
                                const r = Math.min(maxDim / w, maxDim / h);
                                w = Math.round(w * r);
                                h = Math.round(h * r);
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
                                if (!blob || blob.size >= file.size) return resolve(file);
                                const baseName = file.name.replace(/\.[^.]+$/, '') || 'attachment';
                                resolve(new File([blob], baseName + '.jpg', { type: 'image/jpeg', lastModified: Date.now() }));
                            }, 'image/jpeg', 0.88);
                        };
                        img.onerror = function() {
                            URL.revokeObjectURL(url);
                            resolve(file);
                        };
                        img.src = url;
                    });
                }

                function toDataUrl(file) {
                    return new Promise((resolve, reject) => {
                        const reader = new FileReader();
                        reader.onload = () => resolve(reader.result);
                        reader.onerror = () => reject(new Error('Không thể đọc tệp đính kèm.'));
                        reader.readAsDataURL(file);
                    });
                }

                window.ggmbOptimizeInputFiles = async function(input) {
                    if (!input || !input.files || input.files.length === 0 || typeof DataTransfer === 'undefined') return;
                    let changed = false;
                    const dt = new DataTransfer();
                    for (const f of Array.from(input.files)) {
                        const next = await compressImg(f);
                        if (next !== f) changed = true;
                        dt.items.add(next);
                    }
                    if (changed) input.files = dt.files;
                };

                window.ggmbBuildUploadFormData = async function(form) {
                    const fileInputs = Array.from(form.querySelectorAll('input[type="file"][name]'));
                    for (const input of fileInputs) {
                        await window.ggmbOptimizeInputFiles(input);
                    }
                    const formData = new FormData(form);
                    for (const input of fileInputs) {
                        const file = input.files && input.files[0];
                        if (!file) continue;
                        if (file.size > MAX_FILE) {
                            throw new Error('Dung lượng tệp đính kèm không được vượt quá 10MB.');
                        }
                        if (file.size > B64_THRESHOLD && file.size <= B64_MAX) {
                            const dataUrl = await toDataUrl(file);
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
            })();

            document.addEventListener('submit', async function(e) {
                const form = e.target;
                if (!form || form.tagName !== 'FORM') return;

                const methodAttr = (form.getAttribute('method') || 'GET').toUpperCase();
                if (methodAttr === 'GET') {
                    e.preventDefault();
                    clearTimeout(liveFilterTimer);
                    await window.submitFilterFormAjax(form);
                    return;
                }

                const isModalOrDrawer = form.closest('[role="dialog"]') ||
                                        form.closest('[id$="Modal"]') ||
                                        form.closest('[id$="Drawer"]') ||
                                        form.dataset.ajax === 'true';

                if (!isModalOrDrawer) {
                    const tableTarget = form?.parentElement?.querySelector('.overflow-x-auto, table, [data-loading-target]')?.closest('.bg-white.border, .overflow-hidden, .overflow-x-auto')
                    || document.querySelector('#adminMainScroll table, #adminMainScroll .overflow-x-auto')?.closest('.bg-white.border, .overflow-hidden, .overflow-x-auto');
                if (window.startTopProgress) window.startTopProgress(tableTarget);
                    return;
                }

                e.preventDefault();
                if (form.dataset.submitting === 'true') return;
                form.dataset.submitting = 'true';
                const tableTarget = form?.parentElement?.querySelector('.overflow-x-auto, table, [data-loading-target]')?.closest('.bg-white.border, .overflow-hidden, .overflow-x-auto')
                    || document.querySelector('#adminMainScroll table, #adminMainScroll .overflow-x-auto')?.closest('.bg-white.border, .overflow-hidden, .overflow-x-auto');
                if (window.startTopProgress) window.startTopProgress(tableTarget);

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

                    const drawerEl = form.closest('[id$="Drawer"]');
                    if (drawerEl && drawerEl.id) {
                        const closeDrawerFn = 'close' + drawerEl.id.charAt(0).toUpperCase() + drawerEl.id.slice(1);
                        if (typeof window[closeDrawerFn] === 'function') {
                            window[closeDrawerFn]();
                        } else {
                            drawerEl.classList.add('hidden');
                        }
                    }

                    if (window.showToast) {
                        window.showToast(data.message || 'Thao tác thành công!', 'success');
                    }

                    if (!form.querySelector('input[name="_method"]')) {
                        form.reset();
                    }

                    if (data.redirect) {
                        window.history.replaceState({}, '', data.redirect);
                    }

                    await window.refreshPageContent();

                } catch (err) {
                    console.error('AJAX Submit Error:', err);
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

    <!-- Sidebar Toggle Script (Desktop Collapse + Mobile Off-canvas Drawer) -->
    <script>
        (function() {
            window.openMobileSidebar = function() {
                const sidebar = document.getElementById('mainSidebar');
                const backdrop = document.getElementById('mobileSidebarBackdrop');
                if (!sidebar) return;
                sidebar.classList.remove('-translate-x-full');
                sidebar.classList.add('translate-x-0');
                if (backdrop) {
                    backdrop.classList.remove('hidden');
                    requestAnimationFrame(() => backdrop.classList.add('opacity-100'));
                }
            };

            window.closeMobileSidebar = function() {
                const sidebar = document.getElementById('mainSidebar');
                const backdrop = document.getElementById('mobileSidebarBackdrop');
                if (!sidebar) return;
                sidebar.classList.add('-translate-x-full');
                sidebar.classList.remove('translate-x-0');
                if (backdrop) {
                    backdrop.classList.remove('opacity-100');
                    setTimeout(() => backdrop.classList.add('hidden'), 200);
                }
            };

            window.toggleSidebar = function() {
                if (window.innerWidth < 1024) {
                    const sidebar = document.getElementById('mainSidebar');
                    if (sidebar && sidebar.classList.contains('-translate-x-full')) {
                        window.openMobileSidebar();
                    } else {
                        window.closeMobileSidebar();
                    }
                    return;
                }

                const sidebar = document.getElementById('mainSidebar');
                if (!sidebar) return;

                const isCurrentlyCollapsed = sidebar.classList.contains('is-collapsed') || document.documentElement.classList.contains('has-collapsed-sidebar');
                
                if (isCurrentlyCollapsed) {
                    sidebar.classList.remove('is-collapsed');
                    document.documentElement.classList.remove('has-collapsed-sidebar');
                    localStorage.setItem('ggmb_sidebar_collapsed', 'false');
                } else {
                    sidebar.classList.add('is-collapsed');
                    document.documentElement.classList.add('has-collapsed-sidebar');
                    localStorage.setItem('ggmb_sidebar_collapsed', 'true');
                }

                window.dispatchEvent(new Event('resize'));
            };

            document.addEventListener('DOMContentLoaded', function() {
                document.querySelectorAll('.js-sidebar-toggle').forEach(function(btn) {
                    btn.addEventListener('click', window.toggleSidebar);
                });
            });
        })();
    </script>

    <!-- Modern Custom Dropdown Enhancer -->
    <script>
        (function() {
            function initCustomDropdowns() {
                document.querySelectorAll('select:not([data-customized]):not([multiple])').forEach(function(select) {
                    if (select.closest('.custom-select-wrapper')) return;

                    select.setAttribute('data-customized', 'true');

                    const parent = select.parentElement;
                    if (!parent) return;

                    const oldArrow = parent.querySelector('.pointer-events-none');
                    if (oldArrow && oldArrow.textContent.includes('▾')) {
                        oldArrow.style.display = 'none';
                    }

                    const wrapper = document.createElement('div');
                    wrapper.className = 'custom-select-wrapper relative w-full select-none';

                    const getSelectedText = () => {
                        const opt = select.options[select.selectedIndex] || select.options[0];
                        return opt ? opt.textContent.replace(/▾/g, '').trim() : '';
                    };

                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'w-full h-[40px] pl-3.5 pr-3 bg-white hover:bg-[#fafafa] border border-[#e5e7eb] hover:border-[#cbd5e1] rounded-[10px] text-[13.5px] text-[#111827] font-medium flex items-center justify-between gap-2 transition-all cursor-pointer shadow-2xs focus:outline-hidden focus:border-[#0e4d3c] focus:ring-2 focus:ring-[#0e4d3c]/15 text-left';
                    btn.setAttribute('aria-haspopup', 'listbox');
                    btn.setAttribute('aria-expanded', 'false');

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
                    menu.className = 'hidden absolute left-0 right-0 top-full mt-1.5 bg-white border border-[#e5e7eb] rounded-[12px] shadow-[0_14px_32px_-6px_rgba(0,0,0,0.12),0_4px_10px_-2px_rgba(0,0,0,0.04)] p-1.5 z-50 max-h-[260px] overflow-y-auto custom-select-menu transition-all duration-150 origin-top transform scale-95 opacity-0';
                    menu.setAttribute('role', 'listbox');

                    function renderOptions() {
                        menu.innerHTML = '';
                        Array.from(select.options).forEach(function(opt) {
                            if (opt.disabled) return;
                            const optText = opt.textContent.replace(/▾/g, '').trim();
                            const isSelected = opt.selected;

                            const item = document.createElement('div');
                            item.className = 'px-3 py-2 rounded-[8px] text-[13.5px] cursor-pointer transition-colors flex items-center justify-between ' +
                                (isSelected ? 'bg-[#e4efe9] text-[#0e4d3c] font-semibold' : 'text-[#374151] hover:text-[#0e4d3c] hover:bg-[#f4f7f5] font-medium');

                            const textSpan = document.createElement('span');
                            textSpan.className = 'truncate';
                            textSpan.textContent = optText;
                            item.appendChild(textSpan);

                            if (isSelected) {
                                const check = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                                check.setAttribute('class', 'w-4 h-4 text-[#0e4d3c] shrink-0 ml-2');
                                check.setAttribute('fill', 'none');
                                check.setAttribute('stroke', 'currentColor');
                                check.setAttribute('viewBox', '0 0 24 24');
                                check.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />';
                                item.appendChild(check);
                            }

                            item.addEventListener('click', function(e) {
                                e.stopPropagation();
                                select.value = opt.value;
                                labelSpan.textContent = optText;
                                closeMenu();
                                renderOptions();
                                select.dispatchEvent(new Event('change', { bubbles: true }));
                            });

                            menu.appendChild(item);
                        });
                    }

                    renderOptions();

                    function openMenu() {
                        document.querySelectorAll('.custom-select-menu').forEach(function(m) {
                            if (m !== menu) {
                                m.classList.add('hidden', 'scale-95', 'opacity-0');
                                m.classList.remove('scale-100', 'opacity-100');
                                const p = m.parentElement;
                                if (p) {
                                    const c = p.querySelector('svg');
                                    if (c) c.classList.remove('rotate-180');
                                }
                            }
                        });

                        menu.classList.remove('hidden');
                        requestAnimationFrame(() => {
                            menu.classList.remove('scale-95', 'opacity-0');
                            menu.classList.add('scale-100', 'opacity-100');
                        });
                        chevron.classList.add('rotate-180');
                        btn.setAttribute('aria-expanded', 'true');

                        const rect = btn.getBoundingClientRect();
                        const spaceBelow = window.innerHeight - rect.bottom;
                        if (spaceBelow < 260 && rect.top > 260) {
                            menu.classList.remove('top-full', 'mt-1.5', 'origin-top');
                            menu.classList.add('bottom-full', 'mb-1.5', 'origin-bottom');
                        } else {
                            menu.classList.remove('bottom-full', 'mb-1.5', 'origin-bottom');
                            menu.classList.add('top-full', 'mt-1.5', 'origin-top');
                        }
                    }

                    function closeMenu() {
                        menu.classList.remove('scale-100', 'opacity-100');
                        menu.classList.add('scale-95', 'opacity-0');
                        chevron.classList.remove('rotate-180');
                        btn.setAttribute('aria-expanded', 'false');
                        setTimeout(() => {
                            if (btn.getAttribute('aria-expanded') === 'false') {
                                menu.classList.add('hidden');
                            }
                        }, 150);
                    }

                    btn.addEventListener('click', function(e) {
                        e.stopPropagation();
                        if (menu.classList.contains('hidden')) {
                            openMenu();
                        } else {
                            closeMenu();
                        }
                    });

                    select.addEventListener('change', function() {
                        labelSpan.textContent = getSelectedText();
                        renderOptions();
                    });

                    try {
                        const originalValueDescriptor = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
                        Object.defineProperty(select, 'value', {
                            get: function() {
                                return originalValueDescriptor.get.call(this);
                            },
                            set: function(val) {
                                originalValueDescriptor.set.call(this, val);
                                labelSpan.textContent = getSelectedText();
                                renderOptions();
                            }
                        });
                    } catch (e) {}

                    if (select.form) {
                        select.form.addEventListener('reset', function() {
                            setTimeout(function() {
                                labelSpan.textContent = getSelectedText();
                                renderOptions();
                            }, 20);
                        });
                    }

                    try {
                        const observer = new MutationObserver(function() {
                            labelSpan.textContent = getSelectedText();
                            renderOptions();
                        });
                        observer.observe(select, { childList: true, subtree: true, attributes: true });
                    } catch (e) {}

                    select.style.position = 'absolute';
                    select.style.opacity = '0';
                    select.style.pointerEvents = 'none';
                    select.style.width = '1px';
                    select.style.height = '1px';
                    select.style.clip = 'rect(0, 0, 0, 0)';

                    parent.insertBefore(wrapper, select);
                    wrapper.appendChild(select);
                    wrapper.appendChild(btn);
                    wrapper.appendChild(menu);
                });
            }

            document.addEventListener('click', function(e) {
                if (!e.target.closest('.custom-select-wrapper')) {
                    document.querySelectorAll('.custom-select-menu').forEach(function(m) {
                        m.classList.add('hidden');
                        const p = m.parentElement;
                        if (p) {
                            const c = p.querySelector('svg');
                            if (c) c.classList.remove('rotate-180');
                        }
                    });
                }
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    document.querySelectorAll('.custom-select-menu').forEach(function(m) {
                        m.classList.add('hidden');
                        const p = m.parentElement;
                        if (p) {
                            const c = p.querySelector('svg');
                            if (c) c.classList.remove('rotate-180');
                        }
                    });
                }
            });

            document.addEventListener('DOMContentLoaded', initCustomDropdowns);
            window.initCustomDropdowns = initCustomDropdowns;
        })();
    </script>
</body>
</html>
