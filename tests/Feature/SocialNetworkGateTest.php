<?php

use App\Authorization\SocialNetworkGate;
use App\Models\User;
use Liberu\Foundation\Organizations\Models\Team;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/*
 * Direct tests for the extracted gate. SocialNetworkAuthorizationTest covers
 * the same rules through Gate::allows(); these pin the class on its own.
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

    expect((new SocialNetworkGate())($admin, 'social-network.anything', [null]))->toBeTrue();
});

it('applies profile ownership and public visibility', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $gate = new SocialNetworkGate();

    $own = new Profile(['user_id' => $owner->getKey(), 'visibility' => 'private']);
    $publicOfOther = new Profile(['user_id' => $other->getKey(), 'visibility' => 'public']);
    $privateOfOther = new Profile(['user_id' => $other->getKey(), 'visibility' => 'private']);

    expect($gate($owner, 'social-network.profiles.update', [$own]))->toBeTrue()
        ->and($gate($owner, 'social-network.profiles.view', [$publicOfOther]))->toBeTrue()
        ->and($gate($owner, 'social-network.profiles.update', [$publicOfOther]))->toBeFalse()
        ->and($gate($owner, 'social-network.profiles.view', [$privateOfOther]))->toBeFalse();
});

it('treats a scalar subject as a team id and requires membership', function () {
    $owner = User::factory()->create();
    $stranger = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->getKey()]);
    $gate = new SocialNetworkGate();

    expect($gate($owner, 'social-network.social-core.view', [$team->getKey()]))->toBeTrue()
        ->and($gate($owner, 'social-network.social-core.view', [(string) $team->getKey()]))->toBeTrue()
        ->and($gate($stranger, 'social-network.social-core.view', [$team->getKey()]))->toBeFalse()
        ->and($gate($owner, 'social-network.social-core.view', [999999]))->toBeFalse();
});

it('denies unknown subjects', function () {
    $user = User::factory()->create();

    expect((new SocialNetworkGate())($user, 'social-network.messaging.send', [new stdClass()]))->toBeFalse()
        ->and((new SocialNetworkGate())($user, 'social-network.messaging.send', []))->toBeFalse();
});
