<?php

namespace App\Providers\Filament;

use App\Constants\AppConstant;
use App\Constants\BrandConstant;
use App\Filament\Widgets\RegistrationsChart;
use App\Filament\Widgets\StatsOverview;
use App\Http\Controllers\Auth\RedirectToAppLoginController;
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
use Illuminate\Contracts\View\View;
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
            ->login(RedirectToAppLoginController::class)
            ->brandName(AppConstant::APP_NAME)
            ->brandLogo(asset(BrandConstant::LOGO_PATH))
            ->brandLogoHeight(BrandConstant::ADMIN_LOGO_HEIGHT)
            ->favicon(asset(BrandConstant::LOGO_PATH))
            ->font('DM Sans', 'https://fonts.bunny.net/css?family=dm-sans:400,500,600,700')
            ->serifFont('Fraunces', 'https://fonts.bunny.net/css?family=fraunces:500,600,700')
            ->colors([
                'primary' => Color::hex('#0b3d4a'),
                'info' => Color::hex('#0e4f5f'),
                'success' => Color::hex('#0f766e'),
                'warning' => Color::hex('#b45309'),
                'danger' => Color::hex('#d14332'),
                'gray' => Color::hex('#334155'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                StatsOverview::class,
                RegistrationsChart::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->renderHook(
                PanelsRenderHook::STYLES_AFTER,
                fn (): View => view('filament.hooks.eventsphere-styles'),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): View => view('filament.hooks.demo'),
            );
    }
}
