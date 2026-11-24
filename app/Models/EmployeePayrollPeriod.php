<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeePayrollPeriod extends Model
{
    public $timestamps = false;

    protected $fillable = ['starts_on', 'ends_on', 'pay_type', 'salary', 'pay_frequency'];

    protected function casts(): array
    {
        return ['history_unknown' => 'boolean'];
    }
}
