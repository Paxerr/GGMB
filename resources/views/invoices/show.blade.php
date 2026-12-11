@extends('layouts.app', [
    'title' => 'Xem & in hóa đơn A4 · GGMB',
    'active' => 'invoices',
    'breadcrumbs' => ['Quản trị', 'Hóa đơn', 'Xem & in']
])

@section('content')
<div class="w-full space-y-6">
    <span class="sr-only">GGMB</span>

    <!-- Breadcrumb & Tiêu đề -->
    <div>
        <nav class="flex items-center text-[12px] text-[#6B7280] space-x-1.5 mb-1.5">
            <span>Quản trị</span>
            <span>/</span>
            <a href="{{ route('invoices.index') }}" class="hover:text-[#0E4D3C]">Hóa đơn</a>
            <span>/</span>
            <span class="text-[#111827] font-medium">Xem &amp; in</span>
        </nav>
        <h1 class="text-[26px] leading-[34px] font-bold text-[#111827] tracking-tight">
            Xem &amp; in hóa đơn A4
        </h1>
    </div>

    <!-- Bố cục 2 cột căn đều sang 2 bên -->
    <div class="grid grid-cols-1 lg:grid-cols-12 items-start gap-6 pt-2 w-full">
        <!-- Khung bản in A4 (8/12) -->
        <div class="lg:col-span-8 w-full bg-white border border-[#E5E7EB] rounded-[14px] p-6 sm:p-8 shadow-none space-y-6 text-[#111827]" id="printArea">
            <!-- Header Hóa đơn -->
            <div class="border-b border-[#E5E7EB] pb-5 flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                <div>
                    <span class="block text-[11px] font-bold text-[#6B7280] tracking-wider uppercase">
                        {{ $invoice->building ?? 'GGMB RESIDENCE' }}
                    </span>
                    <h2 class="text-[24px] font-bold text-[#0E4D3C] mt-1">
                        THÔNG BÁO PHÍ
                    </h2>
                    <div class="mt-2 text-[13px] text-[#6B7280] space-y-0.5">
                        <p>Hóa đơn: <strong class="text-[#111827]">#{{ $invoice->id ?? 1 }}</strong> · Căn hộ: <strong class="text-[#111827]">{{ $invoice->apartment ?? '—' }}</strong></p>
                        <p>Kỳ phí: <strong class="text-[#111827]">{{ $invoice->period ?? '—' }}</strong> · Hạn: <strong class="text-[#111827]">{{ $invoice->due_date ?? '—' }}</strong></p>
                        @if (!empty($invoice->paid_at))
                            <p class="text-[#0E4D3C]">
                                Đã thanh toán lúc: <strong class="font-semibold">{{ $invoice->paid_at }}</strong>
                                @if (!empty($invoice->payment_type_label))
                                    · Hình thức: <strong class="font-semibold">{{ $invoice->payment_type_label }}</strong>
                                @endif
                            </p>
                        @endif
                    </div>
                </div>
                <div class="shrink-0">
                    @if (($invoice->status ?? '') === 'PAID')
                        <span class="inline-flex items-center px-3 py-1 rounded-[6px] text-xs font-semibold bg-[#E4EFE9] text-[#0E4D3C]">
                            Đã thanh toán
                        </span>
                    @elseif (($invoice->status ?? '') === 'RECONCILING')
                        <span class="inline-flex items-center px-3 py-1 rounded-[6px] text-xs font-semibold bg-sky-50 text-sky-700">
                            Chờ đối soát
                        </span>
                    @elseif (($invoice->status ?? '') === 'OVERDUE')
                        <span class="inline-flex items-center px-3 py-1 rounded-[6px] text-xs font-semibold bg-rose-50 text-rose-700">
                            Quá hạn
                        </span>
                    @else
                        <span class="inline-flex items-center px-3 py-1 rounded-[6px] text-xs font-semibold bg-[#FFF4DB] text-[#8F5316]">
                            {{ $invoice->status_label ?? 'Chờ thanh toán' }}
                        </span>
                    @endif
                </div>
            </div>

            <!-- Bảng chi tiết các khoản thu -->
            <div class="border border-[#E5E7EB] rounded-[8px] overflow-x-auto">
                <div class="bg-[#F2F6F4] border-b border-[#E5E7EB] flex h-[40px] items-center text-[12px] font-semibold text-[#374151] px-4 min-w-[460px]">
                    <div class="flex-1 min-w-[160px]">Khoản thu</div>
                    <div class="w-[80px] text-center">SL</div>
                    <div class="w-[130px] text-right">Đơn giá</div>
                    <div class="w-[140px] text-right">Thành tiền</div>
                </div>

                @forelse ($invoice->items as $item)
                    <div class="flex h-[44px] items-center text-[13.5px] border-b last:border-b-0 border-[#E5E7EB] px-4 min-w-[460px]">
                        <div class="flex-1 min-w-[160px] font-medium text-[#111827]">{{ $item['name'] }}</div>
                        <div class="w-[80px] text-center font-mono">{{ $item['qty'] }}</div>
                        <div class="w-[130px] text-right font-mono">{{ number_format($item['price'], 0, ',', '.') }}</div>
                        <div class="w-[140px] text-right font-mono font-semibold">{{ number_format($item['total'], 0, ',', '.') }}</div>
                    </div>
                @empty
                    <div class="p-4 text-center text-[13px] text-[#6B7280]">
                        Chưa có chi tiết khoản thu.
                    </div>
                @endforelse
            </div>

            <!-- Tổng cộng tiền -->
            <div class="flex items-center justify-between border-t-2 border-[#0E4D3C] pt-4">
                <span class="text-[14px] font-bold uppercase tracking-wider text-[#111827]">
                    TỔNG CỘNG
                </span>
                <span class="text-[22px] font-bold text-[#0E4D3C] font-mono">
                    {{ number_format($invoice->total_amount ?? 0, 0, ',', '.') }} đ
                </span>
            </div>

            <!-- Hướng dẫn thanh toán & Thông tin người lập -->
            <div class="pt-4 border-t border-[#E5E7EB] flex items-center justify-between gap-4 flex-wrap">
                <div class="flex items-center gap-4">
                    <div class="w-16 h-16 bg-white border border-[#E5E7EB] rounded-[10px] p-1 flex items-center justify-center shrink-0 shadow-2xs">
                        <img src="{{ asset('images/qr-pay.svg') }}" alt="QR Pay" class="w-full h-full object-contain" />
                        <span class="sr-only">QR Pay</span>
                    </div>
                    <div class="text-[12px] leading-[18px] text-[#6B7280]">
                        <p class="font-semibold text-[#111827]">Thanh toán tại quầy ban quản lý hoặc quét mã QR</p>
                        <p>Giữ mã hóa đơn để đối chiếu khi thanh toán.</p>
                    </div>
                </div>

                <div class="text-[12px] text-[#6B7280] text-right">
                    <p>Người lập: <span class="font-medium text-[#111827]">{{ $invoice->creator ?? 'Ban quản lý' }}</span></p>
                    <p class="text-[11px] text-[#9CA3AF] mt-1">A4 · Bản xem trước · Trang 1/1</p>
                </div>
            </div>
        </div>

        <!-- Thẻ hành động bên phải (4/12) -->
        <div class="lg:col-span-4 w-full bg-white border border-[#E5E7EB] rounded-[14px] p-6 space-y-4 shadow-none">
            <div>
                <span class="text-[11px] font-bold text-[#6B7280] tracking-wider uppercase">
                    HÀNH ĐỘNG / BẢN IN
                </span>
                <h3 class="text-[18px] font-bold text-[#111827] mt-1">
                    Thông báo phí của căn {{ $invoice->apartment ?? '—' }}
                </h3>
                <p class="text-[13px] text-[#6B7280] mt-1">
                    Xem chi tiết các khoản thu; bản in không xác nhận đã nhận tiền.
                </p>
            </div>

            <div class="pt-4 space-y-3">
                @if (! in_array($invoice->status ?? '', ['PAID', 'CANCELLED'], true))
                    @php
                        $collectPayload = [
                            'id' => $invoice->id,
                            'apartment' => $invoice->apartment,
                            'period' => $invoice->period,
                            'due_date' => $invoice->due_date,
                            'status_label' => $invoice->status_label,
                            'amount' => (float) ($invoice->total_amount ?? 0),
                        ];
                    @endphp
                    <button
                        type="button"
                        onclick='openCollectModal(@json($collectPayload))'
                        class="w-full h-[40px] bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-[13.5px] font-semibold rounded-[8px] transition-colors flex items-center justify-center cursor-pointer shadow-sm"
                    >
                        Thu tiền tại quầy
                    </button>
                @endif
                <button
                    type="button"
                    onclick="window.print()"
                    class="w-full h-[40px] {{ ! in_array($invoice->status ?? '', ['PAID', 'CANCELLED'], true) ? 'bg-[#E4EFE9] hover:bg-[#D1E5DB] text-[#0E4D3C]' : 'bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white shadow-sm' }} text-[13.5px] font-semibold rounded-[8px] transition-colors flex items-center justify-center cursor-pointer"
                >
                    In / lưu PDF
                </button>
                <a
                    href="{{ route('invoices.index') }}"
                    class="w-full h-[40px] bg-white border border-[#E5E7EB] hover:bg-[#F9FBFA] text-[#374151] text-[13.5px] font-semibold rounded-[8px] transition-colors flex items-center justify-center cursor-pointer"
                >
                    Quay lại danh sách
                </a>
            </div>
        </div>
    </div>
</div>

@include('invoices.partials.collect-modal')
@endsection
