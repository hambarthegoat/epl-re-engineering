<?php

declare(strict_types=1);

namespace App\Social;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Engagement\Models\Engagement;
use Liberu\SocialNetwork\Feed\Contracts\FeedAuthorizer;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Liberu\SocialNetwork\SocialGraph\Models\Block;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;

/**
 * The read side of the host's social loop: which publications a viewer may
 * see, in which order, and with what engagement.
 *
 * A publication is visible when it is published, its author's profile is
 * active (or is the viewer's own), neither profile has blocked the other, and
 * its audience admits the viewer: public, followers the viewer follows with an
 * accepted relationship, or private to its author.
 *
 * Every page costs three queries whatever its size: the publications joined to
 * their authors, the engagement counts grouped per publication, and the
 * viewer's own likes.
 */
final readonly class Timeline
{
    public const string PUBLICATION = 'publication';

    public const string REACTION = 'reaction';

    public const string COMMENT = 'comment';

    public const string LIKE = 'like';

    public const int PAGE_SIZE = 15;

    public const int MAXIMUM_PAGE_SIZE = 100;

    public const int COMMENTS_SHOWN = 20;

    private const string PROFILE_BLOCKS_TABLE = 'social_profile_blocks';

    public function __construct(private FeedAuthorizer $feeds) {}

    /**
     * @return list<TimelinePost>
     */
    public function posts(Profile $viewer, TimelineScope $scope, int $limit = self::PAGE_SIZE): array
    {
        $this->feeds->view($viewer);

        $query = $this->visibleTo($viewer)->limit(min(max($limit, 1), self::MAXIMUM_PAGE_SIZE));

        if ($scope === TimelineScope::Following) {
            $query->join('social_feed_entries as entry', function ($join) use ($viewer): void {
                $join->on('entry.item_id', '=', 'social_publications.id')
                    ->where('entry.item_type', self::PUBLICATION)
                    ->where('entry.viewer_profile_id', $viewer->getKey());
            })->where(fn (Builder $query) => $query->whereNull('entry.visible_at')->orWhere('entry.visible_at', '<=', now()))
                ->orderByDesc('entry.rank');
        } else {
            $query->where('social_publications.audience', 'public');
        }

        $publications = $query
            ->orderByDesc('social_publications.published_at')
            ->orderByDesc('social_publications.id')
            ->get();

        return $this->present($viewer, $publications);
    }

    /**
     * The publication with this id, if the viewer may see it.
     */
    public function find(Profile $viewer, string $publicationId): ?Publication
    {
        if (! Str::isUuid($publicationId)) {
            return null;
        }

        return $this->visibleTo($viewer)->whereKey($publicationId)->first();
    }

    /**
     * The latest comments on a publication, oldest first, from profiles the viewer may see.
     *
     * @return list<TimelineComment>
     */
    public function comments(Profile $viewer, Publication $publication): array
    {
        $comments = Engagement::query()
            ->join('social_profiles as author', 'author.id', '=', 'social_engagements.actor_profile_id')
            ->leftJoin($this->usersTable().' as author_user', 'author_user.id', '=', 'author.user_id')
            ->select('social_engagements.*', 'author.handle as author_handle', 'author_user.name as author_name')
            ->where('social_engagements.target_type', self::PUBLICATION)
            ->where('social_engagements.target_id', $publication->getKey())
            ->where('social_engagements.kind', self::COMMENT)
            ->whereNull('author.deleted_at')
            ->where(fn (Builder $query) => $this->activeOrViewer($query, $viewer))
            ->orderByDesc('social_engagements.created_at')
            ->orderByDesc('social_engagements.id')
            ->limit(self::COMMENTS_SHOWN);

        $this->excludeBlocked($comments, $viewer, 'social_engagements.actor_profile_id');
        $comments = $comments->get();

        return $comments->reverse()->map(fn (Engagement $comment): TimelineComment => new TimelineComment(
            id: (string) $comment->getKey(),
            author: $this->authorOf($comment, (string) $comment->getAttribute('actor_profile_id')),
            body: (string) $comment->getAttribute('body'),
            postedAt: $comment->created_at ?? now(),
        ))->values()->all();
    }

    /**
     * @return Builder<Publication>
     */
    private function visibleTo(Profile $viewer): Builder
    {
        $query = Publication::query()
            ->join('social_profiles as author', 'author.id', '=', 'social_publications.author_profile_id')
            ->leftJoin($this->usersTable().' as author_user', 'author_user.id', '=', 'author.user_id')
            ->select('social_publications.*', 'author.handle as author_handle', 'author_user.name as author_name')
            ->where('social_publications.state', 'published')
            ->where('social_publications.published_at', '<=', now())
            ->whereNull('author.deleted_at')
            ->where(fn (Builder $query) => $this->activeOrViewer($query, $viewer))
            ->where(fn (Builder $query) => $this->audienceAdmits($query, $viewer));

        $this->excludeBlocked($query, $viewer, 'social_publications.author_profile_id');

        return $query;
    }

    /**
     * @template TModel of Publication|Engagement
     *
     * @param  Builder<TModel>  $query
     */
    private function activeOrViewer(Builder $query, Profile $viewer): void
    {
        $query->where('author.lifecycle_state', 'active')->orWhere('author.id', $viewer->getKey());
    }

    /**
     * @param  Builder<Publication>  $query
     */
    private function audienceAdmits(Builder $query, Profile $viewer): void
    {
        $relationships = (new Relationship())->getTable();

        $query->where('social_publications.author_profile_id', $viewer->getKey())
            ->orWhere('social_publications.audience', 'public')
            ->orWhere(fn (Builder $query) => $query
                ->where('social_publications.audience', 'followers')
                ->whereExists(fn (QueryBuilder $query) => $query->selectRaw('1')
                    ->from($relationships.' as follow')
                    ->where('follow.source_profile_id', $viewer->getKey())
                    ->whereColumn('follow.target_profile_id', 'social_publications.author_profile_id')
                    ->where('follow.relationship_type', 'follow')
                    ->where('follow.status', 'accepted')));
    }

    /**
     * Excludes rows whose profile and the viewer have blocked each other, in
     * either direction and in either of the two block tables the social graph
     * and profiles modules keep.
     *
     * @template TModel of Publication|Engagement
     *
     * @param  Builder<TModel>  $query
     */
    private function excludeBlocked(Builder $query, Profile $viewer, string $otherProfileColumn): void
    {
        $this->excludeBlockedIn($query, $viewer, $otherProfileColumn, (new Block())->getTable(), 'source_profile_id', 'target_profile_id');
        $this->excludeBlockedIn($query, $viewer, $otherProfileColumn, self::PROFILE_BLOCKS_TABLE, 'blocker_profile_id', 'blocked_profile_id');
    }

    /**
     * @template TModel of Publication|Engagement
     *
     * @param  Builder<TModel>  $query
     */
    private function excludeBlockedIn(Builder $query, Profile $viewer, string $otherProfileColumn, string $table, string $blocker, string $blocked): void
    {
        $viewerId = $viewer->getKey();

        $query->whereNotExists(fn (QueryBuilder $query) => $query->selectRaw('1')
            ->from($table.' as block')
            ->where(fn (QueryBuilder $query) => $query
                ->where(fn (QueryBuilder $query) => $query->where('block.'.$blocker, $viewerId)->whereColumn('block.'.$blocked, $otherProfileColumn))
                ->orWhere(fn (QueryBuilder $query) => $query->whereColumn('block.'.$blocker, $otherProfileColumn)->where('block.'.$blocked, $viewerId))));
    }

    /**
     * @param  Collection<int, Publication>  $publications
     * @return list<TimelinePost>
     */
    private function present(Profile $viewer, Collection $publications): array
    {
        $ids = array_map('strval', $publications->modelKeys());

        if ($ids === []) {
            return [];
        }

        $counts = DB::table('social_engagements')
            ->where('target_type', self::PUBLICATION)
            ->whereIn('target_id', $ids)
            ->whereIn('kind', [self::REACTION, self::COMMENT])
            ->selectRaw('target_id, kind, count(*) as total')
            ->groupBy('target_id', 'kind')
            ->get()
            ->mapWithKeys(fn (object $row): array => [$row->target_id.':'.$row->kind => (int) $row->total]);

        $liked = Engagement::query()
            ->where('actor_profile_id', $viewer->getKey())
            ->where('target_type', self::PUBLICATION)
            ->whereIn('target_id', $ids)
            ->where('kind', self::REACTION)
            ->where('reaction_type', self::LIKE)
            ->pluck('target_id')
            ->map(fn (mixed $id): string => (string) $id)
            ->flip();

        return $publications->map(function (Publication $publication) use ($viewer, $counts, $liked): TimelinePost {
            $id = (string) $publication->getKey();
            $authorId = (string) $publication->getAttribute('author_profile_id');

            return new TimelinePost(
                id: $id,
                author: $this->authorOf($publication, $authorId),
                body: (string) ($publication->body ?? $publication->getAttribute('title')),
                audience: (string) $publication->getAttribute('audience'),
                publishedAt: $publication->published_at ?? now(),
                likes: (int) $counts->get($id.':'.self::REACTION, 0),
                comments: (int) $counts->get($id.':'.self::COMMENT, 0),
                likedByViewer: $liked->has($id),
                isOwn: $authorId === (string) $viewer->getKey(),
            );
        })->values()->all();
    }

    private function authorOf(Publication|Engagement $row, string $profileId): Author
    {
        $name = $row->getAttribute('author_name');

        return new Author(
            profileId: $profileId,
            handle: (string) $row->getAttribute('author_handle'),
            name: is_string($name) ? $name : null,
        );
    }

    private function usersTable(): string
    {
        return (new User())->getTable();
    }
}
