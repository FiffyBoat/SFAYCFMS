<?php

namespace App\Actions;

use App\Actions\Accounting\RecordPaymentJournalEntry;
use App\Exceptions\PaymentCannotBeVerified;
use App\Models\Payment;
use App\Models\Receipt;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VerifyPayment
{
    public function __construct(private readonly RecordPaymentJournalEntry $recordJournalEntry) {}

    public function handle(Payment $payment, User $verifiedBy): Receipt
    {
        return DB::transaction(function () use ($payment, $verifiedBy): Receipt {
            $payment = Payment::query()
                ->lockForUpdate()
                ->findOrFail($payment->getKey());

            if ($payment->status === 'verified') {
                return $payment->receipt()->sole();
            }

            if ($payment->status !== 'pending') {
                throw new PaymentCannotBeVerified($payment->status);
            }

            $payment->update([
                'status' => 'verified',
                'verified_by' => $verifiedBy->getKey(),
                'verified_at' => now(),
            ]);

            $this->recordJournalEntry->handle($payment->load('member'));

            return Receipt::query()->create([
                'payment_id' => $payment->getKey(),
                'receipt_number' => 'SFYC-RCPT-'.str_pad((string) $payment->getKey(), 8, '0', STR_PAD_LEFT),
                'verification_code' => strtoupper(Str::random(12)),
                'issued_at' => now(),
            ]);
        });
    }
}
