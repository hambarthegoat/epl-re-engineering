<?php

namespace App\Providers\Filament;

use App\Filament\App\Pages\Home;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Support\Enums\Width;

/**
 * The members' panel: a social app rather than a back office. It shares the
 * network's white-and-blue identity with /admin (see HostPanelProvider), but
 * lays its navigation across the top instead of a sidebar and serves the
 * timeline as its root page.
 */
class AppPanelProvider extends HostPanelProvider
{
    /** The panel's Tailwind theme, built by Vite alongside the site themes. */
    public const string THEME = 'resources/css/filament/app/theme.css';

    /**
     * The groups of the top navigation, in order. Home stands on its own in
     * front of them; PanelNavigation files each module page under one.
     *
     * @var list<string>
     */
    public const array NAVIGATION_GROUPS = ['Discover', 'Create', 'Communicate', 'Insights', 'Account'];

    protected function definePanel(Panel $panel): Panel
    {
        return $panel
            ->id('app')
            ->path('app')
            ->homeUrl(fn (): string => Home::getUrl())
            ->viteTheme(self::THEME)
            ->topNavigation()
            ->maxContentWidth(Width::SevenExtraLarge)
            ->navigationGroups(self::NAVIGATION_GROUPS)
            ->discoverResources(in: app_path('Filament/App/Resources'), for: 'App\Filament\App\Resources')
            ->discoverPages(in: app_path('Filament/App/Pages'), for: 'App\Filament\App\Pages')
            ->discoverWidgets(in: app_path('Filament/App/Widgets'), for: 'App\Filament\App\Widgets');
    }

    /**
     * None: Home serves the panel's root path, so Filament's dashboard (and
     * the route name it would share with the analytics dashboard) is left out.
     *
     * @return list<class-string<Page>>
     */
    protected function defaultPages(): array
    {
        return [];
    }

    protected function apiTokensFallbackRoute(): string
    {
        return 'filament.app.pages.setup-account';
    }

    /**
     * The feed module's Entries page listed the latest feed rows of every
     * profile, not the viewer's own. Home replaces it with the viewer's
     * timeline, so the page is not registered at all.
     *
     * @return list<string>
     */
    protected function supersededPlugins(): array
    {
        return ['module-social-network-feed-filament'];
    }
}
