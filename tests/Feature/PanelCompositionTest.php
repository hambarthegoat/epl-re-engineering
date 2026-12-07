<?php

use App\Filament\App\Pages\Home;
use App\Filament\InitialsAvatar;
use App\Models\User;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\AppPanelProvider;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Liberu\Foundation\ApplicationCore\Http\Middleware\SecurityHeaders;
use Liberu\Foundation\Localization\Http\Middleware\SetLocale;
use Liberu\SocialNetwork\Feed\Filament\Pages\Entries;

/*
 * Characterisation tests for the two host panels. They pin the parts both
 * panels must share so the shared configuration can be moved without changing
 * what either panel does.
 */

/** @return list<string> */
function navigationGroupLabels(Panel $panel): array
{
    return array_values(array_map(
        fn (NavigationGroup|string $group): string => $group instanceof NavigationGroup ? (string) $group->getLabel() : $group,
        $panel->getNavigationGroups(),
    ));
}

it('gives both panels the same middleware stack, ending with locale and security headers', function () {
    // The first entry is the per-panel marker (panel:<id>); everything after it is shared.
    $admin = array_slice(Filament::getPanel('admin')->getMiddleware(), 1);
    $app = array_slice(Filament::getPanel('app')->getMiddleware(), 1);

    expect($admin)->toBe($app)
        ->and(array_slice($admin, -2))->toBe([SetLocale::class, SecurityHeaders::class])
        ->and(Filament::getPanel('admin')->getAuthMiddleware())->toBe([Authenticate::class])
        ->and(Filament::getPanel('app')->getAuthMiddleware())->toBe([Authenticate::class]);
});

it('registers the two default widgets and the API tokens menu item on both panels', function (string $panelId) {
    $this->actingAs(User::factory()->create());
    $panel = Filament::getPanel($panelId);

    expect($panel->getWidgets())->toContain(AccountWidget::class)
        ->and($panel->getWidgets())->toContain(FilamentInfoWidget::class)
        ->and(array_keys($panel->getUserMenuItems()))->toContain('api-tokens');
})->with(['admin', 'app']);

it('roots the admin panel at the Filament dashboard and the app panel at Home', function () {
    expect(Filament::getPanel('admin')->getPages())->toContain(Dashboard::class)
        ->and(Filament::getPanel('app')->getPages())->not->toContain(Dashboard::class)
        ->and(Home::getUrl(panel: 'app'))->toBe(url('/app'))
        // With Filament's dashboard gone, the analytics page owns its route name again.
        ->and(route('filament.app.pages.dashboard'))->toBe(url('/app/dashboard'));
});

it('keeps each panel identity: path, tenancy and navigation groups', function () {
    $admin = Filament::getPanel('admin');
    $app = Filament::getPanel('app');

    expect($admin->getPath())->toBe('admin')
        ->and($admin->hasTenancy())->toBeTrue()
        ->and(navigationGroupLabels($admin))->toBe(['Overview', 'People & Access', 'Operations', 'Settings'])
        ->and($app->getPath())->toBe('app')
        ->and($app->hasTenancy())->toBeFalse()
        ->and(navigationGroupLabels($app))->toBe(['Discover', 'Create', 'Communicate', 'Insights', 'Account'])
        ->and(Filament::getDefaultPanel()->getId())->toBe('admin');
});

it('composes module plugins per panel', function () {
    $adminPlugins = array_keys(Filament::getPanel('admin')->getPlugins());
    $appPlugins = array_keys(Filament::getPanel('app')->getPlugins());

    expect($adminPlugins)->toContain('filament-shield')
        ->and($appPlugins)->toContain('liberu-sessions-devices')
        ->and($appPlugins)->not->toContain('filament-shield');
});

it('replaces the feed module Entries page with the host timeline on the app panel', function () {
    $app = Filament::getPanel('app');

    expect(array_keys($app->getPlugins()))->not->toContain('module-social-network-feed-filament')
        ->and($app->getPages())->toContain(Home::class)
        ->and($app->getPages())->not->toContain(Entries::class)
        ->and(Route::has('filament.app.pages.entries'))->toBeFalse()
        ->and($app->getViteTheme())->toBe(AppPanelProvider::THEME);
});

it('gives both panels the network mark and typeface, and only the app panel top navigation', function () {
    config()->set('app.name', 'Network Test');
    $app = Filament::getPanel('app');
    $admin = Filament::getPanel('admin');
    $appLogo = $app->getBrandLogo();
    $adminLogo = $admin->getBrandLogo();

    expect($appLogo)->toBeInstanceOf(Htmlable::class)
        ->and($appLogo->toHtml())->toContain('sn-brand-mark')->toContain('Network Test')->not->toContain('sn-brand-caption')
        ->and($adminLogo)->toBeInstanceOf(Htmlable::class)
        ->and($adminLogo->toHtml())->toContain('sn-brand-mark')->toContain('Network Test')->toContain('>Admin</span>')
        ->and($app->getBrandLogoHeight())->toBe('2rem')
        ->and($admin->getBrandLogoHeight())->toBe('2rem')
        ->and($app->getFontFamily())->toBe(AppPanelProvider::FONT)
        ->and($admin->getFontFamily())->toBe(AppPanelProvider::FONT)
        ->and($app->hasTopNavigation())->toBeTrue()
        ->and($admin->hasTopNavigation())->toBeFalse();
});

it('builds each panel from its own Vite theme, the admin one on top of the app one', function () {
    expect(Filament::getPanel('app')->getViteTheme())->toBe(AppPanelProvider::THEME)
        ->and(Filament::getPanel('admin')->getViteTheme())->toBe(AdminPanelProvider::THEME)
        ->and((string) file_get_contents(base_path(AdminPanelProvider::THEME)))->toContain("@import '../app/theme.css';")
        ->and((string) file_get_contents(base_path('vite.config.js')))
        ->toContain(AppPanelProvider::THEME)->toContain(AdminPanelProvider::THEME);
});

it('draws avatars on both panels locally as blue initials', function () {
    $avatar = (new InitialsAvatar())->get(User::factory()->make(['name' => 'Demo Member']));
    $svg = base64_decode(Str::after($avatar, 'data:image/svg+xml;base64,'), true);

    expect(Filament::getPanel('app')->getDefaultAvatarProvider())->toBe(InitialsAvatar::class)
        ->and(Filament::getPanel('admin')->getDefaultAvatarProvider())->toBe(InitialsAvatar::class)
        ->and($avatar)->toStartWith('data:image/svg+xml;base64,')
        ->and($svg)->toContain('>DM</text>')->toContain('#1d4ed8')
        ->and($svg)->not->toContain('ui-avatars');
});

it('keeps a member name from breaking the avatar markup', function () {
    $svg = base64_decode(Str::after((new InitialsAvatar())->get(User::factory()->make(['name' => '<b> &co'])), 'base64,'), true);

    expect(simplexml_load_string((string) $svg))->not->toBeFalse()
        ->and($svg)->toContain('&lt;&amp;');
});
