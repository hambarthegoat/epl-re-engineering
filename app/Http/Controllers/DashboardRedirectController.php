<?php

namespace App\Http\Controllers;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Sends an authenticated user to their home: super admins to the admin panel
 * at their default tenant, users still onboarding to the setup wizard, and
 * everyone else to their timeline.
 */
final class DashboardRedirectController
{
    private const string HOME_ROUTE = 'filament.app.pages.home';

    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return redirect()->route(self::HOME_ROUTE);
        }

        if ($user->isSuperAdmin()) {
            return redirect($this->adminPanelUrl($user));
        }

        if ($user->onboarding_completed_at === null) {
            return redirect()->route('filament.app.pages.setup-account');
        }

        return redirect()->route(self::HOME_ROUTE);
    }

    private function adminPanelUrl(User $user): string
    {
        $panel = Filament::getPanel('admin');
        $tenant = $user->getDefaultTenant($panel);

        return $tenant !== null ? $panel->getUrl($tenant) : '/'.$panel->getPath();
    }
}
