<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_settings', function (Blueprint $table) {
            // Stored as a fraction (0.08 = 8%), the same way sales.tax_rate is
            $table->decimal('tax_rate', 5, 4)->default(0.08)->after('currency');
        });
    }

    public function down(): void
    {
        Schema::table('store_settings', function (Blueprint $table) {
            $table->dropColumn('tax_rate');
        });
    }
};
