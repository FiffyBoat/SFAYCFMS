<?php

namespace App\Actions\Welfare;

use App\Actions\Accounting\PostJournalEntry;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\User;
use App\Models\WelfareDisbursement;
use App\Models\WelfareRequest;
use DomainException;
use Illuminate\Support\Facades\DB;

class DisburseWelfareRequest
{
    public function handle(WelfareRequest $request, User $paidBy, string $method, ?string $reference = null): WelfareDisbursement
    {
        if (! $paidBy->can('welfare.disburse')) {
            throw new DomainException('You are not authorized to disburse welfare requests.');
        }

        return DB::transaction(function () use ($request, $paidBy, $method, $reference): WelfareDisbursement {
            $request = WelfareRequest::query()->lockForUpdate()->findOrFail($request->getKey());

            if ($request->status !== 'approved' || $request->disbursement()->exists()) {
                throw new DomainException('Only approved, unpaid welfare requests can be disbursed.');
            }

            $asset = ChartOfAccount::query()->where('code', $method === 'momo' ? '1010' : '1000')->where('is_active', true)->first();
            $welfare = ChartOfAccount::query()->where('code', '5100')->where('is_active', true)->first();

            if (! $asset instanceof ChartOfAccount || ! $welfare instanceof ChartOfAccount) {
                throw new DomainException('The welfare chart of accounts has not been configured.');
            }

            $amount = $request->effective_amount;

            $journalEntry = JournalEntry::query()->create([
                'entry_number' => 'JE-WEL-'.str_pad((string) $request->getKey(), 8, '0', STR_PAD_LEFT),
                'transaction_date' => now()->toDateString(),
                'description' => 'Welfare support: '.$request->request_type,
                'source_type' => WelfareRequest::class,
                'source_id' => $request->getKey(),
            ]);
            $journalEntry->lines()->createMany([
                ['chart_of_account_id' => $welfare->getKey(), 'debit' => $amount, 'credit' => 0, 'memo' => 'Welfare support'],
                ['chart_of_account_id' => $asset->getKey(), 'debit' => 0, 'credit' => $amount, 'memo' => 'Funds disbursed'],
            ]);
            app(PostJournalEntry::class)->handle($journalEntry);

            $disbursement = WelfareDisbursement::query()->create([
                'welfare_request_id' => $request->getKey(),
                'amount' => $amount,
                'method' => $method,
                'reference' => $reference,
                'journal_entry_id' => $journalEntry->getKey(),
                'paid_by' => $paidBy->getKey(),
                'paid_at' => now(),
            ]);
            $request->update(['status' => 'paid']);

            return $disbursement;
        });
    }
}
