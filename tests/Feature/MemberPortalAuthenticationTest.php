<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class MemberPortalAuthenticationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_member_can_sign_in_and_reach_their_portal(): void
    {
        $user = User::factory()->for(Member::factory())->create([
            'email' => 'member@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);

        $this->post(route('member.login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('portal.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_an_unlinked_account_cannot_use_member_sign_in(): void
    {
        $user = User::factory()->create([
            'email' => 'executive@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);

        $this->post(route('member.login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_member_can_change_their_password(): void
    {
        $user = User::factory()->for(Member::factory())->create(['password' => 'password']);

        $this->actingAs($user)
            ->put(route('portal.password.update'), [
                'current_password' => 'password',
                'password' => 'a-new-member-password',
                'password_confirmation' => 'a-new-member-password',
            ])
            ->assertRedirect(route('portal.dashboard'));

        $this->post(route('member.logout'));
        $this->post(route('member.login.store'), ['email' => $user->email, 'password' => 'a-new-member-password'])
            ->assertRedirect(route('portal.dashboard'));
    }
}
