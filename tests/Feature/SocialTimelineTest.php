<?php

use App\Actions\Social\PublishPost;
use App\Social\Author;
use App\Social\ProfileDirectory;
use App\Social\Timeline;
use App\Social\TimelinePost;
use App\Social\TimelineScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Engagement\Actions\CreateEngagement;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Liberu\SocialNetwork\SocialGraph\Models\Block;

function postAs(Profile $author, string $body, string $audience = 'public'): Publication
{
    test()->actingAs(socialUser($author));

    return app(PublishPost::class)->handle($author, $body, $audience);
}

/**
 * The timeline as the viewer reads it: reading a feed is authorized for its owner only.
 *
 * @return list<TimelinePost>
 */
function timelineFor(Profile $viewer, TimelineScope $scope, int $limit = Timeline::PAGE_SIZE): array
{
    test()->actingAs(socialUser($viewer));

    return app(Timeline::class)->posts($viewer, $scope, $limit);
}

/** @return list<string> */
function timelineBodies(Profile $viewer, TimelineScope $scope): array
{
    return array_map(fn (TimelinePost $post): string => $post->body, timelineFor($viewer, $scope));
}

it('shows the viewer their own posts and those of people they follow, highest rank first', function () {
    $viewer = socialMember();
    $followed = socialMember();
    $stranger = socialMember();
    socialFollow($viewer, $followed);

    Carbon::setTestNow('2026-12-01 09:00:00');
    postAs($followed, 'Older from followed');
    Carbon::setTestNow('2026-12-01 10:00:00');
    postAs($viewer, 'Mine');
    postAs($stranger, 'Stranger');
    Carbon::setTestNow('2026-12-01 11:00:00');

    expect(timelineBodies($viewer, TimelineScope::Following))->toBe(['Mine', 'Older from followed']);

    Carbon::setTestNow();
});

it('shows everyone\'s public posts on the everyone tab, newest first', function () {
    $viewer = socialMember();
    $other = socialMember();

    Carbon::setTestNow('2026-12-01 09:00:00');
    postAs($other, 'First public');
    Carbon::setTestNow('2026-12-01 10:00:00');
    postAs($other, 'Followers only', 'followers');
    postAs($other, 'Second public');
    Carbon::setTestNow('2026-12-01 11:00:00');

    expect(timelineBodies($viewer, TimelineScope::Everyone))->toBe(['Second public', 'First public']);

    Carbon::setTestNow();
});

it('applies each audience to who may open a post', function () {
    $author = socialMember();
    $follower = socialMember();
    $stranger = socialMember();
    socialFollow($follower, $author);
    $timeline = app(Timeline::class);

    $public = postAs($author, 'Public');
    $followers = postAs($author, 'Followers', 'followers');
    $private = postAs($author, 'Private', 'private');

    expect($timeline->find($stranger, $public->getKey()))->not->toBeNull()
        ->and($timeline->find($stranger, $followers->getKey()))->toBeNull()
        ->and($timeline->find($follower, $followers->getKey()))->not->toBeNull()
        ->and($timeline->find($follower, $private->getKey()))->toBeNull()
        ->and($timeline->find($author, $private->getKey()))->not->toBeNull()
        ->and($timeline->find($author, 'not-a-uuid'))->toBeNull();
});

it('hides suspended authors from everyone but themselves', function () {
    $author = socialMember();
    $viewer = socialMember();
    $post = postAs($author, 'Before the suspension');
    $author->forceFill(['lifecycle_state' => 'suspended'])->saveQuietly();

    expect(app(Timeline::class)->find($viewer, $post->getKey()))->toBeNull()
        ->and(app(Timeline::class)->find($author->refresh(), $post->getKey()))->not->toBeNull();
});

it('hides posts across a block in either direction and in either block table', function () {
    $author = socialMember();
    $blocker = socialMember();
    $blocked = socialMember();
    $post = postAs($author, 'Visible to most');

    Block::query()->create(['id' => (string) Str::uuid(), 'source_profile_id' => $blocker->getKey(), 'target_profile_id' => $author->getKey()]);
    DB::table('social_profile_blocks')->insert(['blocker_profile_id' => $author->getKey(), 'blocked_profile_id' => $blocked->getKey(), 'created_at' => now(), 'updated_at' => now()]);

    expect(app(Timeline::class)->find($blocker, $post->getKey()))->toBeNull()
        ->and(app(Timeline::class)->find($blocked, $post->getKey()))->toBeNull()
        ->and(app(Timeline::class)->find(socialMember(), $post->getKey()))->not->toBeNull();
});

