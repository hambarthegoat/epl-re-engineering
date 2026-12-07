<?php

use App\Authorization\SocialNetworkGate;
use App\Models\User;
use Liberu\Foundation\Organizations\Models\Team;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/*
 * Direct tests for the gate. SocialNetworkAuthorizationTest covers the same
 * rules through Gate::allows(), where a null from this hook hands the decision
 * to the ability the owning module defines.
 */

it('ignores abilities outside the social-network prefix', function () {
    $gate = new SocialNetworkGate();

    expect($gate(null, 'viewTelescope', []))->toBeNull()
        ->and($gate(User::factory()->create(), 'update', [new stdClass()]))->toBeNull();
});

it('denies every social ability to a guest', function () {
    $gate = new SocialNetworkGate();

    expect($gate(null, 'social-network.profiles.view', [new Profile(['visibility' => 'public'])]))->toBeFalse();
});

it('lets an administrator through regardless of subject', function () {
    config()->set('app.admin_emails', ['root@example.test']);
    $admin = User::factory()->create(['email' => 'root@example.test']);

    expect((new SocialNetworkGate())($admin, 'social-network.anything', [null]))->toBeTrue()
        ->and((new SocialNetworkGate())($admin, 'social-network.moderation.decide', [new Profile()]))->toBeTrue();
});

it('defers an owner to the module, grants public reads and denies acting as someone else', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $gate = new SocialNetworkGate();

    $own = new Profile(['user_id' => $owner->getKey(), 'visibility' => 'private']);
    $publicOfOther = new Profile(['user_id' => $other->getKey(), 'visibility' => 'public']);
    $privateOfOther = new Profile(['user_id' => $other->getKey(), 'visibility' => 'private']);

    expect($gate($owner, 'social-network.profiles.update', [$own]))->toBeNull()
        ->and($gate($owner, 'social-network.publishing.update', [$own, new stdClass()]))->toBeNull()
        ->and($gate($owner, 'social-network.profiles.view', [$publicOfOther]))->toBeTrue()
        ->and($gate($owner, 'social-network.profiles.update', [$publicOfOther]))->toBeFalse()
        ->and($gate($owner, 'social-network.profiles.view', [$privateOfOther]))->toBeFalse();
});

it('keeps moderation, verification and lifecycle changes from profile owners', function (string $ability) {
    $owner = User::factory()->create();
    $own = new Profile(['user_id' => $owner->getKey(), 'lifecycle_state' => 'active']);

    expect((new SocialNetworkGate())($owner, $ability, [$own]))->toBeFalse();
})->with([
    'social-network.moderation.decide',
    'social-network.profiles.verify',
    'social-network.profiles.lifecycle',
]);

it('lets an inactive profile read but not act', function (string $state) {
    $owner = User::factory()->create();
    $profile = new Profile(['user_id' => $owner->getKey(), 'lifecycle_state' => $state]);
    $gate = new SocialNetworkGate();

    expect($gate($owner, 'social-network.publishing.create', [$profile]))->toBeFalse()
        ->and($gate($owner, 'social-network.engagement.create', [$profile]))->toBeFalse()
        ->and($gate($owner, 'social-network.profiles.update', [$profile]))->toBeFalse()
        ->and($gate($owner, 'social-network.feed.view', [$profile]))->toBeNull()
        ->and($gate($owner, 'social-network.discovery.search', [$profile]))->toBeNull()
        ->and($gate($owner, 'social-network.social-graph.list', [$profile]))->toBeNull();
})->with(['suspended', 'deleted']);

it('decides a media update for the owner when the module passes no asset', function () {
    // The media module authorizes an update with the owner alone while its own rule
    // also takes the asset, so deferring would end in an ArgumentCountError.
    $owner = User::factory()->create();
    $gate = new SocialNetworkGate();
    $active = new Profile(['user_id' => $owner->getKey(), 'lifecycle_state' => 'active']);
    $suspended = new Profile(['user_id' => $owner->getKey(), 'lifecycle_state' => 'suspended']);
    $ofSomeoneElse = new Profile(['user_id' => User::factory()->create()->getKey()]);

    expect($gate($owner, 'social-network.media.update', [$active]))->toBeTrue()
        ->and($gate($owner, 'social-network.media.update', [$active, new stdClass()]))->toBeNull()
        ->and($gate($owner, 'social-network.media.update', [$suspended]))->toBeFalse()
        ->and($gate($owner, 'social-network.media.update', [$ofSomeoneElse]))->toBeFalse();
});

it('treats an integer or all-digit subject as a team id and requires membership', function () {
    $owner = User::factory()->create();
    $stranger = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->getKey()]);
    $gate = new SocialNetworkGate();

    expect($gate($owner, 'social-network.social-core.view', [$team->getKey()]))->toBeTrue()
        ->and($gate($owner, 'social-network.social-core.view', [(string) $team->getKey()]))->toBeTrue()
        ->and($gate($stranger, 'social-network.social-core.view', [$team->getKey()]))->toBeFalse()
        ->and($gate($owner, 'social-network.social-core.view', [999999]))->toBeFalse()
        ->and($gate(new stdClass(), 'social-network.social-core.view', [$team->getKey()]))->toBeFalse();
});

it('leaves a word subject, such as a metric name, to the module', function () {
    $user = User::factory()->create();

    expect((new SocialNetworkGate())($user, 'social-network.analytics.view', ['growth']))->toBeNull();
});

it('denies unknown subjects', function () {
    $user = User::factory()->create();

    expect((new SocialNetworkGate())($user, 'social-network.messaging.send', [new stdClass()]))->toBeFalse()
        ->and((new SocialNetworkGate())($user, 'social-network.messaging.send', []))->toBeFalse()
        ->and((new SocialNetworkGate())($user, 'social-network.messaging.send', ['']))->toBeFalse();
});
