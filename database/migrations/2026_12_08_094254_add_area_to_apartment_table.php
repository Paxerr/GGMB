<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('Apartment', function (Blueprint $table): void {
            if (! Schema::hasColumn('Apartment', 'Area')) {
                $table->decimal('Area', 8, 2)->nullable()->after('ApartmentNumber');
            }
        });
    }

    public function down(): void
    {
        Schema::table('Apartment', function (Blueprint $table): void {
            if (Schema::hasColumn('Apartment', 'Area')) {
                $table->dropColumn('Area');
            }
        });
    }
};
