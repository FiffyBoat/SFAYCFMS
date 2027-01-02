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
    public function handle(FinancialYear $financialYear, CarbonInterface $periodStart, bool $respectDateJoined = false): int
    {
        $periodStart = CarbonImmutable::instance($periodStart)->startOfMonth();

        if ($periodStart->isBefore($financialYear->start_date) || $periodStart->isAfter($financialYear->end_date)) {
            throw new DomainException('The assessment period must fall within the financial year.');
        }

        $duesConfiguration = $this->resolveConfigurationForMonth($financialYear, $periodStart);

        if ($duesConfiguration === null) {
            throw new DomainException('No monthly dues configuration applies to the assessment period.');
        }

        $created = DB::transaction(function () use ($financialYear, $periodStart, $duesConfiguration, $respectDateJoined): int {
            $timestamp = now();
            $memberQuery = Member::query()->where('status', 'active');
            if ($respectDateJoined) {
                $memberQuery->whereDate('date_joined', '<=', $periodStart->endOfMonth()->toDateString());
            }

            $assessments = $memberQuery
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
    public function handleRange(
        FinancialYear $financialYear,
        CarbonInterface $fromMonth,
        CarbonInterface $toMonth,
        bool $respectDateJoined = false,
    ): array {
        $cursor = CarbonImmutable::instance($fromMonth)->startOfMonth();
        $end = CarbonImmutable::instance($toMonth)->startOfMonth();

        if ($end->isBefore($cursor)) {
            throw new DomainException('The end month must be on or after the start month.');
        }

        $created = 0;

        while ($cursor->lessThanOrEqualTo($end)) {
            $created += $this->handle($financialYear, $cursor, $respectDateJoined);
            $cursor = $cursor->addMonth();
        }

        $autoAllocated = $created > 0 ? app(AllocatePayment::class)->allocateAllOpenCredits() : 0;

        return [
            'created' => $created,
            'auto_allocated' => $autoAllocated,
        ];
    }

    /**
     * Update already-generated unpaid monthly dues rows to match corrected DuesConfiguration rates.
     */
    public function syncRateRange(FinancialYear $financialYear, CarbonInterface $fromMonth, CarbonInterface $toMonth): int
    {
        $cursor = CarbonImmutable::instance($fromMonth)->startOfMonth();
        $end = CarbonImmutable::instance($toMonth)->startOfMonth();

        if ($end->isBefore($cursor)) {
            throw new DomainException('The end month must be on or after the start month.');
        }

        $updated = 0;

        while ($cursor->lessThanOrEqualTo($end)) {
            $config = $this->resolveConfigurationForMonth($financialYear, $cursor);
            if ($config !== null) {
                $updated += DuesAssessment::query()
                    ->where('financial_year_id', $financialYear->getKey())
                    ->where('assessment_type', 'dues')
                    ->whereDate('period_start', $cursor->toDateString())
                    ->whereIn('status', ['unpaid', 'open'])
                    ->whereDoesntHave('paymentAllocations')
                    ->update(['amount_due' => $config->amount, 'updated_at' => now()]);
            }

            $cursor = $cursor->addMonth();
        }

        return $updated;
    }

    /**
     * Delete mistakenly generated unpaid assessments that have no payments allocated.
     */
    public function clearUnpaidBatch(
        FinancialYear $financialYear,
        CarbonInterface $fromDate,
        CarbonInterface $toDate,
        string $assessmentType = 'dues',
    ): int {
        $start = CarbonImmutable::instance($fromDate)->startOfDay();
        $end = CarbonImmutable::instance($toDate)->endOfDay();

        if ($end->isBefore($start)) {
            throw new DomainException('The end date must be on or after the start date.');
        }

        return DuesAssessment::query()
            ->where('financial_year_id', $financialYear->getKey())
            ->where('assessment_type', $assessmentType)
            ->whereBetween('period_start', [$start->toDateString(), $end->toDateString()])
            ->whereIn('status', ['unpaid', 'open'])
            ->whereDoesntHave('paymentAllocations')
            ->delete();
    }

    private function resolveConfigurationForMonth(FinancialYear $financialYear, CarbonImmutable $periodStart): ?DuesConfiguration
    {
        return DuesConfiguration::query()
            ->whereBelongsTo($financialYear)
            ->whereDate('effective_from', '<=', $periodStart)
            ->where(function ($query) use ($periodStart): void {
                $query->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', $periodStart);
            })
            ->orderByDesc('effective_from')
            ->first();
    }
}
