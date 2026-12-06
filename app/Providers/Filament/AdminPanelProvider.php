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
    protected function definePanel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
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

    protected function apiTokensFallbackRoute(): string
    {
        return 'filament.admin.pages.dashboard';
    }

    public function boot(): void
    {
        Gate::define(ModuleManagement::ABILITY, fn (User $user): bool => $user->isAdmin());
    }
}
