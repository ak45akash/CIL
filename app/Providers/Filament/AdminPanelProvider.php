<?php

namespace App\Providers\Filament;

use App\Filament\AvatarProviders\InitialsAvatarProvider;
use App\Support\StaffGreeting;
use Filament\Actions\Action;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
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
            ->profile()
            // Initials avatar drawn locally; the default provider loads an
            // external service that showed as "unavailable" in the top bar.
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            ->userMenuItems([
                'profile' => fn (Action $action) => $action->label(
                    StaffGreeting::for((string) (auth()->user()?->name ?? ''))
                ),
            ])
            ->emailVerification()
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->brandName('CIL India')
            ->brandLogo(asset('images/brand/cil-logo.png'))
            ->darkModeBrandLogo(asset('images/brand/cil-logo-dark.png'))
            ->brandLogoHeight('2.25rem')
            ->favicon(asset('favicon.png'))
            // Staff choose light, dark or system in the user menu. The dark logo is generated from the
            // supplied one (wordmark recoloured white) until CIL supplies an official reversed logo.
            ->darkMode()
            ->renderHook(PanelsRenderHook::GLOBAL_SEARCH_BEFORE, fn () => view('filament.topbar.theme-toggle'))
            ->colors([
                // Antique gold palette matching the public site tokens
                // (gold #8B6105, highlight #C49A3A, deep #6F4D04). A generated
                // palette from the hex alone came out bright mustard on buttons.
                // Filament buttons use 600 (hover 500) and fall back to a lighter
                // shade if white text fails contrast on either, so 500 stays deep
                // enough for white text and the button lands on the site gold.
                'primary' => [
                    50 => '#FBF6E9',
                    100 => '#F5EAD0',
                    200 => '#EAD9AC',
                    300 => '#DEC07E',
                    400 => '#C49A3A',
                    500 => '#7A5606',
                    600 => '#8B6105',
                    700 => '#6F4D04',
                    800 => '#573D05',
                    900 => '#423005',
                    950 => '#2A1E03',
                ],
                'gray' => Color::Neutral,
            ])
            ->navigationGroups([
                'Records',
                'CRM',
                'Content',
                'Media',
                'Staff & access',
                'System',
            ])
            ->databaseNotifications(false)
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
