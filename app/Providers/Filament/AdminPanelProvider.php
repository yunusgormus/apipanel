<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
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
            ->colors([
                'primary' => Color::Amber,
            ])
            ->spa(true)

            // Core resources (Users, Roles)
            ->discoverResources(in: app_path('Core/Filament/Resources'), for: 'App\Core\Filament\Resources')
            ->discoverPages(in: app_path('Core/Filament/Pages'), for: 'App\Core\Filament\Pages')
            ->discoverWidgets(in: app_path('Core/Filament/Widgets'), for: 'App\Core\Filament\Widgets')

            // WhatsApp resources
            ->discoverResources(in: app_path('WhatsApp/Filament/Resources'), for: 'App\WhatsApp\Filament\Resources')
            ->discoverPages(in: app_path('WhatsApp/Filament/Pages'), for: 'App\WhatsApp\Filament\Pages')
            ->discoverClusters(in: app_path('WhatsApp/Filament/Clusters'), for: 'App\WhatsApp\Filament\Clusters')
            ->discoverWidgets(in: app_path('WhatsApp/Filament/Widgets'), for: 'App\WhatsApp\Filament\Widgets')

            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->pages([
                Dashboard::class,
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
            ]);
    }
}