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
 * It enforces the rules that cut across every social module and leaves the
 * rest to the ability each module defines:
 *
 * - guests are denied and administrators pass;
 * - acting through someone else's profile is denied, except reading a public one;
 * - moderation decisions, verification and lifecycle changes are administrative,
 *   so a profile owner never holds them over their own profile;
 * - a suspended or deleted profile may still read, but not act;
 * - where a module checks an ability with fewer arguments than its own rule
 *   takes, the hook decides for the owner rather than let that rule fail;
 * - otherwise the hook returns null, so the module's own ability runs and can
 *   check the rest of its arguments (that a publication belongs to its author,
 *   an engagement to its actor, and so on).
 *
 * An integer (or all-digit string) subject is a team id and requires
 * membership; any other non-empty string is left to the module. Anything else
 * is denied; abilities outside the prefix are left to their own policies.
 */
final class SocialNetworkGate
{
    public const string ABILITY_PREFIX = 'social-network.';

    private const string VIEW_PROFILE_ABILITY = 'social-network.profiles.view';

    private const string PUBLIC_VISIBILITY = 'public';

    private const string ACTIVE_LIFECYCLE = 'active';

    /**
     * Abilities only an administrator holds, whoever the subject profile belongs to.
     *
     * @var list<string>
     */
    private const array ADMINISTRATIVE_ABILITIES = [
        'social-network.moderation.decide',
        'social-network.profiles.verify',
        'social-network.profiles.lifecycle',
    ];

    /**
     * Ability suffixes that only read, and so stay open to an inactive profile.
     *
     * @var list<string>
     */
    private const array READ_ONLY_SUFFIXES = ['.view', '.search', '.list'];

    /**
     * Abilities a module checks with fewer arguments than its own rule declares,
     * mapped to the argument count that rule needs.
     *
     * The media module authorizes an asset update with the owner profile alone
     * and checks that the asset belongs to it right afterwards, while its rule
     * also takes the asset. Calling that rule would fail with an
     * ArgumentCountError, so for an owner the hook decides by itself.
     *
     * @var array<string, int>
     */
    private const array OWNER_DECIDED_WHEN_SHORT = [
        'social-network.media.update' => 2,
    ];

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
            $subject instanceof Profile => $this->checkProfile($user, $ability, $subject, count($arguments)),
            is_int($subject) || (is_string($subject) && ctype_digit($subject)) => $this->allowsTeam($user, $subject),
            // A word, such as an analytics metric name, is not a team id: the
            // module's own ability decides (analytics checks a permission).
            is_string($subject) && $subject !== '' => null,
            default => false,
        };
    }

    private function isAdministrator(object $user): bool
    {
        return $user instanceof ObservabilityActor && $user->isAdmin();
    }

    /**
     * False denies, true grants a public profile read, and null defers to the
     * ability the owning module defines.
     */
    private function checkProfile(object $user, string $ability, Profile $profile, int $argumentCount): ?bool
    {
        if (! $this->owns($user, $profile)) {
            return $ability === self::VIEW_PROFILE_ABILITY
                && $profile->getAttribute('visibility') === self::PUBLIC_VISIBILITY;
        }

        if (in_array($ability, self::ADMINISTRATIVE_ABILITIES, true)) {
            return false;
        }

        if (! $this->isActive($profile) && ! $this->onlyReads($ability)) {
            return false;
        }

        if ($argumentCount < (self::OWNER_DECIDED_WHEN_SHORT[$ability] ?? 0)) {
            return true;
        }

        return null;
    }

    private function owns(object $user, Profile $profile): bool
    {
        return method_exists($user, 'getAuthIdentifier')
            && (string) $profile->getAttribute('user_id') === (string) $user->getAuthIdentifier();
    }

    /**
     * A profile built in memory has no lifecycle state yet; the column defaults to active.
     */
    private function isActive(Profile $profile): bool
    {
        return in_array($profile->getAttribute('lifecycle_state'), [null, self::ACTIVE_LIFECYCLE], true);
    }

    private function onlyReads(string $ability): bool
    {
        return array_any(self::READ_ONLY_SUFFIXES, fn (string $suffix): bool => str_ends_with($ability, $suffix));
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
