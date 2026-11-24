<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Employee extends Model
{
    use HasFactory;

    public const PAY_TYPES = ['fixed' => 'Fixed salary', 'commission' => 'Commission'];

    public const PAY_FREQUENCIES = ['daily' => 'per day', 'weekly' => 'per week', 'monthly' => 'per month'];

    protected $fillable = [
        'name',
        'position',
        'phone',
        'email',
        'pay_type',
        'salary',
        'pay_frequency',
        'hired_at',
        'is_active',
    ];

    protected $attributes = ['is_active' => true];

    protected static function booted(): void
    {
        static::created(function (self $employee): void {
            if ($employee->is_active) {
                $employee->payrollPeriods()->create($employee->only(['pay_type', 'salary', 'pay_frequency']));
            }
        });
    }

    public function payrollPeriods(): HasMany
    {
        return $this->hasMany(EmployeePayrollPeriod::class);
    }

    public function firstPayrollDate(): string
    {
        return $this->hired_at?->toDateString() ?? $this->created_at->copy()->setTimezone('Asia/Manila')->toDateString();
    }

    /** Update status under the employee row lock held by the caller. */
    public function recordPayrollChange(): void
    {
        if (! $this->isDirty(['is_active', 'pay_type', 'salary', 'pay_frequency'])) {
            return;
        }

        $today = now('Asia/Manila')->toDateString();
        if (! $this->is_active) {
            $this->payrollPeriods()->whereNull('ends_on')->update(['ends_on' => $today]);

            return;
        }

        $yesterday = Carbon::parse($today)->subDay()->toDateString();
        if ($this->isDirty('is_active')) {
            $this->payrollPeriods()->where('history_unknown', true)->where('ends_on', $today)->update(['ends_on' => $yesterday]);
        }
        $prior = $this->payrollPeriods()->where('history_unknown', false)
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhere('ends_on', $today))->latest('id')->first();
        $terms = $this->only(['pay_type', 'salary', 'pay_frequency']);
        // Jobs already earned today keep their commission when fixed pay starts.
        $preserveTodaysJobs = $prior?->pay_type === 'commission' && $this->pay_type === 'fixed';
        if ($prior && $prior->starts_on === $today && ! $preserveTodaysJobs) {
            $prior->update($terms + ['ends_on' => null]);

            return;
        }
        $prior?->update(['ends_on' => $preserveTodaysJobs ? $today : $yesterday]);
        $this->payrollPeriods()->create($terms + ['starts_on' => $today]);
    }

    protected function casts(): array
    {
        return [
            'salary' => 'decimal:2',
            'hired_at' => 'date',
            'is_active' => 'boolean',
            'removed_at' => 'datetime',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->whereNull('removed_at');
    }

    /**
     * Service lines (jobs) this employee performed.
     */
    public function jobs(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function absences(): HasMany
    {
        return $this->hasMany(EmployeeAbsence::class);
    }

    public function isCommission(): bool
    {
        return $this->pay_type === 'commission';
    }

    /**
     * Human-readable pay, e.g. "₱15,000.00 per month" or "Commission".
     */
    public function getPayLabelAttribute(): string
    {
        if ($this->isCommission()) {
            return 'Commission';
        }

        if ($this->salary === null) {
            return 'Fixed — not set';
        }

        return Money::format($this->salary).' '.(self::PAY_FREQUENCIES[$this->pay_frequency] ?? '');
    }

    /**
     * Completed jobs (and their commission) between two dates, inclusive.
     */
    public function jobsBetween(Carbon $from, Carbon $to)
    {
        return $this->jobs()
            ->whereHas('sale', fn ($q) => $q->where('status', 'completed')
                ->forShopDates($from->toDateString(), $to->toDateString()));
    }
}
