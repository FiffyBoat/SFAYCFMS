<?php

namespace App\Models;

use Database\Factories\FinancialYearFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinancialYear extends Model
{
    /** @use HasFactory<FinancialYearFactory> */
    use HasFactory;

    protected $fillable = ['name', 'start_date', 'end_date', 'is_active'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'is_active' => 'boolean'];
    }

    public function duesConfigurations(): HasMany
    {
        return $this->hasMany(DuesConfiguration::class);
    }

    public function accountingPeriods(): HasMany
    {
        return $this->hasMany(AccountingPeriod::class);
    }

    public function duesAssessments(): HasMany
    {
        return $this->hasMany(DuesAssessment::class);
    }
}
