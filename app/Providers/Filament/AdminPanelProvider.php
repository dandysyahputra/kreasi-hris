<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Filament\Pages\AdminDashboard;
use App\Filament\Widgets\LeaveRequestSummaryWidget;
use Filament\Actions\Action;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\RedirectResponse;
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
            ->login(fn (): RedirectResponse => redirect()->route('login'))
            ->passwordReset()
            ->profile()
            ->brandName('HRIS Kreasi')
            ->favicon(asset('favicon.svg'))
            ->colors([
                'primary' => Color::Blue,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                AdminDashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                LeaveRequestSummaryWidget::class,
            ])
            ->userMenu(true)
            ->userMenuItems([
                Action::make('employee-portal')
                    ->label('Buka Portal Karyawan')
                    ->icon('heroicon-o-home')
                    ->url(fn (): string => route('portal.dashboard')),
            ])
            ->renderHook(PanelsRenderHook::SIDEBAR_FOOTER, fn (): View => view('filament.components.sidebar-logout'))
            ->renderHook(PanelsRenderHook::TOPBAR_START, fn (): View => view('filament.components.topbar-context'))
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): View => view('filament.components.admin-style'))
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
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
