<?php

namespace App\Providers;

use App\Mail\ApiMailTransport;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->isProduction() || str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        ResetPassword::createUrlUsing(function (object $notifiable, string $token): string {
            return route('member.password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]);
        });

        Mail::extend('brevo', fn (): ApiMailTransport => new ApiMailTransport('brevo', (string) config('services.brevo.key')));
        Mail::extend('resend', fn (): ApiMailTransport => new ApiMailTransport('resend', (string) config('services.resend.key')));
    }
}
