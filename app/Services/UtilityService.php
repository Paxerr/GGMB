<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\FeeRate;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\MeterReading;
use App\Support\BillingPeriod;
use Illuminate\Support\Facades\Cache;

class UtilityService
{
    /**
     * Ngăn cập nhật chỉ số nếu kỳ hóa đơn của căn hộ đã thanh toán.
     */
    public function ensurePeriodNotPaid(int $apartmentId, string $billingPeriod): void
    {
        $lockedInvoice = Invoice::where('ApartmentId', $apartmentId)
            ->whereIn('BillingPeriod', BillingPeriod::variants($billingPeriod))
            ->whereIn('Status', ['PAID', 'RECONCILING'])
            ->first();

        if ($lockedInvoice) {
            $reason = $lockedInvoice->Status === 'PAID'
                ? 'đã thanh toán'
                : 'đang chờ đối soát thanh toán';
            throw new BusinessException("Không thể cập nhật chỉ số kỳ {$billingPeriod} vì hóa đơn của căn hộ này {$reason}.");
        }
    }

    /**
     * Đồng bộ lại mục điện/nước và tổng tiền nếu căn hộ đã có hóa đơn chưa thanh toán cho kỳ này.
     */
    public function syncUnpaidInvoice(MeterReading $reading): bool
    {
        $invoice = Invoice::where('ApartmentId', $reading->ApartmentId)
            ->whereIn('BillingPeriod', BillingPeriod::variants((string) $reading->BillingPeriod))
            ->whereNotIn('Status', ['PAID', 'CANCELLED', 'RECONCILING'])
            ->first();

        if (! $invoice) {
            return false;
        }

        $consumption = max(0, (float) ($reading->Consumption ?? ((float) $reading->CurrentReading - (float) $reading->PreviousReading)));

        $item = InvoiceItem::where('InvoiceId', $invoice->InvoiceId)
            ->where('FeeTypeId', $reading->FeeTypeId)
            ->first();

        if ($item) {
            $newAmount = round($consumption * (float) $item->UnitPrice);
            $item->update([
                'Quantity' => $consumption,
                'Amount' => $newAmount,
            ]);
        } else {
            $rate = FeeRate::where('FeeTypeId', $reading->FeeTypeId)
                ->orderByDesc('EffectiveFrom')
                ->orderByDesc('FeeRateId')
                ->first();

            if ($rate) {
                InvoiceItem::create([
                    'InvoiceId' => $invoice->InvoiceId,
                    'FeeTypeId' => $reading->FeeTypeId,
                    'FeeRateId' => $rate->FeeRateId,
                    'Quantity' => $consumption,
                    'UnitPrice' => (float) $rate->UnitPrice,
                    'Amount' => round($consumption * (float) $rate->UnitPrice),
                ]);
            }
        }

        $newTotal = (float) InvoiceItem::where('InvoiceId', $invoice->InvoiceId)->sum('Amount');
        $invoice->update(['TotalAmount' => $newTotal]);
        Cache::forget('dashboard_stats');

        return true;
    }
}
