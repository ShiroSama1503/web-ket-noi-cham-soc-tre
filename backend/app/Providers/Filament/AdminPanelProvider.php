<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\AdminBookingsChart;
use App\Filament\Widgets\AdminReconciliationOverview;
use App\Filament\Widgets\AdminStatsOverview;
use App\Filament\Widgets\AttentionBookingsWidget;
use App\Filament\Widgets\FrequentLateCancelCaregiversWidget;
use App\Filament\Widgets\UpcomingAutoCancelBookingsWidget;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Schemas\Schema;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Tables\Table;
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
    public function boot(): void
    {
        // DB lưu UTC; admin xem & nhập theo giờ Việt Nam (03 §15).
        FilamentTimezone::set(config('app.business_timezone', 'Asia/Ho_Chi_Minh'));

        Table::configureUsing(fn (Table $table) => $table
            ->defaultDateDisplayFormat('d/m/Y')
            ->defaultDateTimeDisplayFormat('d/m/Y H:i')
            ->defaultTimeDisplayFormat('H:i'));
        Schema::configureUsing(fn (Schema $schema) => $schema
            ->defaultDateDisplayFormat('d/m/Y')
            ->defaultDateTimeDisplayFormat('d/m/Y H:i')
            ->defaultTimeDisplayFormat('H:i'));
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('Kết Nối Chăm Sóc Trẻ')
            ->brandLogo(fn () => new HtmlString(
                '<span style="display:inline-flex;align-items:center;gap:.6rem;font-weight:700;font-size:1.05rem">'
                .'<img src="'.asset('images/logo.svg').'" alt="" style="height:2.25rem;width:2.25rem">'
                .'Kết Nối Chăm Sóc Trẻ</span>'
            ))
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('images/favicon.svg'))
            ->font('Be Vietnam Pro')
            // Chuông thông báo cho admin (VD cảnh báo đối soát tiền lệch — 09 §9.2).
            ->databaseNotifications()
            ->databaseNotificationsPolling('60s')
            ->colors([
                'primary' => Color::Teal,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                AdminStatsOverview::class,
                AdminBookingsChart::class,
                AttentionBookingsWidget::class,
                UpcomingAutoCancelBookingsWidget::class,
                FrequentLateCancelCaregiversWidget::class,
                AdminReconciliationOverview::class,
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