it('presents authors, counts and the viewer\'s own like', function () {
    $author = socialMember(user: ['name' => 'Ada Lovelace']);
    $fan = socialMember();
    $post = postAs($author, 'Count with me');

    $this->actingAs(socialUser($fan));
    app(CreateEngagement::class)->handle($fan, ['kind' => 'reaction', 'reaction_type' => 'like', 'target_type' => Timeline::PUBLICATION, 'target_id' => $post->getKey()]);
    app(CreateEngagement::class)->handle($fan, ['kind' => 'comment', 'target_type' => Timeline::PUBLICATION, 'target_id' => $post->getKey(), 'body' => 'Nice']);

    [$seenByFan] = timelineFor($fan, TimelineScope::Everyone);
    [$seenByAuthor] = timelineFor($author, TimelineScope::Everyone);

    expect($seenByFan->likes)->toBe(1)
        ->and($seenByFan->comments)->toBe(1)
        ->and($seenByFan->likedByViewer)->toBeTrue()
        ->and($seenByFan->isOwn)->toBeFalse()
        ->and($seenByFan->author->displayName())->toBe('Ada Lovelace')
        ->and($seenByFan->author->initials())->toBe('AL')
        ->and($seenByAuthor->likedByViewer)->toBeFalse()
        ->and($seenByAuthor->isOwn)->toBeTrue();
});

it('returns the latest comments oldest first, without suspended or blocked commenters', function () {
    $author = socialMember();
    $chatty = socialMember();
    $suspended = socialMember();
    $blocked = socialMember();
    $post = postAs($author, 'Discuss');

    foreach ([[$chatty, 'First'], [$suspended, 'Hidden: suspended'], [$blocked, 'Hidden: blocked'], [$chatty, 'Second']] as $i => [$profile, $body]) {
        Carbon::setTestNow(Carbon::parse('2026-12-01 10:00:00')->addMinutes($i));
        $this->actingAs(socialUser($profile));
        app(CreateEngagement::class)->handle($profile, ['kind' => 'comment', 'target_type' => Timeline::PUBLICATION, 'target_id' => $post->getKey(), 'body' => $body]);
    }
    Carbon::setTestNow();
    $suspended->forceFill(['lifecycle_state' => 'suspended'])->saveQuietly();
    Block::query()->create(['id' => (string) Str::uuid(), 'source_profile_id' => $author->getKey(), 'target_profile_id' => $blocked->getKey()]);

    $comments = app(Timeline::class)->comments($author, $post);

    expect(array_map(fn ($comment) => $comment->body, $comments))->toBe(['First', 'Second'])
        ->and($comments[0]->author->handle)->toBe($chatty->handle);
});

it('caps a page at the maximum size and returns nothing for an empty network', function () {
    $viewer = socialMember();

    expect(timelineFor($viewer, TimelineScope::Everyone, 0))->toBe([]);

    postAs($viewer, 'Only one');

    expect(timelineFor($viewer, TimelineScope::Everyone, 1000))->toHaveCount(1);
});

it('names timeline tabs and authors for display', function () {
    expect(TimelineScope::Following->label())->toBe('Following')
        ->and(TimelineScope::Everyone->label())->toBe('Everyone')
        ->and((new Author('id', 'ada_l', null))->displayName())->toBe('@ada_l')
        ->and((new Author('id', 'ada_l', null))->initials())->toBe('AL')
        ->and((new Author('id', 'grace', 'Grace Brewster Hopper'))->initials())->toBe('GB')
        ->and((new Author('id', '', ''))->initials())->toBe('?');
});

it('resolves profile handles in one lookup and labels unknown ids', function () {
    $known = socialMember(['handle' => 'known_one']);
    $missing = (string) Str::uuid();
    $directory = app(ProfileDirectory::class);

    $handles = $directory->handles([$known->getKey(), $missing, 'not-a-uuid', 42]);

    expect($handles)->toBe([(string) $known->getKey() => 'known_one'])
        ->and($directory->handles([]))->toBe([])
        ->and(ProfileDirectory::label($handles, $known->getKey()))->toBe('@known_one')
        ->and(ProfileDirectory::label($handles, $missing))->toBe('Profile '.substr($missing, 0, 8));
});
