<?php

declare(strict_types=1);

namespace App\Actions\Social;

use App\Social\FeedRanking;
use App\Social\Timeline;
use Liberu\SocialNetwork\Engagement\Actions\CreateEngagement;
use Liberu\SocialNetwork\Engagement\Actions\DeleteEngagement;
use Liberu\SocialNetwork\Engagement\Models\Engagement;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;

/**
 * Likes a publication, or takes the like back when there already is one.
 *
 * Both directions go through the engagement module's actions, so its
 * authorization and rate limit apply. Unliking raises no event, so the feed
 * rank is refreshed here; liking refreshes it through EngagementCreated.
 */
final readonly class ToggleLike
{
    public function __construct(
        private CreateEngagement $create,
        private DeleteEngagement $delete,
        private FeedRanking $ranking,
    ) {}

    /**
     * @return bool whether the publication is liked afterwards
     */
    public function handle(Profile $actor, Publication $publication): bool
    {
        $existing = Engagement::query()
            ->where('actor_profile_id', $actor->getKey())
            ->where('target_type', Timeline::PUBLICATION)
            ->where('target_id', $publication->getKey())
            ->where('kind', Timeline::REACTION)
            ->where('reaction_type', Timeline::LIKE)
            ->first();

        if ($existing !== null) {
            $this->delete->handle($actor, $existing);
            $this->ranking->refresh($publication);

            return false;
        }

        $this->create->handle($actor, [
            'kind' => Timeline::REACTION,
            'reaction_type' => Timeline::LIKE,
            'target_type' => Timeline::PUBLICATION,
            'target_id' => (string) $publication->getKey(),
        ]);

        return true;
    }
}
