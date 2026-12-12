<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Http\UploadedFile;

trait HandlesEncodedUploads
{
    /**
     * Khôi phục tệp tải lên từ dữ liệu Base64 dự phòng khi máy chủ PHP giới hạn upload_max_filesize thấp.
     *
     * @param  array<int, string>  $fields
     */
    protected function hydrateEncodedFiles(array $fields): void
    {
        $encodedBag = $this->input('_ggmb_b64_files');
        if (! is_array($encodedBag)) {
            return;
        }

        $hydratedAny = false;

        foreach ($fields as $field) {
            if ($this->hasFile($field) && $this->file($field)?->isValid()) {
                continue;
            }

            $rawPayload = $encodedBag[$field] ?? null;
            if (! is_string($rawPayload) || $rawPayload === '') {
                continue;
            }

            /** @var mixed $decodedJson */
            $decodedJson = json_decode($rawPayload, true);
            if (! is_array($decodedJson)) {
                continue;
            }

            $base64Data = isset($decodedJson['data']) && is_string($decodedJson['data']) ? $decodedJson['data'] : '';
            $originalName = isset($decodedJson['name']) && is_string($decodedJson['name']) && $decodedJson['name'] !== ''
                ? basename($decodedJson['name'])
                : 'attachment.bin';
            $mimeType = isset($decodedJson['type']) && is_string($decodedJson['type']) && $decodedJson['type'] !== ''
                ? $decodedJson['type']
                : 'application/octet-stream';

            if ($base64Data === '' || strlen($base64Data) > 15 * 1024 * 1024) {
                continue;
            }

            if (str_contains($base64Data, ',')) {
                $base64Data = substr($base64Data, strpos($base64Data, ',') + 1);
            }

            $binary = base64_decode($base64Data, true);
            if ($binary === false || $binary === '') {
                continue;
            }

            $tmpPath = tempnam(sys_get_temp_dir(), 'ggmb_up_');
            if ($tmpPath === false) {
                continue;
            }

            if (file_put_contents($tmpPath, $binary) === false) {
                @unlink($tmpPath);

                continue;
            }

            register_shutdown_function(static function () use ($tmpPath): void {
                if (is_file($tmpPath)) {
                    @unlink($tmpPath);
                }
            });

            $uploadedFile = new UploadedFile(
                $tmpPath,
                $originalName,
                $mimeType,
                UPLOAD_ERR_OK,
                true
            );

            $this->files->set($field, $uploadedFile);
            $hydratedAny = true;
        }

        if ($hydratedAny) {
            $this->convertedFiles = null;
        }
    }
}

