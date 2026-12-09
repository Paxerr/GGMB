<?php

namespace App\Http\Requests\Portal;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePortalTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'Subject' => $this->input('Subject') ?? $this->input('title') ?? $this->input('subject'),
            'Description' => $this->input('Description') ?? $this->input('content') ?? $this->input('description'),
            'Category' => $this->input('Category') ?? $this->input('category') ?? 'Kỹ thuật',
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'Subject' => ['required', 'string', 'max:200'],
            'Description' => ['required', 'string'],
            'Category' => ['required', 'string', 'max:50'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp,mp4,mov,webm', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'Subject.required' => 'Vui lòng nhập tiêu đề yêu cầu.',
            'Description.required' => 'Vui lòng nhập chi tiết phản ánh.',
            'attachment.mimes' => 'Tệp đính kèm chỉ hỗ trợ ảnh (JPG, PNG, GIF, WEBP) hoặc video (MP4, MOV, WEBM).',
            'attachment.max' => 'Dung lượng tệp đính kèm không được vượt quá 10MB.',
        ];
    }
}
