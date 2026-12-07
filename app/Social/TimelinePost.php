<?php

declare(strict_types=1);

namespace App\Social;

use Carbon\CarbonInterface;

/**
 * A publication as one viewer sees it in a timeline.
 */
final readonly class TimelinePost
{
    public function __construct(
        public string $id,
        public Author $author,
        public string $body,
        public string $audience,
        public CarbonInterface $publishedAt,
        public int $likes,
        public int $comments,
        public bool $likedByViewer,
        public bool $isOwn,
    ) {}
}
