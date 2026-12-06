<?php

namespace App\Providers\Filament;

use App\Http\Middleware\DevAutoLoginAdmin;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->passwordReset()
            ->brandName('MAP Prostho Admin')
            // Authenticator-app 2FA is REQUIRED for every admin-panel user (with recovery codes).
            // Only the local dev bypass (environment "local" + ADMIN_DEV_BYPASS=true) turns this off.
            ->multiFactorAuthentication([
                AppAuthentication::make()->recoverable(),
            ], isRequired: ! DevAutoLoginAdmin::enabled())
            ->darkMode(false) // light only
            ->brandLogo(fn () => view('filament.brand'))
            ->brandLogoHeight('2.25rem')
            ->favicon('/img/faviconMAP.png')
            ->font('Instrument Sans', provider: \Filament\FontProviders\BunnyFontProvider::class)
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups(['Membership', 'Conferences & payments', 'Content'])
            ->renderHook(\Filament\View\PanelsRenderHook::HEAD_END, fn () => view('filament.theme'))
            // Way back to the public website (top bar button + user-menu entry; opens in a new tab).
            ->renderHook(\Filament\View\PanelsRenderHook::USER_MENU_BEFORE, fn () => view('filament.main-site-link'))
            ->userMenuItems([
                'website' => \Filament\Navigation\MenuItem::make()->label('Main website')->url('/', shouldOpenInNewTab: true)->icon('heroicon-o-globe-alt'),
            ])
            // MAP teal. Shade 600 is what buttons use; it has 4.8:1 contrast with white text.
            ->colors([
                'primary' => [
                    50 => '#effafa', 100 => '#d5f1f2', 200 => '#aee3e6', 300 => '#7bced3', 400 => '#3fb5bd',
                    500 => '#1c99a1', 600 => '#0f7f87', 700 => '#0b6f76', 800 => '#0a5a60', 900 => '#0a4a50', 950 => '#05272b',
                ],
                'success' => Color::Green,
                'warning' => Color::Amber,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                DevAutoLoginAdmin::class, // no-op outside local dev; must run before Filament's Authenticate
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
