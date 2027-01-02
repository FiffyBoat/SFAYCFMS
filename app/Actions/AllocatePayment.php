<?php

namespace App\Actions;

use App\Models\DuesAssessment;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use DomainException;
use Illuminate\Support\Facades\DB;

class AllocatePayment
{
    public function handle(Payment $payment, DuesAssessment $assessment, float $amount): PaymentAllocation
    {
        if ($amount <= 0) {
            throw new DomainException('Allocation amount must be positive.');
        }

        return DB::transaction(function () use ($payment, $assessment, $amount): PaymentAllocation {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->getKey());
            $assessment = DuesAssessment::query()->lockForUpdate()->findOrFail($assessment->getKey());

            if ($payment->status !== 'verified') {
                throw new DomainException('Only verified payments can be allocated.');
            }

            if ($payment->member_id !== $assessment->member_id) {
                throw new DomainException('A payment can only be allocated to the same member.');
            }

            if (PaymentAllocation::query()->where('payment_id', $payment->getKey())->where('dues_assessment_id', $assessment->getKey())->exists()) {
                throw new DomainException('This payment is already allocated to that assessment.');
            }

            $paymentRemaining = (float) $payment->amount - (float) PaymentAllocation::query()->where('payment_id', $payment->getKey())->sum('amount');
            $assessmentPaid = (float) PaymentAllocation::query()->where('dues_assessment_id', $assessment->getKey())->sum('amount');
            $assessmentRemaining = $assessment->net_amount_due - $assessmentPaid;

            if ($amount > round($paymentRemaining, 2) || $amount > round($assessmentRemaining, 2)) {
                throw new DomainException('Allocation cannot exceed the remaining payment or assessment balance.');
            }

            $allocation = PaymentAllocation::query()->create([
                'payment_id' => $payment->getKey(),
                'dues_assessment_id' => $assessment->getKey(),
                'amount' => $amount,
            ]);

            $this->syncAssessmentStatus($assessment, $assessmentPaid + $amount);

            return $allocation;
        });
    }

    public function allocateFifo(Payment $payment): int
    {
        return DB::transaction(function () use ($payment): int {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->getKey());

            if ($payment->status !== 'verified') {
                throw new DomainException('Only verified payments can be allocated.');
            }

            $remainingPayment = round(
                (float) $payment->amount - (float) PaymentAllocation::query()->where('payment_id', $payment->getKey())->sum('amount'),
                2,
            );

            if ($remainingPayment <= 0) {
                return 0;
            }

            $assessments = DuesAssessment::query()
                ->where('member_id', $payment->member_id)
                ->whereNotIn('status', ['paid', 'waived'])
                ->whereDoesntHave('paymentAllocations', fn ($query) => $query->where('payment_id', $payment->getKey()))
                ->orderBy('period_start')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $allocatedCount = 0;

            foreach ($assessments as $assessment) {
                if ($remainingPayment <= 0) {
                    break;
                }

                $alreadyPaid = (float) PaymentAllocation::query()->where('dues_assessment_id', $assessment->getKey())->sum('amount');
                $assessmentBalance = round($assessment->net_amount_due - $alreadyPaid, 2);

                if ($assessmentBalance <= 0) {
                    $this->syncAssessmentStatus($assessment, $alreadyPaid);

                    continue;
                }

                $allocationAmount = min($remainingPayment, $assessmentBalance);

                PaymentAllocation::query()->create([
                    'payment_id' => $payment->getKey(),
                    'dues_assessment_id' => $assessment->getKey(),
                    'amount' => $allocationAmount,
                ]);

                $this->syncAssessmentStatus($assessment, $alreadyPaid + $allocationAmount);
                $remainingPayment = round($remainingPayment - $allocationAmount, 2);
                $allocatedCount++;
            }

            return $allocatedCount;
        });
    }

    public function allocateAllOpenCredits(): int
    {
        $credits = Payment::query()
            ->where('status', 'verified')
            ->withSum('paymentAllocations as allocated_total', 'amount')
            ->orderBy('payment_date')
            ->orderBy('id')
            ->get()
            ->filter(fn (Payment $payment): bool => round((float) $payment->amount - (float) ($payment->allocated_total ?? 0), 2) > 0);

        $allocatedCount = 0;

        foreach ($credits as $payment) {
            $allocatedCount += $this->allocateFifo($payment);
        }

        return $allocatedCount;
    }

    private function syncAssessmentStatus(DuesAssessment $assessment, float $totalAllocated): void
    {
        $netDue = round($assessment->net_amount_due, 2);

        if ($assessment->status === 'waived') {
            return;
        }

        $status = match (true) {
            $netDue <= 0, round($totalAllocated, 2) >= $netDue => 'paid',
            $totalAllocated > 0 => 'partial',
            default => 'unpaid',
        };

        if ($assessment->status !== $status) {
            $assessment->update(['status' => $status]);
        }
    }
}
