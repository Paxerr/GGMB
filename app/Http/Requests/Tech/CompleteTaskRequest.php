<?php

namespace App\Http\Requests\Tech;

use App\Http\Requests\Concerns\HandlesEncodedUploads;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CompleteTaskRequest extends FormRequest
{
    use HandlesEncodedUploads;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->hydrateEncodedFiles(['result_image']);

        if (! $this->has('content') && $this->has('result_content')) {
            $this->merge([
                'content' => $this->input('result_content'),
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'content' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', 'string', 'in:RESOLVED,PROCESSING'],
            'result_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp,mp4,mov,webm', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'result_image.file' => 'Tệp minh chứng không hợp lệ.',
            'result_image.uploaded' => 'Không thể tải tệp lên (dung lượng vượt giới hạn máy chủ). Vui lòng chọn tệp nhỏ hơn 10MB.',
            'result_image.mimes' => 'Tệp minh chứng chỉ hỗ trợ ảnh (JPG, PNG, GIF, WEBP) hoặc video (MP4, MOV, WEBM).',
            'result_image.max' => 'Dung lượng tệp minh chứng không được vượt quá 10MB.',
        ];
    }
}
