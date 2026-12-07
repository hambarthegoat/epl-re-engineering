<?php

declare(strict_types=1);

namespace App\Filament\App\Pages;

use App\Actions\Social\PublishPost;
use App\Actions\Social\ToggleLike;
use App\Livewire\FollowButton;
use App\Social\Author;
use App\Social\HomeSidebar;
use App\Social\ProfileOverview;
use App\Social\Timeline;
use App\Social\TimelineComment;
use App\Social\TimelinePost;
use App\Social\TimelineScope;
use Closure;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Liberu\SocialNetwork\Engagement\Actions\CreateEngagement;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Actions\DeletePublication;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;

/**
 * The member's home and the app panel's root page: write a post, read the
 * timeline, like and comment, beside the member's profile card and a few
 * people to follow.
 *
 * Everything it changes goes through the social modules' own actions (and so
 * through their authorization); everything it reads comes from Timeline.
 */
final class Home extends Page
{
    protected string $view = 'filament.app.pages.home';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-home';

    protected static ?int $navigationSort = -10;

    protected static ?string $title = 'Home';

    /**
     * Links beside the timeline, by route name. A link whose module is not
     * enabled has no route and is left out.
     *
     * @var array<string, array{label: string, icon: string}>
     */
    private const array YOUR_SPACE = [
        'filament.app.pages.publications' => ['label' => 'Publications', 'icon' => 'heroicon-o-document-text'],
        'filament.app.pages.engagements' => ['label' => 'Engagements', 'icon' => 'heroicon-o-heart'],
        'filament.app.pages.relationships' => ['label' => 'Relationships', 'icon' => 'heroicon-o-users'],
        'filament.app.pages.lists' => ['label' => 'Lists', 'icon' => 'heroicon-o-queue-list'],
        'filament.app.pages.assets' => ['label' => 'Assets', 'icon' => 'heroicon-o-photo'],
    ];

    /** @var array<string, array{label: string, icon: string}> */
    private const array EXPLORE = [
        'filament.app.pages.search' => ['label' => 'Search', 'icon' => 'heroicon-o-magnifying-glass'],
        'filament.app.pages.communities' => ['label' => 'Communities', 'icon' => 'heroicon-o-user-group'],
        'filament.app.pages.events' => ['label' => 'Events', 'icon' => 'heroicon-o-calendar-days'],
        'filament.app.pages.conversations' => ['label' => 'Conversations', 'icon' => 'heroicon-o-chat-bubble-left-right'],
    ];

    #[Url]
    public string $tab = TimelineScope::Following->value;

    public string $body = '';

    public string $audience = 'public';

    public int $limit = Timeline::PAGE_SIZE;

    public ?string $openPostId = null;

    public string $comment = '';

    /** Resolved once per request; Livewire does not keep private state between requests. */
    private ?Profile $viewerProfile = null;

    /**
     * Home is the panel's root, so `/app` opens on the timeline.
     */
    public static function getRoutePath(Panel $panel): string
    {
        return '/';
    }

    /**
     * No page header: the profile card and the composer open the page, and
     * the view keeps a visually hidden heading for screen readers.
     */
    public function getHeading(): string
    {
        return '';
    }

    public function publish(PublishPost $publish): void
    {
        $this->validate([
            'body' => ['required', 'string', 'max:'.PublishPost::MAXIMUM_LENGTH],
            'audience' => ['required', Rule::in(PublishPost::AUDIENCES)],
        ]);

        $this->attempt(function () use ($publish): void {
            $publish->handle($this->viewer(), $this->body, $this->audience);
            $this->reset('body');
            Notification::make()->success()->title(__('Posted'))->send();
        });
    }

    public function toggleLike(string $publicationId, ToggleLike $toggle): void
    {
        $this->withVisiblePublication($publicationId, function (Publication $publication) use ($toggle): void {
            $toggle->handle($this->viewer(), $publication);
        });
    }

    public function toggleComments(string $publicationId): void
    {
        $this->openPostId = $this->openPostId === $publicationId ? null : $publicationId;
        $this->reset('comment');
        $this->resetValidation('comment');
    }

