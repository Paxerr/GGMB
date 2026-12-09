<?php

namespace App\Http\Requests\Building;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreFloorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('floor_number') && $this->has('FloorNumber')) {
            $this->merge([
                'floor_number' => $this->input('FloorNumber'),
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'floor_number' => ['required', 'integer', 'min:1', 'max:99'],
            'unit_count' => ['nullable', 'integer', 'min:0', 'max:30'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'floor_number.required' => 'Vui lòng nhập số tầng.',
            'floor_number.integer' => 'Số tầng phải là số nguyên.',
            'floor_number.min' => 'Số tầng phải từ 1 trở lên.',
            'floor_number.max' => 'Số tầng tối đa là 99.',
            'unit_count.integer' => 'Số căn dự kiến phải là số nguyên.',
            'unit_count.min' => 'Số căn dự kiến không được âm.',
            'unit_count.max' => 'Chỉ có thể tạo tối đa 30 căn hộ mẫu mỗi lần.',
            'note.max' => 'Ghi chú không được vượt quá 255 ký tự.',
        ];
    }
}
