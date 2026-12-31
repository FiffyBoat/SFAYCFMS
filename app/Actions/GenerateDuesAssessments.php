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

        return DB::transaction(function () use ($financialYear, $periodStart, $duesConfiguration): int {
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
    }
}
