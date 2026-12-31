<?php

namespace App\Models;

use Database\Factories\DuesAssessmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DuesAssessment extends Model
{
    /** @use HasFactory<DuesAssessmentFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (self $assessment): void {
            if ($assessment->isDirty(['adjustment_amount', 'adjustment_reason']) && auth()->check()) {
                $assessment->adjusted_by = auth()->id();
                $assessment->adjusted_at = now();
            }
        });
    }

    protected $fillable = ['member_id', 'financial_year_id', 'period_start', 'assessment_type', 'description', 'amount_due', 'adjustment_amount', 'adjustment_reason', 'adjusted_by', 'adjusted_at', 'status'];

    protected function casts(): array
    {
        return ['period_start' => 'date', 'amount_due' => 'decimal:2', 'adjustment_amount' => 'decimal:2', 'adjusted_at' => 'datetime'];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function financialYear(): BelongsTo
    {
        return $this->belongsTo(FinancialYear::class);
    }

    public function paymentAllocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function adjustedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adjusted_by');
    }

    public function getNetAmountDueAttribute(): float
    {
        return max((float) $this->amount_due - (float) $this->adjustment_amount, 0);
    }
}
