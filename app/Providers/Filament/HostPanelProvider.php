<?php

namespace App\Providers\Filament;

use App\Filament\ModulePlugins;
use App\Support\PanelNavigation;
use App\Support\ThemeColors;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Liberu\Foundation\ApplicationCore\Http\Middleware\SecurityHeaders;
use Liberu\Foundation\Localization\Http\Middleware\SetLocale;

/**
 * The shape both host panels share: theme colours, default pages and widgets,
 * the user menu, grouped navigation, the middleware stack and module plugins.
 * A subclass only declares what makes its panel different.
 */
abstract class HostPanelProvider extends PanelProvider
{
    /**
     * Filament panels do not run the `web` group, so the session and CSRF
     * middleware are listed here, followed by the host's locale and security
     * headers middleware.
     *
     * @var list<class-string>
     */
    private const array MIDDLEWARE = [
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        AuthenticateSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
        SubstituteBindings::class,
        DisableBladeIconComponents::class,
        DispatchServingFilamentEvent::class,
        SetLocale::class,
        SecurityHeaders::class,
    ];

    public function panel(Panel $panel): Panel
    {
        $panel = $this->definePanel($panel);

        return $panel
            ->colors(app(ThemeColors::class)->forSite())
            ->pages([Dashboard::class])
            ->userMenuItems(['api-tokens' => $this->apiTokensMenuItem()])
            ->bootUsing(fn (Panel $panel) => app(PanelNavigation::class)->configure($panel))
            ->widgets([AccountWidget::class, FilamentInfoWidget::class])
            ->middleware(self::MIDDLEWARE)
            ->plugins(app(ModulePlugins::class)->forPanel($panel->getId()))
            ->authMiddleware([Authenticate::class]);
    }

    /**
     * Give the panel its identity: id, path, navigation groups, discovery
     * paths and, where wanted, tenancy.
     */
    abstract protected function definePanel(Panel $panel): Panel;

    /**
     * Route the API tokens menu item points to when the token screen is not installed.
     */
    abstract protected function apiTokensFallbackRoute(): string;

    private function apiTokensMenuItem(): MenuItem
    {
        return MenuItem::make()
            ->label('API tokens')
            ->icon('heroicon-o-key')
            ->url(fn (): string => Route::has('api-tokens.index') ? route('api-tokens.index') : route($this->apiTokensFallbackRoute()))
            ->visible(fn (): bool => Route::has('api-tokens.index'));
    }
}
