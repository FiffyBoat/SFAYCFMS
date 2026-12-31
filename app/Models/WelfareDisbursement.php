<?php

namespace App\Models;

use Database\Factories\WelfareDisbursementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WelfareDisbursement extends Model
{
    /** @use HasFactory<WelfareDisbursementFactory> */
    use HasFactory;

    protected $fillable = ['welfare_request_id', 'amount', 'method', 'reference', 'journal_entry_id', 'paid_by', 'paid_at'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_at' => 'datetime'];
    }

    public function welfareRequest(): BelongsTo
    {
        return $this->belongsTo(WelfareRequest::class);
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }
}
