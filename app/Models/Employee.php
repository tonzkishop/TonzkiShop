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
                ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]));
    }
}
