<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Shop staff (mechanics, cashiers…). Separate from login accounts in `users`:
     * not every employee needs to sign in.
     */
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('position')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            // fixed = paid `salary` per `pay_frequency`; commission = paid what they earn per job
            $table->string('pay_type')->default('fixed');
            $table->decimal('salary', 10, 2)->nullable();
            $table->string('pay_frequency')->nullable();
            $table->date('hired_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
