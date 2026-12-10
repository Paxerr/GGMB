<?php

namespace App\Http\Requests\Ticket;

use App\Http\Requests\Concerns\HandlesEncodedUploads;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreTicketRequest extends FormRequest
{
    use HandlesEncodedUploads;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->hydrateEncodedFiles(['attachment']);

        $this->merge([
            'ApartmentId' => $this->input('ApartmentId') ?? $this->input('apartment_id'),
            'Subject' => $this->input('Subject') ?? $this->input('title') ?? $this->input('subject'),
            'Description' => $this->input('Description') ?? $this->input('description'),
            'Category' => $this->input('Category') ?? $this->input('category'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'ApartmentId' => ['nullable', 'integer', 'exists:Apartment,ApartmentId'],
            'Subject' => ['required', 'string', 'max:200'],
            'Description' => ['required', 'string'],
            'Category' => ['required', 'string', 'max:30'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp,mp4,mov,webm,pdf,doc,docx', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'Subject.required' => 'Vui lòng nhập tiêu đề yêu cầu.',
            'Description.required' => 'Vui lòng nhập nội dung chi tiết yêu cầu.',
            'Category.required' => 'Vui lòng chọn danh mục yêu cầu.',
            'attachment.file' => 'Tệp đính kèm không hợp lệ.',
            'attachment.uploaded' => 'Không thể tải tệp lên (dung lượng vượt giới hạn máy chủ). Vui lòng chọn tệp nhỏ hơn 10MB.',
            'attachment.mimes' => 'Tệp đính kèm chỉ hỗ trợ ảnh (JPG, PNG, GIF, WEBP), video (MP4, MOV, WEBM) hoặc tài liệu (PDF, DOC, DOCX).',
            'attachment.max' => 'Dung lượng tệp đính kèm không được vượt quá 10MB.',
        ];
    }
}
