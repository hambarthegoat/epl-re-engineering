<?php

use App\Actions\Social\PublishPost;
use App\Actions\Social\ToggleLike;
use App\Listeners\DeliverPublicationToFeeds;
use App\Listeners\RefreshFeedRankOnEngagement;
use App\Social\FeedRanking;
use App\Social\Timeline;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Engagement\Actions\CreateEngagement;
use Liberu\SocialNetwork\Engagement\Events\EngagementCreated;
use Liberu\SocialNetwork\Engagement\Models\Engagement;
use Liberu\SocialNetwork\Feed\Models\FeedEntry;
use Liberu\SocialNetwork\Publishing\Events\PublicationPublished;
use Liberu\SocialNetwork\Publishing\Models\Publication;

function feedViewersOf(Publication $publication): array
{
    return FeedEntry::query()
        ->where('item_type', Timeline::PUBLICATION)
        ->where('item_id', $publication->getKey())
        ->pluck('viewer_profile_id')
        ->map(fn ($id) => (string) $id)
        ->sort()
        ->values()
        ->all();
}

it('delivers a published post to its author and accepted followers only', function () {
    $author = socialMember();
    $follower = socialMember();
    $pending = socialMember();
    $stranger = socialMember();
    socialFollow($follower, $author);
    socialFollow($pending, $author, 'pending');

    $this->actingAs(socialUser($author));
    $post = app(PublishPost::class)->handle($author, 'Hello followers', 'followers');

    expect(feedViewersOf($post))->toBe(collect([$author->getKey(), $follower->getKey()])->sort()->values()->all())
        ->and(feedViewersOf($post))->not->toContain($pending->getKey(), $stranger->getKey());
});

it('keeps a private post in its author\'s feed alone', function () {
    $author = socialMember();
    socialFollow(socialMember(), $author);

    $this->actingAs(socialUser($author));
    $post = app(PublishPost::class)->handle($author, 'Note to self', 'private');

    expect(feedViewersOf($post))->toBe([(string) $author->getKey()]);
});

it('updates rather than duplicates feed entries when a publication is delivered again', function () {
    $author = socialMember();
    socialFollow(socialMember(), $author);
    $this->actingAs(socialUser($author));
    $post = app(PublishPost::class)->handle($author, 'Once is enough');

    app(DeliverPublicationToFeeds::class)->handle(new PublicationPublished($post));

    expect(FeedEntry::query()->where('item_id', $post->getKey())->count())->toBe(2);
});

it('ranks by publication hour plus a capped engagement bonus', function () {
    $author = socialMember();
    $this->actingAs(socialUser($author));
    Carbon::setTestNow('2026-12-01 12:00:00');
    $post = app(PublishPost::class)->handle($author, 'Rank me');
    $hours = Carbon::parse('2026-12-01 12:00:00')->getTimestamp() / 3600;
    $ranking = app(FeedRanking::class);

    expect($ranking->rankFor($post))->toEqualWithDelta($hours, 0.0001);

    foreach (range(1, 3) as $i) {
        Engagement::query()->create(['id' => (string) Str::uuid(), 'actor_profile_id' => socialMember()->getKey(), 'target_type' => Timeline::PUBLICATION, 'target_id' => $post->getKey(), 'kind' => Timeline::REACTION, 'reaction_type' => Timeline::LIKE]);
    }
    Engagement::query()->create(['id' => (string) Str::uuid(), 'actor_profile_id' => $author->getKey(), 'target_type' => Timeline::PUBLICATION, 'target_id' => $post->getKey(), 'kind' => Timeline::COMMENT, 'body' => 'Thanks']);

    expect($ranking->rankFor($post))->toEqualWithDelta($hours + 3 * FeedRanking::LIKE_BONUS_HOURS + FeedRanking::COMMENT_BONUS_HOURS, 0.0001);

    foreach (range(1, 30) as $i) {
        Engagement::query()->create(['id' => (string) Str::uuid(), 'actor_profile_id' => $author->getKey(), 'target_type' => Timeline::PUBLICATION, 'target_id' => $post->getKey(), 'kind' => Timeline::COMMENT, 'body' => 'More '.$i]);
    }

    expect($ranking->rankFor($post))->toEqualWithDelta($hours + FeedRanking::MAXIMUM_BONUS_HOURS, 0.0001);

    Carbon::setTestNow();
});

it('re-ranks feed entries when a post is liked and again when the like is taken back', function () {
    $author = socialMember();
    $fan = socialMember();
    socialFollow($fan, $author);
    $this->actingAs(socialUser($author));
    $post = app(PublishPost::class)->handle($author, 'Like me');
    $before = (float) FeedEntry::query()->where('item_id', $post->getKey())->value('rank');

    $this->actingAs(socialUser($fan));
    expect(app(ToggleLike::class)->handle($fan, $post))->toBeTrue();
    $liked = FeedEntry::query()->where('item_id', $post->getKey())->pluck('rank')->map(fn ($rank) => (float) $rank)->unique()->values()->all();

    expect($liked)->toHaveCount(1)
        ->and($liked[0])->toEqualWithDelta($before + FeedRanking::LIKE_BONUS_HOURS, 0.0001);

    expect(app(ToggleLike::class)->handle($fan, $post))->toBeFalse()
        ->and((float) FeedEntry::query()->where('item_id', $post->getKey())->value('rank'))->toEqualWithDelta($before, 0.0001);
});

it('ignores engagement on anything but an existing publication', function () {
    $actor = socialMember();
    $this->actingAs(socialUser($actor));
    $listener = app(RefreshFeedRankOnEngagement::class);

    $onEvent = app(CreateEngagement::class)->handle($actor, ['kind' => 'bookmark', 'target_type' => 'event', 'target_id' => (string) Str::uuid()]);
    $onMissingPost = app(CreateEngagement::class)->handle($actor, ['kind' => 'bookmark', 'target_type' => Timeline::PUBLICATION, 'target_id' => (string) Str::uuid()]);

    $listener->handle(new EngagementCreated($onEvent));
    $listener->handle(new EngagementCreated($onMissingPost));

    expect(FeedEntry::query()->count())->toBe(0);
});
