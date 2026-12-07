@extends('layouts.app', [
    'title' => 'Cấu hình biểu phí · GGMB',
    'active' => 'fee-rates',
    'breadcrumbs' => ['Quản trị', 'Biểu phí']
])

@section('content')
<div class="space-y-6 pb-12">
    <span class="sr-only">GGMB</span>
    @if (session('success'))
        <div class="p-4 bg-[#E4EFE9] border border-[#B8D5C7] text-[#0E4D3C] text-[13.5px] rounded-[10px] flex items-center justify-between">
            <span>{{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-[#0E4D3C] font-bold text-lg leading-none cursor-pointer">&times;</button>
        </div>
    @endif

    <!-- Tiêu đề & Nút thêm -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-[26px] leading-[34px] font-bold text-[#111827] tracking-tight">
                Cấu hình biểu phí
            </h1>
            <p class="mt-1 text-[13.5px] text-[#6B7280]">
                Quản lý danh mục loại phí và đơn giá theo khoảng thời gian hiệu lực.
            </p>
        </div>
        <div class="shrink-0">
            <button
                type="button"
                onclick="openCreateFeeModal()"
                class="inline-flex items-center gap-1.5 px-4 py-2 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-[13.5px] font-semibold rounded-[10px] shadow-xs transition-all cursor-pointer"
            >
                <span>＋</span> Thêm loại phí
            </button>
        </div>
    </div>

    <!-- Hàng Bộ lọc -->
    <form method="GET" action="{{ route('fee-rates.index') }}" class="bg-white border border-[#E5E7EB] rounded-[14px] p-4 flex flex-wrap items-center gap-3 shadow-2xs">
        <!-- Trạng thái áp dụng -->
        <div class="flex-1 min-w-[200px]">
            <label for="filterStatus" class="sr-only">
                Trạng thái áp dụng
            </label>
            <div class="relative">
                <select id="filterStatus" name="status" class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[10px] text-[13.5px] text-[#111827] appearance-none focus:outline-none focus:border-[#0E4D3C] cursor-pointer">
                    <option value="ACTIVE" {{ request('status', 'ACTIVE') === 'ACTIVE' ? 'selected' : '' }}>Đang áp dụng</option>
                    <option value="INACTIVE" {{ request('status') === 'INACTIVE' ? 'selected' : '' }}>Ngừng sử dụng</option>
                    <option value="ALL" {{ request('status') === 'ALL' ? 'selected' : '' }}>Tất cả</option>
                </select>
            </div>
        </div>

        <!-- Tìm theo Mã phí / Tên phí -->
        <div class="flex-1 min-w-[260px]">
            <label for="filterKeyword" class="sr-only">
                Tìm theo Mã phí / Tên phí
            </label>
            <input
                id="filterKeyword"
                type="text"
                name="keyword"
                value="{{ request('keyword') }}"
                placeholder="Tìm theo mã hoặc tên loại phí..."
                class="w-full h-[40px] px-3.5 bg-white border border-[#E5E7EB] rounded-[10px] text-[13.5px] text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:border-[#0E4D3C]"
            />
        </div>

        <div class="flex items-center gap-2">
            <button
                type="submit"
                class="h-[40px] px-4 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-[13px] font-semibold rounded-[10px] transition-colors cursor-pointer"
            >
                Áp dụng
            </button>
            <a
                href="{{ route('fee-rates.index') }}"
                class="h-[40px] px-4 bg-[#F3F4F6] hover:bg-[#E5E7EB] text-[#374151] text-[13px] font-semibold rounded-[10px] transition-colors cursor-pointer inline-flex items-center"
            >
                Đặt lại
            </a>
        </div>
    </form>

    <!-- Bảng dữ liệu Cấu hình biểu phí -->
    <div class="bg-white border border-[#E5E7EB] rounded-[14px] overflow-x-auto shadow-2xs">
        <!-- Table Header -->
        <div class="bg-[#F2F6F4] border-b border-[#E5E7EB] flex h-[44px] items-center text-[#374151] text-[12px] font-semibold select-none px-4">
            <div class="w-[120px] min-w-[100px]">Mã phí / Giá</div>
            <div class="w-[190px] min-w-[150px]">Tên phí</div>
            <div class="w-[130px] min-w-[100px]">Đơn vị tính</div>
            <div class="w-[130px] min-w-[100px]">Trạng thái</div>
            <div class="w-[150px] min-w-[120px]">Đơn giá · VND</div>
            <div class="w-[140px] min-w-[110px]">Áp dụng từ</div>
            <div class="w-[140px] min-w-[110px]">Áp dụng đến</div>
            <div class="flex-1 min-w-[110px] text-[#0E4D3C]">Thao tác</div>
        </div>

        <!-- Table Rows -->
        @forelse ($feeRates as $rate)
            <div class="bg-white border-b border-[#E5E7EB] last:border-b-0 flex h-[54px] items-center text-[#374151] text-[13.5px] hover:bg-[#F9FBFA] transition-colors px-4">
                <div class="w-[120px] min-w-[100px] font-mono text-[13px] text-[#6B7280]">{{ $rate->id }} / {{ $rate->rate_id }}</div>
                <div class="w-[190px] min-w-[150px] font-semibold text-[#111827] pr-2 truncate">{{ $rate->name }}</div>
                <div class="w-[130px] min-w-[100px] text-[#4B5563]">{{ $rate->unit }}</div>
                <div class="w-[130px] min-w-[100px]">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#E4EFE9] text-[#0E4D3C]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#0E4D3C]"></span>
                        Áp dụng
                    </span>
                </div>
                <div class="w-[150px] min-w-[120px] font-bold text-[#111827] font-mono">{{ number_format($rate->price, 0, ',', '.') }} đ</div>
                <div class="w-[140px] min-w-[110px] font-mono text-[13px] text-[#6B7280]">{{ $rate->effective_from }}</div>
                <div class="w-[140px] min-w-[110px] font-mono text-[13px] text-[#6B7280]">{{ $rate->effective_to ?? '—' }}</div>
                <div class="flex-1 min-w-[110px] flex items-center gap-1.5 text-[13px]">
                    <button
                        type="button"
                        onclick="openEditRateModal({id: {{ $rate->id }}, name: '{{ $rate->name }}', price: {{ $rate->price }}, effective_from: '{{ $rate->effective_from }}', effective_to: '{{ $rate->effective_to ?? '' }}'})"
                        title="Chỉnh sửa đơn giá"
                        class="p-1.5 text-[#0E4D3C] hover:bg-[#E4EFE9] rounded-[6px] transition-colors cursor-pointer inline-flex items-center justify-center"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        <span class="sr-only">Chi tiết / Đơn giá</span>
                    </button>
                </div>
            </div>
        @empty
            <div class="px-6 py-12 text-center text-[#6B7280]">
                <p class="text-[14px] font-medium text-[#374151]">Không tìm thấy biểu phí phù hợp</p>
            </div>
        @endforelse
    </div>

    <!-- Thông tin hiển thị & Phân trang -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-1 pb-6">
        <div class="text-[13px] text-[#6B7280]">
            Hiển thị {{ count($feeRates) }} loại phí
        </div>

        @include('layouts.partials.pagination')
    </div>
</div>

@include('fee-rates.partials.create-modal')
@include('fee-rates.partials.rate-modal')
@endsection
