<?php

use App\Models\User;
use Liberu\Foundation\Organizations\Models\Team;

/*
 * Completes the landing matrix: LoginLandingRedirectTest covers the super
 * admin and the unfinished account; this covers a finished account and a guest.
 */

it('sends a user who finished onboarding to the app dashboard', function () {
    $user = User::factory()->create(['onboarding_completed_at' => now()]);
    $team = Team::factory()->create(['user_id' => $user->id]);
    $user->forceFill(['current_team_id' => $team->id])->save();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('filament.app.pages.dashboard'));
});

it('sends a guest to the login page', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});
