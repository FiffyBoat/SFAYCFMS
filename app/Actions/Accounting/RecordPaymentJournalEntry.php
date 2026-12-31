<?php

namespace App\Actions\Accounting;

use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\Payment;
use DomainException;

class RecordPaymentJournalEntry
{
    public function handle(Payment $payment): JournalEntry
    {
        $existingEntry = $payment->journalEntry()->first();

        if ($existingEntry instanceof JournalEntry) {
            return $existingEntry;
        }

        $assetAccount = ChartOfAccount::query()
            ->where('code', $payment->method === 'momo' ? '1010' : '1000')
            ->where('is_active', true)
            ->first();
        $duesIncomeAccount = ChartOfAccount::query()
            ->where('code', '4000')
            ->where('is_active', true)
            ->first();

        if (! $assetAccount instanceof ChartOfAccount || ! $duesIncomeAccount instanceof ChartOfAccount) {
            throw new DomainException('The payment chart of accounts has not been configured.');
        }

        $journalEntry = $payment->journalEntry()->create([
            'entry_number' => 'JE-PAY-'.str_pad((string) $payment->getKey(), 8, '0', STR_PAD_LEFT),
            'transaction_date' => $payment->payment_date,
            'description' => 'Verified dues payment for '.$payment->member->membership_no,
        ]);

        $journalEntry->lines()->createMany([
            [
                'chart_of_account_id' => $assetAccount->getKey(),
                'debit' => $payment->amount,
                'credit' => 0,
                'memo' => 'Payment received',
            ],
            [
                'chart_of_account_id' => $duesIncomeAccount->getKey(),
                'debit' => 0,
                'credit' => $payment->amount,
                'memo' => 'Dues income',
            ],
        ]);

        return app(PostJournalEntry::class)->handle($journalEntry);
    }
}
