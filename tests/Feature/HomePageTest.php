<?php

use App\Actions\Social\PublishPost;
use App\Filament\App\Pages\Home;
use App\Social\Timeline;
use App\Social\TimelineScope;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Engagement\Models\Engagement;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Livewire\Livewire;

function homeAs(Profile $member): mixed
{
    test()->actingAs(socialUser($member));

    return Livewire::test(Home::class);
}

it('is where a member lands after onboarding, and the panel\'s home link', function () {
    $member = socialMember(user: ['onboarding_completed_at' => now()]);

    $this->actingAs(socialUser($member))
        ->get(route('dashboard'))
        ->assertRedirect(Home::getUrl(panel: 'app'));

    $this->get(Home::getUrl(panel: 'app'))
        ->assertOk()
        ->assertSee('What is on your mind?')
        ->assertSee('Your timeline is quiet');
});

it('publishes a post the member then sees on their timeline', function () {
    $member = socialMember();

    homeAs($member)
        ->set('body', '  Hello, network!  ')
        ->set('audience', 'followers')
        ->call('publish')
        ->assertHasNoErrors()
        ->assertNotified('Posted')
        ->assertSet('body', '')
        ->assertSee('Hello, network!');

    $post = Publication::query()->sole();

    expect($post->state)->toBe('published')
        ->and($post->audience)->toBe('followers')
        ->and($post->body)->toBe('Hello, network!');
});

it('validates the composer before publishing', function () {
    homeAs(socialMember())
        ->set('body', '')
        ->call('publish')
        ->assertHasErrors(['body' => 'required'])
        ->set('body', str_repeat('a', PublishPost::MAXIMUM_LENGTH + 1))
        ->set('audience', 'everyone-ever')
        ->call('publish')
        ->assertHasErrors(['body' => 'max', 'audience' => 'in']);

    expect(Publication::query()->count())->toBe(0);
});

it('tells a suspended member why the post was refused', function () {
    homeAs(socialMember(['lifecycle_state' => 'suspended']))
        ->set('body', 'Can I still post?')
        ->call('publish')
        ->assertNotified('Your profile cannot do that right now.');

    expect(Publication::query()->count())->toBe(0);
});

it('likes and unlikes a post', function () {
    $author = socialMember();
    $this->actingAs(socialUser($author));
    $post = app(PublishPost::class)->handle($author, 'Like this');
    $fan = socialMember();

    $page = homeAs($fan)->call('switchTab', 'everyone')->call('toggleLike', $post->getKey());

    expect(Engagement::query()->where('actor_profile_id', $fan->getKey())->where('kind', 'reaction')->count())->toBe(1);
    $page->assertSeeHtml('aria-pressed="true"');

    $page->call('toggleLike', $post->getKey());

    expect(Engagement::query()->where('actor_profile_id', $fan->getKey())->count())->toBe(0);
});

it('reports the engagement module\'s refusals, such as its rate limit', function () {
    $author = socialMember();
    $this->actingAs(socialUser($author));
    $post = app(PublishPost::class)->handle($author, 'Popular');
    $fan = socialMember();
    RateLimiter::increment('social-engagement:'.$fan->getKey(), amount: 1000);

    homeAs($fan)
        ->call('toggleLike', $post->getKey())
        ->assertNotified('Engagement rate limit exceeded.');
});

it('opens comments, adds one and closes them again', function () {
    $author = socialMember();
    $this->actingAs(socialUser($author));
    $post = app(PublishPost::class)->handle($author, 'Talk to me');
    $reader = socialMember();

    homeAs($reader)
        ->call('switchTab', 'everyone')
        ->call('toggleComments', $post->getKey())
        ->assertSet('openPostId', $post->getKey())
        ->assertSee('No comments yet. Start the conversation.')
        ->call('addComment')
        ->assertHasErrors(['comment' => 'required'])
        ->set('comment', 'Great post!')
        ->call('addComment')
        ->assertHasNoErrors()
        ->assertSet('comment', '')
        ->assertSee('Great post!')
        ->call('toggleComments', $post->getKey())
        ->assertSet('openPostId', null);

    expect(Engagement::query()->where('kind', Timeline::COMMENT)->value('body'))->toBe('Great post!');
});

it('deletes the member\'s own post and closes its comments', function () {
    $member = socialMember();
    $this->actingAs(socialUser($member));
    $post = app(PublishPost::class)->handle($member, 'Regrettable');

    homeAs($member)
        ->assertSee('Regrettable')
        ->call('toggleComments', $post->getKey())
        ->call('deletePost', $post->getKey())
        ->assertNotified('Post deleted')
        ->assertSet('openPostId', null)
        ->assertDontSee('Regrettable');

    expect(Publication::query()->find($post->getKey()))->toBeNull();
});

it('refuses to delete someone else\'s post', function () {
    $author = socialMember();
    $this->actingAs(socialUser($author));
    $post = app(PublishPost::class)->handle($author, 'Not yours');

    homeAs(socialMember())
        ->call('deletePost', $post->getKey())
        ->assertNotified('Your profile cannot do that right now.');

    expect(Publication::query()->find($post->getKey()))->not->toBeNull();
});

it('warns when a post is gone or was never visible', function () {
    homeAs(socialMember())
        ->call('toggleLike', (string) Str::uuid())
        ->assertNotified('That post is no longer available.');
});

it('switches tabs, falls back from an unknown tab and pages through the timeline', function () {
    $author = socialMember();
    $this->actingAs(socialUser($author));
    foreach (range(1, Timeline::PAGE_SIZE + 1) as $i) {
        app(PublishPost::class)->handle($author, 'Post number '.$i);
    }

    $page = homeAs(socialMember())->call('switchTab', 'everyone');

    expect($page->instance()->scope())->toBe(TimelineScope::Everyone)
        ->and($page->instance()->hasMorePosts(Timeline::PAGE_SIZE))->toBeTrue();

    $page->assertSee('Show more')
        ->call('loadMore')
        ->assertSet('limit', Timeline::PAGE_SIZE * 2)
        ->assertDontSee('Show more')
        ->call('switchTab', 'nonsense')
        ->assertSet('tab', 'following')
        ->assertSet('limit', Timeline::PAGE_SIZE);

    foreach (range(1, 10) as $i) {
        $page->call('loadMore');
    }

    $page->assertSet('limit', Timeline::MAXIMUM_PAGE_SIZE);
    expect($page->instance()->hasMorePosts(Timeline::MAXIMUM_PAGE_SIZE))->toBeFalse();
});
