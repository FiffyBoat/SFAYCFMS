<?php

namespace Tests\Feature\Actions;

use App\Actions\VerifyPayment;
use App\Exceptions\PaymentCannotBeVerified;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\AccountingSetupSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class VerifyPaymentTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AccountingSetupSeeder::class);
    }

    public function test_pending_payment_is_verified_and_receipt_is_issued(): void
    {
        $this->travelTo('2026-02-01 09:30:00');
        $payment = Payment::factory()->create();
        $verifier = User::factory()->create();

        $receipt = app(VerifyPayment::class)->handle($payment, $verifier);

        $this->assertModelExists($receipt);
        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'verified',
            'verified_by' => $verifier->id,
        ]);
        $this->assertSame('SFYC-RCPT-00000001', $receipt->receipt_number);
        $this->assertSame('2026-02-01 09:30:00', $receipt->issued_at->format('Y-m-d H:i:s'));
        $this->assertSame($receipt->id, $payment->fresh()->receipt->id);
        $this->assertDatabaseHas('journal_entries', [
            'source_type' => Payment::class,
            'source_id' => $payment->id,
            'status' => 'posted',
        ]);
        $this->assertDatabaseCount('journal_lines', 2);
    }

    public function test_verifying_an_already_verified_payment_returns_its_existing_receipt(): void
    {
        $payment = Payment::factory()->create();
        $firstVerifier = User::factory()->create();
        $secondVerifier = User::factory()->create();
        $verifyPayment = app(VerifyPayment::class);

        $firstReceipt = $verifyPayment->handle($payment, $firstVerifier);
        $secondReceipt = $verifyPayment->handle($payment, $secondVerifier);

        $this->assertSame($firstReceipt->id, $secondReceipt->id);
        $this->assertSame($firstVerifier->id, $payment->fresh()->verified_by);
        $this->assertSame(1, $payment->fresh()->receipt()->count());
    }

    public function test_non_pending_payment_cannot_be_verified(): void
    {
        $payment = Payment::factory()->create(['status' => 'rejected']);
        $verifier = User::factory()->create();

        try {
            app(VerifyPayment::class)->handle($payment, $verifier);
            $this->fail('Rejected payments must not be verified.');
        } catch (PaymentCannotBeVerified) {
            $this->assertDatabaseHas('payments', [
                'id' => $payment->id,
                'status' => 'rejected',
                'verified_by' => null,
            ]);
        }

    }
}
