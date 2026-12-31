<?php

namespace Tests\Feature;

use App\Actions\AllocatePayment;
use App\Models\DuesAssessment;
use App\Models\FinancialYear;
use App\Models\Member;
use App\Models\Payment;
use App\Models\User;
use DomainException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class PaymentAllocationWorkflowTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_verified_payment_can_be_partially_allocated_and_cannot_overallocate(): void
    {
        $member = Member::factory()->create();
        $user = User::factory()->create();
        $assessment = DuesAssessment::factory()->for($member)->for(FinancialYear::factory())->create(['amount_due' => 100]);
        $payment = Payment::factory()->for($member)->for($user, 'recordedBy')->create(['amount' => 60, 'status' => 'verified']);

        app(AllocatePayment::class)->handle($payment, $assessment, 40);
        $this->assertDatabaseHas('payment_allocations', ['payment_id' => $payment->id, 'amount' => 40]);
        $this->assertSame('partial', $assessment->fresh()->status);

        $this->expectException(DomainException::class);
        app(AllocatePayment::class)->handle($payment, $assessment, 30);

        $this->assertDatabaseCount('payment_allocations', 1);
    }

    public function test_allocate_fifo_clears_oldest_dues_and_special_levies_and_marks_them_paid(): void
    {
        $member = Member::factory()->create();
        $user = User::factory()->create();
        $year = FinancialYear::factory()->create();

        $octDues = DuesAssessment::factory()->for($member)->for($year)->create([
            'period_start' => '2026-10-01',
            'assessment_type' => 'dues',
            'amount_due' => 20,
            'status' => 'unpaid',
        ]);
        $decDues = DuesAssessment::factory()->for($member)->for($year)->create([
            'period_start' => '2026-12-01',
            'assessment_type' => 'dues',
            'amount_due' => 20,
            'status' => 'unpaid',
        ]);
        $decLevy = DuesAssessment::factory()->for($member)->for($year)->create([
            'period_start' => '2026-12-01',
            'assessment_type' => 'levy',
            'description' => 'Carols Levy',
            'amount_due' => 50,
            'status' => 'unpaid',
        ]);

        $payment = Payment::factory()->for($member)->for($user, 'recordedBy')->create([
            'amount' => 60,
            'status' => 'verified',
        ]);

        $count = app(AllocatePayment::class)->allocateFifo($payment);

        $this->assertSame(3, $count);
        $this->assertSame('paid', $octDues->fresh()->status);
        $this->assertSame('paid', $decDues->fresh()->status);
        $this->assertSame('partial', $decLevy->fresh()->status);
        $this->assertDatabaseHas('payment_allocations', [
            'payment_id' => $payment->id,
            'dues_assessment_id' => $decLevy->id,
            'amount' => 20,
        ]);
    }
}
