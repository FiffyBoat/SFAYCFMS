<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MailTransportTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_brevo_transport_sends_password_reset_over_https(): void
    {
        Http::fake([
            'https://api.brevo.com/v3/smtp/email' => Http::response(['messageId' => 'msg-123'], 201),
        ]);

        Config::set('mail.default', 'brevo');
        Config::set('mail.from.address', 'finance@sfyc.org');
        Config::set('mail.from.name', 'SFYC Finance');
        Config::set('services.brevo.key', 'test-brevo-key');

        $user = User::factory()->for(Member::factory())->create([
            'email' => 'choirmember@example.com',
            'is_active' => true,
        ]);

        $this->post(route('member.password.email'), ['email' => $user->email])
            ->assertSessionHas('status');

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://api.brevo.com/v3/smtp/email'
                && $request->hasHeader('api-key', 'test-brevo-key')
                && $request['sender']['email'] === 'finance@sfyc.org'
                && $request['to'][0]['email'] === 'choirmember@example.com'
                && str_contains((string) ($request['htmlContent'] ?? ''), '/member/reset-password/');
        });
    }

    public function test_resend_transport_sends_password_reset_over_https(): void
    {
        Http::fake([
            'https://api.resend.com/emails' => Http::response(['id' => 're_123'], 200),
        ]);

        Config::set('mail.default', 'resend');
        Config::set('mail.from.address', 'finance@sfyc.org');
        Config::set('mail.from.name', 'SFYC Finance');
        Config::set('services.resend.key', 're_test_key');

        $user = User::factory()->for(Member::factory())->create([
            'email' => 'choirmember2@example.com',
            'is_active' => true,
        ]);

        $this->post(route('member.password.email'), ['email' => $user->email])
            ->assertSessionHas('status');

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://api.resend.com/emails'
                && $request->hasHeader('Authorization', 'Bearer re_test_key')
                && str_contains((string) $request['from'], 'finance@sfyc.org')
                && str_contains((string) $request['to'][0], 'choirmember2@example.com')
                && str_contains((string) ($request['html'] ?? ''), '/member/reset-password/');
        });
    }
}
