<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Barbers\BarberResource;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Portfolios\PortfolioResource;
use App\Filament\Resources\Services\ServiceResource;
use App\Filament\Widgets\IncomeByMethodChart;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('portal')
            ->login()
            // Mengubah nama brand di login & sidebar (Akan jadi alt tag untuk logo)
            ->brandName('Ganfall Barbershop')
            // Menambahkan Logo Ganfall
            ->brandLogo(asset('images/logo.png'))
            // Mengubah favicon browser
            ->favicon(asset('images/favicon.png?v=1'))
            ->colors([
                'primary' => Color::Amber,
            ])
            // 🔔 AKTIVASI NOTIFIKASI DATABASE FILAMENT (WAJIB)
            ->databaseNotifications()
            // 🔄 CEK NOTIFIKASI BARU TIAP 10 DETIK (Dibuat lebih cepat dari sebelumnya agar responsif)
            ->databaseNotificationsPolling('10s')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                Widgets\AccountWidget::class,
                IncomeByMethodChart::class,
            ])
            ->resources([
                BarberResource::class,
                ServiceResource::class,
                BookingResource::class,
                PortfolioResource::class,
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
