@extends('layouts.portal', [
    'title' => 'Hóa đơn & thanh toán · GGMB',
    'portalType' => 'resident',
    'activeTab' => 'invoices'
])

@section('content')
@php
    $aptNum = $apartment?->ApartmentNumber ?? '—';
    $aptCode = $apartment?->ApartmentNumber ?? 'CHUA_GAN';
    $buildingName = $apartment?->building?->BuildingName ?? 'Chưa gán tòa';
    $unpaidInvoices = $invoices->whereIn('Status', ['PENDING', 'UNPAID', 'OVERDUE'])->values();
    $unpaidCount = $unpaidInvoices->count();
    $unpaidPeriods = $unpaidInvoices->pluck('BillingPeriod')->filter()->unique()->implode(', ');
    $firstInvoice = $unpaidInvoices->first() ?? $invoices->first();

    $statusMeta = function (?string $status): array {
        return match (strtoupper((string) $status)) {
            'PAID' => ['label' => 'Đã thanh toán', 'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200/60'],
            'RECONCILING' => ['label' => 'Chờ đối soát', 'badge' => 'bg-sky-50 text-sky-700 border-sky-200/60'],
            'OVERDUE' => ['label' => 'Quá hạn', 'badge' => 'bg-rose-50 text-rose-700 border-rose-200/60'],
            default => ['label' => 'Chờ thanh toán', 'badge' => 'bg-amber-50 text-amber-700 border-amber-200/60'],
        };
    };

    $invoicesPayload = $invoices->mapWithKeys(function ($inv) use ($statusMeta, $aptCode) {
        $dueText = $inv->DueDate ? \Carbon\Carbon::parse($inv->DueDate)->format('d/m/Y') : '—';
        $meta = $statusMeta($inv->Status);
        $items = $inv->items->map(function ($item) {
            $qty = rtrim(rtrim(number_format((float) $item->Quantity, 2, '.', ''), '0'), '.');
            $unit = $item->feeType?->Unit ?? '';
            $unitPrice = number_format((float) $item->UnitPrice, 0, ',', '.');
            $lineAmount = (float) ($item->Amount ?? ($item->Quantity * $item->UnitPrice));
            $lineTotal = number_format($lineAmount, 0, ',', '.');
            $formula = trim($qty . ($unit !== '' ? ' ' . $unit : '')) . ' × ' . $unitPrice . ' đ = ' . $lineTotal . ' đ';

            return [
                'name' => $item->feeType?->Name ?? ('Khoản phí #' . $item->FeeTypeId),
                'category' => $item->feeType?->Code ?? 'Dịch vụ',
                'formula' => $formula,
                'total' => $lineTotal . ' đ',
            ];
        })->values();

        $paidAtText = $inv->PaidAt ? \Carbon\Carbon::parse($inv->PaidAt)->format('d/m/Y H:i') : null;
        $payMethodText = match ($inv->PaymentType) {
            'CASH' => 'Tiền mặt (Tại quầy)',
            'TRANSFER' => 'Chuyển khoản (Online)',
            default => null,
        };
        $paidMeta = $paidAtText
            ? 'Đã thanh toán lúc ' . $paidAtText . ($payMethodText ? ' · ' . $payMethodText : '')
            : '';

        return [
            $inv->InvoiceId => [
                'id' => $inv->InvoiceId,
                'status' => $inv->Status,
                'period' => $inv->BillingPeriod,
                'sub' => 'Hóa đơn #' . $inv->InvoiceId . ' · Kỳ phí ' . $inv->BillingPeriod . ' · Hạn ' . $dueText,
                'paidMeta' => $paidMeta,
                'statusLabel' => $meta['label'],
                'statusBadge' => $meta['badge'],
                'total' => number_format((float) $inv->TotalAmount, 0, ',', '.') . ' đ',
                'transferNote' => 'CAN' . $aptCode . ' HD' . $inv->InvoiceId,
                'items' => $items,
            ],
        ];
    });

    $firstMeta = $statusMeta($firstInvoice?->Status);
