<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sales now record the customer's name as typed (the Customers section was
     * replaced by Employees), and sale lines can be services done by an employee.
     *
     * Non-destructive: the old `customers` table and `sales.customer_id` are left
     * in place; existing names are copied onto their sales so history is kept.
     */
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->string('customer_name')->nullable()->after('order_number');
            $table->string('customer_phone')->nullable()->after('customer_name');
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->foreignId('service_id')->nullable()->after('product_id')->constrained()->nullOnDelete();
            $table->foreignId('employee_id')->nullable()->after('service_id')->constrained()->nullOnDelete();
            // Snapshot of the service name, so receipts stay correct if the service is renamed
            $table->string('description')->nullable()->after('employee_id');
            $table->decimal('commission', 10, 2)->default(0)->after('subtotal');
        });

        if (Schema::hasTable('customers')) {
            foreach (DB::table('customers')->select('id', 'name', 'phone')->get() as $customer) {
                DB::table('sales')->where('customer_id', $customer->id)->update([
                    'customer_name' => $customer->name,
                    'customer_phone' => $customer->phone,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('service_id');
            $table->dropConstrainedForeignId('employee_id');
            $table->dropColumn(['description', 'commission']);
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['customer_name', 'customer_phone']);
        });
    }
};
