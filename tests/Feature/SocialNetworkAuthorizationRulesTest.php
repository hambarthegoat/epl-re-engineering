<?php

use App\Actions\Social\PublishPost;
use App\Authorization\ProfileLifecycleGuard;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Moderation\Actions\DecideReport;
use Liberu\SocialNetwork\Moderation\Models\ModerationReport;
use Liberu\SocialNetwork\Profiles\Actions\UpdateLifecycleState;
use Liberu\SocialNetwork\Profiles\Actions\UpdateProfile;
use Liberu\SocialNetwork\Profiles\Actions\UpdateVerificationStatus;
use Liberu\SocialNetwork\Publishing\Actions\DeletePublication;
use Liberu\SocialNetwork\Publishing\Models\Publication;

/*
 * The gate used to answer every social ability itself, so the modules' own
 * rules never ran. These pin the behaviour the re-engineering restored,
 * end to end through the modules' actions.
 */

it('no longer lets a member delete another author\'s publication through their own profile', function () {
    $author = socialMember();
    $intruder = socialMember();
    $this->actingAs(socialUser($author));
    $post = app(PublishPost::class)->handle($author, 'Mine to keep');

    $this->actingAs(socialUser($intruder));

    expect(fn () => app(DeletePublication::class)->handle($intruder, $post))->toThrow(AuthorizationException::class)
        ->and(Publication::query()->find($post->getKey()))->not->toBeNull();
});

it('still lets an author delete their own publication', function () {
    $author = socialMember();
    $this->actingAs(socialUser($author));
    $post = app(PublishPost::class)->handle($author, 'Short-lived');

    app(DeletePublication::class)->handle($author, $post);

    expect(Publication::query()->find($post->getKey()))->toBeNull();
});

it('keeps report decisions from ordinary members', function () {
    $member = socialMember();
    $this->actingAs(socialUser($member));
    $report = ModerationReport::query()->create([
        'id' => (string) Str::uuid(),
        'reporter_profile_id' => $member->getKey(),
        'target_type' => 'publication',
        'target_id' => (string) Str::uuid(),
        'reason' => 'spam',
        'state' => 'open',
    ]);

    expect(fn () => app(DecideReport::class)->handle($member, $report, 'dismiss'))->toThrow(AuthorizationException::class)
        ->and($report->refresh()->state)->toBe('open');
});

it('keeps members from verifying their own profile', function () {
    $member = socialMember();
    $this->actingAs(socialUser($member));

    expect(fn () => app(UpdateVerificationStatus::class)->handle($member, 'verified'))->toThrow(AuthorizationException::class)
        ->and($member->refresh()->verification_status)->not->toBe('verified');
});

it('stops a suspended member from posting', function () {
    $member = socialMember(['lifecycle_state' => 'suspended']);
    $this->actingAs(socialUser($member));

    expect(fn () => app(PublishPost::class)->handle($member, 'Still here?'))->toThrow(AuthorizationException::class)
        ->and(Publication::query()->count())->toBe(0);
});

it('stops a suspended member from lifting their own suspension', function () {
    $member = socialMember(['lifecycle_state' => 'suspended']);
    $this->actingAs(socialUser($member));

    expect(fn () => app(UpdateProfile::class)->handle($member, ['lifecycle_state' => 'active']))->toThrow(AuthorizationException::class)
        ->and(fn () => app(UpdateLifecycleState::class)->handle($member, 'active'))->toThrow(AuthorizationException::class)
        ->and($member->refresh()->lifecycle_state)->toBe('suspended');
});

it('refuses an active member who changes their own lifecycle state through the profile editor', function () {
    $member = socialMember();
    $this->actingAs(socialUser($member));

    expect(fn () => app(UpdateProfile::class)->handle($member, ['lifecycle_state' => 'deleted']))
        ->toThrow(AuthorizationException::class, 'Only an administrator');

    $member->refresh();
    app(UpdateProfile::class)->handle($member, ['bio' => 'Editing the rest still works', 'lifecycle_state' => 'active']);

    expect($member->refresh()->bio)->toBe('Editing the rest still works');
});

it('lets an administrator change a lifecycle state, and the system without a user', function () {
    config()->set('app.admin_emails', ['moderator@example.test']);
    $admin = socialMember(user: ['email' => 'moderator@example.test']);
    $member = socialMember();

    $this->actingAs(socialUser($admin));
    app(UpdateLifecycleState::class)->handle($member, 'suspended');
    expect($member->refresh()->lifecycle_state)->toBe('suspended');

    auth()->logout();
    $member->forceFill(['lifecycle_state' => 'active'])->save();
    expect($member->refresh()->lifecycle_state)->toBe('active');
});

it('ignores profile updates that leave the lifecycle state alone', function () {
    $member = socialMember();
    $this->actingAs(socialUser($member));
    $member->bio = 'Unrelated change';

    app(ProfileLifecycleGuard::class)($member);

    expect($member->isDirty('lifecycle_state'))->toBeFalse();
});
