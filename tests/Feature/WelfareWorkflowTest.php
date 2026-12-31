<?php

namespace Tests\Feature;

use App\Actions\Welfare\DecideWelfareRequest;
use App\Actions\Welfare\DisburseWelfareRequest;
use App\Models\Member;
use App\Models\User;
use App\Models\WelfareRequest;
use Database\Seeders\AccountingSetupSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class WelfareWorkflowTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, AccountingSetupSeeder::class]);
    }

    public function test_approved_welfare_request_can_be_disbursed_once(): void
    {
        $member = Member::factory()->create();
        $approver = User::factory()->create();
        $approver->assignRole('Welfare Officer');
        $treasurer = User::factory()->create();
        $treasurer->assignRole('Treasurer');
        $request = WelfareRequest::query()->create([
            'member_id' => $member->id,
            'request_type' => 'Medical support',
            'description' => 'Support request',
            'amount_requested' => 75,
            'status' => 'submitted',
        ]);

        app(DecideWelfareRequest::class)->handle($request, $approver, true);
        $disbursement = app(DisburseWelfareRequest::class)->handle($request, $treasurer, 'cash');

        $this->assertSame('75.00', $disbursement->amount);
        $this->assertDatabaseHas('welfare_requests', ['id' => $request->id, 'status' => 'paid']);
        $this->assertDatabaseHas('journal_entries', ['source_type' => WelfareRequest::class, 'source_id' => $request->id, 'status' => 'posted']);
    }

    public function test_user_without_welfare_disbursement_permission_is_rejected(): void
    {
        $member = Member::factory()->create();
        $user = User::factory()->create();
        $request = WelfareRequest::query()->create([
            'member_id' => $member->id,
            'request_type' => 'Emergency support',
            'description' => 'Support request',
            'amount_requested' => 20,
            'status' => 'approved',
        ]);

        $this->expectException(\DomainException::class);
        app(DisburseWelfareRequest::class)->handle($request, $user, 'cash');
    }

    public function test_committee_approved_amount_overrides_proposed_amount_and_blocks_self_approval(): void
    {
        $committeeMember = Member::factory()->create();
        $committeeUser = User::factory()->for($committeeMember)->create();
        $committeeUser->assignRole('Welfare Committee');

        $otherMember = Member::factory()->create();
        $treasurer = User::factory()->create();
        $treasurer->assignRole('Treasurer');

        $ownCase = WelfareRequest::query()->create([
            'member_id' => $committeeMember->id,
            'request_type' => 'Childbirth',
            'description' => 'Self case',
            'amount_requested' => 200,
            'status' => 'submitted',
        ]);

        try {
            app(DecideWelfareRequest::class)->handle($ownCase, $committeeUser, true);
            $this->fail('Committee member must not approve their own welfare case.');
        } catch (\DomainException) {
            $this->assertSame('submitted', $ownCase->fresh()->status);
        }

        $memberCase = WelfareRequest::query()->create([
            'member_id' => $otherMember->id,
            'request_type' => 'Funeral / Bereavement',
            'description' => 'Bereavement support',
            'amount_requested' => 600,
            'status' => 'submitted',
        ]);

        $approved = app(DecideWelfareRequest::class)->handle($memberCase, $committeeUser, true, 'Approved at standard schedule', 500);
        $disbursement = app(DisburseWelfareRequest::class)->handle($approved, $treasurer, 'momo', 'MOMO-WEL-99');

        $this->assertSame('500.00', $disbursement->amount);
        $this->assertSame('momo', $disbursement->method);
        $this->assertSame('MOMO-WEL-99', $disbursement->reference);
    }
}
