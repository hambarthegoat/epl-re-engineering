<?php

namespace App\Providers\Filament;

use Filament\Panel;

class AppPanelProvider extends HostPanelProvider
{
    protected function definePanel(Panel $panel): Panel
    {
        return $panel
            ->id('app')
            ->path('app')
            ->navigationGroups([
                'Workspace',
                'Discover',
                'Create',
                'Communicate',
                'Moderation',
                'Settings',
                'Account & Team',
            ])
            ->discoverResources(in: app_path('Filament/App/Resources'), for: 'App\Filament\App\Resources')
            ->discoverPages(in: app_path('Filament/App/Pages'), for: 'App\Filament\App\Pages')
            ->discoverWidgets(in: app_path('Filament/App/Widgets'), for: 'App\Filament\App\Widgets');
    }

    protected function apiTokensFallbackRoute(): string
    {
        return 'filament.app.pages.setup-account';
    }
}
