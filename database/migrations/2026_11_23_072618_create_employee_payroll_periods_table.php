<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('employee_payroll_periods', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->date('starts_on')->nullable(); // The initial period begins on the employee's hire date.
            $table->date('ends_on')->nullable();
            $table->string('pay_type');
            $table->decimal('salary', 10, 2)->nullable();
            $table->string('pay_frequency')->nullable();
            $table->boolean('history_unknown')->default(false);
            $table->index(['employee_id', 'ends_on']);
        });

        $today = now('Asia/Manila')->toDateString();
        DB::table('employees')->select(['id', 'is_active', 'removed_at', 'pay_type', 'salary', 'pay_frequency'])->chunkById(100, function ($employees) use ($today): void {
            $periods = $employees->map(function ($employee) use ($today): array {
                $active = $employee->is_active && $employee->removed_at === null;
                $lastPossibleDay = $employee->removed_at ? Carbon::parse($employee->removed_at, 'UTC')->setTimezone('Asia/Manila')->toDateString() : $today;

                return [
                    'employee_id' => $employee->id,
                    'pay_type' => $employee->pay_type,
                    'salary' => $employee->salary,
                    'pay_frequency' => $employee->pay_frequency,
                    'ends_on' => $active ? null : $lastPossibleDay,
                    'history_unknown' => ! $active,
                ];
            });
            DB::table('employee_payroll_periods')->insert($periods->all());
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_payroll_periods');
    }
};
