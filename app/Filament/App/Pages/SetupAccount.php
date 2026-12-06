<?php

namespace App\Filament\App\Pages;

use App\Models\User;
use App\Support\OAuthProviders;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Liberu\Foundation\Organizations\Models\Team;

final class SetupAccount extends Page implements HasForms
{
    use InteractsWithForms;

    protected string $view = 'filament.app.pages.setup-account';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-sparkles';

    protected static string|\UnitEnum|null $navigationGroup = 'Account & Team';

    protected static ?string $navigationLabel = 'Get started';

    protected static ?int $navigationSort = 1;

    /** @var array<string, string> */
    public array $data = [];

    /** @var list<array{id: string, label: string, configured: bool, connected: bool}> */
    public array $providerStatus = [];

    public static function canAccess(): bool
    {
        return self::currentUser()?->ownedTeams()->exists() ?? false;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return self::canAccess() && self::currentUser()?->onboarding_completed_at === null;
    }

    public function mount(OAuthProviders $providers): void
    {
        $user = self::currentUser() ?? abort(403);
        $team = $this->ensureCurrentTeam($user);

        $this->data = [
            'name' => $user->name,
            'team_name' => (string) $team->getAttribute('name'),
            'timezone' => $user->timezone ?? config('app.timezone', 'UTC'),
        ];
        $this->providerStatus = $providers->statusFor($user);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Wizard::make([
                $this->detailsStep(),
                $this->teamStep(),
                $this->connectionsStep(),
            ])->columnSpanFull(),
        ]);
    }

    public function completeSetup(): void
    {
        $this->validate();
        $user = self::currentUser() ?? abort(403);

        DB::transaction(function () use ($user): void {
            $team = Team::query()->findOrFail($user->current_team_id);
            abort_unless($user->ownsTeam($team), 403);

            $team->update(['name' => $this->data['team_name']]);
            $user->forceFill([
                'name' => $this->data['name'],
                'timezone' => $this->data['timezone'],
                'onboarding_completed_at' => now(),
            ])->save();
        });

        Notification::make()->title('Account setup complete')->success()->send();
        $this->redirect(route('filament.app.pages.dashboard'));
    }

    private static function currentUser(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }

    /**
     * A user who registered through a path that skipped team selection has no
     * current team yet; point them at their most recent owned team.
     */
    private function ensureCurrentTeam(User $user): Team
    {
        if ($user->current_team_id === null) {
            $user->forceFill(['current_team_id' => $user->ownedTeams()->latest('teams.id')->value('teams.id')])->save();
        }

        return Team::query()->findOrFail($user->current_team_id);
    }

    private function detailsStep(): Step
    {
        return Step::make('Your details')
            ->description('Make your profile feel like you.')
            ->schema([
                TextInput::make('name')->label('Display name')->required()->maxLength(255),
                TextInput::make('timezone')->label('Timezone')->required()->rules(['timezone'])->maxLength(64)->helperText('Use an IANA timezone such as Europe/London or America/New_York.'),
            ]);
    }

    private function teamStep(): Step
    {
        return Step::make('Your team')
            ->description('Give your workspace a clear identity.')
            ->schema([
                TextInput::make('team_name')->label('Team name')->required()->maxLength(255)->helperText('You can invite teammates and change this later.'),
            ]);
    }

    private function connectionsStep(): Step
    {
        return Step::make('Connections')
            ->description('Connect optional services when you are ready.')
            ->schema([
                Section::make('OAuth and API access')
                    ->description('OAuth connections are linked to your account. Application client IDs and secrets stay in the server environment; never paste those secrets into a team setting.')
                    ->schema([
                        Placeholder::make('connection_hint')->content('You can connect a provider below or continue and do it later from Account.'),
                    ]),
            ]);
    }
}
