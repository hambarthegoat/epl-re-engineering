<?php

namespace App\Providers\Filament;

use App\Models\User;
use BezhanSalleh\FilamentShield\Middleware\SyncShieldTenant;
use Filament\Panel;
use Illuminate\Support\Facades\Gate;
use Liberu\Foundation\ModuleManagerFilament\Pages\ModuleManagement;
use Liberu\Foundation\Organizations\Models\Team;

class AdminPanelProvider extends HostPanelProvider
{
    /**
     * The panel's Tailwind theme: the members' panel theme plus the sidebar
     * shell and the module views only the back office renders.
     */
    public const string THEME = 'resources/css/filament/admin/theme.css';

    protected function definePanel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->viteTheme(self::THEME)
            // Narrower than Filament's 20rem, so a resource table fits beside it at 1024px.
            ->sidebarWidth('16rem')
            ->navigationGroups([
                'Overview',
                'People & Access',
                'Operations',
                'Settings',
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->tenant(Team::class, ownershipRelationship: 'team')
            ->tenantMiddleware([
                SyncShieldTenant::class,
            ], isPersistent: true);
    }

    protected function brandCaption(): string
    {
        return 'Admin';
    }

    protected function apiTokensFallbackRoute(): string
    {
        return 'filament.admin.pages.dashboard';
    }

    public function boot(): void
    {
        Gate::define(ModuleManagement::ABILITY, fn (User $user): bool => $user->isAdmin());
    }
}
