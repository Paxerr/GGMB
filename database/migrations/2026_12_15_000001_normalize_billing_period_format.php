<?php

use App\Support\BillingPeriod;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('Invoice')) {
            $legacyInvoices = DB::table('Invoice')
                ->where('BillingPeriod', 'like', '____-__')
                ->get(['InvoiceId', 'ApartmentId', 'BillingPeriod']);

            foreach ($legacyInvoices as $row) {
                $normalized = BillingPeriod::normalize((string) $row->BillingPeriod);
                if ($normalized === $row->BillingPeriod) {
                    continue;
                }

                $duplicateExists = DB::table('Invoice')
                    ->where('ApartmentId', $row->ApartmentId)
                    ->where('BillingPeriod', $normalized)
                    ->where('InvoiceId', '!=', $row->InvoiceId)
                    ->exists();

                if (! $duplicateExists) {
                    DB::table('Invoice')
                        ->where('InvoiceId', $row->InvoiceId)
                        ->update(['BillingPeriod' => $normalized]);
                }
            }
        }

        if (Schema::hasTable('MeterReading')) {
            $legacyReadings = DB::table('MeterReading')
                ->where('BillingPeriod', 'like', '____-__')
                ->get(['MeterReadingId', 'ApartmentId', 'FeeTypeId', 'BillingPeriod']);

            foreach ($legacyReadings as $row) {
                $normalized = BillingPeriod::normalize((string) $row->BillingPeriod);
                if ($normalized === $row->BillingPeriod) {
                    continue;
                }

                $duplicateExists = DB::table('MeterReading')
                    ->where('ApartmentId', $row->ApartmentId)
                    ->where('FeeTypeId', $row->FeeTypeId)
                    ->where('BillingPeriod', $normalized)
                    ->where('MeterReadingId', '!=', $row->MeterReadingId)
                    ->exists();

                if (! $duplicateExists) {
                    DB::table('MeterReading')
                        ->where('MeterReadingId', $row->MeterReadingId)
                        ->update(['BillingPeriod' => $normalized]);
                }
            }
        }
    }

    public function down(): void
    {
        // Giữ nguyên dữ liệu BillingPeriod đã chuẩn hóa MM/YYYY để đảm bảo tính nhất quán.
    }
};
