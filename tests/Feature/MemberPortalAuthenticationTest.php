<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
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

    public function test_member_forgot_and_reset_password_flow_succeeds(): void
    {
        Notification::fake();

        $user = User::factory()->for(Member::factory())->create([
            'email' => 'resetmember@example.com',
            'password' => 'old-member-password',
            'is_active' => true,
        ]);

        $this->from(route('member.password.request'))
            ->post(route('member.password.email'), ['email' => $user->email])
            ->assertRedirect(route('member.password.request'))
            ->assertSessionHas('status');

        $resetUrl = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user, &$resetUrl): bool {
            $resetUrl = $notification->toMail($user)->actionUrl;

            return str_contains((string) $resetUrl, '/member/reset-password/');
        });

        $this->get((string) $resetUrl)->assertOk();

        parse_str((string) parse_url((string) $resetUrl, PHP_URL_QUERY), $query);
        $token = basename((string) parse_url((string) $resetUrl, PHP_URL_PATH));

        $this->post(route('member.password.update'), [
            'token' => $token,
            'email' => $query['email'] ?? $user->email,
            'password' => 'brand-new-secret-123',
            'password_confirmation' => 'brand-new-secret-123',
        ])->assertRedirect(route('member.login'));

        $this->post(route('member.login.store'), [
            'email' => $user->email,
            'password' => 'brand-new-secret-123',
        ])->assertRedirect(route('portal.dashboard'));

        $this->post(route('member.logout'));
        $this->get('/admin/password-reset/request')->assertOk();
    }
}