    public function addComment(CreateEngagement $create): void
    {
        $this->validate(['comment' => ['required', 'string', 'max:'.(int) config('social-network-engagement.comment_max_length', 10000)]]);

        $this->withVisiblePublication((string) $this->openPostId, function (Publication $publication) use ($create): void {
            $create->handle($this->viewer(), [
                'kind' => Timeline::COMMENT,
                'target_type' => Timeline::PUBLICATION,
                'target_id' => (string) $publication->getKey(),
                'body' => trim($this->comment),
            ]);
            $this->reset('comment');
        });
    }

    public function deletePost(string $publicationId, DeletePublication $delete): void
    {
        $this->withVisiblePublication($publicationId, function (Publication $publication) use ($delete, $publicationId): void {
            $delete->handle($this->viewer(), $publication);
            if ($this->openPostId === $publicationId) {
                $this->openPostId = null;
            }
            Notification::make()->success()->title(__('Post deleted'))->send();
        });
    }

    /**
     * A Follow button beside the timeline changed the counts, the suggestions
     * and what the Following tab holds, so all three are read again.
     */
    #[On(FollowButton::FOLLOWED_EVENT)]
    public function refreshAfterFollow(): void
    {
        unset($this->overview, $this->suggestions, $this->posts);
    }

    public function switchTab(string $tab): void
    {
        $this->tab = (TimelineScope::tryFrom($tab) ?? TimelineScope::Following)->value;
        $this->limit = Timeline::PAGE_SIZE;
        $this->openPostId = null;
    }

    public function loadMore(): void
    {
        $this->limit = min($this->limit + Timeline::PAGE_SIZE, Timeline::MAXIMUM_PAGE_SIZE);
    }

    public function scope(): TimelineScope
    {
        return TimelineScope::tryFrom($this->tab) ?? TimelineScope::Following;
    }

    /**
     * @return list<TimelinePost>
     */
    #[Computed]
    public function posts(): array
    {
        return app(Timeline::class)->posts($this->viewer(), $this->scope(), $this->limit);
    }

    /**
     * @return list<TimelineComment>
     */
    #[Computed]
    public function comments(): array
    {
        $publication = $this->openPostId === null ? null : app(Timeline::class)->find($this->viewer(), $this->openPostId);

        return $publication === null ? [] : app(Timeline::class)->comments($this->viewer(), $publication);
    }

    #[Computed]
    public function overview(): ProfileOverview
    {
        return app(HomeSidebar::class)->overview($this->viewer());
    }

    /**
     * @return list<Author>
     */
    #[Computed]
    public function suggestions(): array
    {
        return app(HomeSidebar::class)->suggestions($this->viewer());
    }

    /**
     * @return list<array{label: string, icon: string, url: string}>
     */
    public function yourSpaceLinks(): array
    {
        return $this->linksTo(self::YOUR_SPACE);
    }

    /**
     * @return list<array{label: string, icon: string, url: string}>
     */
    public function exploreLinks(): array
    {
        return $this->linksTo(self::EXPLORE);
    }

    /**
     * Whether a full page came back, so another one may follow.
     */
    public function hasMorePosts(int $shown): bool
    {
        return $shown >= $this->limit && $this->limit < Timeline::MAXIMUM_PAGE_SIZE;
    }

    /**
     * @param  array<string, array{label: string, icon: string}>  $links
     * @return list<array{label: string, icon: string, url: string}>
     */
    private function linksTo(array $links): array
    {
        $available = [];

        foreach ($links as $route => $link) {
            if (Route::has($route)) {
                $available[] = ['label' => __($link['label']), 'icon' => $link['icon'], 'url' => route($route)];
            }
        }

        return $available;
    }

    private function viewer(): Profile
    {
        return $this->viewerProfile ??= app(GetProfile::class)->forUser(auth()->id() ?? abort(403));
    }

    /**
     * @param  Closure(Publication): void  $change
     */
    private function withVisiblePublication(string $publicationId, Closure $change): void
    {
        $publication = app(Timeline::class)->find($this->viewer(), $publicationId);

        if ($publication === null) {
            Notification::make()->warning()->title(__('That post is no longer available.'))->send();

            return;
        }

        $this->attempt(fn () => $change($publication));
    }

    /**
     * Runs a change and reports a refusal from the social modules as a
     * notification rather than an error page.
     */
    private function attempt(Closure $change): void
    {
        try {
            $change();
        } catch (AuthorizationException) {
            Notification::make()->danger()->title(__('Your profile cannot do that right now.'))->body(__('A suspended profile can read but not post, like or comment.'))->send();
        } catch (InvalidArgumentException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();
        }
    }
}
