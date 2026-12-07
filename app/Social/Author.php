<?php

declare(strict_types=1);

namespace App\Social;

/**
 * Who wrote a post or comment, in the form a timeline displays.
 */
final readonly class Author
{
    public function __construct(
        public string $profileId,
        public string $handle,
        public ?string $name,
    ) {}

    public function displayName(): string
    {
        return filled($this->name) ? (string) $this->name : '@'.$this->handle;
    }

    /**
     * Up to two letters for the avatar, drawn locally so no third-party
     * avatar service learns who is on the network.
     */
    public function initials(): string
    {
        $words = preg_split('/[\s_\-.]+/u', trim($this->name ?: $this->handle), -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];
        $letters = array_map(fn (string $word): string => mb_substr($word, 0, 1), array_slice($words, 0, 2));

        return mb_strtoupper(implode('', $letters));
    }
}
