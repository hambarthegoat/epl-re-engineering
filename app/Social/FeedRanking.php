<?php

declare(strict_types=1);

namespace App\Social;

use Illuminate\Support\Facades\DB;
use Liberu\SocialNetwork\Feed\Models\FeedEntry;
use Liberu\SocialNetwork\Publishing\Models\Publication;

/**
 * The rank a publication carries in every feed it was delivered to.
 *
 * Rank is measured in hours: the publication time, plus a bonus for the
 * engagement it has drawn. A like makes a post look half an hour fresher and a
 * comment a full hour, capped at a day so a popular post cannot hold the top of
 * a feed forever. Because the rank is recomputed from the counts rather than
 * incremented, liking and unliking repeatedly cannot inflate it.
 *
 * Hours keep the value inside the feed module's decimal(16, 8) column and the
 * ±1,000,000 range its AddFeedEntry action accepts.
 */
final class FeedRanking
{
    public const float LIKE_BONUS_HOURS = 0.5;

    public const float COMMENT_BONUS_HOURS = 1.0;

    public const float MAXIMUM_BONUS_HOURS = 24.0;

    private const int SECONDS_PER_HOUR = 3600;

    public function rankFor(Publication $publication): float
    {
        $publishedAt = $publication->published_at ?? $publication->created_at ?? now();

        return round($publishedAt->getTimestamp() / self::SECONDS_PER_HOUR + $this->bonusFor($publication), 8);
    }

    /**
     * Rewrite the rank of every feed entry that points at the publication.
     */
    public function refresh(Publication $publication): void
    {
        FeedEntry::query()
            ->where('item_type', Timeline::PUBLICATION)
            ->where('item_id', $publication->getKey())
            ->update(['rank' => $this->rankFor($publication)]);
    }

    private function bonusFor(Publication $publication): float
    {
        /** @var array<string, int> $counts */
        $counts = DB::table('social_engagements')
            ->where('target_type', Timeline::PUBLICATION)
            ->where('target_id', $publication->getKey())
            ->whereIn('kind', [Timeline::REACTION, Timeline::COMMENT])
            ->selectRaw('kind, count(*) as total')
            ->groupBy('kind')
            ->pluck('total', 'kind')
            ->map(fn (mixed $total): int => (int) $total)
            ->all();

        $bonus = ($counts[Timeline::REACTION] ?? 0) * self::LIKE_BONUS_HOURS
            + ($counts[Timeline::COMMENT] ?? 0) * self::COMMENT_BONUS_HOURS;

        return min($bonus, self::MAXIMUM_BONUS_HOURS);
    }
}
