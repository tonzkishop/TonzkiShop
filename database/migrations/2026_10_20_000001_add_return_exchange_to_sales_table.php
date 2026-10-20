<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Returns and exchanges are recorded as sales of their own type, so their
     * (often negative) totals flow through every revenue and profit figure.
     */
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->string('type')->default('sale')->after('order_number'); // sale, return, exchange
            $table->string('return_reason')->nullable()->after('status'); // defect, warranty, change_of_mind
            $table->date('purchase_date')->nullable()->after('return_reason');

            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropIndex(['type']);
            $table->dropColumn(['type', 'return_reason', 'purchase_date']);
        });
    }
};
