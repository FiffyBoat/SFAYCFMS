<?php

namespace Database\Seeders;

use App\Actions\AllocatePayment;
use App\Actions\Events\RecordEventTransaction;
use App\Actions\Expenses\ApproveExpense;
use App\Actions\Expenses\DisburseExpense;
use App\Actions\Expenses\SubmitExpense;
use App\Actions\GenerateDuesAssessments;
use App\Actions\VerifyIncome;
use App\Actions\VerifyPayment;
use App\Actions\Welfare\DecideWelfareRequest;
use App\Actions\Welfare\DisburseWelfareRequest;
use App\Models\AccountingPeriod;
use App\Models\Budget;
use App\Models\DuesAssessment;
use App\Models\DuesConfiguration;
use App\Models\Event;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FinancialAccount;
use App\Models\FinancialSummary;
use App\Models\FinancialYear;
use App\Models\Income;
use App\Models\IncomeCategory;
use App\Models\Member;
use App\Models\Payment;
use App\Models\SummaryApproval;
use App\Models\User;
use App\Models\WelfareBenefitSchedule;
use App\Models\WelfareRequest;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    /**
     * Populate realistic choir demo records across all roles and modules.
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            AccountingSetupSeeder::class,
            ChoirMembersSeeder::class,
        ]);

        $demoPassword = Hash::make('SfycDemo@2026!');

        $president = User::query()->where('email', 'president@sfyc.local')->first();
        if ($president === null) {
            $president = User::query()->create([
                'name' => 'SFYC President',
                'email' => 'president@sfyc.local',
                'password' => $demoPassword,
                'is_active' => true,
            ]);
            $president->assignRole('President');
        }

        $roleDefinitions = [
            ['email' => 'treasurer@sfyc.local', 'name' => 'Benjamin Sarpong (Treasurer)', 'role' => 'Treasurer', 'membership_no' => 'SFYC-10023'],
            ['email' => 'secretary@sfyc.local', 'name' => 'Jackline Osei (Fin. Secretary)', 'role' => 'Financial Secretary', 'membership_no' => 'SFYC-10001'],
            ['email' => 'auditor@sfyc.local', 'name' => 'Cyril Kofi Daddieh (Auditor)', 'role' => 'Auditor', 'membership_no' => 'SFYC-10027'],
            ['email' => 'welfare@sfyc.local', 'name' => 'Cornelia Mensah (Welfare Chair)', 'role' => 'Welfare Officer', 'membership_no' => 'SFYC-10002'],
            ['email' => 'committee@sfyc.local', 'name' => 'Angela Adjei (Welfare Committee)', 'role' => 'Welfare Committee', 'membership_no' => 'SFYC-10025'],
            ['email' => 'member@sfyc.local', 'name' => 'Justina Wilson Sey', 'role' => 'Member', 'membership_no' => 'SFYC-10003'],
            ['email' => 'francis@sfyc.local', 'name' => 'Francis Mensah', 'role' => 'Member', 'membership_no' => 'SFYC-10024'],
        ];

        $users = ['President' => $president];

        foreach ($roleDefinitions as $definition) {
            $member = Member::query()->where('membership_no', $definition['membership_no'])->first();
            if ($member !== null && $member->email === null) {
                $member->update(['email' => $definition['email']]);
            }

            $user = User::query()->firstOrCreate(
                ['email' => $definition['email']],
                [
                    'name' => $definition['name'],
                    'password' => $demoPassword,
                    'member_id' => $member?->getKey(),
                    'is_active' => true,
                ],
            );

            if (! $user->hasRole($definition['role'])) {
                $user->syncRoles([$definition['role']]);
            }

            $users[$definition['role']] ??= $user;
        }

        $treasurer = $users['Treasurer'];
        $secretary = $users['Financial Secretary'];
        $welfareOfficer = $users['Welfare Officer'];

        $hasActiveYear = FinancialYear::query()->where('is_active', true)->exists();

        $financialYear = FinancialYear::query()->firstOrCreate(
            ['name' => '2026 Financial Year'],
            [
                'start_date' => '2026-01-01',
                'end_date' => '2026-12-31',
                'is_active' => ! $hasActiveYear,
            ],
        );

        foreach ([
            ['period_start' => '2026-01-01', 'period_end' => '2026-03-31', 'is_closed' => true],
            ['period_start' => '2026-04-01', 'period_end' => '2026-06-30', 'is_closed' => false],
            ['period_start' => '2026-07-01', 'period_end' => '2026-09-30', 'is_closed' => false],
            ['period_start' => '2026-10-01', 'period_end' => '2026-12-31', 'is_closed' => false],
        ] as $period) {
            $exists = AccountingPeriod::query()
                ->where('financial_year_id', $financialYear->getKey())
                ->whereDate('period_start', $period['period_start'])
                ->exists();

            if (! $exists) {
                AccountingPeriod::query()->create([
                    'financial_year_id' => $financialYear->getKey(),
                    'period_start' => $period['period_start'],
                    'period_end' => $period['period_end'],
                    'is_closed' => $period['is_closed'],
                ]);
            }
        }

        if (! DuesConfiguration::query()->whereBelongsTo($financialYear)->exists()) {
            DuesConfiguration::query()->create([
                'financial_year_id' => $financialYear->getKey(),
                'amount' => 20.00,
                'effective_from' => $financialYear->start_date->toDateString(),
                'effective_to' => null,
            ]);
        }

        $activeYear = FinancialYear::query()->where('is_active', true)->first();
        if ($activeYear !== null && $activeYear->getKey() !== $financialYear->getKey()) {
            $activePeriodExists = AccountingPeriod::query()
                ->where('financial_year_id', $activeYear->getKey())
                ->whereDate('period_start', $activeYear->start_date->toDateString())
                ->exists();

            if (! $activePeriodExists) {
                AccountingPeriod::query()->create([
                    'financial_year_id' => $activeYear->getKey(),
                    'period_start' => $activeYear->start_date->toDateString(),
                    'period_end' => $activeYear->end_date->toDateString(),
                    'is_closed' => false,
                ]);
            }

            if (! DuesConfiguration::query()->whereBelongsTo($activeYear)->exists()) {
                DuesConfiguration::query()->create([
                    'financial_year_id' => $activeYear->getKey(),
                    'amount' => 20.00,
                    'effective_from' => $activeYear->start_date->toDateString(),
                    'effective_to' => null,
                ]);
            }
        }

        foreach ([
            ['name' => 'Choir Main Cash Box', 'account_type' => 'cash', 'opening_balance' => 1250.00, 'reconciled_balance' => 1490.00, 'reconciled_at' => '2026-11-30', 'reconciliation_note' => 'Verified with physical cash count'],
            ['name' => 'SFYC Ecobank Account', 'account_type' => 'bank', 'opening_balance' => 4800.00, 'reconciled_balance' => 5600.00, 'reconciled_at' => '2026-11-30', 'reconciliation_note' => 'Matched November bank statement'],
            ['name' => 'SFYC MTN MoMo Wallet', 'account_type' => 'momo', 'opening_balance' => 950.00, 'reconciled_balance' => 1380.00, 'reconciled_at' => '2026-11-30', 'reconciliation_note' => 'Matched merchant MoMo statement'],
        ] as $account) {
            FinancialAccount::query()->firstOrCreate(
                ['name' => $account['name']],
                $account + [
                    'opening_balance_date' => '2026-01-01',
                    'is_active' => true,
                ],
            );
        }

        $expenseCategories = [];
        foreach ([
            'Choir Robes & Vestments',
            'Sound & Instruments',
            'Music Sheets & Printing',
            'Transportation & Outreach',
            'Refreshments & Hospitality',
            'Hall & Rehearsal Utilities',
        ] as $name) {
            $expenseCategories[$name] = ExpenseCategory::query()->firstOrCreate(
                ['name' => $name],
                ['is_active' => true],
            );
        }

        $incomeCategories = [];
        foreach ([
            'Thanksgiving & Offertory',
            'Concert Ticket Sales',
            'Patron Donations',
        ] as $name) {
            $incomeCategories[$name] = IncomeCategory::query()->firstOrCreate(
                ['name' => $name],
                ['is_active' => true],
            );
        }

        $duesGenerator = app(GenerateDuesAssessments::class);
        foreach (['2026-10-01', '2026-11-01', '2026-12-01'] as $monthDate) {
            $duesGenerator->handle($financialYear, CarbonImmutable::parse($monthDate));
        }

        DB::transaction(function () use ($financialYear): void {
            $now = now();
            $levyRows = Member::query()
                ->where('status', 'active')
                ->orderBy('id')
                ->pluck('id')
                ->map(fn (int $memberId): array => [
                    'member_id' => $memberId,
                    'financial_year_id' => $financialYear->getKey(),
                    'period_start' => '2026-12-01',
                    'assessment_type' => 'levy',
                    'description' => '2026 Annual Carols & Robes Levy',
                    'amount_due' => 50.00,
                    'status' => 'unpaid',
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
                ->all();

            if ($levyRows !== []) {
                DuesAssessment::query()->insertOrIgnore($levyRows);
            }
        });

        $exemptMember = Member::query()->where('membership_no', 'SFYC-10006')->first();
        if ($exemptMember !== null) {
            $decDues = DuesAssessment::query()
                ->whereBelongsTo($exemptMember)
                ->where('period_start', '2026-12-01')
                ->where('assessment_type', 'dues')
                ->first();
            if ($decDues !== null && (float) $decDues->adjustment_amount === 0.0) {
                $decDues->update([
                    'adjustment_amount' => 10.00,
                    'adjustment_reason' => 'Student member 50% dues concession approved',
                    'adjusted_by' => $president->getKey(),
                    'adjusted_at' => now(),
                ]);
            }
        }

        $verifyPayment = app(VerifyPayment::class);
        $allocatePayment = app(AllocatePayment::class);

        $demoPayments = [
            ['membership_no' => 'SFYC-10001', 'amount' => 110.00, 'date' => '2026-10-12', 'method' => 'momo', 'ref' => 'DEMO-PAY-10001', 'verify' => true],
            ['membership_no' => 'SFYC-10002', 'amount' => 110.00, 'date' => '2026-10-18', 'method' => 'cash', 'ref' => 'DEMO-PAY-10002', 'verify' => true],
            ['membership_no' => 'SFYC-10003', 'amount' => 110.00, 'date' => '2026-11-04', 'method' => 'momo', 'ref' => 'DEMO-PAY-10003', 'verify' => true],
            ['membership_no' => 'SFYC-10024', 'amount' => 50.00, 'date' => '2026-11-10', 'method' => 'momo', 'ref' => 'DEMO-PAY-10024', 'verify' => true],
            ['membership_no' => 'SFYC-10004', 'amount' => 40.00, 'date' => '2026-11-15', 'method' => 'cash', 'ref' => 'DEMO-PAY-10004', 'verify' => true],
            ['membership_no' => 'SFYC-10005', 'amount' => 20.00, 'date' => '2026-11-22', 'method' => 'momo', 'ref' => 'DEMO-PAY-10005', 'verify' => true],
            ['membership_no' => 'SFYC-10023', 'amount' => 60.00, 'date' => '2026-11-26', 'method' => 'cash', 'ref' => 'DEMO-PAY-10023', 'verify' => true],
            ['membership_no' => 'SFYC-10007', 'amount' => 60.00, 'date' => '2026-12-03', 'method' => 'momo', 'ref' => 'DEMO-PAY-10007-PEND', 'verify' => false],
            ['membership_no' => 'SFYC-10008', 'amount' => 40.00, 'date' => '2026-12-04', 'method' => 'cash', 'ref' => 'DEMO-PAY-10008-PEND', 'verify' => false],
        ];

        foreach ($demoPayments as $item) {
            $member = Member::query()->where('membership_no', $item['membership_no'])->first();
            if ($member === null) {
                continue;
            }

            $payment = Payment::query()->firstOrCreate(
                ['reference' => $item['ref']],
                [
                    'member_id' => $member->getKey(),
                    'payment_date' => $item['date'],
                    'amount' => $item['amount'],
                    'method' => $item['method'],
                    'recorded_by' => $secretary->getKey(),
                    'status' => 'pending',
                ],
            );

            if ($item['verify'] && $payment->status === 'pending') {
                $verifyPayment->handle($payment, $treasurer);
                $allocatePayment->allocateFifo($payment->fresh());
            }
        }

        $verifyIncome = app(VerifyIncome::class);
        $member3Ref = Member::query()->where('membership_no', 'SFYC-10003')->first();
        foreach ([
            ['category' => 'Thanksgiving & Offertory', 'amount' => 450.00, 'date' => '2026-10-25', 'method' => 'cash', 'donor' => 'Sunday Thanksgiving Collection', 'member_id' => null, 'ref' => 'DEMO-INC-001', 'verify' => true],
            ['category' => 'Patron Donations', 'amount' => 800.00, 'date' => '2026-11-18', 'method' => 'momo', 'donor' => 'Parish Choir Patron Support', 'member_id' => null, 'ref' => 'DEMO-INC-002', 'verify' => true],
            ['category' => 'Concert Ticket Sales', 'amount' => 250.00, 'date' => '2026-12-04', 'method' => 'momo', 'donor' => 'Advance Carols Tickets (Batch 1)', 'member_id' => null, 'ref' => 'DEMO-INC-003-PEND', 'verify' => false],
            ['category' => 'Thanksgiving & Offertory', 'amount' => 100.00, 'date' => '2026-11-29', 'method' => 'momo', 'donor' => 'Member Harvest Pledge & Thanksgiving', 'member_id' => $member3Ref?->getKey(), 'ref' => 'DEMO-INC-004', 'verify' => true],
        ] as $inc) {
            $income = Income::query()->firstOrCreate(
                ['reference' => $inc['ref']],
                [
                    'income_category_id' => $incomeCategories[$inc['category']]->getKey(),
                    'amount' => $inc['amount'],
                    'received_date' => $inc['date'],
                    'method' => $inc['method'],
                    'member_id' => $inc['member_id'],
                    'donor_name' => $inc['donor'],
                    'description' => $inc['donor'],
                    'recorded_by' => $secretary->getKey(),
                    'status' => 'pending',
                ],
            );

            if ($inc['verify'] && $income->status === 'pending') {
                $verifyIncome->handle($income, $treasurer);
            }
        }

        $carolsEvent = Event::query()->firstOrCreate(
            ['name' => 'Annual Carols Night 2026'],
            [
                'event_date' => '2026-12-20',
                'status' => 'active',
                'description' => 'Annual Christmas Carols Service & Choir Fundraising Concert',
            ],
        );

        if (! $carolsEvent->transactions()->exists()) {
            $recordEvent = app(RecordEventTransaction::class);
            $recordEvent->handle($carolsEvent, $secretary, 'income', 1850.00, 'momo', 'Carols Night Sponsorship & Ticket Pre-sales');
            $recordEvent->handle($carolsEvent, $treasurer, 'expense', 650.00, 'cash', 'Sound & Lighting Deposit');
        }

        Event::query()->firstOrCreate(
            ['name' => 'Easter Cantata Rehearsal Retreat'],
            [
                'event_date' => '2026-11-14',
                'status' => 'completed',
                'description' => 'Full-day vocal workshop and rehearsal retreat',
            ],
        );

        $annualBudget = Budget::query()->firstOrCreate(
            ['financial_year_id' => $financialYear->getKey(), 'name' => '2026 Annual Choir Operations Budget'],
            [
                'status' => 'approved',
                'description' => 'Approved operating budget for choir ministry, vestments, instruments, and hospitality',
            ],
        );

        if (! $annualBudget->items()->exists()) {
            $annualBudget->items()->createMany([
                ['expense_category_id' => $expenseCategories['Choir Robes & Vestments']->getKey(), 'allocated_amount' => 2200.00],
                ['expense_category_id' => $expenseCategories['Sound & Instruments']->getKey(), 'allocated_amount' => 1800.00],
                ['expense_category_id' => $expenseCategories['Music Sheets & Printing']->getKey(), 'allocated_amount' => 600.00],
                ['expense_category_id' => $expenseCategories['Transportation & Outreach']->getKey(), 'allocated_amount' => 1100.00],
                ['expense_category_id' => $expenseCategories['Refreshments & Hospitality']->getKey(), 'allocated_amount' => 800.00],
            ]);
        }

        $carolsBudget = Budget::query()->firstOrCreate(
            ['financial_year_id' => $financialYear->getKey(), 'name' => '2026 Carols & Outreach Budget'],
            [
                'status' => 'submitted',
                'description' => 'Submitted concert budget awaiting President approval',
            ],
        );

        if (! $carolsBudget->items()->exists()) {
            $carolsBudget->items()->createMany([
                ['expense_category_id' => $expenseCategories['Sound & Instruments']->getKey(), 'allocated_amount' => 1200.00],
                ['expense_category_id' => $expenseCategories['Refreshments & Hospitality']->getKey(), 'allocated_amount' => 600.00],
            ]);
        }

        $submitExpense = app(SubmitExpense::class);
        $approveExpense = app(ApproveExpense::class);
        $disburseExpense = app(DisburseExpense::class);

        $expDisbursed = Expense::query()->firstOrCreate(
            ['description' => 'Keyboard Stand & Audio Cables'],
            [
                'expense_category_id' => $expenseCategories['Sound & Instruments']->getKey(),
                'amount' => 320.00,
                'expense_date' => '2026-11-12',
                'requested_by' => $secretary->getKey(),
                'status' => 'draft',
            ],
        );
        if ($expDisbursed->status === 'draft') {
            $expDisbursed = $submitExpense->handle($expDisbursed, $secretary);
            $approveExpense->handle($expDisbursed, $president, true, 'Approved for rehearsal keyboard');
            $disburseExpense->handle($expDisbursed->fresh(), $treasurer, 'momo', 'DEMO-EXP-001');
        }

        $expApproved = Expense::query()->firstOrCreate(
            ['description' => 'Choir Music Folders (40 pcs)'],
            [
                'expense_category_id' => $expenseCategories['Music Sheets & Printing']->getKey(),
                'amount' => 480.00,
                'expense_date' => '2026-11-28',
                'requested_by' => $secretary->getKey(),
                'status' => 'draft',
            ],
        );
        if ($expApproved->status === 'draft') {
            $expApproved = $submitExpense->handle($expApproved, $secretary);
            $approveExpense->handle($expApproved, $president, true, 'Proceed with purchase');
        }

        $expSubmitted = Expense::query()->firstOrCreate(
            ['description' => 'Rehearsal Water & Hospitality'],
            [
                'expense_category_id' => $expenseCategories['Refreshments & Hospitality']->getKey(),
                'amount' => 150.00,
                'expense_date' => '2026-12-03',
                'requested_by' => $secretary->getKey(),
                'status' => 'draft',
            ],
        );
        if ($expSubmitted->status === 'draft') {
            $submitExpense->handle($expSubmitted, $secretary);
        }

        Expense::query()->firstOrCreate(
            ['description' => 'Wireless Microphone Batteries'],
            [
                'expense_category_id' => $expenseCategories['Sound & Instruments']->getKey(),
                'amount' => 95.00,
                'expense_date' => '2026-12-04',
                'requested_by' => $treasurer->getKey(),
                'status' => 'draft',
            ],
        );

        foreach ([
            ['occasion' => 'Childbirth', 'default_amount' => 200.00, 'description' => 'Standard choir baby dedication / childbirth gift'],
            ['occasion' => 'Wedding / Marriage', 'default_amount' => 300.00, 'description' => 'Standard choir wedding support for active members'],
            ['occasion' => 'Funeral / Bereavement', 'default_amount' => 500.00, 'description' => 'Standard bereavement support for immediate family funeral'],
            ['occasion' => 'Sickness / Hospitalization', 'default_amount' => 250.00, 'description' => 'Medical & hospital visit support'],
            ['occasion' => 'Emergency Support', 'default_amount' => 150.00, 'description' => 'Urgent ad-hoc welfare assistance'],
        ] as $schedule) {
            WelfareBenefitSchedule::query()->firstOrCreate(
                ['occasion' => $schedule['occasion']],
                $schedule + ['is_active' => true],
            );
        }

        $decideWelfare = app(DecideWelfareRequest::class);
        $disburseWelfare = app(DisburseWelfareRequest::class);

        if ($member10 = Member::query()->where('membership_no', 'SFYC-10010')->first()) {
            $wPaid = WelfareRequest::query()->firstOrCreate(
                ['member_id' => $member10->getKey(), 'request_type' => 'Funeral / Bereavement'],
                [
                    'urgency' => 'urgent',
                    'description' => 'Family bereavement support contribution',
                    'amount_requested' => 500.00,
                    'status' => 'submitted',
                ],
            );
            if ($wPaid->status === 'submitted') {
                $wPaid = $decideWelfare->handle($wPaid, $welfareOfficer, true, 'Verified by welfare committee', 500.00);
                $disburseWelfare->handle($wPaid, $treasurer, 'momo', 'DEMO-WEL-001');
            }
        }

        if ($member11 = Member::query()->where('membership_no', 'SFYC-10011')->first()) {
            $wApproved = WelfareRequest::query()->firstOrCreate(
                ['member_id' => $member11->getKey(), 'request_type' => 'Sickness / Hospitalization'],
                [
                    'urgency' => 'urgent',
                    'description' => 'Hospital outpatient bill assistance',
                    'amount_requested' => 250.00,
                    'status' => 'submitted',
                ],
            );
            if ($wApproved->status === 'submitted') {
                $decideWelfare->handle($wApproved, $welfareOfficer, true, 'Approved for disbursement', 250.00);
            }
        }

        if ($member3 = Member::query()->where('membership_no', 'SFYC-10003')->first()) {
            $wMemberPaid = WelfareRequest::query()->firstOrCreate(
                ['member_id' => $member3->getKey(), 'request_type' => 'Childbirth'],
                [
                    'urgency' => 'normal',
                    'description' => 'Choir childbirth blessing & support package',
                    'amount_requested' => 200.00,
                    'status' => 'submitted',
                ],
            );
            if ($wMemberPaid->status === 'submitted') {
                $wMemberPaid = $decideWelfare->handle($wMemberPaid, $welfareOfficer, true, 'Standard childbirth package approved', 200.00);
                $disburseWelfare->handle($wMemberPaid, $treasurer, 'momo', 'DEMO-WEL-002');
            }
        }

        if ($member4 = Member::query()->where('membership_no', 'SFYC-10004')->first()) {
            WelfareRequest::query()->firstOrCreate(
                ['member_id' => $member4->getKey(), 'request_type' => 'Wedding / Marriage'],
                [
                    'urgency' => 'normal',
                    'description' => 'Upcoming choir member wedding support case',
                    'amount_requested' => 300.00,
                    'status' => 'submitted',
                ],
            );
        }

        $publishedSummary = FinancialSummary::query()
            ->where('financial_year_id', $financialYear->getKey())
            ->whereDate('period_start', '2026-01-01')
            ->whereDate('period_end', '2026-09-30')
            ->where('version', 1)
            ->first();

        if ($publishedSummary === null) {
            $publishedSummary = FinancialSummary::query()->create([
                'financial_year_id' => $financialYear->getKey(),
                'period_start' => '2026-01-01',
                'period_end' => '2026-09-30',
                'version' => 1,
                'status' => 'published',
                'published_at' => '2026-10-05 12:00:00',
                'snapshot_data' => [
                    'verified_income' => 4250.00,
                    'disbursed_expenses' => 1950.00,
                    'welfare_disbursed' => 450.00,
                    'net_movement' => 1850.00,
                    'dues_assessed' => 5400.00,
                ],
            ]);
        }

        SummaryApproval::query()->firstOrCreate(
            ['financial_summary_id' => $publishedSummary->getKey(), 'approver_id' => $president->getKey()],
            [
                'decision' => 'approved',
                'comments' => 'Q1–Q3 choir financial summary verified and published',
                'decided_at' => '2026-10-05 11:30:00',
            ],
        );

        $draftSummaryExists = FinancialSummary::query()
            ->where('financial_year_id', $financialYear->getKey())
            ->whereDate('period_start', '2026-10-01')
            ->whereDate('period_end', '2026-11-30')
            ->where('version', 1)
            ->exists();

        if (! $draftSummaryExists) {
            FinancialSummary::query()->create([
                'financial_year_id' => $financialYear->getKey(),
                'period_start' => '2026-10-01',
                'period_end' => '2026-11-30',
                'version' => 1,
                'status' => 'draft',
                'snapshot_data' => [
                    'verified_income' => 1700.00,
                    'disbursed_expenses' => 320.00,
                    'welfare_disbursed' => 300.00,
                    'net_movement' => 1080.00,
                    'dues_assessed' => 1440.00,
                ],
            ]);
        }
    }
}
