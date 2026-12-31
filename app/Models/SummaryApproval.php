<?php

namespace App\Models;

use Database\Factories\SummaryApprovalFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SummaryApproval extends Model
{
    /** @use HasFactory<SummaryApprovalFactory> */
    use HasFactory;

    protected $fillable = ['financial_summary_id', 'approver_id', 'decision', 'comments', 'decided_at'];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime'];
    }

    public function summary(): BelongsTo
    {
        return $this->belongsTo(FinancialSummary::class, 'financial_summary_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
}
