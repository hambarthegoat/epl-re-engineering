<?php

declare(strict_types=1);

namespace App\Social;

use Carbon\CarbonInterface;

/**
 * A comment on a publication as one viewer sees it.
 */
final readonly class TimelineComment
{
    public function __construct(
        public string $id,
        public Author $author,
        public string $body,
        public CarbonInterface $postedAt,
    ) {}
}
