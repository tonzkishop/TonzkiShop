<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class EmployeeAbsence extends Model
{
    protected $fillable = ['absent_on'];

    protected function casts(): array
    {
        return ['absent_on' => 'date'];
    }

    public function setAbsentOnAttribute(string $value): void
    {
        $this->attributes['absent_on'] = Carbon::parse($value)->toDateString();
    }
}
