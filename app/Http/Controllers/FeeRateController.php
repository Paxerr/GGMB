<?php

namespace App\Http\Controllers;

use App\DTOs\FeeRateDTO;
use App\DTOs\FeeTypeDTO;
use App\Http\Requests\FeeRate\StoreFeeRateRequest;
use App\Http\Requests\FeeRate\StoreFeeTypeRequest;
use App\Http\Requests\FeeRate\UpdateFeeTypeRequest;
use App\Models\FeeType;
use App\Services\FeeRateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeeRateController extends Controller
{
    public function __construct(
        private readonly FeeRateService $feeRateService
    ) {}

    /**
     * Cấu hình biểu phí (SCR-FEE-01).
     */
    public function index(Request $request): View
    {
        $feeRates = $this->feeRateService->getFilteredFeeRates(
            $request->only(['status', 'keyword'])
        );

        return view('fee-rates.index', [
            'feeRates' => $feeRates,
        ]);
    }

    /**
     * Chi tiết loại phí và lịch sử đơn giá (SCR-FEE-02).
     */
    public function show(int $id): View
    {
        return view('fee-rates.show', [
            'feeRate' => $this->feeRateService->getFeeTypeDetail($id),
        ]);
    }

    /**
     * Mở form thêm loại phí mới (SCR-FEE-03).
     */
    public function create(): View
    {
        return view('fee-rates.create');
    }

    /**
     * Lưu loại phí mới vào cơ sở dữ liệu.
     */
    public function store(StoreFeeTypeRequest $request): RedirectResponse|JsonResponse
    {
        $dto = FeeTypeDTO::fromStoreRequest($request);
        $feeType = $this->feeRateService->createFeeType($dto, $request->input('fee_group'));

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Thêm loại phí '{$feeType->Name}' thành công.",
                'data' => $feeType,
            ]);
        }

        return redirect()->route('fee-rates.index')
            ->with('success', "Thêm loại phí '{$feeType->Name}' thành công.");
    }

    /**
     * Chỉnh sửa loại phí (SCR-FEE-04).
     */
    public function edit(int $id): View
    {
        return view('fee-rates.edit', [
            'feeRate' => $this->feeRateService->getFeeTypeSummary($id),
        ]);
    }

    /**
     * Cập nhật thông tin loại phí.
     */
    public function update(int $id, UpdateFeeTypeRequest $request): RedirectResponse|JsonResponse
    {
        $feeType = FeeType::findOrFail($id);
        $dto = FeeTypeDTO::fromUpdateRequest($request, $feeType->Code);
        $this->feeRateService->updateFeeType($feeType, $dto);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Cập nhật thông tin loại phí '{$feeType->Name}' thành công.",
                'data' => $feeType,
            ]);
        }

        return redirect()->route('fee-rates.show', $id)
            ->with('success', "Cập nhật thông tin loại phí '{$feeType->Name}' thành công.");
    }

    /**
     * Màn hình Ngừng sử dụng loại phí (SCR-FEE-05).
     */
    public function deactivate(int $id): View
    {
        return view('fee-rates.deactivate', [
            'feeRate' => $this->feeRateService->getFeeTypeSummary($id),
        ]);
    }

    /**
     * Xác nhận ngừng sử dụng loại phí.
     */
    public function confirmDeactivate(int $id, Request $request): RedirectResponse|JsonResponse
    {
        $feeType = FeeType::findOrFail($id);
        $this->feeRateService->setActiveStatus($feeType, false);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Đã ngừng áp dụng loại phí '{$feeType->Name}'.",
                'data' => $feeType,
            ]);
        }

        return redirect()->route('fee-rates.index')
            ->with('success', "Đã ngừng áp dụng loại phí '{$feeType->Name}'.");
    }

    /**
     * Màn hình Kích hoạt lại loại phí (SCR-FEE-06).
     */
    public function activate(int $id): View
    {
        return view('fee-rates.activate', [
            'feeRate' => $this->feeRateService->getFeeTypeSummary($id),
        ]);
    }

    /**
     * Xác nhận kích hoạt lại loại phí.
     */
    public function confirmActivate(int $id, Request $request): RedirectResponse|JsonResponse
    {
        $feeType = FeeType::findOrFail($id);
        $this->feeRateService->setActiveStatus($feeType, true);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Đã kích hoạt áp dụng lại loại phí '{$feeType->Name}'.",
                'data' => $feeType,
            ]);
        }

        return redirect()->route('fee-rates.index')
            ->with('success', "Đã kích hoạt áp dụng lại loại phí '{$feeType->Name}'.");
    }

    /**
     * Màn hình Thêm đơn giá mới cho loại phí.
     */
    public function createRate(int $id): View
    {
        return view('fee-rates.rates-create', [
            'feeType' => FeeType::findOrFail($id),
        ]);
    }

    /**
     * Lưu đơn giá mới cho loại phí.
     */
    public function storeRate(int $id, StoreFeeRateRequest $request): RedirectResponse|JsonResponse
    {
        $feeType = FeeType::findOrFail($id);
        $dto = FeeRateDTO::fromStoreRequest($request, $feeType->FeeTypeId);
        $rate = $this->feeRateService->addRate($dto);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Đã thêm đơn giá mới cho loại phí '{$feeType->Name}'.",
                'data' => $rate,
            ]);
        }

        return redirect()->route('fee-rates.index')
            ->with('success', "Đã thêm đơn giá mới cho loại phí '{$feeType->Name}'.");
    }
}
