<?php

namespace App\DTOs;

use App\Http\Requests\Invoice\StoreInvoiceRequest;
use App\Support\BillingPeriod;

readonly class InvoiceDTO
{
    /**
     * @param  array<int, array{fee_type_id: int, quantity: float, unit_price: float, amount: float}>  $items
     */
    public function __construct(
        public int $apartmentId,
        public string $billingPeriod,
        public float $totalAmount,
        public string $dueDate,
        public string $status = 'UNPAID',
        public ?int $createdByUserId = null,
        public array $items = [],
    ) {}

    public static function fromStoreRequest(StoreInvoiceRequest $request, int $userId): self
    {
        $rawItems = (array) $request->validated('items', []);
        $items = [];

        foreach ($rawItems as $item) {
            $selected = $item['selected'] ?? null;
            if (! in_array($selected, ['1', 1, true, 'true', 'on'], true)) {
                continue;
            }
            $qty = max(0, (float) ($item['quantity'] ?? $item['qty'] ?? 1));

            $items[] = [
                'fee_type_id' => (int) ($item['fee_type_id'] ?? 1),
                'quantity' => $qty,
                'unit_price' => 0.0,
                'amount' => 0.0,
            ];
        }

        return new self(
            apartmentId: (int) $request->validated('ApartmentId'),
            billingPeriod: BillingPeriod::normalize((string) $request->validated('BillingPeriod')),
            totalAmount: 0.0,
            dueDate: (string) $request->validated('DueDate'),
            status: 'UNPAID',
            createdByUserId: $userId,
            items: $items,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toModelArray(): array
    {
        return [
            'ApartmentId' => $this->apartmentId,
            'BillingPeriod' => $this->billingPeriod,
            'TotalAmount' => $this->totalAmount,
            'DueDate' => $this->dueDate,
            'Status' => $this->status,
            'CreatedByUserId' => $this->createdByUserId,
            'CreatedAt' => now(),
        ];
    }
}
