<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Actions\Social\FollowProfile;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * A Follow button for one suggested profile, used beside the Home timeline
 * and on the Suggestions page.
 *
 * Following announces `profile-followed`, so the page around it can refresh
 * its counts and drop the profile from its suggestions.
 */
final class FollowButton extends Component
{
    public const string FOLLOWED_EVENT = 'profile-followed';

    #[Locked]
    public string $profileId;

    public bool $following = false;

    public function follow(FollowProfile $follow, GetProfile $profiles): void
    {
        $target = Profile::query()->find($this->profileId);

        try {
            if (! $target instanceof Profile) {
                throw new AuthorizationException();
            }

            $follow->handle($profiles->forUser(auth()->id() ?? abort(403)), $target);
        } catch (AuthorizationException|InvalidArgumentException) {
            Notification::make()->danger()->title(__('You cannot follow this profile.'))->send();

            return;
        }

        $this->following = true;
        Notification::make()->success()->title(__('You are now following @:handle', ['handle' => $target->getAttribute('handle')]))->send();
        $this->dispatch(self::FOLLOWED_EVENT, profileId: $this->profileId);
    }

    public function render(): View
    {
        return view('livewire.follow-button');
    }
}
