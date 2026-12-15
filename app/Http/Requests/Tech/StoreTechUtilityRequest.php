<?php

namespace App\Http\Requests\Tech;

use App\Models\FeeType;
use App\Support\BillingPeriod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreTechUtilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('meters') && is_array($this->input('meters')) && ! $this->has('readings')) {
            $readings = [];
            $feeTypeId = (int) ($this->input('fee_type_id') ?? 0);
            $rawPeriod = (string) ($this->input('billing_period') ?? now()->format('m/Y'));
            $period = BillingPeriod::isValid($rawPeriod) ? BillingPeriod::normalize($rawPeriod) : $rawPeriod;
            $prevMeters = (array) $this->input('prev_meters', []);

            foreach ($this->input('meters') as $aptId => $curr) {
                if ($curr !== null && $curr !== '') {
                    $prev = (float) ($prevMeters[$aptId] ?? 0);
                    $readings[] = [
                        'apartment_id' => (int) $aptId,
                        'fee_type_id' => $feeTypeId,
                        'previous_reading' => $prev,
                        'current_reading' => (float) $curr,
                        'billing_period' => $period,
                    ];
                }
            }
            $this->merge(['readings' => $readings]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'readings' => ['required', 'array'],
            'readings.*.apartment_id' => ['required', 'integer', 'exists:Apartment,ApartmentId'],
            'readings.*.fee_type_id' => ['required', 'integer', 'exists:FeeType,FeeTypeId'],
            'readings.*.previous_reading' => ['required', 'numeric', 'min:0'],
            'readings.*.current_reading' => ['required', 'numeric', 'min:0'],
            'readings.*.billing_period' => ['nullable', 'string', 'max:7', BillingPeriod::validationRule()],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $readings = (array) $this->input('readings', []);
            $allowedUtilityFeeIds = FeeType::where('IsActive', true)
                ->whereIn('Code', FeeType::UTILITY_CODES)
                ->pluck('FeeTypeId')
                ->all();
            $seenKeys = [];

            foreach ($readings as $idx => $r) {
                $feeTypeId = (int) ($r['fee_type_id'] ?? 0);
                if (! in_array($feeTypeId, $allowedUtilityFeeIds, true)) {
                    $v->errors()->add("readings.{$idx}.fee_type_id", 'Chỉ được phép nhập chỉ số cho loại phí Điện hoặc Nước đang hoạt động.');
                }

                $prev = (float) ($r['previous_reading'] ?? 0);
                $curr = (float) ($r['current_reading'] ?? 0);
                if ($curr < $prev) {
                    $v->errors()->add("readings.{$idx}.current_reading", 'Chỉ số mới không được nhỏ hơn chỉ số cũ.');
                }

                $key = ($r['apartment_id'] ?? '').'|'.($r['fee_type_id'] ?? '').'|'.($r['billing_period'] ?? '');
                if (isset($seenKeys[$key])) {
                    $v->errors()->add("readings.{$idx}.apartment_id", 'Trùng lặp căn hộ, loại phí và kỳ ghi chỉ số trong cùng lượt gửi.');
                }
                $seenKeys[$key] = true;
            }
        });
    }
}
