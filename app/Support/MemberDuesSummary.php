<?php

namespace App\Support;

use App\Models\DuesAssessment;
use App\Models\Member;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Notifications\DuesOverdueReminderNotification;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;

class MemberDuesSummary
{
    /**
     * Summarize a member's overdue dues (up to the current month) and advance credit.
     *
     * @return array{
     *     overdue_balance: float,
     *     overdue_count: int,
     *     future_balance: float,
     *     unallocated_credit: float,
     *     advance_credit: float,
     *     paid_through: ?string,
     *     items: array<int, array{label: string, period_start: string, balance: float}>
     * }
     */
    public function forMember(Member $member, ?CarbonImmutable $asOf = null): array
    {
        $cutoffMonth = ($asOf ?? CarbonImmutable::now())->endOfMonth()->toDateString();

        $canUsePreloaded = $asOf === null
            && $member->relationLoaded('duesAssessments')
            && array_key_exists('verified_payments_total', $member->getAttributes());

        $assessments = $canUsePreloaded
            ? $member->duesAssessments
            : DuesAssessment::query()
                ->whereBelongsTo($member)
                ->withSum([
                    'paymentAllocations as paid_amount' => fn (Builder $query): Builder => $query->whereHas(
                        'payment',
                        fn (Builder $q): Builder => $q->where('status', 'verified'),
                    ),
                ], 'amount')
                ->orderBy('period_start')
                ->get();

        $overdueBalance = 0.0;
        $futureBalance = 0.0;
        $futurePrepaidAllocated = 0.0;
        $totalAllocated = 0.0;
        $paidThrough = null;
        $items = [];

        foreach ($assessments as $assessment) {
            $paid = (float) ($assessment->paid_amount ?? 0);
            $totalAllocated += $paid;

            if ($assessment->status === 'waived') {
                continue;
            }

            $remaining = max(round($assessment->net_amount_due - $paid, 2), 0.0);
            $periodStr = $assessment->period_start->toDateString();

            if ($remaining <= 0 && $assessment->assessment_type === 'dues') {
                $paidThrough = $assessment->period_start->format('M Y');
            }

            if ($periodStr <= $cutoffMonth) {
                if ($remaining > 0) {
                    $overdueBalance = round($overdueBalance + $remaining, 2);
                    $typeLabel = $assessment->assessment_type === 'levy'
                        ? ($assessment->description ?: 'Special Levy')
                        : 'Monthly Dues';
                    $items[] = [
                        'label' => $assessment->period_start->format('M Y')." ({$typeLabel})",
                        'period_start' => $periodStr,
                        'balance' => $remaining,
                    ];
                }
            } else {
                $futurePrepaidAllocated = round($futurePrepaidAllocated + $paid, 2);
                $futureBalance = round($futureBalance + $remaining, 2);
            }
        }

        $totalVerifiedPaid = $canUsePreloaded
            ? (float) ($member->verified_payments_total ?? 0)
            : (float) Payment::query()
                ->whereBelongsTo($member)
                ->where('status', 'verified')
                ->sum('amount');

        if (! $canUsePreloaded) {
            $totalAllocated = (float) PaymentAllocation::query()
                ->whereHas('payment', fn (Builder $q): Builder => $q->whereBelongsTo($member)->where('status', 'verified'))
                ->sum('amount');
        }

        $unallocatedCredit = max(round($totalVerifiedPaid - $totalAllocated, 2), 0.0);
        $advanceCredit = round($unallocatedCredit + $futurePrepaidAllocated, 2);

        return [
            'overdue_balance' => $overdueBalance,
            'overdue_count' => count($items),
            'future_balance' => $futureBalance,
            'unallocated_credit' => $unallocatedCredit,
            'advance_credit' => $advanceCredit,
            'paid_through' => $paidThrough,
            'items' => $items,
        ];
    }

    public function sendEmailReminder(Member $member, ?CarbonImmutable $asOf = null): bool
    {
        $recipientEmail = filled($member->email) ? $member->email : $member->user?->email;
        if (! filled($recipientEmail)) {
            return false;
        }

        $summary = $this->forMember($member, $asOf);
        if ($summary['overdue_balance'] <= 0) {
            return false;
        }

        Notification::route('mail', $recipientEmail)
            ->notify(new DuesOverdueReminderNotification($member, $summary));

        $member->forceFill(['last_reminded_at' => now()])->save();

        return true;
    }

    public function whatsappReminderUrl(Member $member, ?CarbonImmutable $asOf = null): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $member->phone);
        if (! filled($digits)) {
            return null;
        }

        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            $digits = '233'.substr($digits, 1);
        }

        $summary = $this->forMember($member, $asOf);
        if ($summary['overdue_balance'] <= 0) {
            return null;
        }

        $previewLabels = collect($summary['items'])
            ->take(5)
            ->map(fn (array $item): string => $item['label'].' (GH₵ '.number_format($item['balance'], 2).')')
            ->implode(', ');

        if (count($summary['items']) > 5) {
            $previewLabels .= ', +'.(count($summary['items']) - 5).' more';
        }

        $message = "Hello {$member->first_name}, friendly reminder from SFYC Finance: you have an overdue dues balance of GH₵ "
            .number_format($summary['overdue_balance'], 2)
            ." ({$previewLabels}). You can view your account anytime at ".url('/portal').'. God bless you!';

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($message);
    }
}
