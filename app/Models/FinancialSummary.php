<?php

namespace App\Models;

use Database\Factories\FinancialSummaryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinancialSummary extends Model
{
    /** @use HasFactory<FinancialSummaryFactory> */
    use HasFactory;

    protected $fillable = ['financial_year_id', 'period_start', 'period_end', 'version', 'snapshot_data', 'status', 'published_at'];

    protected function casts(): array
    {
        return ['period_start' => 'date', 'period_end' => 'date', 'snapshot_data' => 'array', 'published_at' => 'datetime'];
    }

    public function financialYear(): BelongsTo
    {
        return $this->belongsTo(FinancialYear::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(SummaryApproval::class);
    }
}
