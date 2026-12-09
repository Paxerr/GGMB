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
        $this->merge([
            'Status' => $status ? strtoupper((string) $status) : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'Status' => ['required', 'string', 'in:ACTIVE,INACTIVE'],
            'apartment_id' => ['required_if:Status,ACTIVE', 'nullable', 'integer', 'exists:Apartment,ApartmentId'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'Status.required' => 'Vui lòng chọn trạng thái cư trú.',
            'apartment_id.required_if' => 'Vui lòng chọn căn hộ khi chuyển cư dân sang trạng thái đang cư trú.',
            'apartment_id.exists' => 'Căn hộ được chọn không tồn tại.',
        ];
    }
}
