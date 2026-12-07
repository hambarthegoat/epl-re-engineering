<?php

use App\Actions\Social\PublishPost;
use App\Filament\App\Pages\Home;
use App\Social\HomeSidebar;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\SocialGraph\Models\Block;

/*
 * The columns beside the Home timeline: the member's profile card and the
 * people they might follow.
 */

it('counts the member\'s published posts and accepted follows both ways', function () {
    $member = socialMember(['handle' => 'card_owner'], ['name' => 'Card Owner']);
    $followed = socialMember();
    $follower = socialMember();
    $pending = socialMember();
    socialFollow($member, $followed);
    socialFollow($follower, $member);
    socialFollow($pending, $member, 'pending');
    $this->actingAs(socialUser($member));
    app(PublishPost::class)->handle($member, 'First');
    app(PublishPost::class)->handle($member, 'Second');

    $overview = app(HomeSidebar::class)->overview($member);

    expect($overview->author->displayName())->toBe('Card Owner')
        ->and($overview->author->handle)->toBe('card_owner')
        ->and($overview->isPublic())->toBeTrue()
        ->and($overview->posts)->toBe(2)
        ->and($overview->following)->toBe(1)
        ->and($overview->followers)->toBe(1);
});

it('suggests active public profiles the member neither follows nor has blocked', function () {
    $member = socialMember();
    $stranger = socialMember(['handle' => 'stranger'], ['name' => 'Sam Stranger']);
    $followed = socialMember(['handle' => 'already_followed']);
    $blocker = socialMember(['handle' => 'blocks_member']);
    socialMember(['handle' => 'private_one', 'visibility' => 'private']);
    socialMember(['handle' => 'suspended_one', 'lifecycle_state' => 'suspended']);
    socialFollow($member, $followed);
    Block::query()->create(['id' => (string) Str::uuid(), 'source_profile_id' => $blocker->getKey(), 'target_profile_id' => $member->getKey()]);

    $suggested = app(HomeSidebar::class)->suggestions($member, 10);

    expect(array_map(fn ($author) => $author->handle, $suggested))->toBe(['stranger'])
        ->and($suggested[0]->displayName())->toBe('Sam Stranger')
        ->and($suggested[0]->profileId)->toBe((string) $stranger->getKey());
});

it('shows the profile card and suggestions beside the timeline', function () {
    $member = socialMember(['handle' => 'home_owner'], ['name' => 'Home Owner', 'onboarding_completed_at' => now()]);
    socialMember(['handle' => 'someone_new'], ['name' => 'Someone New']);

    $this->actingAs(socialUser($member))
        ->get(Home::getUrl(panel: 'app'))
        ->assertOk()
        ->assertSeeText('Home Owner')
        ->assertSeeText('@home_owner')
        ->assertSeeText('People you may know')
        ->assertSeeText('Someone New')
        ->assertSeeText('Your space');
});
