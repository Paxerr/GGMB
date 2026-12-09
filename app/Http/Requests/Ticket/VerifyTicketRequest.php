<?php

namespace App\Http\Requests\Ticket;

use App\Http\Requests\Concerns\HandlesEncodedUploads;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class VerifyTicketRequest extends FormRequest
{
    use HandlesEncodedUploads;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->hydrateEncodedFiles(['after_image']);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string', 'max:500'],
            'action' => ['nullable', 'string', 'in:RESOLVE,CLOSE,REOPEN,PROCESSING'],
            'after_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'after_image.file' => 'Ảnh nghiệm thu không hợp lệ.',
            'after_image.uploaded' => 'Không thể tải ảnh lên (dung lượng vượt giới hạn máy chủ). Vui lòng chọn ảnh nhỏ hơn 10MB.',
            'after_image.mimes' => 'Ảnh nghiệm thu chỉ hỗ trợ định dạng JPG, PNG, GIF hoặc WEBP.',
            'after_image.max' => 'Dung lượng ảnh nghiệm thu không được vượt quá 10MB.',
        ];
    }
}
