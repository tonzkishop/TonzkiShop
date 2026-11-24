<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Sale;
use App\Support\ShopDate;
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
        $firstDay = $from->toDateString();
        $lastDay = $to->toDateString();

        $jobs = Sale::where('sales.status', 'completed')->forShopDates($firstDay, $lastDay)
            ->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')
            ->whereNotNull('sale_items.employee_id')
            ->when($employee, fn ($q) => $q->where('sale_items.employee_id', $employee->id))
            ->selectRaw('sale_items.employee_id, sales.created_at as sold_at, COUNT(*) as jobs, SUM(sale_items.subtotal) as labor, SUM(sale_items.commission) as commission')
            ->groupBy('sale_items.employee_id', 'sales.created_at')
            ->toBase()
            ->get()
            ->groupBy('employee_id');

        $overlaps = fn ($q) => $q
            ->where(fn ($q) => $q->whereNull('starts_on')->orWhere('starts_on', '<=', $lastDay))
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', $firstDay));

        return Employee::query()
            ->withExists('payrollPeriods')
            ->with(['payrollPeriods' => $overlaps, 'absences' => fn ($q) => $q->whereBetween('absent_on', [$firstDay, $lastDay])])
            ->when($employee, fn ($q) => $q->whereKey($employee->id))
            ->where(fn ($q) => $q->whereHas('payrollPeriods', $overlaps)->orWhereIn('id', $jobs->keys()))
            ->orderBy('name')
            ->get()
            ->map(function (Employee $employee) use ($jobs, $firstDay, $lastDay) {
                $work = $jobs->get($employee->id, collect());
                $salary = $this->salaryBreakdown($employee, $firstDay, $lastDay);
                if ($work->isEmpty() && ! $salary['pay_types']) {
                    return null;
                }

                $commission = $this->earnedCommission($employee, $work);
                if (! $salary['pay_types'] && $commission > 0) {
                    $salary['pay_types'][] = 'commission';
                }

                return $salary + [
                    'employee' => $employee,
                    'jobs' => (int) $work->sum('jobs'),
                    'labor' => (float) $work->sum('labor'),
                    'commission' => $commission,
                    'total' => round($salary['fixed'] + $commission, 2),
                ];
            })->filter()->values();
    }

    private function earnedCommission(Employee $employee, Collection $work): float
    {
        // For a former employee with no pay history, the job records are the only record of commission.
        if (! $employee->payroll_periods_exists) {
            return $employee->isCommission() ? round($work->sum('commission'), 2) : 0.0;
        }

        $commissionPeriods = $employee->payrollPeriods->where('pay_type', 'commission');
        $firstDate = $employee->firstPayrollDate();

        return round($work->sum(function ($receipt) use ($commissionPeriods, $firstDate): float {
            $day = ShopDate::localDate(Carbon::parse($receipt->sold_at, 'UTC'));
            $eligible = $commissionPeriods->contains(fn ($period) => $day >= ($period->starts_on ?? $firstDate)
                && ($period->ends_on === null || $day <= $period->ends_on));

            return $eligible ? (float) $receipt->commission : 0.0;
        }), 2);
    }

    /** @return array{fixed: float, absence_deduction: float, absences: int, history_unknown: bool, pay_types: list<string>} */
    private function salaryBreakdown(Employee $employee, string $firstDay, string $lastDay): array
    {
        $gross = $deduction = 0.0;
        $absenceCount = 0;
        $unknown = false;
        $types = [];
        $eligibleFrom = max($firstDay, $employee->firstPayrollDate());
        foreach ($employee->payrollPeriods as $period) {
            $start = max($eligibleFrom, $period->starts_on ?? $eligibleFrom);
            $end = min($lastDay, $period->ends_on ?? $lastDay);
            if ($start > $end) {
                continue;
            }
            $types[$period->pay_type] = $period->pay_type;
            if ($period->pay_type !== 'fixed') {
                continue;
            }
            if ($period->history_unknown || $period->salary === null || ! isset(Employee::PAY_FREQUENCIES[$period->pay_frequency])) {
                $unknown = true;

                continue;
            }
            $rate = (float) $period->salary;
            $gross += $this->periodAmount($rate, $period->pay_frequency, Carbon::parse($start), Carbon::parse($end));
            foreach ($employee->absences as $absence) {
                $day = $absence->absent_on;
                if ($day->toDateString() >= $start && $day->toDateString() <= $end) {
                    $absenceCount++;
                    $deduction += $this->periodAmount($rate, $period->pay_frequency, $day, $day);
                }
            }
        }

        return [
            'fixed' => round(max(0, $gross - $deduction), 2),
            'absence_deduction' => round($deduction, 2),
            'absences' => $absenceCount,
            'history_unknown' => $unknown,
            'pay_types' => array_values($types),
        ];
    }

    /**
     * Salary for the part of each pay period covered by the date range.
     */
    public function proratedSalary(Employee $employee, Carbon $from, Carbon $to): float
    {
        $pay = $this->forPeriod($from, $to, $employee)->first();

        return $pay ? round($pay['fixed'] + $pay['absence_deduction'], 2) : 0.0;
    }

    private function periodAmount(float $rate, string $frequency, Carbon $from, Carbon $to): float
    {
        $days = (int) $from->diffInDays($to) + 1;

        return match ($frequency) {
            'daily' => $rate * $days,
            'weekly' => $rate * $days / 7,
            default => $this->monthlyShare($from, $to) * $rate,
        };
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
