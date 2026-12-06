<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Liberu\Foundation\Identity\Contracts\InvitationValidator;
use Liberu\Foundation\Identity\Contracts\RegistrationPolicy;
use Liberu\Foundation\Identity\Events\IdentityEvent;
use Liberu\Foundation\Identity\Support\IdentifierNormalizer;
use Liberu\Foundation\JetstreamBridge\Actions\Fortify\PasswordValidationRules;

final class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    public function __construct(
        private readonly RegistrationPolicy $registration,
        private readonly InvitationValidator $invitations,
        private readonly IdentifierNormalizer $normalizer,
    ) {}

    /**
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        $input['email'] = $this->normalizer->email($input['email'] ?? '');

        if (! $this->registrationIsOpenFor($input)) {
            throw ValidationException::withMessages(['email' => [__('Registration is not available for this request.')]]);
        }

        $this->validate($input);

        $user = DB::transaction(fn (): User => $this->createUserWithPersonalTeam($input));

        event(new IdentityEvent('identity.registered', $user->getAuthIdentifier()));

        return $user;
    }

    /**
     * Self-registration must be enabled, and when an invitation is required
     * the token must match the (normalised) email address.
     *
     * @param  array<string, string>  $input
     */
    private function registrationIsOpenFor(array $input): bool
    {
        if (! $this->registration->permitsSelfRegistration()) {
            return false;
        }

        if (! $this->registration->requiresInvitation()) {
            return true;
        }

        return $this->invitations->valid($input['email'], $input['invitation_token'] ?? null);
    }

    /**
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    private function validate(array $input): void
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique($this->userModel())],
            'password' => $this->passwordRules(),
        ])->validate();
    }

    /**
     * @param  array<string, string>  $input
     */
    private function createUserWithPersonalTeam(array $input): User
    {
        $userModel = $this->userModel();

        /** @var User $user */
        $user = $userModel::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
        ]);

        $team = $user->ownedTeams()->create([
            'name' => $user->name."'s Team",
            'personal_team' => true,
        ]);

        $user->forceFill(['current_team_id' => $team->getKey()])->save();

        return $user;
    }

    /** @return class-string<User> */
    private function userModel(): string
    {
        return config('auth.providers.users.model');
    }
}
