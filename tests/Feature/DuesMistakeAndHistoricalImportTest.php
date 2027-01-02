<?php

namespace Tests\Feature;

use App\Actions\GenerateDuesAssessments;
use App\Actions\VerifyPayment;
use App\Filament\Resources\DuesAssessments\DuesAssessmentResource;
use App\Models\DuesAssessment;
use App\Models\DuesConfiguration;
use App\Models\FinancialYear;
use App\Models\Member;
use App\Models\Payment;
use App\Models\User;
use App\Support\CsvImportService;
use App\Support\FinancialReportBuilder;
use Carbon\CarbonImmutable;
use Database\Seeders\AccountingSetupSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DuesMistakeAndHistoricalImportTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(AccountingSetupSeeder::class);
    }

    public function test_unpaid_dues_rate_can_be_corrected_and_cleared_without_touching_paid_rows(): void
    {
        $year = FinancialYear::factory()->create([
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]);
        $config = DuesConfiguration::factory()->for($year)->create([
            'amount' => 50,
            'effective_from' => '2026-01-01',
        ]);

        $paidMember = Member::factory()->create(['status' => 'active', 'date_joined' => '2025-01-01']);
        $unpaidMember = Member::factory()->create(['status' => 'active', 'date_joined' => '2025-01-01']);
        $officer = User::factory()->create(['is_active' => true]);
        $officer->syncRoles(['Financial Secretary', 'Treasurer']);

        $generator = app(GenerateDuesAssessments::class);
        $generator->handle($year, CarbonImmutable::parse('2026-01-01'), true);

        // One member pays and is verified before fixing the rate mistake
        $payment = Payment::factory()->for($paidMember)->for($officer, 'recordedBy')->create([
            'payment_date' => '2026-01-05',
            'amount' => 50,
            'status' => 'pending',
        ]);
        app(VerifyPayment::class)->handle($payment, $officer, true);

        // Rate mistake is fixed from GH₵ 50 -> GH₵ 25 and synced across unpaid rows
        $config->update(['amount' => 25]);
        $updatedCount = $generator->syncRateRange(
            $year,
            CarbonImmutable::parse('2026-01-01'),
            CarbonImmutable::parse('2026-01-01'),
        );

        $this->assertSame(1, $updatedCount);
        $this->assertSame('50.00', DuesAssessment::query()->whereBelongsTo($paidMember)->sole()->amount_due);
        $this->assertSame('25.00', DuesAssessment::query()->whereBelongsTo($unpaidMember)->sole()->amount_due);

        // Clearing the unpaid batch only removes the unpaid row and keeps the paid row intact
        $clearedCount = $generator->clearUnpaidBatch(
            $year,
            CarbonImmutable::parse('2026-01-01'),
            CarbonImmutable::parse('2026-01-31'),
            'dues',
        );

        $this->assertSame(1, $clearedCount);
        $this->assertDatabaseCount('dues_assessments', 1);
        $this->actingAs($officer);
        $this->assertTrue(DuesAssessmentResource::canDeleteAny());
    }

    public function test_historical_year_dues_skip_newer_members_when_respect_date_joined_is_enabled(): void
    {
        $year2023 = FinancialYear::factory()->create([
            'name' => '2023 Financial Year',
            'start_date' => '2023-01-01',
            'end_date' => '2023-12-31',
            'is_active' => false,
        ]);
        DuesConfiguration::factory()->for($year2023)->create([
            'amount' => 15,
            'effective_from' => '2023-01-01',
        ]);

        $oldMember = Member::factory()->create(['status' => 'active', 'date_joined' => '2021-04-10']);
        $newMember = Member::factory()->create(['status' => 'active', 'date_joined' => '2025-06-01']);

        $created = app(GenerateDuesAssessments::class)->handle($year2023, CarbonImmutable::parse('2023-03-01'), true);

        $this->assertSame(1, $created);
        $this->assertDatabaseHas('dues_assessments', ['member_id' => $oldMember->id, 'financial_year_id' => $year2023->id]);
        $this->assertDatabaseMissing('dues_assessments', ['member_id' => $newMember->id, 'financial_year_id' => $year2023->id]);
    }

    public function test_csv_import_loads_old_members_and_historical_payments_without_posting_live_cash_entries(): void
    {
        $year2024 = FinancialYear::factory()->create([
            'name' => '2024 Financial Year',
            'start_date' => '2024-01-01',
            'end_date' => '2024-12-31',
            'is_active' => false,
        ]);
        DuesConfiguration::factory()->for($year2024)->create([
            'amount' => 20,
            'effective_from' => '2024-01-01',
        ]);

        $officer = User::factory()->create(['is_active' => true]);
        $officer->syncRoles(['Financial Secretary', 'Treasurer']);

        $importer = app(CsvImportService::class);
        $membersCsv = implode("\n", [
            'membership_no,first_name,last_name,phone,email,date_joined,status',
            'SFYC-08001,Kofi,Boateng,0241111111,kofi@example.com,2022-02-01,active',
            'SFYC-08002,Ama,Serwaa,0242222222,,2020-05-10,alumni',
        ]);

        $memberResult = $importer->importMembers($membersCsv);
        $this->assertSame(2, $memberResult['imported']);
        $this->assertSame(0, $memberResult['skipped']);

        app(GenerateDuesAssessments::class)->handleRange(
            $year2024,
            CarbonImmutable::parse('2024-01-01'),
            CarbonImmutable::parse('2024-03-01'),
            true,
        );

        $paymentsCsv = implode("\n", [
            'membership_no,payment_date,amount,method,reference',
            'SFYC-08001,2024-03-10,60.00,cash,OLD-BOOK-2024-01',
            'SFYC-UNKNOWN,2024-03-10,20.00,cash,BAD-ROW',
        ]);

        $paymentResult = $importer->importPayments($paymentsCsv, $officer, true, true);
        $this->assertSame(1, $paymentResult['imported']);
        $this->assertSame(1, $paymentResult['verified']);
        $this->assertSame(1, $paymentResult['skipped']);

        // Re-importing the exact same reference is safely skipped
        $repeatResult = $importer->importPayments($paymentsCsv, $officer, true, true);
        $this->assertSame(0, $repeatResult['imported']);

        // Historical payments clear 2024 dues, issue receipts, show in 2024 reports, and do NOT double-post live cash
        $kofi = Member::query()->where('membership_no', 'SFYC-08001')->firstOrFail();
        $this->assertSame(3, $kofi->duesAssessments()->where('status', 'paid')->count());
        $this->assertDatabaseCount('receipts', 1);
        $this->assertDatabaseCount('journal_entries', 0);

        $report2024 = app(FinancialReportBuilder::class)->build(
            CarbonImmutable::parse('2024-01-01'),
            CarbonImmutable::parse('2024-12-31'),
            '2024 Historical Annual Report',
        );
        $this->assertSame(60.0, $report2024['duesIncome']);
        $this->assertSame(60.0, $report2024['duesCashCollected']);
    }
}
