<?php

namespace App\Providers\Filament;

use App\Filament\InitialsAvatar;
use App\Filament\ModulePlugins;
use App\Support\PanelNavigation;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Pages\Dashboard;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Contracts\View\View;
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
 * The shape both host panels share: the network's white-and-blue identity
 * (palette, mark, typeface and avatars), default pages and widgets, the user
 * menu, grouped navigation, the middleware stack and module plugins. A
 * subclass only declares what makes its panel different.
 */
abstract class HostPanelProvider extends PanelProvider
{
    /** The panels' typeface, served by Filament's font provider. */
    public const string FONT = 'Plus Jakarta Sans';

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
            ->colors($this->colors())
            ->brandLogo(fn (): View => view('filament.brand', ['caption' => $this->brandCaption()]))
            ->brandLogoHeight('2rem')
            ->font(self::FONT)
            ->defaultAvatarProvider(InitialsAvatar::class)
            ->pages($this->defaultPages())
            ->userMenuItems(['api-tokens' => $this->apiTokensMenuItem()])
            ->bootUsing(fn (Panel $panel) => app(PanelNavigation::class)->configure($panel))
            ->widgets([AccountWidget::class, FilamentInfoWidget::class])
            ->middleware(self::MIDDLEWARE)
            ->plugins(app(ModulePlugins::class)->forPanel($panel->getId(), $this->supersededPlugins()))
            ->authMiddleware([Authenticate::class]);
    }

    /**
     * Give the panel its identity: id, path, theme, navigation groups,
     * discovery paths and, where wanted, tenancy.
     */
    abstract protected function definePanel(Panel $panel): Panel;

    /**
     * The panel's Filament palettes: blue on cool slate neutrals, whatever the
     * site theme is.
     *
     * @return array<string, array<int|string, string>>
     */
    protected function colors(): array
    {
        return ['primary' => Color::Blue, 'gray' => Color::Slate];
    }

    /**
     * A word shown beside the application name in the panel's brand, telling
     * one panel from the other. None by default.
     */
    protected function brandCaption(): ?string
    {
        return null;
    }

    /**
     * Pages every panel gets besides the ones it discovers. By default that is
     * Filament's dashboard, which serves the panel's root path.
     *
     * @return list<class-string<Page>>
     */
    protected function defaultPages(): array
    {
        return [Dashboard::class];
    }

    /**
     * Ids of module plugins this panel leaves out because the host ships a
     * page that replaces theirs.
     *
     * @return list<string>
     */
    protected function supersededPlugins(): array
    {
        return [];
    }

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
