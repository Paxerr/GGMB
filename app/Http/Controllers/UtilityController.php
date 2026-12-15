<?php

namespace App\Http\Controllers;

use App\DTOs\MeterReadingDTO;
use App\Exceptions\BusinessException;
use App\Http\Requests\Utility\CorrectMeterReadingRequest;
use App\Http\Requests\Utility\StoreFirstTimeReadingRequest;
use App\Models\Apartment;
use App\Models\FeeType;
use App\Models\MeterReading;
use App\Services\UtilityService;
use App\Support\BillingPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UtilityController extends Controller
{
    /**
     * Sổ chỉ số điện nước (SCR-MTR-01).
     */
    public function index(Request $request): View
    {
        $apartments = Apartment::where('IsDeleted', false)
            ->orderBy('ApartmentNumber')
            ->get();

        $query = MeterReading::with(['apartment', 'feeType', 'recordedBy']);

        // Lọc theo loại phí (Điện / Nước)
        if ($request->filled('type') && $request->input('type') !== 'ALL') {
            $typeInput = trim((string) $request->input('type'));
            $query->whereHas('feeType', function ($q) use ($typeInput): void {
                $q->where('Name', 'like', "%{$typeInput}%")
                    ->orWhere('Code', 'like', "%{$typeInput}%");
            });
        }

        // Lọc theo Căn hộ
        if ($request->filled('apartment_id')) {
            $query->where('ApartmentId', (int) $request->input('apartment_id'));
        }

        // Lọc theo Kỳ ghi
        if ($request->filled('period')) {
            $query->whereIn('BillingPeriod', BillingPeriod::variants((string) $request->input('period')));
        }

        $paginated = $query
            ->orderByRaw("CASE WHEN BillingPeriod LIKE '__/____' THEN SUBSTR(BillingPeriod, 4, 4) ELSE SUBSTR(BillingPeriod, 1, 4) END DESC")
            ->orderByRaw("CASE WHEN BillingPeriod LIKE '__/____' THEN SUBSTR(BillingPeriod, 1, 2) ELSE SUBSTR(BillingPeriod, 6, 2) END DESC")
            ->orderBy('ApartmentId')
            ->paginate(10)
            ->withQueryString();

        $mappedItems = $paginated->getCollection()->map(function (MeterReading $mr) {
            $isElec = str_contains(strtolower($mr->feeType?->Name ?? ''), 'điện') || str_contains(strtoupper($mr->feeType?->Code ?? ''), 'ELEC');
            $unit = $isElec ? 'kWh' : 'm³';

            return (object) [
                'id' => $mr->MeterReadingId,
                'apartment' => $mr->apartment?->ApartmentNumber ?? '—',
                'type' => $mr->feeType?->Name ?? ($isElec ? 'Điện' : 'Nước'),
                'period' => $mr->BillingPeriod,
                'old_num' => (float) $mr->PreviousReading,
                'new_num' => (float) $mr->CurrentReading,
                'usage' => (float) $mr->Consumption,
                'recorder' => $mr->recordedBy ? ($mr->recordedBy->FullName ?: $mr->recordedBy->UserName) : 'Hệ thống',
                'unit' => $unit,
                'recorded_at' => $mr->RecordedAt ? $mr->RecordedAt->format('d/m/Y H:i') : '—',
            ];
        });

        $readings = new LengthAwarePaginator(
            $mappedItems,
            $paginated->total(),
            $paginated->perPage(),
            $paginated->currentPage(),
            ['path' => LengthAwarePaginator::resolveCurrentPath(), 'query' => $request->query()]
        );

        $periods = MeterReading::query()
            ->select('BillingPeriod')
            ->distinct()
            ->pluck('BillingPeriod')
            ->map(fn (string $period): string => BillingPeriod::normalize($period))
            ->push(now()->format('m/Y'))
            ->filter()
            ->unique()
            ->sortByDesc(fn (string $period): int => BillingPeriod::toSortKey($period))
            ->values();

        $utilityFeeTypes = FeeType::where('IsActive', true)
            ->whereIn('Code', FeeType::UTILITY_CODES)
            ->orderBy('FeeTypeId')
            ->get();

        return view('utilities.index', [
            'readings' => $readings,
            'apartments' => $apartments,
            'periods' => $periods,
            'utilityFeeTypes' => $utilityFeeTypes,
        ]);
    }

    /**
     * Lưu đính chính chỉ số (SCR-MTR-04).
     */
    public function correct(CorrectMeterReadingRequest $request, UtilityService $utilityService): RedirectResponse|JsonResponse
    {
        $id = (int) $request->validated('MeterReadingId');
        $meterReading = MeterReading::findOrFail($id);

        $prev = (float) $request->validated('PreviousReading');
        $curr = (float) $request->validated('CurrentReading');

        if ($curr < $prev) {
            throw new BusinessException('Chỉ số mới không được nhỏ hơn chỉ số cũ.');
        }

        $utilityService->ensurePeriodNotPaid((int) $meterReading->ApartmentId, (string) $meterReading->BillingPeriod);

        $syncedInvoice = false;
        DB::transaction(function () use ($meterReading, $prev, $curr, $utilityService, &$syncedInvoice): void {
            $meterReading->update([
                'PreviousReading' => $prev,
                'CurrentReading' => $curr,
                'Consumption' => $curr - $prev,
                'RecordedByUserId' => auth()->id() ?? $meterReading->RecordedByUserId,
                'RecordedAt' => now(),
            ]);

            $syncedInvoice = $utilityService->syncUnpaidInvoice($meterReading);
        });

        $msg = "Đã đính chính chỉ số cho căn hộ {$meterReading->apartment?->ApartmentNumber} thành công."
            .($syncedInvoice ? ' Hóa đơn chưa thanh toán cùng kỳ đã được cập nhật lại.' : '');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'data' => $meterReading,
            ]);
        }

        return redirect()->route('utilities.index')
            ->with('success', $msg);
    }

    /**
     * Lưu nhập chỉ số lần đầu (SCR-MTR-05).
     */
    public function firstTime(StoreFirstTimeReadingRequest $request, UtilityService $utilityService): RedirectResponse|JsonResponse
    {
        $aptId = (int) $request->validated('ApartmentId');
        $feeTypeId = (int) $request->validated('FeeTypeId');
        $period = BillingPeriod::normalize((string) $request->validated('BillingPeriod'));

        $exists = MeterReading::where('ApartmentId', $aptId)
            ->where('FeeTypeId', $feeTypeId)
            ->whereIn('BillingPeriod', BillingPeriod::variants($period))
            ->exists();

        if ($exists) {
            throw new BusinessException("Chỉ số kỳ {$period} của căn hộ này đã được ghi nhận trước đó.");
        }

        $utilityService->ensurePeriodNotPaid($aptId, $period);

        $dto = MeterReadingDTO::fromFirstTimeRequest($request, auth()->id() ?? 1);
        $reading = null;
        DB::transaction(function () use ($dto, $utilityService, &$reading): void {
            $reading = MeterReading::create($dto->toModelArray());
            $utilityService->syncUnpaidInvoice($reading);
        });

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Nhập chỉ số ban đầu thành công.',
                'data' => $reading,
            ]);
        }

        return redirect()->route('utilities.index')
            ->with('success', 'Nhập chỉ số ban đầu thành công.');
    }
}
