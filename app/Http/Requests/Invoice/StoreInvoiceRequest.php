<?php

namespace App\Http\Requests\Invoice;

use App\Support\BillingPeriod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rawPeriod = $this->input('BillingPeriod') ?? $this->input('period');

        $this->merge([
            'ApartmentId' => $this->input('ApartmentId') ?? $this->input('apartment_id'),
            'BillingPeriod' => is_string($rawPeriod) && BillingPeriod::isValid($rawPeriod)
                ? BillingPeriod::normalize($rawPeriod)
                : $rawPeriod,
            'DueDate' => $this->input('DueDate') ?? $this->input('due_date'),
            'total_amount' => $this->input('total_amount') ?? $this->input('TotalAmount'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'ApartmentId' => ['required', 'integer', 'exists:Apartment,ApartmentId'],
            'BillingPeriod' => ['required', 'string', 'max:7', BillingPeriod::validationRule()],
            'DueDate' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.selected' => ['nullable'],
            'items.*.fee_type_id' => ['required', 'integer', 'exists:FeeType,FeeTypeId'],
            'items.*.quantity' => ['required', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ApartmentId.required' => 'Vui lòng chọn căn hộ lập hóa đơn.',
            'BillingPeriod.required' => 'Vui lòng chọn kỳ hóa đơn (MM/YYYY).',
            'DueDate.required' => 'Vui lòng chọn hạn thanh toán.',
            'items.required' => 'Vui lòng chọn ít nhất một khoản phí.',
            'items.min' => 'Vui lòng chọn ít nhất một khoản phí.',
            'items.*.fee_type_id.exists' => 'Loại phí được chọn không tồn tại.',
            'items.*.quantity.min' => 'Số lượng khoản phí không được âm.',
        ];
    }
}
