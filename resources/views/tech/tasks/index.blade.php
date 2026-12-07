@extends('layouts.portal', [
    'title' => 'Bàn việc hiện trường · GGMB',
    'portalType' => 'tech',
    'activeTab' => 'tasks'
])

@section('content')
<div class="space-y-7">
    <!-- Page Header & Quick Action -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="text-[12.5px] font-semibold text-[#6B7280] mb-1 flex items-center gap-1.5">
                <span>Cổng kỹ thuật</span>
                <span>/</span>
                <span class="text-[#111827]">Tòa A</span>
            </div>
            <h1 class="text-[26px] font-bold text-[#111827] tracking-tight">
                Bàn việc hiện trường
            </h1>
            <p class="mt-1 text-[13.5px] text-[#6B7280]">
                Công việc kỹ thuật được giao cho bạn; không hiển thị yêu cầu ngoài phạm vi phụ trách.
            </p>
        </div>

        <a href="{{ route('tech.utilities') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white hover:bg-[#F8FAF8] border border-[#E5E7EB] hover:border-[#cde0d5] text-[#111827] hover:text-[#0E4D3C] text-[13px] font-semibold rounded-[10px] shadow-2xs transition-all shrink-0 self-start sm:self-auto">
            <svg class="w-4 h-4 text-[#0E4D3C]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            <span>Chuyển sang Ghi điện nước</span>
        </a>
    </div>

    <!-- 3 Stat KPI Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 ggmb-stagger">
        <!-- Stat Card 1 -->
        <div class="ggmb-card-hover bg-white border border-[#E5E7EB] rounded-[16px] p-5 sm:p-6 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[12px] font-bold text-[#6B7280] uppercase tracking-wider">
                    Đang xử lý
                </span>
                <span class="sr-only">ĐANG XỬ LÝ</span>
                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span>
            </div>
            <div class="text-[32px] font-extrabold font-mono text-[#111827] tracking-tight mt-2 leading-none">
                17
            </div>
            <div class="mt-2.5 text-[12.5px] text-amber-800 font-medium">
                Phiếu cần thực hiện tại hiện trường
            </div>
        </div>

        <!-- Stat Card 2 -->
        <div class="ggmb-card-hover bg-white border border-[#E5E7EB] rounded-[16px] p-5 sm:p-6 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[12px] font-bold text-[#6B7280] uppercase tracking-wider">
                    Đã giao mới
                </span>
                <span class="w-2 h-2 rounded-full bg-sky-500"></span>
            </div>
            <div class="text-[32px] font-extrabold font-mono text-[#111827] tracking-tight mt-2 leading-none">
                0
            </div>
            <div class="mt-2.5 text-[12.5px] text-[#6B7280]">
                Chưa tiếp nhận
            </div>
        </div>

        <!-- Stat Card 3 -->
        <div class="ggmb-card-hover bg-white border border-[#E5E7EB] rounded-[16px] p-5 sm:p-6 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[12px] font-bold text-[#6B7280] uppercase tracking-wider">
                    Chờ nghiệm thu
                </span>
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            </div>
            <div class="text-[32px] font-extrabold font-mono text-[#111827] tracking-tight mt-2 leading-none">
                0
            </div>
            <div class="mt-2.5 text-[12.5px] text-[#6B7280]">
                Đã gửi báo cáo kết quả cho BQL
            </div>
        </div>
    </div>

    <!-- Main Card: 17 yêu cầu được phân công -->
    <div class="bg-white border border-[#E5E7EB] rounded-[18px] p-5 sm:p-7 shadow-2xs">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-5 mb-5 border-b border-[#F3F4F6]">
            <div>
                <h2 class="text-[17px] font-bold text-[#111827] tracking-tight">
                    17 yêu cầu được phân công
                </h2>
                <p class="text-[12.5px] text-[#6B7280] mt-0.5">Ưu tiên kiểm tra theo thứ tự thời gian điều phối từ Ban Quản Lý</p>
            </div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[12px] font-semibold bg-amber-50 text-amber-800 border border-amber-200/70 self-start sm:self-auto">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                Ca trực hiện trường
            </span>
        </div>

        <!-- 2-column Grid of Task Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 ggmb-stagger">
            <!-- Task 1 -->
            <a href="{{ route('tech.tasks.show', 3) }}" class="ggmb-card-hover group bg-[#F8FAF8] hover:bg-white border border-[#E5E7EB] rounded-[14px] p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-2.5">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11.5px] font-semibold bg-[#FFF4DB] text-[#8F5316]">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            Đang xử lý
                        </span>
                        <span class="text-[11.5px] font-mono font-semibold text-[#6B7280]">04/02/2026 · 09:00</span>
                    </div>
                    <div class="font-bold text-[#111827] group-hover:text-[#0E4D3C] transition-colors text-[15px]">
                        #3 · Đèn hành lang tầng 1 không sáng
                    </div>
                    <div class="text-[12.5px] text-[#6B7280] mt-1.5 flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-[#9CA3AF]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>Căn 0103 · Hệ thống chiếu sáng</span>
                    </div>
                </div>
                <div class="mt-4 pt-3.5 border-t border-[#E5E7EB]/70 flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 border border-[#E5E7EB] group-hover:border-[#0E4D3C] bg-white group-hover:bg-[#0E4D3C] rounded-[8px] text-[12.5px] font-semibold text-[#374151] group-hover:text-white transition-all">
                        <span>Mở công việc</span>
                        <span>→</span>
                    </span>
                    <span class="text-[11.5px] font-mono text-[#9CA3AF]">Ticket #3</span>
                </div>
            </a>

            <!-- Task 2 -->
            <a href="{{ route('tech.tasks.show', 9) }}" class="ggmb-card-hover group bg-[#F8FAF8] hover:bg-white border border-[#E5E7EB] rounded-[14px] p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-2.5">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11.5px] font-semibold bg-[#FFF4DB] text-[#8F5316]">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            Đang xử lý
                        </span>
                        <span class="text-[11.5px] font-mono font-semibold text-[#6B7280]">04/02/2026 · 09:30</span>
                    </div>
                    <div class="font-bold text-[#111827] group-hover:text-[#0E4D3C] transition-colors text-[15px]">
                        #9 · Rò nước hành lang tầng 2
                    </div>
                    <div class="text-[12.5px] text-[#6B7280] mt-1.5 flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-[#9CA3AF]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>Căn 0204 · Cấp thoát nước</span>
                    </div>
                </div>
                <div class="mt-4 pt-3.5 border-t border-[#E5E7EB]/70 flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 border border-[#E5E7EB] group-hover:border-[#0E4D3C] bg-white group-hover:bg-[#0E4D3C] rounded-[8px] text-[12.5px] font-semibold text-[#374151] group-hover:text-white transition-all">
                        <span>Mở công việc</span>
                        <span>→</span>
                    </span>
                    <span class="text-[11.5px] font-mono text-[#9CA3AF]">Ticket #9</span>
                </div>
            </a>

            <!-- Task 3 -->
            <a href="{{ route('tech.tasks.show', 15) }}" class="ggmb-card-hover group bg-[#F8FAF8] hover:bg-white border border-[#E5E7EB] rounded-[14px] p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-2.5">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11.5px] font-semibold bg-[#FFF4DB] text-[#8F5316]">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            Đang xử lý
                        </span>
                        <span class="text-[11.5px] font-mono font-semibold text-[#6B7280]">04/02/2026 · 10:00</span>
                    </div>
                    <div class="font-bold text-[#111827] group-hover:text-[#0E4D3C] transition-colors text-[15px]">
                        #15 · Ổ cắm sảnh tầng 2 mất điện
                    </div>
                    <div class="text-[12.5px] text-[#6B7280] mt-1.5 flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-[#9CA3AF]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>Sảnh Tòa A tầng 2 · Điện nguồn</span>
                    </div>
                </div>
                <div class="mt-4 pt-3.5 border-t border-[#E5E7EB]/70 flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 border border-[#E5E7EB] group-hover:border-[#0E4D3C] bg-white group-hover:bg-[#0E4D3C] rounded-[8px] text-[12.5px] font-semibold text-[#374151] group-hover:text-white transition-all">
                        <span>Mở công việc</span>
                        <span>→</span>
                    </span>
                    <span class="text-[11.5px] font-mono text-[#9CA3AF]">Ticket #15</span>
                </div>
            </a>

            <!-- Task 4 -->
            <a href="{{ route('tech.tasks.show', 21) }}" class="ggmb-card-hover group bg-[#F8FAF8] hover:bg-white border border-[#E5E7EB] rounded-[14px] p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-2.5">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11.5px] font-semibold bg-[#FFF4DB] text-[#8F5316]">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            Đang xử lý
                        </span>
                        <span class="text-[11.5px] font-mono font-semibold text-[#6B7280]">04/02/2026 · 10:30</span>
                    </div>
                    <div class="font-bold text-[#111827] group-hover:text-[#0E4D3C] transition-colors text-[15px]">
                        #21 · Đèn thoát hiểm tầng 3 không sáng
                    </div>
                    <div class="text-[12.5px] text-[#6B7280] mt-1.5 flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-[#9CA3AF]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>Cầu thang thoát hiểm Tòa A tầng 3 · PCCC</span>
                    </div>
                </div>
                <div class="mt-4 pt-3.5 border-t border-[#E5E7EB]/70 flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 border border-[#E5E7EB] group-hover:border-[#0E4D3C] bg-white group-hover:bg-[#0E4D3C] rounded-[8px] text-[12.5px] font-semibold text-[#374151] group-hover:text-white transition-all">
                        <span>Mở công việc</span>
                        <span>→</span>
                    </span>
                    <span class="text-[11.5px] font-mono text-[#9CA3AF]">Ticket #21</span>
                </div>
            </a>
        </div>

        <p class="text-[12.5px] text-[#6B7280] mt-6 pt-4 border-t border-[#F3F4F6]">
            Hiển thị các yêu cầu được ban quản lý phân công cho tài khoản <strong class="font-mono text-[#111827]">tech03</strong>.
        </p>
    </div>
</div>
@endsection
