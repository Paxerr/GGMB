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
use Carbon\Carbon;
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
            $query->where('BillingPeriod', $period);
        }

        $paginated = $query->orderByDesc('BillingPeriod')->orderBy('InvoiceId')->paginate(10)->withQueryString();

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
                'period' => $inv->BillingPeriod,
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

        $existingPeriodsByApt = Invoice::where('Status', '!=', 'CANCELLED')
            ->get(['ApartmentId', 'BillingPeriod'])
            ->groupBy('ApartmentId')
            ->map(fn ($rows) => $rows->pluck('BillingPeriod')->values()->all())
            ->toArray();

        $vehicleCountsByApt = Vehicle::where('IsDeleted', false)
            ->get(['ApartmentId', 'VehicleType'])
            ->groupBy('ApartmentId');

        $apartmentBillingData = $apartments->mapWithKeys(function (Apartment $apt) use ($vehicleCountsByApt): array {
            $aptVehicles = $vehicleCountsByApt->get($apt->ApartmentId, collect());
            $carCount = $aptVehicles->filter(fn ($v) => str_contains(strtoupper((string) $v->VehicleType), 'CAR') || str_contains(mb_strtolower((string) $v->VehicleType), 'ô tô'))->count();
            $motoCount = $aptVehicles->count() - $carCount;

            return [
                $apt->ApartmentId => [
                    'area' => (float) ($apt->Area ?? 0),
                    'vehicles' => $aptVehicles->count(),
                    'vehicles_moto' => $motoCount,
                    'vehicles_car' => $carCount,
                ],
            ];
        })->toArray();

        $meterReadingsByAptPeriod = [];
        $allReadings = MeterReading::with('feeType:FeeTypeId,Code')
            ->get(['ApartmentId', 'FeeTypeId', 'BillingPeriod', 'Consumption', 'CurrentReading', 'PreviousReading']);

        foreach ($allReadings as $mr) {
            $key = $mr->ApartmentId.'|'.$mr->BillingPeriod;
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
            ->push(now()->format('m/Y'))
            ->filter()
            ->unique()
            ->sortByDesc(function (string $p): string {
                $parts = explode('/', $p);

                return count($parts) === 2 ? "{$parts[1]}-{$parts[0]}" : $p;
            })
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
            'electric' => $resolveFeeTypeId(['ELECTRIC', 'ELEC']) ?? 1,
            'water' => $resolveFeeTypeId(['WATER']) ?? 2,
            'management' => $resolveFeeTypeId(['MANAGEMENT', 'MGMT']) ?? 3,
            'parking' => $resolveFeeTypeId(['PARKING_MOTO', 'PARKING', 'MOTORBIKE']) ?? 4,
            'parking_car' => $resolveFeeTypeId(['PARKING_CAR']) ?? 5,
            'internet' => $resolveFeeTypeId(['INTERNET']) ?? 6,
        ];

        return [
            'invoices' => $invoices,
            'periods' => $periods,
            'unitPrices' => $unitPrices,
            'feeTypeIds' => $feeTypeIds,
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
        $exists = Invoice::where('ApartmentId', $dto->apartmentId)
            ->where('BillingPeriod', $dto->billingPeriod)
            ->where('Status', '!=', 'CANCELLED')
            ->exists();

        if ($exists) {
            throw new BusinessException("Căn hộ này đã có hóa đơn cho kỳ {$dto->billingPeriod}.");
        }

        if (empty($dto->items)) {
            throw new BusinessException('Vui lòng chọn ít nhất một khoản phí để lập hóa đơn.');
        }

        $createdInvoice = DB::transaction(function () use ($dto): Invoice {
            $apartment = Apartment::findOrFail($dto->apartmentId);
            $today = now()->toDateString();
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
                    ->where('EffectiveFrom', '<=', $today)
                    ->where(function ($q) use ($today): void {
                        $q->whereNull('EffectiveTo')
                            ->orWhere('EffectiveTo', '>=', $today);
                    })
                    ->orderByDesc('EffectiveFrom')
                    ->orderByDesc('FeeRateId')
                    ->first();

                if (! $rate) {
                    throw new BusinessException("Loại phí {$feeType->Name} chưa có đơn giá hiệu lực.");
                }

                $qty = $this->resolveServerQuantity($apartment, $feeType, $dto->billingPeriod, (float) $item['quantity']);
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
                ->where('BillingPeriod', $billingPeriod)
                ->first();

            if (! $reading) {
                return 0.0;
            }

            $consumption = $reading->Consumption ?? ((float) $reading->CurrentReading - (float) $reading->PreviousReading);

            return max(0.0, (float) $consumption);
        }

        if (in_array($code, ['MANAGEMENT', 'MGMT'], true)) {
            return max(0.0, (float) ($apartment->Area ?? 0));
        }

        if (in_array($code, ['PARKING_MOTO', 'PARKING', 'MOTORBIKE'], true)) {
            return (float) Vehicle::where('ApartmentId', $apartment->ApartmentId)
                ->where('IsDeleted', false)
                ->where('VehicleType', 'MOTORBIKE')
                ->count();
        }

        if ($code === 'PARKING_CAR') {
            return (float) Vehicle::where('ApartmentId', $apartment->ApartmentId)
                ->where('IsDeleted', false)
                ->where('VehicleType', 'CAR')
                ->count();
        }

        return max(0.0, $fallbackQty);
    }

    private function resolveCurrentUnitPrice(array $codes, float $fallback): float
    {
        $today = now()->toDateString();
        $feeType = FeeType::whereIn('Code', $codes)->first();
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

        if ($activeRate !== null) {
            return (float) $activeRate;
        }

        $latestRate = FeeRate::where('FeeTypeId', $feeType->FeeTypeId)
            ->orderByDesc('EffectiveFrom')
            ->orderByDesc('FeeRateId')
            ->value('UnitPrice');

        return $latestRate !== null ? (float) $latestRate : $fallback;
    }
}
