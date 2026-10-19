<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The shop only uses Philippine pesos now (App\Support\Money), so the setting is gone.
     */
    public function up(): void
    {
        Schema::table('store_settings', function (Blueprint $table) {
            $table->dropColumn('currency');
        });
    }

    public function down(): void
    {
        Schema::table('store_settings', function (Blueprint $table) {
            $table->string('currency')->default('PHP');
        });
    }
};
