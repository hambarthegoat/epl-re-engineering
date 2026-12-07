<?php

declare(strict_types=1);

namespace App\Authorization;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * Keeps a profile's lifecycle state (active, suspended, deleted) an
 * administrative decision, whichever action writes it.
 *
 * The profile editor saves `lifecycle_state` with the rest of the form, so the
 * gate alone cannot stop an owner from lifting their own suspension. This runs
 * on every profile update instead: when an authenticated user changes the
 * state, they need the `social-network.profiles.lifecycle` ability, which
 * SocialNetworkGate reserves for administrators. Console commands, seeders and
 * queued jobs run without a user and are not restricted.
 */
final readonly class ProfileLifecycleGuard
{
    public const string ABILITY = 'social-network.profiles.lifecycle';

    public function __construct(private AuthFactory $auth, private Gate $gate) {}

    /**
     * @throws AuthorizationException
     */
    public function __invoke(Profile $profile): void
    {
        if (! $profile->isDirty('lifecycle_state')) {
            return;
        }

        $user = $this->auth->guard()->user();

        if ($user === null || $this->gate->forUser($user)->allows(self::ABILITY, [$profile])) {
            return;
        }

        throw new AuthorizationException('Only an administrator can change a profile\'s lifecycle state.');
    }
}
