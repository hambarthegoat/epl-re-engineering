<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Jetstream\Http\Livewire\ApiTokenManager;
use Laravel\Jetstream\Http\Livewire\DeleteUserForm;
use Laravel\Jetstream\Http\Livewire\TeamMemberManager;
use Laravel\Jetstream\Http\Livewire\UpdatePasswordForm;
use Laravel\Jetstream\Http\Livewire\UpdateTeamNameForm;
use Liberu\Foundation\Organizations\Models\Team;
use Livewire\Livewire;

/*
 * Jetstream was configured for the Inertia stack without Inertia installed, so
 * every account page failed with `Class "Inertia\Inertia" not found`. These pin
 * the Livewire stack that replaced it: the pages render, and the forms on them
 * do what a member opens them for.
 */

function accountMember(): User
{
    $user = User::factory()->create(['password' => Hash::make('old-password-123')]);
    $team = Team::factory()->create(['user_id' => $user->id, 'name' => 'Demo Team', 'personal_team' => true]);
    $user->forceFill(['current_team_id' => $team->id])->save();

    return $user->refresh();
}

it('renders each account page for a member, with a way back to Home', function (string $route, string $heading) {
    $user = accountMember();
    $url = $route === 'teams.show' ? route($route, $user->currentTeam) : route($route);

    $this->actingAs($user)
        ->get($url)
        ->assertOk()
        ->assertSee($heading)
        ->assertSee('Back to Home')
        ->assertSee(route('filament.app.pages.home'), false)
        // Avatars are drawn locally; no member name goes out as an image request.
        ->assertDontSee('src="https://ui-avatars.com', false);
})->with([
    'profile' => ['profile.show', 'Profile Information'],
    'API tokens' => ['api-tokens.index', 'Create API Token'],
    'team settings' => ['teams.show', 'Team Name'],
]);

it('lets a member change their password', function () {
    $user = accountMember();
    $this->actingAs($user);

    Livewire::test(UpdatePasswordForm::class)
        ->set('state', [
            'current_password' => 'old-password-123',
            'password' => 'New-Password-456!',
            'password_confirmation' => 'New-Password-456!',
        ])
        ->call('updatePassword')
        ->assertHasNoErrors();

    expect(Hash::check('New-Password-456!', $user->refresh()->password))->toBeTrue();
});

it('lets a member create an API token', function () {
    $user = accountMember();
    $this->actingAs($user);

    Livewire::test(ApiTokenManager::class)
        ->set('createApiTokenForm.name', 'Demo token')
        ->call('createApiToken')
        ->assertHasNoErrors()
        ->assertSet('displayingToken', true);

    expect($user->refresh()->tokens()->pluck('name')->all())->toBe(['Demo token']);
});

it('lets a team owner rename their team', function () {
    $user = accountMember();
    $this->actingAs($user);

    Livewire::test(UpdateTeamNameForm::class, ['team' => $user->currentTeam])
        ->set('state.name', 'Renamed Team')
        ->call('updateTeamName')
        ->assertHasNoErrors();

    expect($user->currentTeam->refresh()->name)->toBe('Renamed Team');
});

it('lets a team owner invite someone to their team', function () {
    Mail::fake();
    $user = accountMember();
    $this->actingAs($user);

    Livewire::test(TeamMemberManager::class, ['team' => $user->currentTeam])
        ->set('addTeamMemberForm', ['email' => 'teammate@example.com', 'role' => 'editor'])
        ->call('addTeamMember')
        ->assertHasNoErrors();

    expect($user->currentTeam->teamInvitations()->pluck('email')->all())->toBe(['teammate@example.com']);
});

it('lets a member delete their account, and their team with it', function () {
    $user = accountMember();
    $teamId = $user->current_team_id;
    $this->actingAs($user);

    Livewire::test(DeleteUserForm::class)
        ->set('password', 'old-password-123')
        ->call('deleteUser')
        ->assertHasNoErrors();

    expect(User::query()->find($user->id))->toBeNull()
        ->and(Team::query()->find($teamId))->toBeNull();
});