@endphp

<div class="space-y-8 sm:space-y-10">
    <!-- Header Title & Subtitle -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="text-[12.5px] font-semibold text-[#6B7280] mb-1.5 flex items-center gap-1.5">
                <span>Cổng cư dân</span>
                <span>/</span>
                <span class="text-[#111827]">{{ $buildingName }}</span>
            </div>
            <h1 class="text-[26px] font-bold text-[#111827] tracking-tight">
                Hóa đơn và thanh toán
            </h1>
            <span class="sr-only">Hóa đơn & thanh toán</span>
            <p class="mt-1.5 text-[13.5px] text-[#6B7280]">
                Căn {{ $aptNum }} · {{ $unpaidCount }} hóa đơn chờ thanh toán · Công nợ: {{ number_format((float) $debtTotal, 0, ',', '.') }} đ · Chỉ xem hóa đơn thuộc căn hộ của bạn.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            @if (($apartments ?? collect())->count() > 1)
                <form method="GET" action="{{ route('portal.invoices') }}">
                    <select
                        name="apartment_id"
                        onchange="this.form.submit()"
                        class="h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[10px] text-[13px] font-medium text-[#111827] focus:outline-none focus:border-[#0E4D3C] cursor-pointer"
                    >
                        <option value="">Tất cả căn hộ ({{ $apartments->count() }})</option>
                        @foreach ($apartments as $aptOpt)
                            <option value="{{ $aptOpt->ApartmentId }}" {{ (int) ($selectedApartmentId ?? 0) === (int) $aptOpt->ApartmentId ? 'selected' : '' }}>
                                Căn {{ $aptOpt->ApartmentNumber }}
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif
            <button type="button" onclick="openPaymentModal()" class="inline-flex items-center gap-2 px-4 py-2.5 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-[13px] font-semibold rounded-[10px] shadow-xs transition-colors cursor-pointer shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                <span>Hướng dẫn thanh toán</span>
            </button>
        </div>
    </div>

    <!-- Outstanding Balance Card -->
    <div class="bg-white border border-[#E5E7EB] rounded-[18px] p-7 sm:p-8 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-6">
        <div>
            <div class="flex items-center gap-2">
                @if($debtTotal > 0)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11.5px] font-semibold bg-amber-50 text-amber-700 border border-amber-200/60">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                        Chờ thanh toán
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11.5px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/60">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Đã hoàn tất
                    </span>
                @endif
                <span class="text-[13px] font-medium text-[#6B7280]">Công nợ căn {{ $aptNum }}</span>
            </div>
            <div class="text-[30px] sm:text-[34px] font-black text-[#111827] mt-2 tracking-tight font-mono">
                {{ number_format((float) $debtTotal, 0, ',', '.') }} đ
            </div>
            <div class="text-[13px] text-[#6B7280] mt-1">
                @if($unpaidCount > 0)
                    Bao gồm {{ $unpaidCount }} hóa đơn chưa thanh toán (Kỳ {{ $unpaidPeriods }})
                @else
                    Không có hóa đơn tồn đọng cho căn {{ $aptNum }}
                @endif
            </div>
        </div>

        @if($unpaidCount > 0)
            <div class="flex items-center gap-3">
                <button type="button" onclick="openPaymentModal()" class="px-5 py-2.5 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white font-semibold text-[13px] rounded-[10px] shadow-xs transition-colors cursor-pointer">
                    Thanh toán ngay
                </button>
            </div>
        @endif
    </div>

    @if($invoices->isEmpty())
        <div class="bg-white border border-[#E5E7EB] rounded-[18px] p-10 text-center shadow-2xs">
            <div class="text-[16px] font-bold text-[#111827]">Chưa có hóa đơn nào cho căn hộ {{ $aptNum }}</div>
            <p class="mt-1.5 text-[13px] text-[#6B7280]">Khi Ban quản lý phát hành thông báo phí mới, hóa đơn sẽ hiển thị tại đây.</p>
        </div>
    @else
    <!-- Invoice List Table -->
    <div class="bg-white border border-[#E5E7EB] rounded-[18px] overflow-hidden shadow-2xs" id="invoiceTabs">
        <div class="px-5 py-3.5 border-b border-[#E5E7EB] flex items-center justify-between bg-[#F9FAFB]">
            <div class="text-[13px] font-bold text-[#111827]">Danh sách hóa đơn ({{ $invoices->count() }})</div>
            <div class="text-[12px] text-[#6B7280]">Chọn một hóa đơn để xem chi tiết & thanh toán</div>
        </div>
        <div class="overflow-x-auto max-h-[320px] overflow-y-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-[#F9FAFB] sticky top-0 z-10 border-b border-[#E5E7EB] text-[11.5px] font-semibold uppercase tracking-wider text-[#6B7280]">
                    <tr>
                        <th class="px-5 py-2.5">Mã HĐ</th>
                        <th class="px-4 py-2.5">Căn hộ</th>
                        <th class="px-4 py-2.5">Kỳ phí</th>
                        <th class="px-4 py-2.5">Hạn TT</th>
                        <th class="px-4 py-2.5 text-right">Tổng tiền</th>
                        <th class="px-5 py-2.5 text-right">Trạng thái</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F3F4F6] text-[13px]">
                    @foreach($invoices as $inv)
                        @php
                            $isActive = $firstInvoice && $inv->InvoiceId === $firstInvoice->InvoiceId;
                            $invAptNum = $inv->apartment?->ApartmentNumber ?? '—';
                            $invDue = $inv->DueDate ? \Carbon\Carbon::parse($inv->DueDate)->format('d/m/Y') : '—';
                            $invStatusBadge = match ($inv->Status) {
                                'PAID' => ['Đã thanh toán', 'bg-[#E4EFE9] text-[#0E4D3C]'],
                                'PENDING_RECONCILIATION' => ['Chờ đối soát', 'bg-blue-50 text-blue-700'],
                                'OVERDUE' => ['Quá hạn', 'bg-red-50 text-red-700'],
                                'CANCELLED' => ['Đã hủy', 'bg-gray-100 text-[#6B7280]'],
                                default => ['Chờ thanh toán', 'bg-amber-50 text-[#B45309]'],
                            };
                        @endphp
                        <tr
                            onclick="switchInvoice({{ $inv->InvoiceId }}); document.getElementById('invMainTitle')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });"
                            id="tab-inv-{{ $inv->InvoiceId }}"
                            data-invoice-tab="{{ $inv->InvoiceId }}"
                            class="cursor-pointer transition-colors {{ $isActive ? 'bg-[#E4EFE9]/60 font-semibold' : 'hover:bg-[#F9FAFB]' }}"
                        >
                            <td class="px-5 py-3 font-mono text-[#111827]">#{{ $inv->InvoiceId }}</td>
                            <td class="px-4 py-3 font-semibold text-[#0E4D3C]">Căn {{ $invAptNum }}</td>
                            <td class="px-4 py-3 text-[#374151]">
                                {{ $inv->BillingPeriod }}
                                <span class="sr-only">THÔNG BÁO PHÍ · {{ $inv->BillingPeriod }}</span>
                            </td>
                            <td class="px-4 py-3 text-[#6B7280] font-mono text-[12.5px]">{{ $invDue }}</td>
                            <td class="px-4 py-3 text-right font-mono font-bold text-[#111827]">{{ number_format((float) $inv->TotalAmount, 0, ',', '.') }} đ</td>
                            <td class="px-5 py-3 text-right">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-[6px] text-[11.5px] font-semibold {{ $invStatusBadge[1] }}">
                                    {{ $invStatusBadge[0] }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Main 2-column layout -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-8 items-start">
        <!-- Left: Thông báo phí (8 cols on xl) -->
        <div class="xl:col-span-8 bg-white border border-[#E5E7EB] rounded-[18px] p-6 sm:p-8 shadow-xs">
            <!-- Invoice Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-6 sm:pb-7 border-b border-[#F3F4F6] gap-4">
                <div>
                    <div class="text-[12px] font-bold text-[#0E4D3C] uppercase tracking-wider">
                        GGMB RESIDENCE / {{ strtoupper($buildingName) }}
                    </div>
                    <h2 class="text-[24px] font-bold text-[#111827] mt-1.5 tracking-tight" id="invMainTitle">
                        THÔNG BÁO PHÍ
                    </h2>
                    <span class="sr-only" id="invSrTitle">THÔNG BÁO PHÍ · {{ $firstInvoice->BillingPeriod }}</span>
                    <div class="text-[13px] text-[#6B7280] mt-1.5" id="invSubtitle">
                        Hóa đơn #{{ $firstInvoice->InvoiceId }} · Kỳ phí {{ $firstInvoice->BillingPeriod }} · Hạn {{ $firstInvoice->DueDate ? \Carbon\Carbon::parse($firstInvoice->DueDate)->format('d/m/Y') : '—' }}
                    </div>
                    @php
                        $firstPaidAt = $firstInvoice->PaidAt ? \Carbon\Carbon::parse($firstInvoice->PaidAt)->format('d/m/Y H:i') : null;
                        $firstPayType = match ($firstInvoice->PaymentType) {
                            'CASH' => 'Tiền mặt (Tại quầy)',
                            'TRANSFER' => 'Chuyển khoản (Online)',
                            default => null,
                        };
                        $firstPaidMeta = $firstPaidAt ? 'Đã thanh toán lúc ' . $firstPaidAt . ($firstPayType ? ' · ' . $firstPayType : '') : '';
                    @endphp
                    <div class="text-[12.5px] font-medium text-[#0E4D3C] mt-1 {{ $firstPaidMeta === '' ? 'hidden' : '' }}" id="invPaidMeta">
                        {{ $firstPaidMeta }}
                    </div>
                </div>

                <div class="sm:text-right">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-[12px] font-semibold border {{ $firstMeta['badge'] }}" id="invStatusBadge">
                        {{ $firstMeta['label'] }}
                    </span>
                    <div class="font-semibold text-[13.5px] text-[#111827] mt-2">
                        Căn hộ {{ $aptNum }} · {{ $user->FullName ?? $user->UserName }}
                    </div>
                </div>
            </div>

            <!-- Items Table Breakdown -->
            <div class="py-6 sm:py-7 border-b border-[#F3F4F6] space-y-4" id="invItemsContainer">
                @forelse($firstInvoice->items as $item)
                    @php
                        $qty = rtrim(rtrim(number_format((float) $item->Quantity, 2, '.', ''), '0'), '.');
                        $unit = $item->feeType?->Unit ?? '';
                        $unitPrice = number_format((float) $item->UnitPrice, 0, ',', '.');
                        $lineAmount = (float) ($item->Amount ?? ($item->Quantity * $item->UnitPrice));
                        $lineTotal = number_format($lineAmount, 0, ',', '.');
                    @endphp
                    <div class="flex items-center justify-between p-5 rounded-[12px] bg-[#F8FAF8] border border-[#E5E7EB]/60">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-[14px] text-[#111827]">{{ $item->feeType?->Name ?? ('Khoản phí #' . $item->FeeTypeId) }}</span>
                                <span class="text-[11px] font-semibold text-emerald-800 bg-[#E4EFE9] px-2 py-0.5 rounded">{{ $item->feeType?->Code ?? 'Dịch vụ' }}</span>
                            </div>
                            <div class="text-[12.5px] text-[#6B7280] mt-1 font-mono">{{ trim($qty . ($unit !== '' ? ' ' . $unit : '')) }} × {{ $unitPrice }} đ = {{ $lineTotal }} đ</div>
                        </div>
                        <div class="font-bold text-[15px] text-[#111827] font-mono">
                            {{ $lineTotal }} đ
                        </div>
                    </div>
                @empty
                    <div class="p-5 rounded-[12px] bg-[#F8FAF8] border border-[#E5E7EB]/60 text-[13px] text-[#6B7280]">
                        Chưa có chi tiết khoản phí cho hóa đơn này.
                    </div>
                @endforelse
            </div>

            <!-- Total Amount Section -->
            <div class="pt-6 sm:pt-7 flex flex-col sm:flex-row sm:items-end justify-between gap-5">
                <div>
                    <div class="text-[12.5px] font-semibold text-[#6B7280] uppercase tracking-wider">Tổng cộng kỳ thanh toán</div>
                    <div class="text-[32px] font-black text-[#0E4D3C] mt-1.5 font-mono tracking-tight" id="invTotal">
                        {{ number_format((float) $firstInvoice->TotalAmount, 0, ',', '.') }} đ
                    </div>
                    <p class="text-[12px] text-[#9CA3AF] mt-2 italic">
                        * Thông báo phí không phải hóa đơn thuế và không xác nhận đã nhận tiền.
                    </p>
                </div>

                <div class="text-[12.5px] text-[#6B7280] bg-[#F8FAF8] px-4 py-2.5 rounded-[10px] border border-[#E5E7EB] shrink-0">
                    Đơn vị phát hành: <strong class="text-[#111827]">Ban Quản Lý GGMB</strong>
                </div>
            </div>
        </div>

        <!-- Right: Thanh toán với ban quản lý (4 cols on xl) -->
        <div class="xl:col-span-4 space-y-6">
            <!-- Box hướng dẫn chuyển khoản -->
            <div class="bg-white border border-[#E5E7EB] rounded-[18px] p-6 sm:p-7 shadow-xs space-y-5">
                <div class="flex items-center gap-2.5 pb-4 border-b border-[#F3F4F6]">
                    <div class="w-8 h-8 rounded-[8px] bg-[#E4EFE9] text-[#0E4D3C] flex items-center justify-center font-bold">
                        <svg class="w-4 h-4 text-[#0E4D3C]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                    </div>
                    <h3 class="text-[15px] font-bold text-[#111827]">
                        Thanh toán với ban quản lý
                    </h3>
                </div>

                <p class="text-[12.5px] text-[#6B7280] leading-relaxed">
                    Quý cư dân chuyển khoản theo thông tin bên dưới hoặc đóng tiền mặt tại văn phòng BQL.
                </p>

                <!-- Bank Info Box -->
                <div class="p-4 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[12px] space-y-3 text-[12.5px]">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-[#6B7280]">
                        <span class="text-[12px]">Ngân hàng:</span>
                        <strong class="text-[#111827] sm:text-right">Vietcombank (VCB)</strong>
                    </div>
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-[#6B7280]">
                        <span class="text-[12px]">Số tài khoản:</span>
                        <strong class="text-[#0E4D3C] font-mono text-[14px]">0123 4567 8900</strong>
                    </div>
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-[#6B7280]">
                        <span class="text-[12px]">Chủ tài khoản:</span>
                        <strong class="text-[#111827] sm:text-right break-words">BAN QUẢN LÝ CHUNG CƯ GGMB</strong>
                    </div>
                    <div class="pt-2.5 border-t border-[#E5E7EB] flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-[#6B7280]">
                        <span class="text-[12px]">Nội dung CK:</span>
                        <button type="button" onclick="copyBankSyntax(document.getElementById('invTransferNote')?.innerText || '')" title="Bấm để sao chép cú pháp" class="inline-flex items-center gap-1.5 font-mono bg-white hover:bg-[#E4EFE9]/60 px-2.5 py-1 border border-[#B8D5C7] rounded-[6px] text-[#0E4D3C] font-bold self-start sm:self-auto cursor-pointer transition-colors">
                            <span id="invTransferNote">CAN{{ $aptCode }} HD{{ $firstInvoice->InvoiceId }}</span>
                            <svg class="w-3.5 h-3.5 text-[#0E4D3C]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                        </button>
                    </div>
                </div>

                @php
                    $isFirstDone = in_array($firstInvoice?->Status, ['PAID', 'RECONCILING'], true);
                @endphp
                <div id="invPaymentCtaWrap" class="space-y-3 pt-2 {{ $isFirstDone ? 'hidden' : '' }}">
                    <button type="button" onclick="openPaymentModal()" class="w-full py-2.5 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-center text-[13px] font-semibold rounded-[10px] transition-colors cursor-pointer shadow-xs">
                        Gửi yêu cầu đối chiếu
                    </button>
                    <button type="button" onclick="openPaymentModal()" class="w-full py-2.5 bg-white hover:bg-[#F8FAF8] border border-[#E5E7EB] text-[#374151] text-center text-[13px] font-semibold rounded-[10px] transition-colors cursor-pointer">
                        Thanh toán trực tiếp
                    </button>
                </div>
                <div id="invPaymentDoneNote" class="pt-2 {{ $isFirstDone ? '' : 'hidden' }}">
                    <div class="p-3 rounded-[10px] bg-[#F8FAF8] border border-[#E5E7EB] text-[12.5px] font-medium text-[#374151] text-center">
                        {{ $firstInvoice?->Status === 'PAID' ? 'Hóa đơn này đã được thanh toán hoàn tất.' : 'Hóa đơn đang chờ Ban quản lý đối soát.' }}
                    </div>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="bg-white border border-[#E5E7EB] rounded-[18px] p-5 shadow-xs space-y-2.5">
                <a href="{{ route('portal.tickets') }}" class="flex items-center justify-between p-2.5 rounded-[10px] hover:bg-[#F8FAF8] text-[13px] font-medium text-[#374151] hover:text-[#0E4D3C] transition-colors">
                    <span class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#0E4D3C]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Thắc mắc về chỉ số điện nước?
                    </span>
                    <span>→</span>
                </a>
                <a href="{{ route('portal.dashboard') }}" class="flex items-center justify-between p-2.5 rounded-[10px] hover:bg-[#F8FAF8] text-[13px] font-medium text-[#374151] hover:text-[#0E4D3C] transition-colors">
                    <span class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#0E4D3C]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        Quay về Trang chủ Cư dân
                    </span>
                    <span>→</span>
                </a>
            </div>
        </div>
    </div>
    @endif
</div>

@push('modals')
<!-- Modal Hướng dẫn thanh toán trực tiếp / Đối chiếu -->
<div id="paymentModal" onclick="if (event.target === this) closePaymentModal()" class="fixed inset-x-0 top-[64px] bottom-0 z-[90] flex items-center justify-center bg-slate-900/40 backdrop-blur-[2px] p-4 hidden">
    <div onclick="event.stopPropagation()" class="bg-white rounded-[20px] shadow-2xl border border-[#E5E7EB] max-w-md w-full mx-4 overflow-hidden transform transition-all animate-in fade-in zoom-in-95 duration-200">
        <div class="flex items-center justify-between px-6 py-4 bg-[#F2F6F4] border-b border-[#E5E7EB]">
            <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-full bg-[#E4EFE9] text-[#0E4D3C] flex items-center justify-center font-bold text-xs">
                    <svg class="w-4 h-4 text-[#0E4D3C]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                </div>
                <h3 class="text-[15px] font-bold text-[#111827]">Thông tin thanh toán trực tiếp</h3>
            </div>
            <button type="button" onclick="closePaymentModal()" class="text-[#6B7280] hover:text-[#111827] text-2xl font-bold cursor-pointer leading-none">&times;</button>
        </div>

        <div class="p-6 space-y-3.5 text-[13px] text-[#374151]">
            <p class="font-medium text-[#111827]">Quý cư dân có thể lựa chọn 1 trong 2 hình thức:</p>
            <div class="p-4 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[12px] space-y-1">
                <div class="font-bold text-[#111827]">
                    1. Thanh toán tiền mặt:
                </div>
                <div class="text-[#6B7280] text-[12.5px] leading-relaxed">
                    Tại Văn phòng Ban quản lý chung cư GGMB (Tầng 1 - {{ $buildingName }}). Giờ làm việc: 08:00 - 17:30 các ngày từ thứ 2 đến thứ 7.
                </div>
            </div>

            <div class="p-4 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[12px] space-y-1.5">
                <div class="font-bold text-[#111827]">
                    2. Chuyển khoản ngân hàng:
                </div>
                <div class="text-[#6B7280] text-[12.5px] space-y-1">
                    <div>Ngân hàng: <strong class="text-[#111827]">Vietcombank (VCB)</strong></div>
                    <div>Số tài khoản: <strong class="text-[#0E4D3C] font-mono text-[13px]">0123 4567 8900</strong></div>
                    <div>Chủ tài khoản: <strong class="text-[#111827]">BAN QUẢN LÝ CHUNG CƯ GGMB</strong></div>
                    <div>Cú pháp: <span class="font-mono bg-white px-2 py-0.5 border border-[#B8D5C7] rounded text-[#0E4D3C] font-bold">CAN{{ $aptCode }} THANHTOAN</span></div>
                </div>
            </div>
        </div>

        <div class="flex justify-end px-6 py-4 border-t border-[#E5E7EB] bg-white gap-2.5">
            <button type="button" onclick="closePaymentModal()" class="px-4 py-2 border border-[#E5E7EB] bg-white hover:bg-[#F8FAF8] text-[#374151] text-[13px] font-semibold rounded-[8px] cursor-pointer">
                Đóng
            </button>
            <button type="button" onclick="confirmPaymentRequest()" class="px-5 py-2 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-[13px] font-semibold rounded-[8px] cursor-pointer shadow-xs">
                Đã gửi thanh toán / Xác nhận
            </button>
        </div>
    </div>
</div>
@endpush

<script>
    const invoicesData = @json($invoicesPayload);
    let currentInvoiceId = {{ $firstInvoice?->InvoiceId ?? 'null' }};

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function switchInvoice(id) {
        currentInvoiceId = id;
        const inv = invoicesData[id];
        if (inv) {
            const ctaWrap = document.getElementById('invPaymentCtaWrap');
            const doneNote = document.getElementById('invPaymentDoneNote');
            const isDone = inv.status === 'PAID' || inv.status === 'RECONCILING';
            if (ctaWrap) ctaWrap.classList.toggle('hidden', isDone);
            if (doneNote) {
                doneNote.classList.toggle('hidden', !isDone);
                const noteBox = doneNote.querySelector('div');
                if (noteBox) {
                    noteBox.textContent = inv.status === 'PAID'
                        ? 'Hóa đơn này đã được thanh toán hoàn tất.'
                        : 'Hóa đơn đang chờ Ban quản lý đối soát.';
                }
            }
        }
        if (!inv) return;

        document.getElementById('invSubtitle').innerText = inv.sub;
        const paidMetaEl = document.getElementById('invPaidMeta');
        if (paidMetaEl) {
            paidMetaEl.innerText = inv.paidMeta || '';
            paidMetaEl.classList.toggle('hidden', !inv.paidMeta);
        }
        document.getElementById('invSrTitle').innerText = 'THÔNG BÁO PHÍ · ' + inv.period;
        document.getElementById('invTotal').innerText = inv.total;
        document.getElementById('invTransferNote').innerText = inv.transferNote;

        const statusBadge = document.getElementById('invStatusBadge');
        statusBadge.innerText = inv.statusLabel;
        statusBadge.className = 'inline-flex items-center px-3 py-1 rounded-full text-[12px] font-semibold border ' + inv.statusBadge;

        const itemsHtml = (inv.items && inv.items.length)
            ? inv.items.map(item => `
                <div class="flex items-center justify-between p-5 rounded-[12px] bg-[#F8FAF8] border border-[#E5E7EB]/60">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-[14px] text-[#111827]">${escapeHtml(item.name)}</span>
                            <span class="text-[11px] font-semibold text-emerald-800 bg-[#E4EFE9] px-2 py-0.5 rounded">${escapeHtml(item.category)}</span>
                        </div>
                        <div class="text-[12.5px] text-[#6B7280] mt-1 font-mono">${escapeHtml(item.formula)}</div>
                    </div>
                    <div class="font-bold text-[15px] text-[#111827] font-mono">${escapeHtml(item.total)}</div>
                </div>
            `).join('')
            : `<div class="p-5 rounded-[12px] bg-[#F8FAF8] border border-[#E5E7EB]/60 text-[13px] text-[#6B7280]">Chưa có chi tiết khoản phí cho hóa đơn này.</div>`;

        document.getElementById('invItemsContainer').innerHTML = itemsHtml;

        document.querySelectorAll('[data-invoice-tab]').forEach(tab => {
            const tabId = Number(tab.getAttribute('data-invoice-tab'));
            const oldDot = tab.querySelector('[data-active-dot]');
            if (oldDot) oldDot.remove();

            if (tabId === Number(id)) {
                tab.className = 'px-4 py-2 rounded-[10px] border border-[#0E4D3C] bg-[#E4EFE9] text-[#0E4D3C] font-bold text-[13px] shadow-2xs transition-all cursor-pointer flex items-center gap-2';
                const dot = document.createElement('span');
                dot.className = 'w-1.5 h-1.5 rounded-full bg-[#0E4D3C]';
                dot.setAttribute('data-active-dot', '');
                tab.appendChild(dot);
            } else {
                tab.className = 'px-4 py-2 rounded-[10px] border border-transparent bg-white text-[#6B7280] hover:text-[#111827] hover:border-[#E5E7EB] font-medium text-[13px] transition-all cursor-pointer flex items-center gap-2';
            }
        });
    }

    function openPaymentModal() {
        document.getElementById('paymentModal').classList.remove('hidden');
    }

    function closePaymentModal() {
        document.getElementById('paymentModal').classList.add('hidden');
    }

    async function confirmPaymentRequest() {
        const activeId = currentInvoiceId || Object.keys(invoicesData)[0];
        if (!activeId) {
            closePaymentModal();
            return;
        }

        if (window.startTopProgress) window.startTopProgress();
        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch(`/portal/invoices/${activeId}/confirm-payment`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });
            const data = await res.json().catch(() => ({}));
            closePaymentModal();

            if (!res.ok) {
                if (window.showToast) window.showToast(data.message || 'Không thể gửi yêu cầu đối soát.', 'error');
                return;
            }

            if (window.showToast) {
                window.showToast(data.message || 'Đã gửi yêu cầu đối soát! Ban quản lý sẽ kiểm tra và xác nhận trong 24h.', 'success');
            }

            const pageRes = await fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (pageRes.ok) {
                const html = await pageRes.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const curMain = document.querySelector('main');
                const newMain = doc.querySelector('main');
                if (curMain && newMain) curMain.innerHTML = newMain.innerHTML;
            }
        } catch (err) {
            closePaymentModal();
            if (window.showToast) window.showToast('Lỗi kết nối máy chủ.', 'error');
        } finally {
            if (window.doneTopProgress) window.doneTopProgress();
        }
    }

    function copyBankSyntax(text) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(() => {
                if (window.showToast) window.showToast('Đã sao chép nội dung chuyển khoản: ' + text);
            });
        } else {
            if (window.showToast) window.showToast('Nội dung chuyển khoản: ' + text);
        }
    }
</script>
@endsection
