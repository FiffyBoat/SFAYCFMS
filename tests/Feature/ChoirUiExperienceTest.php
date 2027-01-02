<?php

namespace Tests\Feature;

use App\Actions\VerifyIncome;
use App\Actions\VerifyPayment;
use App\Filament\Pages\FinancialReports;
use App\Filament\Resources\Budgets\BudgetResource;
use App\Filament\Resources\Members\MemberResource;
use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Budget;
use App\Models\DuesAssessment;
use App\Models\Event;
use App\Models\FinancialAccount;
use App\Models\FinancialSummary;
use App\Models\FinancialYear;
use App\Models\Income;
use App\Models\IncomeCategory;
use App\Models\Member;
use App\Models\Payment;
use App\Models\User;
use App\Models\WelfareBenefitSchedule;
use App\Models\WelfareRequest;
use Database\Seeders\AccountingSetupSeeder;
use Database\Seeders\ChoirMembersSeeder;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ChoirUiExperienceTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_welcome_page_displays_choir_stewardship_landing_without_laravel_boilerplate(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('St. Francis of Assisi Youth Choir')
            ->assertSee('sfyc-logo.jpg')
            ->assertSee('Member sign in')
            ->assertSee('Executive sign in')
            ->assertDontSee('Laracasts')
            ->assertDontSee('Deploy now');
    }

    public function test_member_portal_shows_only_disbursed_welfare_without_confidential_notes_and_hides_executive_console(): void
    {
        $member = Member::factory()->create(['membership_no' => 'SFYC-042']);
        $user = User::factory()->for($member)->create(['is_active' => true]);
        $user->assignRole('Member');

        WelfareRequest::factory()->for($member)->create([
            'request_type' => 'Medical support',
            'description' => 'Pending case',
            'amount_requested' => 250,
            'status' => 'approved',
            'confidential_notes' => 'SECRET_OFFICER_NOTE_DO_NOT_LEAK',
        ]);

        $this->actingAs($user)
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSee('SFYC-042')
            ->assertSee('Welfare support received')
            ->assertDontSee('Medical support')
            ->assertDontSee('SECRET_OFFICER_NOTE_DO_NOT_LEAK')
            ->assertDontSee('Executive console');
    }

    public function test_executive_member_sees_executive_console_link_and_can_render_admin_pages(): void
    {
        $member = Member::factory()->create();
        $president = User::factory()->for($member)->create(['is_active' => true]);
        $president->assignRole('President');

        $this->actingAs($president)
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSee('Executive console');

        $budget = Budget::factory()->for(FinancialYear::factory())->create([
            'name' => '2026 Annual Choir Budget',
            'status' => 'draft',
        ]);
        $event = Event::factory()->create(['status' => 'active']);

        foreach ([
            '/admin',
            '/admin/members',
            '/admin/dues-assessments',
            '/admin/dues-configurations',
            '/admin/payments',
            '/admin/incomes',
            '/admin/expenses',
            '/admin/events',
            "/admin/events/{$event->id}/edit",
            '/admin/welfare-requests',
            '/admin/budgets',
            "/admin/budgets/{$budget->id}/edit",
            '/admin/financial-summaries',
            '/admin/financial-reports',
            '/admin/financial-years',
            '/admin/financial-accounts',
            '/admin/accounting-periods',
            '/admin/users',
            '/admin/audit-log',
        ] as $url) {
            $this->actingAs($president)
                ->get($url)
                ->assertOk();
        }

        $this->actingAs($president)
            ->get('/admin/financial-reports')
            ->assertOk()
            ->assertSee('Quarterly Report')
            ->assertSee('Annual Report')
            ->assertSee('Total period income (earned)')
            ->assertSee('Member dues arrears');

        $this->actingAs($president)
            ->get('/reports/financial/print?start_date=2026-01-01&end_date=2026-03-31&report_title=Q1+2026+Quarterly+Financial+Report')
            ->assertOk()
            ->assertSee('Q1 2026 Quarterly Financial Report')
            ->assertSee('Total period income (earned)')
            ->assertSee('sfyc-logo.jpg')
            ->assertSee('page-watermark');

        $this->actingAs($president)
            ->get('/reports/financial.csv?start_date=2026-01-01&end_date=2026-12-31&report_title=2026+Annual+Financial+Report')
            ->assertOk();

        $this->actingAs($president)
            ->get('/reports/arrears.csv')
            ->assertOk();

        $sampleMember = Member::factory()->create();
        $this->actingAs($president)->get('/admin/members/create')->assertOk();
        $this->actingAs($president)->get("/admin/members/{$sampleMember->id}/edit")->assertOk();
    }

    public function test_shareable_signed_receipts_and_member_income_receipts_work_with_qr_verification(): void
    {
        $this->seed(AccountingSetupSeeder::class);

        $member = Member::factory()->create(['membership_no' => 'SFYC-10099']);
        $treasurer = User::factory()->create(['is_active' => true]);
        $treasurer->assignRole('Treasurer');

        $payment = Payment::factory()->for($member)->for($treasurer, 'recordedBy')->create([
            'amount' => 60,
            'status' => 'pending',
        ]);
        $receipt = app(VerifyPayment::class)->handle($payment, $treasurer);

        $this->assertNotNull($receipt->verification_code);

        $this->get($receipt->shareUrl())
            ->assertOk()
            ->assertSee($receipt->receipt_number)
            ->assertSee($receipt->verification_code)
            ->assertSee('sfyc-logo.jpg')
            ->assertSee('sfyc-doc-watermark')
            ->assertSee('<svg', false)
            ->assertSee('Share via WhatsApp');

        $this->get(route('receipts.shared', ['receipt' => $receipt->id, 'signature' => 'invalid']))
            ->assertForbidden();

        $category = IncomeCategory::factory()->create(['name' => 'Thanksgiving']);
        $income = Income::factory()->for($category, 'category')->for($member)->for($treasurer, 'recordedBy')->create([
            'amount' => 150,
            'status' => 'pending',
        ]);
        $verifiedIncome = app(VerifyIncome::class)->handle($income, $treasurer);

        $incomeReceipt = $verifiedIncome->receipt;
        $this->assertNotNull($incomeReceipt);

        $this->get($incomeReceipt->shareUrl())
            ->assertOk()
            ->assertSee($incomeReceipt->receipt_number)
            ->assertSee('GH₵ 150.00');
    }

    public function test_quarterly_and_annual_report_presets_compute_correct_ranges_and_arrears(): void
    {
        $year = FinancialYear::factory()->create([
            'name' => '2026 Financial Year',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'is_active' => true,
        ]);
        $member = Member::factory()->create(['status' => 'active']);
        DuesAssessment::factory()->for($member)->for($year)->create([
            'period_start' => '2026-02-01',
            'amount_due' => 80,
            'status' => 'unpaid',
        ]);

        $page = new FinancialReports;
        $page->mount();
        $page->reportYear = 2026;
        $page->selectQuarter(1);

        $this->assertSame('2026-01-01', $page->startDate);
        $this->assertSame('2026-03-31', $page->endDate);
        $this->assertSame('Q1 2026 Quarterly Financial Report', $page->reportTitle);

        $qData = $page->getReportData();
        $this->assertSame(80.0, $qData['arrears']);
        $this->assertCount(1, $qData['arrearsMembers']);

        $page->applyAnnual();
        $this->assertSame('2026-01-01', $page->startDate);
        $this->assertSame('2026-12-31', $page->endDate);
        $this->assertSame('2026 Financial Year Annual Financial Report', $page->reportTitle);
    }

    public function test_choir_members_seeder_populates_all_34_members_idempotently_and_crud_permissions_work(): void
    {
        $this->seed(ChoirMembersSeeder::class);
        $this->seed(ChoirMembersSeeder::class);

        $this->assertDatabaseCount('members', 34);
        $this->assertDatabaseHas('members', [
            'membership_no' => 'SFYC-10001',
            'first_name' => 'Jackline',
            'last_name' => 'Osei',
            'phone' => '0540435533',
        ]);
        $this->assertDatabaseHas('members', [
            'membership_no' => 'SFYC-10034',
            'first_name' => 'Maud',
            'last_name' => 'Alagloh',
            'phone' => '0541329776',
        ]);

        $member = Member::query()->where('membership_no', 'SFYC-10001')->firstOrFail();

        $financialSecretary = User::factory()->create(['is_active' => true]);
        $financialSecretary->assignRole('Financial Secretary');

        $auditor = User::factory()->create(['is_active' => true]);
        $auditor->assignRole('Auditor');

        $this->actingAs($financialSecretary);
        $this->assertTrue(MemberResource::canCreate());
        $this->assertTrue(MemberResource::canEdit($member));
        $this->assertTrue(MemberResource::canDelete($member));

        $pendingPayment = Payment::factory()->for($member)->for($financialSecretary, 'recordedBy')->create(['status' => 'pending']);
        $verifiedPayment = Payment::factory()->for($member)->for($financialSecretary, 'recordedBy')->create(['status' => 'verified']);
        $this->assertTrue(PaymentResource::canDelete($pendingPayment));
        $this->assertFalse(PaymentResource::canDelete($verifiedPayment));

        $year = FinancialYear::factory()->create();
        $draftBudget = Budget::factory()->for($year)->create(['name' => 'Draft', 'status' => 'draft']);
        $approvedBudget = Budget::factory()->for($year)->create(['name' => 'Approved', 'status' => 'approved']);
        $this->assertTrue(BudgetResource::canDelete($draftBudget));
        $this->assertFalse(BudgetResource::canDelete($approvedBudget));

        $this->actingAs($auditor);
        $this->assertFalse(MemberResource::canDelete($member));
    }

    public function test_demo_data_seeder_populates_all_roles_and_financial_modules_idempotently(): void
    {
        $this->seed(DemoDataSeeder::class);
        $this->seed(DemoDataSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'president@sfyc.local']);
        $this->assertDatabaseHas('users', ['email' => 'treasurer@sfyc.local']);
        $this->assertDatabaseHas('users', ['email' => 'secretary@sfyc.local']);
        $this->assertDatabaseHas('users', ['email' => 'auditor@sfyc.local']);
        $this->assertDatabaseHas('users', ['email' => 'welfare@sfyc.local']);
        $this->assertDatabaseHas('users', ['email' => 'committee@sfyc.local']);
        $this->assertDatabaseHas('users', ['email' => 'member@sfyc.local']);

        $this->assertDatabaseCount('members', 34);
        $this->assertGreaterThanOrEqual(5, WelfareBenefitSchedule::query()->count());
        $this->assertGreaterThanOrEqual(3, FinancialAccount::query()->count());
        $this->assertGreaterThanOrEqual(1, Budget::query()->where('status', 'approved')->count());
        $this->assertGreaterThanOrEqual(1, Event::query()->where('status', 'active')->count());
        $this->assertGreaterThanOrEqual(1, FinancialSummary::query()->where('status', 'published')->count());
        $this->assertGreaterThanOrEqual(2, WelfareRequest::query()->where('status', 'paid')->count());
    }
}
