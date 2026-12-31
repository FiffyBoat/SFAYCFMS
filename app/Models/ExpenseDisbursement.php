<?php

namespace App\Models;

use Database\Factories\ExpenseDisbursementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class ExpenseDisbursement extends Model
{
    /** @use HasFactory<ExpenseDisbursementFactory> */
    use HasFactory, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly($this->fillable)->logOnlyDirty();
    }

    protected $fillable = ['expense_id', 'amount', 'method', 'reference', 'disbursed_by', 'disbursed_at', 'journal_entry_id'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'disbursed_at' => 'datetime'];
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }

    public function disbursedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disbursed_by');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }
}
