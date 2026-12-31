<?php

namespace App\Actions\Events;

use App\Actions\Accounting\PostJournalEntry;
use App\Models\ChartOfAccount;
use App\Models\Event;
use App\Models\EventTransaction;
use App\Models\JournalEntry;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class RecordEventTransaction
{
    public function handle(Event $event, User $recordedBy, string $type, float $amount, string $method, ?string $description = null): EventTransaction
    {
        if (! in_array($type, ['income', 'expense'], true) || $amount <= 0) {
            throw new DomainException('Event transactions require a valid type and positive amount.');
        }

        $permission = $type === 'income' ? 'payments.record' : 'expenses.create';
        if (! $recordedBy->can($permission)) {
            throw new DomainException('You are not authorized to record this event transaction.');
        }

        return DB::transaction(function () use ($event, $type, $amount, $method, $description): EventTransaction {
            $asset = ChartOfAccount::query()->where('code', $method === 'momo' ? '1010' : '1000')->where('is_active', true)->first();
            $offset = ChartOfAccount::query()->where('code', $type === 'income' ? '4100' : '5200')->where('is_active', true)->first();

            if (! $asset instanceof ChartOfAccount || ! $offset instanceof ChartOfAccount) {
                throw new DomainException('The event chart of accounts has not been configured.');
            }

            $eventTransaction = EventTransaction::query()->create([
                'event_id' => $event->getKey(),
                'transaction_type' => $type,
                'amount' => $amount,
                'description' => $description,
            ]);

            $journalEntry = JournalEntry::query()->create([
                'entry_number' => 'JE-EVT-'.str_pad((string) $event->getKey(), 8, '0', STR_PAD_LEFT).'-'.str()->random(6),
                'transaction_date' => $event->event_date,
                'description' => ($type === 'income' ? 'Event income: ' : 'Event cost: ').$event->name,
                'source_type' => EventTransaction::class,
                'source_id' => $eventTransaction->getKey(),
            ]);
            $journalEntry->lines()->createMany($type === 'income' ? [
                ['chart_of_account_id' => $asset->getKey(), 'debit' => $amount, 'credit' => 0, 'memo' => 'Event income received'],
                ['chart_of_account_id' => $offset->getKey(), 'debit' => 0, 'credit' => $amount, 'memo' => 'Event income'],
            ] : [
                ['chart_of_account_id' => $offset->getKey(), 'debit' => $amount, 'credit' => 0, 'memo' => 'Event cost'],
                ['chart_of_account_id' => $asset->getKey(), 'debit' => 0, 'credit' => $amount, 'memo' => 'Event cost paid'],
            ]);
            app(PostJournalEntry::class)->handle($journalEntry);

            $eventTransaction->update(['journal_entry_id' => $journalEntry->getKey()]);

            return $eventTransaction->fresh();
        });
    }
}
