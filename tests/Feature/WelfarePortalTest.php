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

class WelfarePortalTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, AccountingSetupSeeder::class]);
    }

    public function test_members_cannot_submit_welfare_requests_from_the_portal(): void
    {
        $member = Member::factory()->create();
        $user = User::factory()->for($member)->create();
        $user->assignRole('Member');

        $this->actingAs($user)
            ->get('/portal/welfare-request')
            ->assertNotFound();

        $this->actingAs($user)
            ->post('/portal/welfare-request', [
                'request_type' => 'Childbirth',
                'description' => 'Should be blocked',
                'amount_requested' => 200,
            ])
            ->assertNotFound();

        $this->actingAs($user)
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->assertDontSee('Submit a confidential welfare request');
    }

    public function test_disbursed_welfare_benefit_is_reflected_on_member_portal_without_confidential_notes(): void
    {
        $member = Member::factory()->create();
        $user = User::factory()->for($member)->create();
        $user->assignRole('Member');

        $committeeChair = User::factory()->create();
        $committeeChair->assignRole('Welfare Committee');

        $treasurer = User::factory()->create();
        $treasurer->assignRole('Treasurer');

        $paidCase = WelfareRequest::query()->create([
            'member_id' => $member->id,
            'request_type' => 'Childbirth',
            'urgency' => 'normal',
            'description' => 'Baby dedication gift',
            'amount_requested' => 250,
            'confidential_notes' => 'INTERNAL_WELFARE_NOTE_HIDDEN',
            'status' => 'submitted',
        ]);

        app(DecideWelfareRequest::class)->handle($paidCase, $committeeChair, true, 'INTERNAL_WELFARE_NOTE_HIDDEN', 200);
        app(DisburseWelfareRequest::class)->handle($paidCase->fresh(), $treasurer, 'momo', 'WEL-MOMO-01');

        WelfareRequest::query()->create([
            'member_id' => $member->id,
            'request_type' => 'Wedding / Marriage',
            'urgency' => 'normal',
            'description' => 'Still pending committee review',
            'amount_requested' => 300,
            'status' => 'submitted',
        ]);

        $this->actingAs($user)
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSee('Welfare support received')
            ->assertSee('Childbirth')
            ->assertSee('GH₵ 200.00')
            ->assertDontSee('Wedding / Marriage')
            ->assertDontSee('INTERNAL_WELFARE_NOTE_HIDDEN');
    }
}
