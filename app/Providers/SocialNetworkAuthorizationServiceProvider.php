<?php

declare(strict_types=1);

namespace App\Providers;

use App\Authorization\SocialNetworkGate;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

final class SocialNetworkAuthorizationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Gate::before inspects the callback's first parameter to decide whether
        // guests reach it, which needs a Closure rather than an invokable object.
        $gate = new SocialNetworkGate();

        Gate::before($gate(...));
    }
}
