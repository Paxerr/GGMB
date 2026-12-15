<?php

namespace App\Http\Requests\Vehicle;

use App\Models\Apartment;
use App\Models\FeeType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rawType = $this->input('VehicleType') ?? $this->input('vehicle_type');

        $this->merge([
            'ApartmentId' => $this->input('ApartmentId') ?? $this->input('apartment_id'),
            'LicensePlate' => $this->input('LicensePlate') ?? $this->input('license_plate'),
            'VehicleType' => is_string($rawType) ? strtoupper(trim($rawType)) : $rawType,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'ApartmentId' => [
                'required',
                'integer',
                Rule::exists('Apartment', 'ApartmentId')->where('IsDeleted', 0),
            ],
            'LicensePlate' => ['required', 'string', 'max:20'],
            'VehicleType' => ['required', 'string', Rule::in(FeeType::allowedVehicleTypes())],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $aptId = $this->input('ApartmentId');
            if ($aptId && is_numeric($aptId)) {
                $apt = Apartment::where('ApartmentId', (int) $aptId)
                    ->where('IsDeleted', false)
                    ->first(['ApartmentId', 'Status']);

                if ($apt && in_array($apt->Status, ['SUSPENDED', 'INACTIVE'], true)) {
                    $v->errors()->add('ApartmentId', 'Không thể đăng ký phương tiện cho căn hộ đang ngừng hoạt động.');
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ApartmentId.required' => 'Vui lòng chọn căn hộ đăng ký phương tiện.',
            'ApartmentId.exists' => 'Căn hộ đã chọn không tồn tại.',
            'LicensePlate.required' => 'Vui lòng nhập biển số xe.',
            'VehicleType.required' => 'Vui lòng chọn loại xe.',
            'VehicleType.in' => 'Loại phương tiện không hợp lệ.',
        ];
    }
}
