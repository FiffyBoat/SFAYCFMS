<?php

namespace App\Actions;

use App\Models\DuesAssessment;
use App\Models\DuesConfiguration;
use App\Models\FinancialYear;
use App\Models\Member;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Facades\DB;

class GenerateDuesAssessments
{
    public function handle(FinancialYear $financialYear, CarbonInterface $periodStart): int
    {
        $periodStart = CarbonImmutable::instance($periodStart)->startOfMonth();

        if ($periodStart->isBefore($financialYear->start_date) || $periodStart->isAfter($financialYear->end_date)) {
            throw new DomainException('The assessment period must fall within the financial year.');
        }

        $duesConfiguration = DuesConfiguration::query()
            ->whereBelongsTo($financialYear)
            ->whereDate('effective_from', '<=', $periodStart)
            ->where(function ($query) use ($periodStart): void {
                $query->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', $periodStart);
            })
            ->orderByDesc('effective_from')
            ->first();

        if ($duesConfiguration === null) {
            throw new DomainException('No monthly dues configuration applies to the assessment period.');
        }

        $created = DB::transaction(function () use ($financialYear, $periodStart, $duesConfiguration): int {
            $timestamp = now();
            $assessments = Member::query()
                ->where('status', 'active')
                ->orderBy('id')
                ->pluck('id')
                ->map(fn (int $memberId): array => [
                    'member_id' => $memberId,
                    'financial_year_id' => $financialYear->getKey(),
                    'period_start' => $periodStart->toDateString(),
                    'assessment_type' => 'dues',
                    'amount_due' => $duesConfiguration->amount,
                    'status' => 'unpaid',
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ])
                ->all();

            if ($assessments === []) {
                return 0;
            }

            return DuesAssessment::query()->insertOrIgnore($assessments);
        });

        if ($created > 0) {
            app(AllocatePayment::class)->allocateAllOpenCredits();
        }

        return $created;
    }

    /**
     * Generate monthly dues assessments across a continuous range of months (e.g. full financial year).
     *
     * @return array{created: int, auto_allocated: int}
     */
    public function handleRange(FinancialYear $financialYear, CarbonInterface $fromMonth, CarbonInterface $toMonth): array
    {
        $cursor = CarbonImmutable::instance($fromMonth)->startOfMonth();
        $end = CarbonImmutable::instance($toMonth)->startOfMonth();

        if ($end->isBefore($cursor)) {
            throw new DomainException('The end month must be on or after the start month.');
        }

        $created = 0;

        while ($cursor->lessThanOrEqualTo($end)) {
            $created += $this->handle($financialYear, $cursor);
            $cursor = $cursor->addMonth();
        }

        $autoAllocated = $created > 0 ? app(AllocatePayment::class)->allocateAllOpenCredits() : 0;

        return [
            'created' => $created,
            'auto_allocated' => $autoAllocated,
        ];
    }
}
