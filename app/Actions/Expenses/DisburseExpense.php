<?php

namespace App\Actions\Expenses;

use App\Actions\Accounting\PostJournalEntry;
use App\Models\ChartOfAccount;
use App\Models\Expense;
use App\Models\ExpenseDisbursement;
use App\Models\JournalEntry;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class DisburseExpense
{
    public function handle(Expense $expense, User $disbursedBy, string $method, ?string $reference = null): ExpenseDisbursement
    {
        return DB::transaction(function () use ($expense, $disbursedBy, $method, $reference): ExpenseDisbursement {
            $expense = Expense::query()->lockForUpdate()->findOrFail($expense->getKey());

            if ($expense->status !== 'approved') {
                throw new DomainException('Only approved expenses can be disbursed.');
            }

            if ($expense->disbursement()->exists()) {
                throw new DomainException('This expense has already been disbursed.');
            }

            $assetAccount = ChartOfAccount::query()
                ->where('code', $method === 'momo' ? '1010' : '1000')
                ->where('is_active', true)
                ->first();
            $expenseAccount = ChartOfAccount::query()
                ->where('code', '5000')
                ->where('is_active', true)
                ->first();

            if (! $assetAccount instanceof ChartOfAccount || ! $expenseAccount instanceof ChartOfAccount) {
                throw new DomainException('The expense chart of accounts has not been configured.');
            }

            $journalEntry = JournalEntry::query()->create([
                'entry_number' => 'JE-EXP-'.str_pad((string) $expense->getKey(), 8, '0', STR_PAD_LEFT),
                'transaction_date' => now()->toDateString(),
                'description' => 'Expense disbursement: '.$expense->description,
                'source_type' => Expense::class,
                'source_id' => $expense->getKey(),
            ]);
            $journalEntry->lines()->createMany([
                ['chart_of_account_id' => $expenseAccount->getKey(), 'debit' => $expense->amount, 'credit' => 0, 'memo' => 'Expense incurred'],
                ['chart_of_account_id' => $assetAccount->getKey(), 'debit' => 0, 'credit' => $expense->amount, 'memo' => 'Funds disbursed'],
            ]);
            app(PostJournalEntry::class)->handle($journalEntry);

            $disbursement = ExpenseDisbursement::query()->create([
                'expense_id' => $expense->getKey(),
                'amount' => $expense->amount,
                'method' => $method,
                'reference' => $reference,
                'disbursed_by' => $disbursedBy->getKey(),
                'disbursed_at' => now(),
                'journal_entry_id' => $journalEntry->getKey(),
            ]);

            $expense->update(['status' => 'disbursed']);

            return $disbursement;
        });
    }
}
