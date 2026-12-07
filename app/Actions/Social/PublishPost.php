<?php

declare(strict_types=1);

namespace App\Actions\Social;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Actions\CreatePublication;
use Liberu\SocialNetwork\Publishing\Actions\PublishPublication;
use Liberu\SocialNetwork\Publishing\Models\Publication;

/**
 * Writes a short post and publishes it in one step.
 *
 * The publishing module separates drafting from publishing; a timeline post
 * needs both, atomically, so a failure to publish never leaves a stray draft.
 * Publishing raises PublicationPublished after the commit, which is what
 * delivers the post to its readers' feeds.
 */
final readonly class PublishPost
{
    public const int MAXIMUM_LENGTH = 2000;

    /** @var list<string> */
    public const array AUDIENCES = ['public', 'followers', 'private'];

    public function __construct(private CreatePublication $create, private PublishPublication $publish) {}

    public function handle(Profile $author, string $body, string $audience = 'public'): Publication
    {
        $body = trim($body);

        if ($body === '') {
            throw new InvalidArgumentException(__('Write something before posting.'));
        }

        if (mb_strlen($body) > self::MAXIMUM_LENGTH) {
            throw new InvalidArgumentException(__('Posts are limited to :count characters.', ['count' => self::MAXIMUM_LENGTH]));
        }

        if (! in_array($audience, self::AUDIENCES, true)) {
            throw new InvalidArgumentException(__('Choose who can see this post.'));
        }

        return DB::transaction(fn (): Publication => $this->publish->handle(
            $author,
            $this->create->handle($author, ['kind' => 'post', 'audience' => $audience, 'body' => $body]),
        ));
    }
}
