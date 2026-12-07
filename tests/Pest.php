<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)->in('Unit');

// The runtime-selection rule reads config('modules.*'), which needs a booted container.
pest()->extend(TestCase::class)->in('Architecture');

/**
 * A member with a social profile, for tests of the host's social loop.
 *
 * @param  array<string, mixed>  $profile  profile attributes to override
 * @param  array<string, mixed>  $user  user attributes to override
 */
function socialMember(array $profile = [], array $user = []): Profile
{
    config()->set('social-network-profiles.user_model', User::class);
    $member = User::factory()->create($user);

    return Profile::query()->create(array_merge([
        'id' => (string) Str::uuid(),
        'user_id' => $member->getKey(),
        'handle' => 'member_'.$member->getKey(),
        'visibility' => 'public',
        'lifecycle_state' => 'active',
    ], $profile));
}

function socialUser(Profile $profile): User
{
    return User::query()->findOrFail($profile->user_id);
}

function socialFollow(Profile $follower, Profile $followed, string $status = 'accepted'): Relationship
{
    return Relationship::query()->create([
        'id' => (string) Str::uuid(),
        'source_profile_id' => $follower->getKey(),
        'target_profile_id' => $followed->getKey(),
        'relationship_type' => 'follow',
        'status' => $status,
    ]);
}
