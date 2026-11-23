<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\SaleItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class PayrollService
{
    /**
     * Pay between two dates (inclusive), optionally for a single employee.
     *
     * Commission employees earn the commission amounts entered on their completed
     * jobs. Fixed employees get their salary prorated to the period — exact for whole
     * calendar months, and an estimate otherwise. Each recorded absence deducts
     * one day's share at the same rate.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function forPeriod(Carbon $from, Carbon $to, ?Employee $employee = null): Collection
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->endOfDay();

        // Completed jobs in the period, grouped per employee
        $jobs = SaleItem::query()
            ->whereNotNull('employee_id')
            ->when($employee, fn ($q) => $q->where('employee_id', $employee->id))
            ->whereHas('sale', fn ($q) => $q->where('status', 'completed')->whereBetween('created_at', [$from, $to]))
            ->selectRaw('employee_id, COUNT(*) as jobs, SUM(subtotal) as labor, SUM(commission) as commission')
            ->groupBy('employee_id')
            ->get()
            ->keyBy('employee_id');

        $absencesInPeriod = fn ($query) => $query->whereBetween('absent_on', [$from->toDateString(), $to->toDateString()]);

        return Employee::query()
            ->with(['absences' => $absencesInPeriod])
            ->when($employee, fn ($q) => $q->whereKey($employee->id))
            ->where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', $jobs->keys()))
            ->orderBy('name')
            ->get()
            ->map(function (Employee $employee) use ($jobs, $from, $to) {
                $row = $jobs->get($employee->id);
                $commission = (float) ($row->commission ?? 0);
                $fixed = $employee->isCommission() ? 0.0 : $this->proratedSalary($employee, $from, $to);
                $deduction = $employee->isCommission() ? 0.0 : min($fixed, $this->absenceDeduction($employee));
                $fixed = round($fixed - $deduction, 2);

                return [
                    'employee' => $employee,
                    'jobs' => (int) ($row->jobs ?? 0),
                    'absences' => $employee->absences->count(),
                    'absence_deduction' => $deduction,
                    'labor' => (float) ($row->labor ?? 0),
                    'commission' => $commission,
                    'fixed' => $fixed,
                    'total' => $employee->isCommission() ? $commission : $fixed,
                ];
            });
    }

    private function absenceDeduction(Employee $employee): float
    {
        $rate = (float) $employee->salary;

        return round($employee->absences->sum(fn ($absence) => match ($employee->pay_frequency) {
            'daily' => $rate,
            'weekly' => $rate / 7,
            default => $rate / $absence->absent_on->daysInMonth,
        }), 2);
    }

    /**
     * Salary for the part of each pay period covered by the date range.
     */
    public function proratedSalary(Employee $employee, Carbon $from, Carbon $to): float
    {
        $rate = (float) $employee->salary;

        if ($rate <= 0) {
            return 0.0;
        }

        $days = (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1;

        return round(match ($employee->pay_frequency) {
            'daily' => $rate * $days,
            'weekly' => $rate * $days / 7,
            default => $this->monthlyShare($from, $to) * $rate,
        }, 2);
    }

    /**
     * How many months the range covers, counting partial months by their days.
     * 1 Oct – 31 Oct is exactly 1.0; 1 Oct – 15 Oct is 15/31.
     */
    private function monthlyShare(Carbon $from, Carbon $to): float
    {
        $share = 0.0;
        $cursor = $from->copy()->startOfDay();
        $end = $to->copy()->startOfDay();

        while ($cursor->lte($end)) {
            $monthEnd = $cursor->copy()->endOfMonth()->startOfDay();
            $segmentEnd = $monthEnd->lt($end) ? $monthEnd : $end;
            $share += ($cursor->diffInDays($segmentEnd) + 1) / $cursor->daysInMonth;
            $cursor = $segmentEnd->copy()->addDay();
        }

        return $share;
    }
}
