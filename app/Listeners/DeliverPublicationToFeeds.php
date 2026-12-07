<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Social\FeedRanking;
use App\Social\Timeline;
use Carbon\CarbonInterface;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Feed\Models\FeedEntry;
use Liberu\SocialNetwork\Publishing\Events\PublicationPublished;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;

/**
 * Fans a newly published publication out to the feeds that should show it:
 * always the author's own, and for anything not private, every profile that
 * follows the author with an accepted relationship.
 *
 * The publishing module raises the event but nothing in the fleet listened to
 * it, so feeds stayed empty. Delivery writes one upsert per chunk of followers
 * instead of one AddFeedEntry call (and its authorization, which checks the
 * *viewer*, not the author) per follower. Re-publishing updates rather than
 * duplicates, thanks to the feed table's unique (viewer, type, item) key.
 */
final readonly class DeliverPublicationToFeeds
{
    private const int CHUNK_SIZE = 500;

    private const string PRIVATE_AUDIENCE = 'private';

    public function __construct(private FeedRanking $ranking) {}

    public function handle(PublicationPublished $event): void
    {
        $publication = $event->publication;
        $authorId = (string) $publication->getAttribute('author_profile_id');
        $rank = $this->ranking->rankFor($publication);
        $visibleAt = $publication->published_at ?? now();

        $this->deliver($publication, [$authorId], $rank, $visibleAt);

        if ($publication->getAttribute('audience') === self::PRIVATE_AUDIENCE) {
            return;
        }

        Relationship::query()
            ->where('target_profile_id', $authorId)
            ->where('source_profile_id', '!=', $authorId)
            ->where('relationship_type', 'follow')
            ->where('status', 'accepted')
            ->select(['id', 'source_profile_id'])
            ->lazyById(self::CHUNK_SIZE)
            ->map(fn (Relationship $follow): string => (string) $follow->getAttribute('source_profile_id'))
            ->chunk(self::CHUNK_SIZE)
            ->each(fn (LazyCollection $followers) => $this->deliver($publication, $followers->values()->all(), $rank, $visibleAt));
    }

    /**
     * @param  list<string>  $viewerIds
     */
    private function deliver(Publication $publication, array $viewerIds, float $rank, CarbonInterface $visibleAt): void
    {
        $rows = array_map(fn (string $viewerId): array => [
            'id' => (string) Str::uuid(),
            'viewer_profile_id' => $viewerId,
            'item_type' => Timeline::PUBLICATION,
            'item_id' => (string) $publication->getKey(),
            'rank' => $rank,
            'visible_at' => $visibleAt,
        ], $viewerIds);

        FeedEntry::query()->upsert($rows, ['viewer_profile_id', 'item_type', 'item_id'], ['rank', 'visible_at']);
    }
}
