<?php

namespace App\Http\Requests\Utility;

use App\Models\FeeType;
use App\Support\BillingPeriod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFirstTimeReadingRequest extends FormRequest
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
            'FeeTypeId' => $this->input('FeeTypeId') ?? $this->input('fee_type_id'),
            'BillingPeriod' => is_string($rawPeriod) && BillingPeriod::isValid($rawPeriod)
                ? BillingPeriod::normalize($rawPeriod)
                : $rawPeriod,
            'PreviousReading' => $this->input('PreviousReading') ?? $this->input('old_num') ?? 0,
            'CurrentReading' => $this->input('CurrentReading') ?? $this->input('new_num'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'ApartmentId' => ['required', 'integer', 'exists:Apartment,ApartmentId'],
            'FeeTypeId' => [
                'required',
                'integer',
                Rule::exists('FeeType', 'FeeTypeId')->where(function ($q): void {
                    $q->where('IsActive', true)->whereIn('Code', FeeType::UTILITY_CODES);
                }),
            ],
            'BillingPeriod' => ['required', 'string', 'max:7', BillingPeriod::validationRule()],
            'PreviousReading' => ['required', 'numeric', 'min:0'],
            'CurrentReading' => ['required', 'numeric', 'min:0', 'gte:PreviousReading'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ApartmentId.required' => 'Vui lòng chọn căn hộ.',
            'FeeTypeId.required' => 'Vui lòng chọn loại dịch vụ (Điện/Nước).',
            'FeeTypeId.exists' => 'Chỉ được phép nhập chỉ số cho loại phí Điện hoặc Nước đang hoạt động.',
            'BillingPeriod.required' => 'Vui lòng nhập kỳ tính phí (MM/YYYY).',
            'CurrentReading.required' => 'Vui lòng nhập chỉ số mới ban đầu.',
            'CurrentReading.gte' => 'Chỉ số mới phải lớn hơn hoặc bằng chỉ số cũ.',
        ];
    }
}
