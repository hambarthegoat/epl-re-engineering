<?php

declare(strict_types=1);

namespace App\Actions\Social;

use Illuminate\Auth\Access\AuthorizationException;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\SocialGraph\Actions\CreateRelationship;
use Liberu\SocialNetwork\SocialGraph\Models\Block;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;

/**
 * Follows a profile from the members' panel.
 *
 * The social graph's own follow rule only checks that the follower acts
 * through their own profile, so it would just as readily follow a private,
 * suspended or blocking profile. The panel only offers to follow the profiles
 * it suggests, and this refuses the rest before the module records anything.
 * The module's action still runs its own authorization, which also stops a
 * suspended follower.
 */
final readonly class FollowProfile
{
    private const string ACTIVE = 'active';

    private const string PUBLIC = 'public';

    public function __construct(private CreateRelationship $relationships) {}

    /**
     * @throws AuthorizationException when the target is not a profile the follower may follow
     */
    public function handle(Profile $follower, Profile $target): Relationship
    {
        if (! $this->canFollow($follower, $target)) {
            throw new AuthorizationException(__('You cannot follow this profile.'));
        }

        return $this->relationships->follow($follower, $target);
    }

    private function canFollow(Profile $follower, Profile $target): bool
    {
        return ! $follower->is($target)
            && $target->getAttribute('lifecycle_state') === self::ACTIVE
            && $target->getAttribute('visibility') === self::PUBLIC
            && ! $this->blockedEitherWay($follower, $target);
    }

    private function blockedEitherWay(Profile $follower, Profile $target): bool
    {
        $pair = [(string) $follower->getKey(), (string) $target->getKey()];

        return Block::query()
            ->whereIn('source_profile_id', $pair)
            ->whereIn('target_profile_id', $pair)
            ->whereColumn('source_profile_id', '!=', 'target_profile_id')
            ->exists();
    }
}
