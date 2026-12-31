<?php

namespace App\Actions;

use App\Actions\Accounting\PostJournalEntry;
use App\Models\ChartOfAccount;
use App\Models\Income;
use App\Models\JournalEntry;
use App\Models\Receipt;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VerifyIncome
{
    public function handle(Income $income, User $verifiedBy): Income
    {
        if (! $verifiedBy->can('payments.verify')) {
            throw new DomainException('You are not authorized to verify income.');
        }

        return DB::transaction(function () use ($income, $verifiedBy): Income {
            $income = Income::query()->lockForUpdate()->findOrFail($income->getKey());

            if ($income->status === 'verified') {
                return $income;
            }

            if ($income->status !== 'pending') {
                throw new DomainException('Only pending income can be verified.');
            }

            $asset = ChartOfAccount::query()->where('code', $income->method === 'momo' ? '1010' : '1000')->where('is_active', true)->first();
            $incomeAccount = ChartOfAccount::query()->where('code', '4000')->where('is_active', true)->first();

            if (! $asset instanceof ChartOfAccount || ! $incomeAccount instanceof ChartOfAccount) {
                throw new DomainException('The income chart of accounts has not been configured.');
            }

            $journalEntry = JournalEntry::query()->create([
                'entry_number' => 'JE-INC-'.str_pad((string) $income->getKey(), 8, '0', STR_PAD_LEFT),
                'transaction_date' => $income->received_date,
                'description' => 'Verified income: '.$income->category->name,
                'source_type' => Income::class,
                'source_id' => $income->getKey(),
            ]);
            $journalEntry->lines()->createMany([
                ['chart_of_account_id' => $asset->getKey(), 'debit' => $income->amount, 'credit' => 0, 'memo' => 'Income received'],
                ['chart_of_account_id' => $incomeAccount->getKey(), 'debit' => 0, 'credit' => $income->amount, 'memo' => $income->category->name],
            ]);
            app(PostJournalEntry::class)->handle($journalEntry);

            $income->update(['status' => 'verified', 'verified_by' => $verifiedBy->getKey(), 'verified_at' => now()]);

            if ($income->member_id !== null && ! $income->receipt()->exists()) {
                Receipt::query()->create([
                    'income_id' => $income->getKey(),
                    'receipt_number' => 'SFYC-INC-'.str_pad((string) $income->getKey(), 8, '0', STR_PAD_LEFT),
                    'verification_code' => strtoupper(Str::random(12)),
                    'issued_at' => now(),
                ]);
            }

            return $income->fresh();
        });
    }
}
