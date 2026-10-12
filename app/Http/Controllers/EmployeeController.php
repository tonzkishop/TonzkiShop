<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Services\PayrollService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $query = Employee::where('is_active', true);

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('position', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $employees = $query->orderBy('name')->paginate(12)->withQueryString();

        return view('employees.index', compact('employees'));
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

        $pay = $payroll->forPeriod($from, $to)->firstWhere('employee.id', $employee->id);

        return view('employees.show', compact('employee', 'jobs', 'pay', 'from', 'to'));
    }

    public function edit(Employee $employee)
    {
        return view('employees.edit', compact('employee'));
    }

    public function update(Request $request, Employee $employee)
    {
        $employee->update($this->validated($request));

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
        $from = $this->date($request->query('from')) ?? now()->startOfMonth();
        $to = $this->date($request->query('to')) ?? now()->endOfMonth();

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
