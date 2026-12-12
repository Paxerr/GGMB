<?php

namespace App\Http\Controllers;

use App\DTOs\InvoiceDTO;
use App\Exceptions\BusinessException;
use App\Http\Requests\Invoice\CancelInvoiceRequest;
use App\Http\Requests\Invoice\CollectInvoiceRequest;
use App\Http\Requests\Invoice\StoreInvoiceRequest;
use App\Models\Invoice;
use App\Services\InvoiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(
        private readonly InvoiceService $invoiceService
    ) {}

    /**
     * Quản lý hóa đơn (SCR-INV-01).
     */
    public function index(Request $request): View
    {
        $data = $this->invoiceService->getIndexData(
            $request->only(['status', 'apartment_id', 'period']),
            $request->query()
        );

        return view('invoices.index', $data);
    }

    /**
     * Xem & in hóa đơn A4 (SCR-INV-02).
     */
    public function show(int $id): View
    {
        return view('invoices.show', [
            'invoice' => $this->invoiceService->getInvoiceDetail($id),
        ]);
    }

    /**
     * Lập hóa đơn mới (SCR-INV-03).
     */
    public function store(StoreInvoiceRequest $request): RedirectResponse|JsonResponse
    {
        $dto = InvoiceDTO::fromStoreRequest($request, (int) (auth()->id() ?? 1));
        $createdInvoice = $this->invoiceService->createInvoice($dto);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Lập hóa đơn mới thành công.',
                'data' => $createdInvoice,
            ]);
        }

        return redirect()->route('invoices.index')
            ->with('success', 'Lập hóa đơn mới thành công.');
    }

    /**
     * Thu tiền hóa đơn (SCR-INV-04).
     */
    public function collect(int $id, CollectInvoiceRequest $request): RedirectResponse|JsonResponse
    {
        $invoice = Invoice::findOrFail($id);
        $this->invoiceService->collectInvoice($invoice, (string) $request->validated('PaymentType'));

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Xác nhận thu tiền hóa đơn #{$invoice->InvoiceId} thành công.",
                'data' => $invoice,
            ]);
        }

        return redirect()->route('invoices.index')
            ->with('success', "Xác nhận thu tiền hóa đơn #{$invoice->InvoiceId} thành công.");
    }

    /**
     * Hủy hóa đơn (SCR-INV-05).
     */
    public function cancel(int $id, CancelInvoiceRequest $request): RedirectResponse|JsonResponse
    {
        $invoice = Invoice::findOrFail($id);
        $this->invoiceService->cancelInvoice($invoice);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Đã hủy hóa đơn #{$invoice->InvoiceId} thành công.",
                'data' => $invoice,
            ]);
        }

        return redirect()->route('invoices.index')
            ->with('success', "Đã hủy hóa đơn #{$invoice->InvoiceId} thành công.");
    }

    /**
     * Từ chối đối soát thanh toán -> trả hóa đơn về Chờ thanh toán (UNPAID).
     */
    public function rejectPayment(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $invoice = Invoice::findOrFail($id);

        try {
            $this->invoiceService->rejectPayment($invoice);
        } catch (BusinessException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        $message = "Đã từ chối đối soát hóa đơn #{$invoice->InvoiceId} và chuyển về Chờ thanh toán.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return redirect()->route('invoices.index')->with('success', $message);
    }
}
