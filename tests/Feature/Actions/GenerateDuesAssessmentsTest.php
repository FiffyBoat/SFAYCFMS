<?php

namespace Tests\Feature\Actions;

use App\Actions\GenerateDuesAssessments;
use App\Models\DuesAssessment;
use App\Models\DuesConfiguration;
use App\Models\FinancialYear;
use App\Models\Member;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class GenerateDuesAssessmentsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_active_members_receive_one_assessment_for_the_month(): void
    {
        $financialYear = FinancialYear::factory()->create([
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]);
        DuesConfiguration::factory()->for($financialYear)->create([
            'amount' => 50,
            'effective_from' => '2026-01-01',
        ]);
        $activeMember = Member::factory()->create(['status' => 'active']);
        Member::factory()->create(['status' => 'inactive']);

        $created = app(GenerateDuesAssessments::class)->handle($financialYear, CarbonImmutable::parse('2026-03-15'));

        $this->assertSame(1, $created);
        $this->assertDatabaseHas('dues_assessments', [
            'member_id' => $activeMember->id,
            'financial_year_id' => $financialYear->id,
            'amount_due' => 50,
            'status' => 'unpaid',
        ]);
        $this->assertSame('2026-03-01', DuesAssessment::query()->sole()->period_start->toDateString());
    }

    public function test_running_generation_again_does_not_overwrite_or_duplicate_assessments(): void
    {
        $financialYear = FinancialYear::factory()->create([
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]);
        $configuration = DuesConfiguration::factory()->for($financialYear)->create([
            'amount' => 50,
            'effective_from' => '2026-01-01',
        ]);
        Member::factory()->create(['status' => 'active']);
        $generateDuesAssessments = app(GenerateDuesAssessments::class);

        $generateDuesAssessments->handle($financialYear, CarbonImmutable::parse('2026-04-01'));
        $configuration->update(['amount' => 75]);
        $created = $generateDuesAssessments->handle($financialYear, CarbonImmutable::parse('2026-04-01'));

        $this->assertSame(0, $created);
        $this->assertSame(1, DuesAssessment::query()->count());
        $this->assertSame('50.00', DuesAssessment::query()->sole()->amount_due);
    }

    public function test_month_without_an_applicable_dues_configuration_is_rejected(): void
    {
        $financialYear = FinancialYear::factory()->create([
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]);

        try {
            app(GenerateDuesAssessments::class)->handle($financialYear, CarbonImmutable::parse('2026-05-01'));
            $this->fail('A dues configuration is required before assessments can be generated.');
        } catch (DomainException) {
            $this->assertSame(0, DuesAssessment::query()->count());
        }

    }
}
