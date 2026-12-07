<?php

use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\AppPanelProvider;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Liberu\Foundation\Settings\Settings\SiteSettings;
use Liberu\Foundation\Theme\Services\ThemeManager;

function setSiteTheme(string $theme): void
{
    $settings = app(SiteSettings::class);
    $settings->active_theme = $theme;
    $settings->save();

    // getSiteTheme() reads SiteSettings via the container; drop the cached
    // ThemeManager instance so it re-resolves the (now-persisted) setting.
    app()->forgetInstance(ThemeManager::class);
}

it('keeps both panels blue on slate whatever the site theme is', function (string $provider, string $siteTheme) {
    setSiteTheme($siteTheme);

    $colors = (new $provider(app()))->panel(Panel::make())->getColors();

    expect($colors['primary'])->toBe(Color::Blue)
        ->and($colors['gray'])->toBe(Color::Slate);
})->with([
    'admin' => AdminPanelProvider::class,
    'app' => AppPanelProvider::class,
])->with(['default', 'dark', 'clear-signal']);
