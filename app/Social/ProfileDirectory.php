<?php

declare(strict_types=1);

namespace App\Social;

use App\Models\User;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * Turns profile ids into what a page shows for them: a handle, or a whole
 * author with the member's name.
 *
 * Several module pages list rows that only carry a profile id (a relationship
 * target, a blocked profile, a suggestion). The host's overrides of those
 * views resolve all of a page's ids at once through here instead of showing
 * raw UUIDs.
 */
final class ProfileDirectory
{
    /**
     * @param  iterable<mixed>  $profileIds
     * @return array<string, string> handle by profile id; unknown ids are absent
     */
    public function handles(iterable $profileIds): array
    {
        $ids = $this->uuids($profileIds);

        if ($ids === []) {
            return [];
        }

        return Profile::query()
            ->whereKey($ids)
            ->pluck('handle', 'id')
            ->mapWithKeys(fn (mixed $handle, mixed $id): array => [(string) $id => (string) $handle])
            ->all();
    }

    /**
     * Each profile as an author, with the name of the member behind it, in
     * two queries whatever the number of ids.
     *
     * @param  iterable<mixed>  $profileIds
     * @return array<string, Author> author by profile id; unknown ids are absent
     */
    public function authors(iterable $profileIds): array
    {
        $ids = $this->uuids($profileIds);

        if ($ids === []) {
            return [];
        }

        $profiles = Profile::query()->whereKey($ids)->get(['id', 'handle', 'user_id']);
        $names = User::query()
            ->whereKey($profiles->pluck('user_id')->filter()->unique()->values()->all())
            ->pluck('name', 'id')
            ->mapWithKeys(fn (mixed $name, mixed $id): array => [(string) $id => (string) $name])
            ->all();

        $authors = [];

        foreach ($profiles as $profile) {
            $id = (string) $profile->getKey();
            $authors[$id] = new Author(
                profileId: $id,
                handle: (string) $profile->getAttribute('handle'),
                name: $names[(string) $profile->getAttribute('user_id')] ?? null,
            );
        }

        return $authors;
    }

    /**
     * How a profile reference reads on screen: its handle when known, otherwise a short id.
     *
     * @param  array<string, string>  $handles
     */
    public static function label(array $handles, mixed $profileId): string
    {
        $id = (string) $profileId;

        return isset($handles[$id]) ? '@'.$handles[$id] : __('Profile :id', ['id' => Str::limit($id, 8, '')]);
    }

    /**
     * @param  iterable<mixed>  $profileIds
     * @return list<string> the distinct UUIDs among them
     */
    private function uuids(iterable $profileIds): array
    {
        $ids = [];

        foreach ($profileIds as $id) {
            if (is_string($id) && Str::isUuid($id)) {
                $ids[$id] = true;
            }
        }

        return array_keys($ids);
    }
}
