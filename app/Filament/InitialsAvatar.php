<?php

declare(strict_types=1);

namespace App\Filament;

use App\Social\Author;
use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * The members' panel avatar: the same blue disc with white initials that the
 * timeline draws, as an inline SVG.
 *
 * Filament's default sends every member's name to ui-avatars.com and paints
 * it on the panel's darkest grey, which stood out as a black circle in the
 * top bar. This keeps the name on the server and the colour on brand.
 */
final class InitialsAvatar implements AvatarProvider
{
    /** The ends of the avatar gradient: Tailwind blue-400 to blue-700, as `.sn-avatar` uses. */
    private const string FROM = '#60a5fa';

    private const string TO = '#1d4ed8';

    public function get(Model|Authenticatable $record): string
    {
        $name = Filament::getNameForDefaultAvatar($record);
        $initials = htmlspecialchars((new Author('', '', $name))->initials(), ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">'
            .'<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">'
            .'<stop offset="0" stop-color="'.self::FROM.'"/><stop offset="1" stop-color="'.self::TO.'"/>'
            .'</linearGradient></defs>'
            .'<rect width="64" height="64" fill="url(#g)"/>'
            .'<text x="32" y="32" dy=".35em" text-anchor="middle" fill="#fff" font-family="Segoe UI, Helvetica, Arial, sans-serif" font-size="25" font-weight="600">'
            .$initials.'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
