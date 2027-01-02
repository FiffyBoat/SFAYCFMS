<?php

namespace Tests\Feature;

use App\Actions\GenerateDuesAssessments;
use App\Actions\VerifyPayment;
use App\Models\DuesConfiguration;
use App\Models\FinancialYear;
use App\Models\Member;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\DuesOverdueReminderNotification;
use App\Support\FinancialReportBuilder;
use App\Support\MemberDuesSummary;
use Carbon\CarbonImmutable;
use Database\Seeders\AccountingSetupSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdvanceAndOverdueDuesTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(AccountingSetupSeeder::class);
    }

    public function test_full_year_advance_payment_allocates_automatically_and_splits_across_quarterly_reports(): void
    {
        $year = FinancialYear::factory()->create([
            'name' => '2026 Financial Year',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'is_active' => true,
        ]);
        DuesConfiguration::query()->create([
            'financial_year_id' => $year->getKey(),
            'amount' => 20.00,
            'effective_from' => '2026-01-01',
        ]);

        $member = Member::factory()->create(['status' => 'active']);
        $officer = User::factory()->create(['is_active' => true]);
        $officer->syncRoles(['Financial Secretary', 'Treasurer']);

        $generator = app(GenerateDuesAssessments::class);
        $generator->handle($year, CarbonImmutable::parse('2026-01-01'));

        $payment = Payment::factory()->for($member)->for($officer, 'recordedBy')->create([
            'payment_date' => '2026-01-10',
            'amount' => 240.00,
            'status' => 'pending',
        ]);
        app(VerifyPayment::class)->handle($payment, $officer, true);

        $this->assertSame(20.0, (float) $payment->fresh()->paymentAllocations()->sum('amount'));

        // Generating Feb-Dec later automatically consumes the remaining GH₵ 220 advance credit
        $rangeResult = $generator->handleRange(
            $year,
            CarbonImmutable::parse('2026-02-01'),
            CarbonImmutable::parse('2026-12-01'),
        );

        $this->assertSame(11, $rangeResult['created']);
        $this->assertSame(240.0, (float) $payment->fresh()->paymentAllocations()->sum('amount'));
        $this->assertSame(12, $member->duesAssessments()->where('status', 'paid')->count());

        $builder = app(FinancialReportBuilder::class);

        $q1 = $builder->build(CarbonImmutable::parse('2026-01-01'), CarbonImmutable::parse('2026-03-31'), 'Q1 2026');
        $this->assertSame(60.0, $q1['duesIncome']);
        $this->assertSame(240.0, $q1['duesCashCollected']);
        $this->assertSame(180.0, $q1['prepaidAdvanceHeld']);

        $q2 = $builder->build(CarbonImmutable::parse('2026-04-01'), CarbonImmutable::parse('2026-06-30'), 'Q2 2026');
        $this->assertSame(60.0, $q2['duesIncome']);
        $this->assertSame(0.0, $q2['duesCashCollected']);
        $this->assertSame(100.0, $q2['collectionRate']);
        $this->assertSame(120.0, $q2['prepaidAdvanceHeld']);

        $annual = $builder->build(CarbonImmutable::parse('2026-01-01'), CarbonImmutable::parse('2026-12-31'), 'Annual 2026');
        $this->assertSame(240.0, $annual['duesIncome']);
        $this->assertSame(240.0, $annual['duesCashCollected']);
        $this->assertSame(0.0, $annual['prepaidAdvanceHeld']);
    }

    public function test_delayed_partial_payment_clears_oldest_months_and_triggers_overdue_reminders(): void
    {
        Notification::fake();

        $year = FinancialYear::factory()->create([
            'name' => '2026 Financial Year',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'is_active' => true,
        ]);
        DuesConfiguration::query()->create([
            'financial_year_id' => $year->getKey(),
            'amount' => 20.00,
            'effective_from' => '2026-01-01',
        ]);

        $member = Member::factory()->create([
            'first_name' => 'Kwame',
            'last_name' => 'Mensah',
            'phone' => '0241234567',
            'email' => 'kwame@example.com',
            'status' => 'active',
        ]);
        $officer = User::factory()->create(['is_active' => true]);
        $officer->syncRoles(['Financial Secretary', 'Treasurer']);

        $generator = app(GenerateDuesAssessments::class);
        $generator->handleRange(
            $year,
            CarbonImmutable::parse('2026-01-01'),
            CarbonImmutable::parse('2026-05-01'),
        );

        // Delays from Jan to May, then pays for 3 months (Jan-Mar = GH₵ 60)
        $payment = Payment::factory()->for($member)->for($officer, 'recordedBy')->create([
            'payment_date' => '2026-05-15',
            'amount' => 60.00,
            'status' => 'pending',
        ]);
        app(VerifyPayment::class)->handle($payment, $officer, true);

        $this->assertSame(3, $member->duesAssessments()->where('status', 'paid')->count());
        $this->assertSame(2, $member->duesAssessments()->where('status', 'unpaid')->count());

        $summaryService = app(MemberDuesSummary::class);
        $summary = $summaryService->forMember($member, CarbonImmutable::parse('2026-05-31'));

        $this->assertSame(40.0, $summary['overdue_balance']);
        $this->assertSame(2, $summary['overdue_count']);

        $waUrl = $summaryService->whatsappReminderUrl($member, CarbonImmutable::parse('2026-05-31'));
        $this->assertNotNull($waUrl);
        $this->assertStringContainsString('https://wa.me/233241234567', $waUrl);
        $this->assertStringContainsString('40.00', urldecode($waUrl));

        $sent = $summaryService->sendEmailReminder($member, CarbonImmutable::parse('2026-05-31'));
        $this->assertTrue($sent);
        $this->assertNotNull($member->fresh()->last_reminded_at);

        Notification::assertSentOnDemand(DuesOverdueReminderNotification::class);
    }

    public function test_combined_financial_secretary_and_treasurer_roles_work_on_one_account(): void
    {
        $combined = User::factory()->create(['is_active' => true]);
        $combined->syncRoles(['Financial Secretary', 'Treasurer']);

        $this->assertTrue($combined->can('dues.generate'));
        $this->assertTrue($combined->can('payments.record'));
        $this->assertTrue($combined->can('payments.verify'));
        $this->assertTrue($combined->can('expenses.disburse'));
        $this->assertTrue($combined->can('accounting.close'));

        $this->actingAs($combined)
            ->get('/admin/members')
            ->assertOk();
    }
}
