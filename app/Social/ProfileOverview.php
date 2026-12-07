<?php

declare(strict_types=1);

namespace App\Social;

/**
 * The viewer's own profile as the Home page's profile card shows it.
 */
final readonly class ProfileOverview
{
    public function __construct(
        public Author $author,
        public string $visibility,
        public int $posts,
        public int $following,
        public int $followers,
    ) {}

    public function isPublic(): bool
    {
        return $this->visibility === 'public';
    }
}
