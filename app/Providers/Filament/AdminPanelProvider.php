<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\FinancialOverview;
use App\Filament\Widgets\MonthlyCashFlow;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('SFYC Finance')
            ->brandLogo(fn () => view('filament.brand-logo'))
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('images/sfyc-logo.jpg'))
            ->login()
            ->passwordReset()
            ->colors([
                'primary' => Color::Emerald,
            ])
            ->sidebarCollapsibleOnDesktop()
            ->databaseNotifications()
            ->renderHook(PanelsRenderHook::HEAD_END, function (): string|HtmlString {
                $responsiveCss = <<<'CSS'
<style>
    @media (max-width: 639px) {
        .fi-topbar .fi-brand-sub {
            display: none !important;
        }
        .fi-topbar .fi-logo img {
            height: 2rem !important;
            width: 2rem !important;
        }
    }
    .fi-header {
        flex-wrap: wrap;
        gap: 0.75rem;
    }
</style>
CSS;

                if (! request()->routeIs('filament.admin.auth.*')) {
                    return new HtmlString($responsiveCss);
                }

                $imageUrl = asset('images/choir-hero.jpg');

                return new HtmlString($responsiveCss.<<<HTML
<style>
    body.fi-body {
        background-color: #022c22 !important;
        position: relative;
        min-height: 100vh;
    }
    body.fi-body::before {
        content: "";
        position: fixed;
        inset: 0;
        background-image: linear-gradient(135deg, rgba(2, 44, 34, 0.8), rgba(15, 23, 42, 0.76)), url('{$imageUrl}');
        background-size: cover;
        background-position: center 24%;
        pointer-events: none;
        z-index: 0;
    }
    .fi-simple-layout {
        background-color: transparent !important;
        position: relative;
        z-index: 1;
        padding-left: 1rem;
        padding-right: 1rem;
    }
    .fi-simple-main {
        backdrop-filter: blur(8px);
    }
</style>
HTML);
            })
            ->navigationGroups([
                NavigationGroup::make('Choir & Membership'),
                NavigationGroup::make('Cash & Ledger'),
                NavigationGroup::make('Welfare & Governance'),
                NavigationGroup::make('Administration & Accounting'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                FinancialOverview::class,
                MonthlyCashFlow::class,
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
