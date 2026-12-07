<?php

use App\Actions\Social\PublishPost;
use App\Models\User;
use Illuminate\Support\Str;
use Liberu\Foundation\Organizations\Models\Team;
use Liberu\SocialNetwork\Engagement\Actions\CreateEngagement;
use Liberu\SocialNetwork\Moderation\Models\ModerationReport;
use Liberu\SocialNetwork\SocialGraph\Models\Block;

/*
 * Smoke test: every page a member reaches from the /app navigation renders,
 * including the social module pages whose views the host overrides.
 */

function appPanelMember(): User
{
    config()->set('social-network-profiles.user_model', User::class);
    $user = User::factory()->create(['onboarding_completed_at' => now()]);
    $team = Team::factory()->create(['user_id' => $user->getKey()]);
    $user->forceFill(['current_team_id' => $team->getKey()])->save();

    return $user;
}

it('renders every member page of the app panel', function (string $path) {
    $this->actingAs(appPanelMember())
        ->get(rtrim('/app/'.$path, '/'))
        ->assertOk();
})->with([
    '',
    'publications',
    'engagements',
    'notifications',
    'relationships',
    'blocks',
    'lists',
    'suggestions',
    'communities',
    'events',
    'conversations',
    'assets',
    'reports',
    'search',
    'dashboard',
    'edit-profile',
    'social-core-settings',
    'account-security',
]);

it('no longer serves the feed module page that listed every profile\'s feed', function () {
    $this->actingAs(appPanelMember())
        ->get('/app/entries')
        ->assertNotFound();
});

it('shows handles instead of profile ids in the relationship and block lists', function () {
    $member = socialMember(['handle' => 'the_member']);
    $followed = socialMember(['handle' => 'followed_one']);
    $blocked = socialMember(['handle' => 'blocked_one']);
    socialFollow($member, $followed);
    Block::query()->create(['id' => (string) Str::uuid(), 'source_profile_id' => $member->getKey(), 'target_profile_id' => $blocked->getKey()]);

    $this->actingAs(socialUser($member));

    $this->get('/app/relationships')->assertOk()->assertSeeText('@followed_one')->assertDontSeeText((string) $followed->getKey());
    $this->get('/app/blocks')->assertOk()->assertSeeText('@blocked_one')->assertDontSeeText((string) $blocked->getKey());
});

it('lists the member\'s own publications and activity', function () {
    $member = socialMember();
    $this->actingAs(socialUser($member));
    $post = app(PublishPost::class)->handle($member, 'A post worth listing');
    app(CreateEngagement::class)->handle($member, ['kind' => 'comment', 'target_type' => 'publication', 'target_id' => $post->getKey(), 'body' => 'Replying to myself']);

    $this->get('/app/publications')->assertOk()->assertSee('A post worth listing')->assertSee('Published');
    $this->get('/app/engagements')->assertOk()->assertSee('You commented: &quot;Replying to myself&quot;', false);
});

it('explains the moderation queue to members and shows it to administrators', function () {
    $member = socialMember();
    ModerationReport::query()->create([
        'id' => (string) Str::uuid(),
        'reporter_profile_id' => $member->getKey(),
        'target_type' => 'publication',
        'target_id' => (string) Str::uuid(),
        'reason' => 'spam',
        'state' => 'open',
    ]);

    $this->actingAs(socialUser($member))
        ->get('/app/reports')
        ->assertOk()
        ->assertSee('Moderation is for administrators')
        ->assertDontSee('Moderation queue');

    config()->set('app.admin_emails', ['moderator@example.test']);
    $this->actingAs(User::factory()->create(['email' => 'moderator@example.test']))
        ->get('/app/reports')
        ->assertOk()
        ->assertSee('Moderation queue')
        ->assertSee('Spam');
});
