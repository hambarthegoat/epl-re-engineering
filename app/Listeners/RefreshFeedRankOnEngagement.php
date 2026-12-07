<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Social\FeedRanking;
use App\Social\Timeline;
use Liberu\SocialNetwork\Engagement\Events\EngagementCreated;
use Liberu\SocialNetwork\Publishing\Models\Publication;

/**
 * Re-ranks a publication in every feed it sits in once it draws a new like or
 * comment, so the ranked feed mode reflects engagement and not only recency.
 */
final readonly class RefreshFeedRankOnEngagement
{
    public function __construct(private FeedRanking $ranking) {}

    public function handle(EngagementCreated $event): void
    {
        $engagement = $event->engagement;

        if ($engagement->getAttribute('target_type') !== Timeline::PUBLICATION) {
            return;
        }

        $publication = Publication::query()->find($engagement->getAttribute('target_id'));

        if ($publication !== null) {
            $this->ranking->refresh($publication);
        }
    }
}
