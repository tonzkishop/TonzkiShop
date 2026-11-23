<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Services\PayrollService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status') === 'inactive' ? 'inactive' : 'active';

        $counts = [
            'active' => Employee::whereNull('removed_at')->where('is_active', true)->count(),
            'inactive' => Employee::whereNull('removed_at')->where('is_active', false)->count(),
        ];

        $query = Employee::whereNull('removed_at')->where('is_active', $status === 'active');

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->whereLike('name', "%{$search}%")
                    ->orWhereLike('position', "%{$search}%")
                    ->orWhereLike('phone', "%{$search}%");
            });
        }

        $employees = $query->orderBy('name')->paginate(12)->withQueryString();

        return view('employees.index', compact('employees', 'status', 'counts'));
    }

    public function create()
    {
        return view('employees.create');
    }

    public function store(Request $request)
    {
        $employee = Employee::create($this->validated($request));

        return redirect()->route('employees.show', $employee)
            ->with('success', 'Employee added successfully.');
    }

    public function show(Request $request, Employee $employee, PayrollService $payroll)
    {
        [$from, $to] = $this->period($request);

        $jobs = $employee->jobsBetween($from, $to)
            ->with(['sale', 'service'])
            ->latest()
            ->get();

        $pay = $payroll->forPeriod($from, $to, $employee)->first();

        $month = Carbon::parse(now('Asia/Manila')->toDateString())->startOfMonth();
        $salaryThisMonth = null;
        if (! $employee->isCommission()) {
            $monthEnd = $month->copy()->endOfMonth();
            $monthlyPay = $from->isSameDay($month) && $to->isSameDay($monthEnd)
                ? $pay
                : $payroll->forPeriod($month, $monthEnd, $employee)->first();
            $salaryThisMonth = $monthlyPay['total'] ?? 0;
        }

        $absences = $employee->absences()
            ->whereBetween('absent_on', [$from->toDateString(), $to->toDateString()])
            ->orderByDesc('absent_on')
            ->get();

        return view('employees.show', compact('employee', 'jobs', 'pay', 'absences', 'from', 'to', 'month', 'salaryThisMonth'));
    }

    public function markAbsent(Request $request, Employee $employee): RedirectResponse
    {
        abort_if($employee->isCommission() || $employee->removed_at !== null, 404);

        $rules = ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Manila')->toDateString()];
        if ($employee->hired_at) {
            $rules[] = 'after_or_equal:'.$employee->hired_at->toDateString();
        }

        $employee->absences()->firstOrCreate($request->validate(['absent_on' => $rules]));

        return back()->with('success', 'Absence recorded.');
    }

    public function clearAbsence(Request $request, Employee $employee): RedirectResponse
    {
        $data = $request->validate(['absent_on' => 'required|date_format:Y-m-d']);
        $employee->absences()->where('absent_on', $data['absent_on'])->delete();

        return back()->with('success', 'Absence cleared.');
    }

    public function edit(Employee $employee)
    {
        abort_if($employee->removed_at !== null, 404);

        return view('employees.edit', compact('employee'));
    }

    public function update(Request $request, Employee $employee)
    {
        abort_if($employee->removed_at !== null, 404);

        $updated = Employee::whereKey($employee->id)->whereNull('removed_at')->update($this->validated($request));
        abort_unless($updated, 404);

        return redirect()->route('employees.show', $employee)
            ->with('success', 'Employee updated successfully.');
    }

    /**
     * Deactivate rather than delete, so past jobs keep their employee.
     */
    public function destroy(Employee $employee)
    {
        $employee->update(['is_active' => false]);

        return redirect()->route('employees.index')
            ->with('success', "{$employee->name} was deactivated.");
    }

    public function reactivate(Employee $employee)
    {
        $updated = Employee::whereKey($employee->id)->whereNull('removed_at')->update(['is_active' => true]);
        abort_unless($updated, 404);

        return redirect()->route('employees.show', $employee)
            ->with('success', "{$employee->name} is active again.");
    }

    public function remove(Employee $employee): RedirectResponse
    {
        $updated = Employee::whereKey($employee->id)->where('is_active', false)->whereNull('removed_at')
            ->update(['removed_at' => now()]);

        $redirect = redirect()->route('employees.index', ['status' => 'inactive']);

        return $updated
            ? $redirect->with('success', 'Employee removed from the list. Past jobs and payroll history are preserved.')
            : $redirect->with('error', 'Only inactive employees can be removed.');
    }

    public function payroll(Request $request, PayrollService $payroll)
    {
        [$from, $to] = $this->period($request);

        $rows = $payroll->forPeriod($from, $to);

        return view('employees.payroll', [
            'rows' => $rows,
            'from' => $from,
            'to' => $to,
            'totals' => [
                'commission' => $rows->sum('commission'),
                'fixed' => $rows->sum('fixed'),
                'total' => $rows->sum('total'),
                'jobs' => $rows->sum('jobs'),
            ],
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'position' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'pay_type' => ['required', Rule::in(array_keys(Employee::PAY_TYPES))],
            'salary' => 'required_if:pay_type,fixed|nullable|numeric|min:0',
            'pay_frequency' => ['required_if:pay_type,fixed', 'nullable', Rule::in(array_keys(Employee::PAY_FREQUENCIES))],
            'hired_at' => 'nullable|date',
            'status' => 'required|in:active,inactive',
        ], [
            'salary.required_if' => 'Enter the salary amount for a fixed-pay employee.',
            'pay_frequency.required_if' => 'Choose how often the fixed salary is paid.',
        ]);

        $data['is_active'] = $data['status'] === 'active';
        unset($data['status']);

        // Commission employees are paid per job, so a stored salary would be misleading
        if ($data['pay_type'] === 'commission') {
            $data['salary'] = null;
            $data['pay_frequency'] = null;
        }

        return $data;
    }

    /**
     * Date range from ?from=&to=, defaulting to the current month.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function period(Request $request): array
    {
        $today = now('Asia/Manila')->toDateString();
        $from = $this->date($request->query('from')) ?? Carbon::parse($today)->startOfMonth();
        $to = $this->date($request->query('to')) ?? Carbon::parse($today)->endOfMonth();

        return $from->gt($to) ? [$to, $from] : [$from, $to];
    }

    private function date(?string $value): ?Carbon
    {
        if (! $value) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }
}
