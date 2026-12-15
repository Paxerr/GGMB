<?php

namespace App\Services;

use App\DTOs\InvoiceDTO;
use App\Exceptions\BusinessException;
use App\Models\Apartment;
use App\Models\FeeRate;
use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\MeterReading;
use App\Models\Vehicle;
use App\Support\BillingPeriod;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    /**
     * Lấy danh sách hóa đơn đã lọc, phân trang cùng số liệu KPI và dữ liệu lập hóa đơn.
     *
     * @param  array<string, mixed>  $filters
     * @param  array<string, mixed>  $queryParams
     * @return array<string, mixed>
     */
    public function getIndexData(array $filters, array $queryParams = []): array
    {
        $apartments = Apartment::where('IsDeleted', false)
            ->orderBy('ApartmentNumber')
            ->get();

        $query = Invoice::with(['apartment.floor.building', 'items.feeType', 'creator']);

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '' && $status !== 'ALL') {
            $query->where('Status', $status);
        }

        if (! empty($filters['apartment_id'])) {
            $query->where('ApartmentId', (int) $filters['apartment_id']);
        }

        $period = trim((string) ($filters['period'] ?? ''));
        if ($period !== '') {
            $query->whereIn('BillingPeriod', BillingPeriod::variants($period));
        }

        $paginated = $query
            ->orderByRaw("CASE WHEN BillingPeriod LIKE '__/____' THEN SUBSTR(BillingPeriod, 4, 4) ELSE SUBSTR(BillingPeriod, 1, 4) END DESC")
            ->orderByRaw("CASE WHEN BillingPeriod LIKE '__/____' THEN SUBSTR(BillingPeriod, 1, 2) ELSE SUBSTR(BillingPeriod, 6, 2) END DESC")
            ->orderBy('InvoiceId')
            ->paginate(10)
            ->withQueryString();

        $mappedInvoices = $paginated->getCollection()->map(function (Invoice $inv): object {
            $statusLabel = match ($inv->Status) {
                'PAID' => 'Đã thanh toán',
                'RECONCILING' => 'Chờ đối soát',
                'OVERDUE' => 'Quá hạn',
                'CANCELLED' => 'Đã hủy',
                default => 'Chờ thanh toán',
            };

            $items = $inv->items->map(function (InvoiceItem $item): array {
                return [
                    'name' => $item->feeType?->Name ?? 'Dịch vụ',
                    'qty' => (float) $item->Quantity,
                    'price' => (float) $item->UnitPrice,
                    'total' => (float) $item->Amount,
                ];
            })->toArray();

            return (object) [
                'id' => $inv->InvoiceId,
                'apartment' => $inv->apartment?->ApartmentNumber ?? '—',
                'period' => BillingPeriod::normalize((string) $inv->BillingPeriod),
                'amount' => (float) $inv->TotalAmount,
                'due_date' => $inv->DueDate ? Carbon::parse($inv->DueDate)->format('d/m/Y') : '—',
                'status' => $inv->Status,
                'status_label' => $statusLabel,
                'items' => $items,
            ];
        });

        $invoices = new LengthAwarePaginator(
            $mappedInvoices,
            $paginated->total(),
            $paginated->perPage(),
            $paginated->currentPage(),
            ['path' => LengthAwarePaginator::resolveCurrentPath(), 'query' => $queryParams]
        );

        $debtQuery = Invoice::whereIn('Status', ['PENDING', 'UNPAID', 'OVERDUE', 'RECONCILING']);
        $debtCount = $debtQuery->count();
        $debtTotal = (float) $debtQuery->sum('TotalAmount');

        $paidQuery = Invoice::where('Status', 'PAID');
        $paidCount = $paidQuery->count();
        $paidTotal = (float) $paidQuery->sum('TotalAmount');

        $overdueQuery = Invoice::where('Status', 'OVERDUE');
        $overdueCount = $overdueQuery->count();
        $overdueTotal = (float) $overdueQuery->sum('TotalAmount');

        $existingPeriodsByApt = Invoice::query()
            ->get(['ApartmentId', 'BillingPeriod'])
            ->groupBy('ApartmentId')
            ->map(fn ($rows) => $rows->pluck('BillingPeriod')->map(fn ($p): string => BillingPeriod::normalize((string) $p))->unique()->values()->all())
            ->toArray();

        $vehicleCountsByApt = Vehicle::where('IsDeleted', false)
            ->get(['ApartmentId', 'VehicleType'])
            ->groupBy('ApartmentId');

        $apartmentBillingData = $apartments->mapWithKeys(function (Apartment $apt) use ($vehicleCountsByApt): array {
            $aptVehicles = $vehicleCountsByApt->get($apt->ApartmentId, collect());
            $vehiclesByType = $aptVehicles
                ->groupBy(fn (Vehicle $v): string => strtoupper(trim((string) $v->VehicleType)))
                ->map(fn ($rows): int => $rows->count())
                ->toArray();

            $motoCount = (int) ($vehiclesByType['MOTORBIKE'] ?? 0);
            $carCount = (int) ($vehiclesByType['CAR'] ?? 0);

            return [
                $apt->ApartmentId => [
                    'area' => (float) ($apt->Area ?? 0),
                    'vehicles' => $aptVehicles->count(),
                    'vehicles_moto' => $motoCount,
                    'vehicles_car' => $carCount,
                    'vehicles_by_type' => $vehiclesByType,
                ],
            ];
        })->toArray();

        $meterReadingsByAptPeriod = [];
        $allReadings = MeterReading::with('feeType:FeeTypeId,Code')
            ->get(['ApartmentId', 'FeeTypeId', 'BillingPeriod', 'Consumption', 'CurrentReading', 'PreviousReading']);

        foreach ($allReadings as $mr) {
            $key = $mr->ApartmentId.'|'.BillingPeriod::normalize((string) $mr->BillingPeriod);
            $code = strtoupper((string) ($mr->feeType?->Code ?? ''));
            $usage = max(0, (float) ($mr->Consumption ?? ((float) $mr->CurrentReading - (float) $mr->PreviousReading)));
            if (in_array($code, ['ELECTRIC', 'ELEC'], true)) {
                $meterReadingsByAptPeriod[$key]['electric'] = $usage;
            } elseif ($code === 'WATER') {
                $meterReadingsByAptPeriod[$key]['water'] = $usage;
            }
        }

        $periods = Invoice::query()
            ->select('BillingPeriod')
            ->distinct()
            ->pluck('BillingPeriod')
            ->map(fn (string $p): string => BillingPeriod::normalize($p))
            ->push(now()->format('m/Y'))
            ->filter()
            ->unique()
            ->sortByDesc(fn (string $p): int => BillingPeriod::toSortKey($p))
            ->values();

        $unitPrices = [
            'electric' => $this->resolveCurrentUnitPrice(['ELECTRIC', 'ELEC'], 3500),
            'water' => $this->resolveCurrentUnitPrice(['WATER'], 18000),
            'management' => $this->resolveCurrentUnitPrice(['MANAGEMENT', 'MGMT'], 12000),
            'parking' => $this->resolveCurrentUnitPrice(['PARKING_MOTO', 'PARKING', 'MOTORBIKE'], 100000),
            'parking_car' => $this->resolveCurrentUnitPrice(['PARKING_CAR'], 1200000),
            'internet' => $this->resolveCurrentUnitPrice(['INTERNET'], 200000),
        ];

        $resolveFeeTypeId = function (array $codes): ?int {
            return FeeType::whereIn('Code', $codes)->where('IsActive', true)->value('FeeTypeId');
        };

        $feeTypeIds = [
            'electric' => $resolveFeeTypeId(['ELECTRIC', 'ELEC']),
            'water' => $resolveFeeTypeId(['WATER']),
            'management' => $resolveFeeTypeId(['MANAGEMENT', 'MGMT']),
            'parking' => $resolveFeeTypeId(['PARKING_MOTO', 'PARKING', 'MOTORBIKE']),
            'parking_car' => $resolveFeeTypeId(['PARKING_CAR']),
            'internet' => $resolveFeeTypeId(['INTERNET']),
        ];

        $extraParkingFees = FeeType::where('IsActive', true)
            ->where('Code', 'like', 'PARKING\_%')
            ->whereNotIn('Code', ['PARKING_MOTO', 'PARKING_CAR'])
            ->orderBy('FeeTypeId')
            ->get()
            ->map(function (FeeType $ft): ?array {
                $vehicleType = FeeType::feeCodeToVehicleType((string) $ft->Code);
                if (! $vehicleType) {
                    return null;
                }

                return [
                    'fee_type_id' => $ft->FeeTypeId,
                    'code' => $ft->Code,
                    'name' => $ft->Name,
                    'vehicle_type' => $vehicleType,
                    'price' => $this->resolveCurrentUnitPrice([(string) $ft->Code], 0),
                ];
            })
            ->filter()
            ->values()
            ->all();

        return [
            'invoices' => $invoices,
            'periods' => $periods,
            'unitPrices' => $unitPrices,
            'feeTypeIds' => $feeTypeIds,
            'extraParkingFees' => $extraParkingFees,
            'apartments' => $apartments,
            'existingPeriodsByApt' => $existingPeriodsByApt,
            'apartmentBillingData' => $apartmentBillingData,
            'meterReadingsByAptPeriod' => $meterReadingsByAptPeriod,
            'debtCount' => $debtCount,
            'debtTotal' => number_format($debtTotal, 0, ',', '.').' đ',
            'paidCount' => $paidCount,
            'paidTotal' => number_format($paidTotal, 0, ',', '.').' đ',
            'overdueCount' => $overdueCount,
            'overdueTotal' => number_format($overdueTotal, 0, ',', '.').' đ',
        ];
    }

    /**
     * Lấy dữ liệu chi tiết hóa đơn để xem và in A4.
     */
    public function getInvoiceDetail(int $id): object
    {
        $inv = Invoice::with(['apartment.floor.building', 'items.feeType', 'creator'])->findOrFail($id);

        $statusLabel = match ($inv->Status) {
            'PAID' => 'Đã thanh toán',
            'RECONCILING' => 'Chờ đối soát',
            'OVERDUE' => 'Quá hạn',
            'CANCELLED' => 'Đã hủy',
            default => 'Chờ thanh toán',
        };

        $items = $inv->items->map(function (InvoiceItem $item): array {
            return [
                'name' => $item->feeType?->Name ?? 'Dịch vụ',
                'qty' => (float) $item->Quantity,
                'price' => (float) $item->UnitPrice,
                'total' => (float) $item->Amount,
            ];
        })->toArray();

        $paymentTypeLabel = match ($inv->PaymentType) {
            'CASH' => 'Tiền mặt (Tại quầy / Offline)',
            'TRANSFER' => 'Chuyển khoản (Online)',
            default => null,
        };

        return (object) [
            'id' => $inv->InvoiceId,
            'apartment' => $inv->apartment?->ApartmentNumber ?? '—',
            'building' => $inv->apartment?->floor?->building?->BuildingName ?? 'Tòa A',
            'period' => $inv->BillingPeriod,
            'due_date' => $inv->DueDate ? Carbon::parse($inv->DueDate)->format('d/m/Y') : '—',
            'paid_at' => $inv->PaidAt ? Carbon::parse($inv->PaidAt)->format('d/m/Y H:i') : null,
            'payment_type' => $inv->PaymentType,
            'payment_type_label' => $paymentTypeLabel,
            'status' => $inv->Status,
            'status_label' => $statusLabel,
            'creator' => $inv->creator?->FullName ?? 'Ban quản lý',
            'items' => $items,
            'total_amount' => (float) $inv->TotalAmount,
        ];
    }

    /**
     * Lập hóa đơn mới cùng các hạng mục chi tiết (kiểm tra trùng kỳ).
     */
    public function createInvoice(InvoiceDTO $dto): Invoice
    {
        if (empty($dto->items)) {
            throw new BusinessException('Vui lòng chọn ít nhất một khoản phí để lập hóa đơn.');
        }

        $normalizedPeriod = BillingPeriod::normalize($dto->billingPeriod);
        $periodVariants = BillingPeriod::variants($normalizedPeriod);

        try {
            $createdInvoice = DB::transaction(function () use ($dto, $normalizedPeriod, $periodVariants): Invoice {
                $exists = Invoice::where('ApartmentId', $dto->apartmentId)
                    ->whereIn('BillingPeriod', $periodVariants)
                    ->lockForUpdate()
                    ->exists();

                if ($exists) {
                    throw new BusinessException("Căn hộ này đã có hóa đơn cho kỳ {$normalizedPeriod} (bao gồm hóa đơn đã hủy).");
                }

                $apartment = Apartment::findOrFail($dto->apartmentId);
                $today = now()->toDateString();
                $periodRange = BillingPeriod::periodDateRange($normalizedPeriod);
                $periodStart = $periodRange['start'] ?? $today;
                $periodEnd = $periodRange['end'] ?? $today;
                $serverTotal = 0.0;
                $resolvedItems = [];

                foreach ($dto->items as $item) {
                    $feeType = FeeType::where('FeeTypeId', $item['fee_type_id'])
                        ->where('IsActive', true)
                        ->first();

                    if (! $feeType) {
                        throw new BusinessException("Loại phí #{$item['fee_type_id']} không tồn tại hoặc đã ngừng áp dụng.");
                    }

                    $rate = FeeRate::where('FeeTypeId', $feeType->FeeTypeId)
                        ->where('EffectiveFrom', '<=', $periodEnd)
                        ->where(function ($q) use ($periodStart): void {
                            $q->whereNull('EffectiveTo')
                                ->orWhere('EffectiveTo', '>=', $periodStart);
                        })
                        ->orderByDesc('EffectiveFrom')
                        ->orderByDesc('FeeRateId')
                        ->first();

                    if (! $rate) {
                        throw new BusinessException("Loại phí {$feeType->Name} chưa có đơn giá hiệu lực.");
                    }

                    $qty = $this->resolveServerQuantity($apartment, $feeType, $normalizedPeriod, (float) $item['quantity']);
                    $unitPrice = (float) $rate->UnitPrice;
                    $amount = round($qty * $unitPrice);
                    $serverTotal += $amount;

                    $resolvedItems[] = [
                        'FeeTypeId' => $feeType->FeeTypeId,
                        'FeeRateId' => $rate->FeeRateId,
                        'Quantity' => $qty,
                        'UnitPrice' => $unitPrice,
                        'Amount' => $amount,
                    ];
                }

                $invoiceData = $dto->toModelArray();
                $invoiceData['BillingPeriod'] = $normalizedPeriod;
                $invoiceData['TotalAmount'] = $serverTotal;

                $invoice = Invoice::create($invoiceData);

                foreach ($resolvedItems as $resolved) {
                    InvoiceItem::create([
                        'InvoiceId' => $invoice->InvoiceId,
                        ...$resolved,
                    ]);
                }

                return $invoice;
            });
        } catch (QueryException $e) {
            $msg = $e->getMessage();
            $isDuplicateInvoice = (string) $e->getCode() === '23000' && (
                str_contains($msg, 'UQ_Invoice_Apartment_BillingPeriod')
                || str_contains($msg, 'Invoice.ApartmentId, Invoice.BillingPeriod')
            );

            if ($isDuplicateInvoice) {
                throw new BusinessException("Căn hộ này đã có hóa đơn cho kỳ {$normalizedPeriod} (bao gồm hóa đơn đã hủy).");
            }

            throw $e;
        }

        Cache::forget('dashboard_stats');

        return $createdInvoice;
    }

    /**
     * Xác nhận thu tiền hóa đơn.
     */
    public function collectInvoice(Invoice $invoice, string $paymentType): Invoice
    {
        if ($invoice->Status === 'PAID') {
            throw new BusinessException('Hóa đơn này đã được thu tiền trước đó.');
        }

        if ($invoice->Status === 'CANCELLED') {
            throw new BusinessException('Không thể thu tiền hóa đơn đã bị hủy.');
        }

        $normalizedPayment = in_array($paymentType, ['Tiền mặt', 'CASH'], true) ? 'CASH' : 'TRANSFER';

        $invoice->update([
            'Status' => 'PAID',
            'PaymentType' => $normalizedPayment,
            'PaidAt' => now(),
        ]);

        Cache::forget('dashboard_stats');

        return $invoice;
    }

    /**
     * Hủy hóa đơn chưa thanh toán.
     */
    public function cancelInvoice(Invoice $invoice): Invoice
    {
        if ($invoice->Status === 'PAID') {
            throw new BusinessException('Không thể hủy hóa đơn đã thanh toán. Vui lòng lập phiếu hoàn tiền nếu cần.');
        }

        $invoice->update([
            'Status' => 'CANCELLED',
        ]);

        Cache::forget('dashboard_stats');

        return $invoice;
    }

    /**
     * Từ chối đối soát thanh toán và trả hóa đơn về trạng thái UNPAID.
     */
    public function rejectPayment(Invoice $invoice): Invoice
    {
        if ($invoice->Status !== 'RECONCILING') {
            throw new BusinessException('Hóa đơn không ở trạng thái chờ đối soát.');
        }

        $invoice->update(['Status' => 'UNPAID']);
        Cache::forget('dashboard_stats');

        return $invoice;
    }

    /**
     * Xác nhận thanh toán chuyển khoản từ cổng cư dân (chuyển sang Chờ đối soát RECONCILING).
     */
    public function markResidentTransferPending(Invoice $invoice): Invoice
    {
        if (in_array($invoice->Status, ['PAID', 'CANCELLED', 'RECONCILING'], true)) {
            throw new BusinessException('Hóa đơn không ở trạng thái có thể gửi xác nhận thanh toán.');
        }

        $invoice->update([
            'Status' => 'RECONCILING',
            'PaymentType' => 'TRANSFER',
        ]);

        Cache::forget('dashboard_stats');

        return $invoice;
    }

    /**
     * Tra cứu đơn giá hiện hành của một nhóm mã loại phí.
     *
     * @param  array<int, string>  $codes
     */
    /**
     * Tính số lượng chuẩn từ dữ liệu DB theo loại phí (không tin số lượng do client gửi lên).
     */
    private function resolveServerQuantity(Apartment $apartment, FeeType $feeType, string $billingPeriod, float $fallbackQty): float
    {
        $code = strtoupper((string) $feeType->Code);

        if (in_array($code, ['ELECTRIC', 'ELEC', 'WATER'], true)) {
            $reading = MeterReading::where('ApartmentId', $apartment->ApartmentId)
                ->where('FeeTypeId', $feeType->FeeTypeId)
                ->whereIn('BillingPeriod', BillingPeriod::variants($billingPeriod))
                ->orderByDesc('MeterReadingId')
                ->first();

            if (! $reading) {
                throw new BusinessException("Căn hộ {$apartment->ApartmentNumber} chưa có chỉ số {$feeType->Name} cho kỳ {$billingPeriod}.");
            }

            $consumption = $reading->Consumption ?? ((float) $reading->CurrentReading - (float) $reading->PreviousReading);

            return max(0.0, (float) $consumption);
        }

        if (in_array($code, ['MANAGEMENT', 'MGMT'], true)) {
            return max(0.0, (float) ($apartment->Area ?? 0));
        }

        if ($code === 'INTERNET') {
            return 1.0;
        }

        $vehicleType = FeeType::feeCodeToVehicleType($code);
        if ($vehicleType !== null) {
            return (float) Vehicle::where('ApartmentId', $apartment->ApartmentId)
                ->where('IsDeleted', false)
                ->where('VehicleType', $vehicleType)
                ->count();
        }

        throw new BusinessException("Loại phí {$feeType->Name} ({$feeType->Code}) chưa có quy tắc tính số lượng hợp lệ.");
    }

    private function resolveCurrentUnitPrice(array $codes, float $fallback): float
    {
        $today = now()->toDateString();
        $feeType = FeeType::whereIn('Code', $codes)->where('IsActive', true)->first();
        if (! $feeType) {
            return $fallback;
        }

        $activeRate = FeeRate::where('FeeTypeId', $feeType->FeeTypeId)
            ->where('EffectiveFrom', '<=', $today)
            ->where(function ($q) use ($today): void {
                $q->whereNull('EffectiveTo')->orWhere('EffectiveTo', '>=', $today);
            })
            ->orderByDesc('EffectiveFrom')
            ->orderByDesc('FeeRateId')
            ->value('UnitPrice');

        return $activeRate !== null ? (float) $activeRate : $fallback;
    }
}
