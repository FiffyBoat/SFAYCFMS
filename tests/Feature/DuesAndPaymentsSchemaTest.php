<?php

namespace Tests\Feature;

use App\Models\DuesAssessment;
use App\Models\FinancialYear;
use App\Models\Member;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Receipt;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DuesAndPaymentsSchemaTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_payment_can_be_allocated_to_a_member_dues_assessment_and_issued_a_receipt(): void
    {
        $member = Member::factory()->create();
        $financialYear = FinancialYear::factory()->create();
        $assessment = DuesAssessment::factory()->for($member)->for($financialYear)->create([
            'period_start' => '2026-01-01',
            'amount_due' => 75,
        ]);
        $recordedBy = User::factory()->create();
        $payment = Payment::factory()->for($member)->for($recordedBy, 'recordedBy')->create([
            'amount' => 75,
            'payment_date' => '2026-01-15',
            'method' => 'momo',
            'reference' => 'MOMO-20260115-001',
        ]);
        $allocation = PaymentAllocation::factory()->for($payment)->for($assessment, 'duesAssessment')->create([
            'amount' => 75,
        ]);
        $receipt = Receipt::factory()->for($payment)->create([
            'receipt_number' => 'RCPT-2026-0001',
            'issued_at' => '2026-01-15 10:00:00',
        ]);

        $this->assertDatabaseHas('dues_assessments', [
            'id' => $assessment->id,
            'member_id' => $member->id,
            'financial_year_id' => $financialYear->id,
        ]);
        $this->assertModelExists($allocation);
        $this->assertModelExists($receipt);
        $this->assertSame('2026-01-01', $assessment->fresh()->period_start->toDateString());
        $this->assertSame('75.00', $payment->fresh()->amount);
        $this->assertSame($assessment->id, $payment->paymentAllocations()->sole()->dues_assessment_id);
        $this->assertSame($receipt->id, $payment->receipt()->sole()->id);
    }

    public function test_each_member_has_one_dues_assessment_per_financial_year_and_month(): void
    {
        $member = Member::factory()->create();
        $financialYear = FinancialYear::factory()->create();

        DuesAssessment::factory()->for($member)->for($financialYear)->create([
            'period_start' => '2026-02-01',
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        DuesAssessment::factory()->for($member)->for($financialYear)->create([
            'period_start' => '2026-02-01',
        ]);
    }
}
