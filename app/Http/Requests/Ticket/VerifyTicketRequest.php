<?php

namespace App\Http\Requests\Ticket;

use App\Http\Requests\Concerns\HandlesEncodedUploads;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class VerifyTicketRequest extends FormRequest
{
    use HandlesEncodedUploads;

    public function authorize(): bool
    {
        return strtoupper((string) ($this->user()?->Role ?? '')) === 'MANAGER';
    }

    protected function prepareForValidation(): void
    {
        $this->hydrateEncodedFiles(['after_image']);

        if (! $this->has('action') && $this->has('verify_action')) {
            $this->merge([
                'action' => $this->input('verify_action'),
            ]);
        }

        if (! $this->has('notes') && $this->has('result')) {
            $this->merge([
                'notes' => $this->input('result'),
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'required_if:action,REOPEN', 'string', 'max:500'],
            'action' => ['nullable', 'string', 'in:RESOLVE,CLOSE,REOPEN,PROCESSING'],
            'confirmed' => ['nullable', 'boolean'],
            'require_confirm' => ['nullable', 'boolean'],
            'after_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp', 'max:10240'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $action = strtoupper((string) $this->input('action', ''));
            if ($action === 'CLOSE' && $this->boolean('require_confirm') && ! $this->boolean('confirmed')) {
                $validator->errors()->add('confirmed', 'Vui lòng tích xác nhận đã kiểm tra trước khi đóng phiếu.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'notes.required_if' => 'Vui lòng nhập lý do trả lại xử lý để bộ phận phụ trách khắc phục.',
            'after_image.file' => 'Ảnh nghiệm thu không hợp lệ.',
            'after_image.uploaded' => 'Không thể tải ảnh lên (dung lượng vượt giới hạn máy chủ). Vui lòng chọn ảnh nhỏ hơn 10MB.',
            'after_image.mimes' => 'Ảnh nghiệm thu chỉ hỗ trợ định dạng JPG, PNG, GIF hoặc WEBP.',
            'after_image.max' => 'Dung lượng ảnh nghiệm thu không được vượt quá 10MB.',
        ];
    }
}
