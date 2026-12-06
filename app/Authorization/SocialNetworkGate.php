<?php

declare(strict_types=1);

namespace App\Authorization;

use Liberu\Foundation\Observability\Contracts\ObservabilityActor;
use Liberu\Foundation\Organizations\Contracts\OrganizationActor;
use Liberu\Foundation\Organizations\Models\Team;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * Gate::before hook for every `social-network.*` ability.
 *
 * Administrators pass. A Profile subject is readable when public and otherwise
 * belongs to its owner only. A scalar subject is a team id and requires
 * membership. Anything else is denied; abilities outside the prefix are left
 * to their own policies.
 */
final class SocialNetworkGate
{
    public const string ABILITY_PREFIX = 'social-network.';

    private const string VIEW_PROFILE_ABILITY = 'social-network.profiles.view';

    private const string PUBLIC_VISIBILITY = 'public';

    /** @param array<int, mixed> $arguments */
    public function __invoke(?object $user, string $ability, array $arguments): ?bool
    {
        if (! str_starts_with($ability, self::ABILITY_PREFIX)) {
            return null;
        }

        if ($user === null) {
            return false;
        }

        if ($this->isAdministrator($user)) {
            return true;
        }

        $subject = $arguments[0] ?? null;

        return match (true) {
            $subject instanceof Profile => $this->allowsProfile($user, $ability, $subject),
            is_int($subject) || is_string($subject) => $this->allowsTeam($user, $subject),
            default => false,
        };
    }

    private function isAdministrator(object $user): bool
    {
        return $user instanceof ObservabilityActor && $user->isAdmin();
    }

    private function allowsProfile(object $user, string $ability, Profile $profile): bool
    {
        if ($ability === self::VIEW_PROFILE_ABILITY && $profile->getAttribute('visibility') === self::PUBLIC_VISIBILITY) {
            return true;
        }

        return method_exists($user, 'getAuthIdentifier')
            && (string) $profile->getAttribute('user_id') === (string) $user->getAuthIdentifier();
    }

    private function allowsTeam(object $user, int|string $teamId): bool
    {
        if (! $user instanceof OrganizationActor) {
            return false;
        }

        $team = Team::query()->find($teamId);

        return $team !== null && (bool) $user->belongsToTeam($team);
    }
}
