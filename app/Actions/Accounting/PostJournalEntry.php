<?php

namespace App\Actions\Accounting;

use App\Models\AccountingPeriod;
use App\Models\JournalEntry;
use DomainException;

class PostJournalEntry
{
    public function handle(JournalEntry $journalEntry): JournalEntry
    {
        $journalEntry = JournalEntry::query()
            ->lockForUpdate()
            ->with('lines')
            ->findOrFail($journalEntry->getKey());

        if ($journalEntry->status === 'posted') {
            return $journalEntry;
        }

        if ($journalEntry->status !== 'draft') {
            throw new DomainException('Only draft journal entries can be posted.');
        }

        if (AccountingPeriod::query()
            ->where('is_closed', true)
            ->whereDate('period_start', '<=', $journalEntry->transaction_date)
            ->whereDate('period_end', '>=', $journalEntry->transaction_date)
            ->exists()) {
            throw new DomainException('Journal entries cannot be posted into a closed accounting period.');
        }

        $debits = round((float) $journalEntry->lines->sum('debit'), 2);
        $credits = round((float) $journalEntry->lines->sum('credit'), 2);

        if ($journalEntry->lines->count() < 2 || $debits <= 0 || $debits !== $credits) {
            throw new DomainException('A journal entry must contain balanced debit and credit lines.');
        }

        $journalEntry->update([
            'status' => 'posted',
            'posted_at' => now(),
        ]);

        return $journalEntry->fresh(['lines']);
    }
}
