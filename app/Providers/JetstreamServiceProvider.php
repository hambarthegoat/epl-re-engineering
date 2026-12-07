<?php

namespace App\Providers;

use App\Actions\Jetstream\AddTeamMember;
use App\Actions\Jetstream\CreateTeam;
use App\Actions\Jetstream\DeleteTeam;
use App\Actions\Jetstream\InviteTeamMember;
use App\Actions\Jetstream\RemoveTeamMember;
use App\Actions\Jetstream\UpdateTeamName;
use Illuminate\Support\ServiceProvider;
use Laravel\Jetstream\Jetstream;
use Liberu\Foundation\JetstreamBridge\Actions\Jetstream\DeleteUser;

/**
 * Binds the actions behind Jetstream's account pages. The jetstream-bridge
 * module registers the Fortify ones (profile, password) but none of these, so
 * every team form and account deletion failed with "Target ... is not
 * instantiable" once the pages rendered. Account deletion uses the bridge's
 * own DeleteUser, which also removes the user's teams.
 */
final class JetstreamServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->configurePermissions();

        Jetstream::createTeamsUsing(CreateTeam::class);
        Jetstream::updateTeamNamesUsing(UpdateTeamName::class);
        Jetstream::addTeamMembersUsing(AddTeamMember::class);
        Jetstream::inviteTeamMembersUsing(InviteTeamMember::class);
        Jetstream::removeTeamMembersUsing(RemoveTeamMember::class);
        Jetstream::deleteTeamsUsing(DeleteTeam::class);
        Jetstream::deleteUsersUsing(DeleteUser::class);
    }

    /**
     * The team roles and API token permissions the account pages offer.
     */
    private function configurePermissions(): void
    {
        Jetstream::defaultApiTokenPermissions(['read']);

        Jetstream::permissions(['create', 'read', 'update', 'delete']);

        Jetstream::role('admin', 'Administrator', ['create', 'read', 'update', 'delete'])
            ->description('Administrator users can perform any action.');

        Jetstream::role('editor', 'Editor', ['read', 'create', 'update'])
            ->description('Editor users have the ability to read, create, and update.');
    }
}
