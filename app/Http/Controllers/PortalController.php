<?php

namespace App\Http\Controllers;

use App\Models\DuesAssessment;
use App\Models\Income;
use App\Models\Payment;
use App\Models\WelfareRequest;
use App\Support\MemberDuesSummary;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class PortalController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $member = $user->member;
        $canAccessAdmin = $user->is_active && $user->hasAnyRole(['President', 'Treasurer', 'Financial Secretary', 'Auditor', 'Welfare Officer', 'Welfare Committee']);

        if ($member === null) {
            return view('portal.dashboard', [
                'advanceCredit' => 0,
                'assessments' => collect(),
                'canAccessAdmin' => $canAccessAdmin,
                'currentMonthStart' => CarbonImmutable::now()->startOfMonth()->toDateString(),
                'member' => null,
                'memberContributions' => collect(),
                'outstandingBalance' => 0,
                'overdueBalance' => 0,
                'payments' => collect(),
                'totalDue' => 0,
                'totalPaid' => 0,
                'welfareBenefits' => collect(),
            ]);
        }

        $assessments = DuesAssessment::query()
            ->whereBelongsTo($member)
            ->withSum([
                'paymentAllocations as paid_amount' => fn (Builder $query): Builder => $query->whereHas(
                    'payment',
                    fn (Builder $query): Builder => $query->where('status', 'verified'),
                ),
            ], 'amount')
            ->orderByDesc('period_start')
            ->get();

        $totalDue = $assessments->sum(fn (DuesAssessment $assessment): float => $assessment->net_amount_due);
        $totalPaid = $assessments->sum(fn (DuesAssessment $assessment): float => (float) ($assessment->paid_amount ?? 0));

        $payments = Payment::query()
            ->whereBelongsTo($member)
            ->where('status', 'verified')
            ->with('receipt')
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        $memberContributions = Income::query()
            ->whereBelongsTo($member)
            ->where('status', 'verified')
            ->with(['category', 'receipt'])
            ->orderByDesc('received_date')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $welfareBenefits = WelfareRequest::query()
            ->whereBelongsTo($member)
            ->where('status', 'paid')
            ->whereHas('disbursement')
            ->with('disbursement')
            ->latest('decided_at')
            ->get(['id', 'request_type', 'amount_requested', 'approved_amount', 'status', 'decided_at', 'created_at']);

        $duesSummary = app(MemberDuesSummary::class)->forMember($member);

        return view('portal.dashboard', [
            'advanceCredit' => $duesSummary['advance_credit'],
            'assessments' => $assessments,
            'canAccessAdmin' => $canAccessAdmin,
            'currentMonthStart' => CarbonImmutable::now()->startOfMonth()->toDateString(),
            'member' => $member,
            'memberContributions' => $memberContributions,
            'outstandingBalance' => max($totalDue - $totalPaid, 0),
            'overdueBalance' => $duesSummary['overdue_balance'],
            'payments' => $payments,
            'totalDue' => $totalDue,
            'totalPaid' => $totalPaid,
            'welfareBenefits' => $welfareBenefits,
        ]);
    }
}
