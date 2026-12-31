<?php

namespace App\Models;

use Database\Factories\EventTransactionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventTransaction extends Model
{
    /** @use HasFactory<EventTransactionFactory> */
    use HasFactory;

    protected $fillable = ['event_id', 'transaction_type', 'amount', 'description', 'journal_entry_id'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }
}
