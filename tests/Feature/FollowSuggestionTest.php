<?php

use App\Filament\App\Pages\Home;
use App\Livewire\FollowButton;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\SocialGraph\Filament\Pages\Suggestions;
use Liberu\SocialNetwork\SocialGraph\Models\Block;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;
use Livewire\Livewire;

/*
 * Following someone from the profiles the members' panel suggests: the
 * button beside each suggestion, what it refuses, and the pages around it.
 */

function followsBetween(Profile $follower, Profile $target): int
{
    return Relationship::query()
        ->where('source_profile_id', $follower->getKey())
        ->where('target_profile_id', $target->getKey())
        ->where('relationship_type', 'follow')
        ->count();
}

it('follows a suggested profile and tells the page around it', function () {
    $member = socialMember();
    $target = socialMember(['handle' => 'worth_following']);
    $this->actingAs(socialUser($member));

    Livewire::test(FollowButton::class, ['profileId' => (string) $target->getKey()])
        ->assertSeeText('Follow')
        ->call('follow')
        ->assertSet('following', true)
        ->assertSeeText('Following')
        ->assertDispatched(FollowButton::FOLLOWED_EVENT, profileId: (string) $target->getKey())
        ->assertNotified('You are now following @worth_following');

    $follow = Relationship::query()->where('source_profile_id', $member->getKey())->sole();

    expect((string) $follow->target_profile_id)->toBe((string) $target->getKey())
        ->and($follow->relationship_type)->toBe('follow')
        ->and($follow->status)->toBe('accepted');
});

it('refuses to follow a profile the panel would not suggest', function (string $case) {
    $member = socialMember();
    $target = match ($case) {
        'private' => socialMember(['visibility' => 'private']),
        'suspended' => socialMember(['lifecycle_state' => 'suspended']),
        default => socialMember(),
    };

    if ($case === 'blocked by them') {
        Block::query()->create(['id' => (string) Str::uuid(), 'source_profile_id' => $target->getKey(), 'target_profile_id' => $member->getKey()]);
    }

    if ($case === 'blocked by the member') {
        Block::query()->create(['id' => (string) Str::uuid(), 'source_profile_id' => $member->getKey(), 'target_profile_id' => $target->getKey()]);
    }

    $profileId = $case === 'themselves' ? (string) $member->getKey() : (string) $target->getKey();
    $this->actingAs(socialUser($member));

    Livewire::test(FollowButton::class, ['profileId' => $profileId])
        ->call('follow')
        ->assertSet('following', false)
        ->assertNotDispatched(FollowButton::FOLLOWED_EVENT)
        ->assertNotified('You cannot follow this profile.');

    expect(Relationship::query()->where('source_profile_id', $member->getKey())->count())->toBe(0);
})->with(['private', 'suspended', 'blocked by them', 'blocked by the member', 'themselves']);

it('refuses to follow a profile that does not exist', function () {
    $member = socialMember();
    $this->actingAs(socialUser($member));

    Livewire::test(FollowButton::class, ['profileId' => (string) Str::uuid()])
        ->call('follow')
        ->assertSet('following', false)
        ->assertNotified('You cannot follow this profile.');

    expect(Relationship::query()->count())->toBe(0);
});

it('does not let a suspended member follow anyone', function () {
    $member = socialMember(['lifecycle_state' => 'suspended']);
    $target = socialMember();
    $this->actingAs(socialUser($member));

    Livewire::test(FollowButton::class, ['profileId' => (string) $target->getKey()])
        ->call('follow')
        ->assertSet('following', false);

    expect(followsBetween($member, $target))->toBe(0);
});

it('refreshes the profile card and suggestions on Home once someone is followed', function () {
    $member = socialMember(['handle' => 'home_viewer'], ['onboarding_completed_at' => now()]);
    $target = socialMember(['handle' => 'new_friend'], ['name' => 'New Friend']);
    $this->actingAs(socialUser($member));

    $home = Livewire::test(Home::class)
        ->assertSeeText('New Friend')
        ->assertSeeLivewire(FollowButton::class);

    socialFollow($member, $target);

    $home->dispatch(FollowButton::FOLLOWED_EVENT, profileId: (string) $target->getKey())
        ->assertDontSeeText('New Friend');

    expect($home->instance()->overview->following)->toBe(1);
});

it('lists suggestions by name, each with a Follow button', function () {
    $member = socialMember();
    socialMember(['handle' => 'named_person'], ['name' => 'Named Person']);
    $this->actingAs(socialUser($member));

    Livewire::test(Suggestions::class)
        ->assertSeeText('Named Person')
        ->assertSeeText('@named_person')
        ->assertSeeLivewire(FollowButton::class);
});
