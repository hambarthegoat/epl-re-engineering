<?php

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Liberu\Foundation\ApplicationCore\Http\Middleware\SecurityHeaders;
use Liberu\Foundation\Localization\Http\Middleware\SetLocale;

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

it('registers the dashboard page and the two default widgets on both panels', function (string $panelId) {
    $this->actingAs(User::factory()->create());
    $panel = Filament::getPanel($panelId);

    expect($panel->getPages())->toContain(Dashboard::class)
        ->and($panel->getWidgets())->toContain(AccountWidget::class)
        ->and($panel->getWidgets())->toContain(FilamentInfoWidget::class)
        ->and(array_keys($panel->getUserMenuItems()))->toContain('api-tokens');
})->with(['admin', 'app']);

it('keeps each panel identity: path, tenancy and navigation groups', function () {
    $admin = Filament::getPanel('admin');
    $app = Filament::getPanel('app');

    expect($admin->getPath())->toBe('admin')
        ->and($admin->hasTenancy())->toBeTrue()
        ->and(navigationGroupLabels($admin))->toBe(['Overview', 'People & Access', 'Operations', 'Settings'])
        ->and($app->getPath())->toBe('app')
        ->and($app->hasTenancy())->toBeFalse()
        ->and(navigationGroupLabels($app))->toBe(['Workspace', 'Discover', 'Create', 'Communicate', 'Moderation', 'Settings', 'Account & Team'])
        ->and(Filament::getDefaultPanel()->getId())->toBe('admin');
});

it('composes module plugins per panel', function () {
    $adminPlugins = array_keys(Filament::getPanel('admin')->getPlugins());
    $appPlugins = array_keys(Filament::getPanel('app')->getPlugins());

    expect($adminPlugins)->toContain('filament-shield')
        ->and($appPlugins)->toContain('liberu-sessions-devices')
        ->and($appPlugins)->not->toContain('filament-shield');
});
