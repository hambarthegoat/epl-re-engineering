<?php

namespace Database\Seeders;

use App\Models\User;
use BezhanSalleh\FilamentShield\Support\Utils;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Liberu\Foundation\Organizations\Models\Team;
use Liberu\Foundation\RolesPermissions\Models\Role;

class UserSeeder extends Seeder
{
    private const string ADMIN_EMAIL = 'admin@example.com';

    private const string PLACEHOLDER_OWNER_EMAIL = 'owner@example.com';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminPassword = (string) (config('app.seed_admin_password') ?: Str::random(64));

        $admin = $this->adminUser($adminPassword);
        $team = Team::firstOrFail();

        $this->transferTeamOwnership($team, $admin);
        $this->assignSuperAdminRole($admin, $team);
        $this->reportGeneratedPassword($admin, $adminPassword);
    }

    private function adminUser(string $password): User
    {
        return User::firstOrCreate(
            ['email' => self::ADMIN_EMAIL],
            [
                'name' => 'Admin User',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ],
        );
    }

    /**
     * TeamSeeder runs first and may have created a throwaway owner to satisfy
     * the team's user_id. Hand ownership to the admin and drop that placeholder.
     */
    private function transferTeamOwnership(Team $team, User $admin): void
    {
        $placeholderOwnerId = $team->user_id;

        $team->forceFill(['user_id' => $admin->id])->save();
        $admin->teams()->syncWithoutDetaching([$team->id]);
        $admin->forceFill(['current_team_id' => $team->id])->save();

        if ($placeholderOwnerId !== null && $placeholderOwnerId !== $admin->id) {
            User::where('id', $placeholderOwnerId)
                ->where('email', self::PLACEHOLDER_OWNER_EMAIL)
                ->whereDoesntHave('ownedTeams')
                ->delete();
        }
    }

    /**
     * Roles are team-scoped, so the assignment runs in the team's permission context.
     */
    private function assignSuperAdminRole(User $admin, Team $team): void
    {
        if (Utils::isTenancyEnabled()) {
            setPermissionsTeamId($team->id);
        }

        $admin->assignRole(Role::where('name', 'super_admin')->firstOrFail());
    }

    /**
     * A generated password is only ever shown once, locally, for a freshly created admin.
     */
    private function reportGeneratedPassword(User $admin, string $password): void
    {
        if (app()->environment('local') && $admin->wasRecentlyCreated && blank(config('app.seed_admin_password'))) {
            $this->command?->info("Admin password: {$password}");
        }
    }
}
