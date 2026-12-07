<?php

declare(strict_types=1);

namespace App\Social;

use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Liberu\SocialNetwork\SocialGraph\Actions\SuggestProfiles;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;

/**
 * What the columns beside the Home timeline show: the viewer's profile card
 * and a few people they might follow.
 */
final readonly class HomeSidebar
{
    private const string FOLLOW = 'follow';

    private const string ACCEPTED = 'accepted';

    public function __construct(
        private SuggestProfiles $suggestions,
        private ProfileDirectory $directory,
    ) {}

    public function overview(Profile $viewer): ProfileOverview
    {
        $profileId = (string) $viewer->getKey();
        $follows = fn () => Relationship::query()
            ->where('relationship_type', self::FOLLOW)
            ->where('status', self::ACCEPTED);

        return new ProfileOverview(
            author: $this->directory->authors([$profileId])[$profileId]
                ?? new Author($profileId, (string) $viewer->getAttribute('handle'), null),
            visibility: (string) $viewer->getAttribute('visibility'),
            posts: Publication::query()
                ->where('author_profile_id', $profileId)
                ->where('state', 'published')
                ->count(),
            following: $follows()->where('source_profile_id', $profileId)->count(),
            followers: $follows()->where('target_profile_id', $profileId)->count(),
        );
    }

    /**
     * Active public profiles the viewer neither follows nor has blocked, in
     * either direction, in the order the social graph suggests them.
     *
     * @return list<Author>
     */
    public function suggestions(Profile $viewer, int $limit = 4): array
    {
        $ids = [];

        foreach ($this->suggestions->for($viewer, $limit) as $profile) {
            if ($profile instanceof Profile) {
                $ids[] = (string) $profile->getKey();
            }
        }

        $authors = $this->directory->authors($ids);
        $ordered = [];

        foreach ($ids as $id) {
            if (isset($authors[$id])) {
                $ordered[] = $authors[$id];
            }
        }

        return $ordered;
    }
}
