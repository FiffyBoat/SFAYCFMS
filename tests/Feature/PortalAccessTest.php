<?php

namespace Tests\Feature;

use App\Models\DuesAssessment;
use App\Models\FinancialYear;
use App\Models\Member;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Receipt;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class PortalAccessTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_unauthenticated_member_is_redirected_to_login(): void
    {
        $this->get(route('portal.dashboard'))->assertRedirect(route('login'));
    }

    public function test_authenticated_member_can_view_their_portal_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSee('My SFYC Account')
            ->assertSee($user->name);
    }

    public function test_member_portal_shows_only_the_signed_in_members_verified_financial_records(): void
    {
        $member = Member::factory()->create();
        $user = User::factory()->for($member)->create();
        $financialYear = FinancialYear::factory()->create();
        $assessment = DuesAssessment::factory()->for($member)->for($financialYear)->create([
            'amount_due' => 100,
            'period_start' => '2026-01-01',
        ]);
        $payment = Payment::factory()->for($member)->for($user, 'recordedBy')->create([
            'amount' => 40,
            'payment_date' => '2026-01-20',
            'status' => 'verified',
            'verified_by' => $user->id,
            'verified_at' => '2026-01-20 10:00:00',
        ]);
        PaymentAllocation::factory()->for($payment)->for($assessment, 'duesAssessment')->create(['amount' => 40]);
        Receipt::factory()->for($payment)->create(['receipt_number' => 'RCPT-PORTAL-001']);

        $otherMember = Member::factory()->create();
        $otherPayment = Payment::factory()->for($otherMember)->for($user, 'recordedBy')->create([
            'amount' => 500,
            'status' => 'verified',
        ]);
        Receipt::factory()->for($otherPayment)->create(['receipt_number' => 'RCPT-PRIVATE-002']);

        $this->actingAs($user)
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSee('GH₵ 100.00')
            ->assertSee('GH₵ 40.00')
            ->assertSee('GH₵ 60.00')
            ->assertSee('RCPT-PORTAL-001')
            ->assertDontSee('RCPT-PRIVATE-002');
    }

    public function test_member_can_view_their_receipt_but_not_another_members_receipt(): void
    {
        $member = Member::factory()->create();
        $user = User::factory()->for($member)->create();
        $payment = Payment::factory()->for($member)->for($user, 'recordedBy')->create(['status' => 'verified']);
        $receipt = Receipt::factory()->for($payment)->create();
        $otherPayment = Payment::factory()->create(['status' => 'verified']);
        $otherReceipt = Receipt::factory()->for($otherPayment)->create();

        $this->actingAs($user)->get(route('receipts.show', $receipt))->assertOk()->assertSee($receipt->receipt_number);
        $this->actingAs($user)->get(route('receipts.show', $otherReceipt))->assertForbidden();
    }
}
