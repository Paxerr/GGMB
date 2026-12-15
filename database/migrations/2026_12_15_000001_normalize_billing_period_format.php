<?php

use App\Services\BillingPeriodNormalizationService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        app(BillingPeriodNormalizationService::class)->normalizeOrFail();
    }

    public function down(): void
    {
        // Không chuyển ngược dữ liệu BillingPeriod đã chuẩn hóa về định dạng hỗn hợp cũ để bảo toàn tính duy nhất.
    }
};
