<?php

namespace App\Http\Requests\Resident;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateResidentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $status = $this->input('Status') ?? $this->input('status');
        $rawApt = $this->input('apartment_ids') ?? $this->input('apartment_id');
        $aptIds = [];

        if (is_array($rawApt)) {
            $aptIds = array_values(array_unique(array_filter(array_map('intval', $rawApt))));
        } elseif (is_string($rawApt) && trim($rawApt) !== '') {
            $aptIds = array_values(array_unique(array_filter(array_map('intval', explode(',', $rawApt)))));
        } elseif (is_numeric($rawApt) && (int) $rawApt > 0) {
            $aptIds = [(int) $rawApt];
        }

        $this->merge([
            'Status' => $status ? strtoupper((string) $status) : null,
            'apartment_ids' => $aptIds,
            'apartment_id' => $aptIds[0] ?? null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'Status' => ['required', 'string', 'in:ACTIVE,INACTIVE'],
            'apartment_ids' => ['exclude_unless:Status,ACTIVE', 'required_if:Status,ACTIVE', 'array', 'min:1'],
            'apartment_ids.*' => ['integer', 'exists:Apartment,ApartmentId'],
            'apartment_id' => ['nullable', 'integer', 'exists:Apartment,ApartmentId'],
            'leave_apartment_ids' => ['nullable', 'array'],
            'leave_apartment_ids.*' => ['integer', 'exists:Apartment,ApartmentId'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'Status.required' => 'Vui lòng chọn trạng thái cư trú.',
            'apartment_ids.required_if' => 'Vui lòng chọn ít nhất một căn hộ khi chuyển cư dân sang trạng thái đang cư trú.',
            'apartment_ids.min' => 'Vui lòng chọn ít nhất một căn hộ khi chuyển cư dân sang trạng thái đang cư trú.',
            'apartment_ids.*.exists' => 'Căn hộ được chọn không tồn tại.',
            'apartment_id.exists' => 'Căn hộ được chọn không tồn tại.',
        ];
    }
}
