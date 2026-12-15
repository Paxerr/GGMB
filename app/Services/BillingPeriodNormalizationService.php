<?php

namespace App\Services;

use App\Support\BillingPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class BillingPeriodNormalizationService
{
    /**
     * Kiểm tra các nhóm trùng kỳ sau chuẩn hóa trên Invoice và MeterReading.
     *
     * @return array{
     *     invoice_conflicts: array<int, array<string, mixed>>,
     *     meter_reading_conflicts: array<int, array<string, mixed>>,
     *     legacy_invoice_count: int,
     *     legacy_meter_reading_count: int
     * }
     */
    public function inspect(): array
    {
        $invoiceConflicts = [];
        $legacyInvoiceCount = 0;

        if (Schema::hasTable('Invoice')) {
            $invoices = DB::table('Invoice')
                ->orderBy('InvoiceId')
                ->get(['InvoiceId', 'ApartmentId', 'BillingPeriod', 'TotalAmount', 'Status', 'PaymentType', 'PaidAt']);

            $legacyInvoiceCount = $invoices->filter(
                fn ($row): bool => BillingPeriod::normalize((string) $row->BillingPeriod) !== (string) $row->BillingPeriod
            )->count();

            $groupedInvoices = $invoices->groupBy(
                fn ($row): string => $row->ApartmentId.'|'.BillingPeriod::normalize((string) $row->BillingPeriod)
            );

            foreach ($groupedInvoices as $groupKey => $rows) {
                if ($rows->count() <= 1) {
                    continue;
                }

                [$apartmentId, $normalizedPeriod] = explode('|', $groupKey, 2);
                $invoiceIds = $rows->pluck('InvoiceId')->map(fn ($id): int => (int) $id)->values()->all();
                $itemCounts = DB::table('InvoiceItem')
                    ->whereIn('InvoiceId', $invoiceIds)
                    ->selectRaw('InvoiceId, COUNT(*) as cnt')
                    ->groupBy('InvoiceId')
                    ->pluck('cnt', 'InvoiceId')
                    ->all();

                $hasPaymentData = $rows->contains(
                    fn ($r): bool => in_array((string) $r->Status, ['PAID', 'RECONCILING'], true) || $r->PaidAt !== null || $r->PaymentType !== null
                );

                $reasons = ['Phát hiện nhiều hóa đơn cho cùng căn hộ và kỳ thanh toán sau chuẩn hóa'];
                if ($hasPaymentData) {
                    $reasons[] = 'Có dữ liệu thanh toán/đối soát không thể tự động gộp hoặc xóa';
                }
                if ($rows->pluck('TotalAmount')->unique()->count() > 1 || count(array_unique($itemCounts)) > 1) {
                    $reasons[] = 'Tổng tiền hoặc chi tiết hạng mục giữa các hóa đơn khác nhau';
                }

                $invoiceConflicts[] = [
                    'table' => 'Invoice',
                    'apartment_id' => (int) $apartmentId,
                    'normalized_period' => $normalizedPeriod,
                    'record_ids' => $invoiceIds,
                    'raw_periods' => $rows->pluck('BillingPeriod')->values()->all(),
                    'statuses' => $rows->pluck('Status')->values()->all(),
                    'amounts' => $rows->pluck('TotalAmount')->values()->all(),
                    'item_counts' => $itemCounts,
                    'reason' => implode('; ', $reasons),
                ];
            }
        }

        $meterConflicts = [];
        $legacyMeterCount = 0;

        if (Schema::hasTable('MeterReading')) {
            $readings = DB::table('MeterReading')
                ->orderBy('MeterReadingId')
                ->get(['MeterReadingId', 'ApartmentId', 'FeeTypeId', 'BillingPeriod', 'PreviousReading', 'CurrentReading', 'Consumption']);

            $legacyMeterCount = $readings->filter(
                fn ($row): bool => BillingPeriod::normalize((string) $row->BillingPeriod) !== (string) $row->BillingPeriod
            )->count();

            $groupedReadings = $readings->groupBy(
                fn ($row): string => $row->ApartmentId.'|'.$row->FeeTypeId.'|'.BillingPeriod::normalize((string) $row->BillingPeriod)
            );

            foreach ($groupedReadings as $groupKey => $rows) {
                if ($rows->count() <= 1) {
                    continue;
                }

                [$apartmentId, $feeTypeId, $normalizedPeriod] = explode('|', $groupKey, 3);
                $readingIds = $rows->pluck('MeterReadingId')->map(fn ($id): int => (int) $id)->values()->all();

                $meterConflicts[] = [
                    'table' => 'MeterReading',
                    'apartment_id' => (int) $apartmentId,
                    'fee_type_id' => (int) $feeTypeId,
                    'normalized_period' => $normalizedPeriod,
                    'record_ids' => $readingIds,
                    'raw_periods' => $rows->pluck('BillingPeriod')->values()->all(),
                    'consumptions' => $rows->pluck('Consumption')->values()->all(),
                    'reason' => 'Phát hiện nhiều bản ghi MeterReading cho cùng căn hộ, loại phí và kỳ sau chuẩn hóa',
                ];
            }
        }

        return [
            'invoice_conflicts' => $invoiceConflicts,
            'meter_reading_conflicts' => $meterConflicts,
            'legacy_invoice_count' => $legacyInvoiceCount,
            'legacy_meter_reading_count' => $legacyMeterCount,
        ];
    }

    /**
     * Chuẩn hóa toàn bộ dữ liệu không xung đột; nếu còn xung đột thì báo cáo rõ ID và lý do, không xóa/gộp dữ liệu.
     *
     * @return array{normalized_invoices: int, normalized_meter_readings: int}
     */
    public function normalizeOrFail(): array
    {
        $report = $this->inspect();
        $conflicts = array_merge($report['invoice_conflicts'], $report['meter_reading_conflicts']);

        if ($conflicts !== []) {
            foreach ($conflicts as $conflict) {
                Log::error('BillingPeriod normalization conflict detected', $conflict);
            }

            $summaryLines = array_map(function (array $c): string {
                $ids = implode(', ', $c['record_ids']);

                return "[{$c['table']}] ApartmentId={$c['apartment_id']}, Kỳ={$c['normalized_period']}, IDs=[{$ids}]: {$c['reason']}";
            }, $conflicts);

            throw new RuntimeException(
                "Không thể hoàn tất chuẩn hóa BillingPeriod vì phát hiện dữ liệu trùng kỳ cần xử lý thủ công:\n"
                .implode("\n", $summaryLines)
            );
        }

        return DB::transaction(function (): array {
            $normalizedInvoices = 0;
            $normalizedMeterReadings = 0;

            if (Schema::hasTable('Invoice')) {
                $invoices = DB::table('Invoice')->get(['InvoiceId', 'BillingPeriod']);
                foreach ($invoices as $row) {
                    $normalized = BillingPeriod::normalize((string) $row->BillingPeriod);
                    if ($normalized !== (string) $row->BillingPeriod) {
                        DB::table('Invoice')
                            ->where('InvoiceId', $row->InvoiceId)
                            ->update(['BillingPeriod' => $normalized]);
                        $normalizedInvoices++;
                    }
                }
            }

            if (Schema::hasTable('MeterReading')) {
                $readings = DB::table('MeterReading')->get(['MeterReadingId', 'BillingPeriod']);
                foreach ($readings as $row) {
                    $normalized = BillingPeriod::normalize((string) $row->BillingPeriod);
                    if ($normalized !== (string) $row->BillingPeriod) {
                        DB::table('MeterReading')
                            ->where('MeterReadingId', $row->MeterReadingId)
                            ->update(['BillingPeriod' => $normalized]);
                        $normalizedMeterReadings++;
                    }
                }
            }

            return [
                'normalized_invoices' => $normalizedInvoices,
                'normalized_meter_readings' => $normalizedMeterReadings,
            ];
        });
    }
}

