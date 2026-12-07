<?php

declare(strict_types=1);

namespace App\Social;

/**
 * Which publications a timeline draws from.
 */
enum TimelineScope: string
{
    /** The viewer's own feed: their posts and those delivered from profiles they follow. */
    case Following = 'following';

    /** Every public post on the network, newest first. */
    case Everyone = 'everyone';

    public function label(): string
    {
        return match ($this) {
            self::Following => __('Following'),
            self::Everyone => __('Everyone'),
        };
    }
}
