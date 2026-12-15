<?php

namespace App\Http\Requests\Resident;

use App\Models\Apartment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreResidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'FullName' => $this->input('FullName') ?? $this->input('full_name'),
            'CitizenId' => $this->input('CitizenId') ?? $this->input('citizen_id'),
            'Phone' => $this->input('Phone') ?? $this->input('phone'),
            'Email' => $this->input('Email') ?? $this->input('email'),
            'ApartmentId' => $this->input('ApartmentId') ?? $this->input('apartment_id'),
            'StartDate' => $this->input('StartDate') ?? $this->input('start_date'),
            'EndDate' => $this->input('EndDate') ?? $this->input('end_date'),
            'UserName' => $this->input('UserName') ?? $this->input('user_name'),
            'Password' => $this->input('Password') ?? $this->input('password'),
            'Status' => $this->input('Status') ?? $this->input('status') ?? 'ACTIVE',
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'FullName' => ['required', 'string', 'max:100'],
            'CitizenId' => ['nullable', 'string', 'max:20'],
            'Phone' => ['nullable', 'string', 'max:20'],
            'Email' => ['nullable', 'email', 'max:255'],
            'ApartmentId' => ['nullable'],
            'StartDate' => ['nullable', 'date'],
            'EndDate' => ['nullable', 'date', 'after_or_equal:StartDate'],
            'Status' => ['nullable', 'string', 'in:ACTIVE,INACTIVE'],
            'UserName' => ['nullable', 'string', 'max:50', 'alpha_dash', 'unique:User,UserName'],
            'Password' => ['required', 'string', 'min:6'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'FullName.required' => 'Vui lòng nhập họ tên cư dân.',
            'Password.required' => 'Vui lòng nhập mật khẩu khởi tạo cho cư dân.',
            'Password.min' => 'Mật khẩu phải có ít nhất 6 ký tự.',
            'ApartmentId.exists' => 'Căn hộ đã chọn không tồn tại.',
            'Email.email' => 'Địa chỉ email không đúng định dạng.',
            'EndDate.after_or_equal' => 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $raw = $this->input('apartment_ids') ?? $this->input('ApartmentId') ?? $this->input('apartment_id');
            if ($raw === null || $raw === '' || $raw === []) {
                return;
            }

            $tokens = is_array($raw)
                ? array_map(fn ($item): string => trim((string) $item), $raw)
                : array_map('trim', explode(',', (string) $raw));
            $tokens = array_values(array_filter($tokens, fn (string $t): bool => $t !== ''));

            $parsedIds = [];
            foreach ($tokens as $token) {
                if (! ctype_digit($token) || (int) $token <= 0) {
                    $v->errors()->add('ApartmentId', 'Danh sách căn hộ không hợp lệ.');

                    return;
                }
                $parsedIds[] = (int) $token;
            }

            $parsedIds = array_values(array_unique($parsedIds));
            if ($parsedIds === []) {
                return;
            }

            $apartments = Apartment::whereIn('ApartmentId', $parsedIds)
                ->where('IsDeleted', false)
                ->get(['ApartmentId', 'Status']);

            if ($apartments->count() !== count($parsedIds)) {
                $v->errors()->add('ApartmentId', 'Căn hộ đã chọn không tồn tại hoặc đã bị xóa.');

                return;
            }

            $inactive = $apartments->first(fn (Apartment $apt): bool => in_array($apt->Status, ['SUSPENDED', 'INACTIVE'], true));
            if ($inactive) {
                $v->errors()->add('ApartmentId', 'Không thể gắn cư dân vào căn hộ đang ngừng hoạt động.');
            }
        });
    }
}
