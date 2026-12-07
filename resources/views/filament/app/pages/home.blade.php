<x-filament-panels::page>
    @php
        $posts = $this->posts;
        $overview = $this->overview;
        $suggestions = $this->suggestions;
        $audiences = [
            'public' => ['label' => __('Everyone'), 'icon' => 'heroicon-m-globe-alt'],
            'followers' => ['label' => __('Followers'), 'icon' => 'heroicon-m-user-group'],
            'private' => ['label' => __('Only me'), 'icon' => 'heroicon-m-lock-closed'],
        ];
    @endphp

    <h1 class="sr-only">{{ __('Home') }}</h1>

    <div class="sn-home">
        {{-- Left: who the viewer is and their own corners of the network --}}
        <aside class="sn-home-side" aria-label="{{ __('Your profile') }}">
            <x-social.profile-card :overview="$overview" />
            <x-social.link-list :heading="__('Your space')" :links="$this->yourSpaceLinks()" />
        </aside>

        {{-- Centre: write, then read --}}
        <div class="grid min-w-0 gap-5">
            <section class="sn-card p-4 sm:p-5" aria-labelledby="composer-heading">
                <h2 id="composer-heading" class="sr-only">{{ __('Write a post') }}</h2>

                <form wire:submit="publish">
                    <div class="flex items-start gap-3">
                        <x-social.avatar :author="$overview->author" />
                        <div class="min-w-0 flex-1">
                            <label for="composer-body" class="sr-only">{{ __('What is on your mind?') }}</label>
                            <textarea
                                id="composer-body"
                                wire:model="body"
                                rows="3"
                                maxlength="{{ \App\Actions\Social\PublishPost::MAXIMUM_LENGTH }}"
                                placeholder="{{ __('What is on your mind?') }}"
                                class="sn-composer-input"
                            ></textarea>
                            @error('body')
                                <p class="mt-1 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="sn-composer-bar">
                        <div class="flex items-center gap-2">
                            <label for="composer-audience" class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('Visible to') }}</label>
                            <x-filament::input.wrapper class="w-36">
                                <x-filament::input.select id="composer-audience" wire:model="audience">
                                    @foreach ($audiences as $value => $audience)
                                        <option value="{{ $value }}">{{ $audience['label'] }}</option>
                                    @endforeach
                                </x-filament::input.select>
                            </x-filament::input.wrapper>
                        </div>

                        <div class="ms-auto flex items-center gap-3">
                            <span class="text-xs tabular-nums text-gray-400" aria-live="polite">
                                <span x-text="$wire.body.length">0</span>/{{ \App\Actions\Social\PublishPost::MAXIMUM_LENGTH }}
                            </span>
                            <x-filament::button type="submit" icon="heroicon-m-paper-airplane" wire:loading.attr="disabled" wire:target="publish">
                                {{ __('Post') }}
                            </x-filament::button>
                        </div>
                    </div>
                </form>
            </section>

            <section class="grid gap-4" aria-labelledby="timeline-heading">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 id="timeline-heading" class="text-lg font-bold tracking-tight text-gray-950 dark:text-white">{{ __('Timeline') }}</h2>

                    <div class="sn-segmented" role="tablist" aria-label="{{ __('Timeline') }}">
                        @foreach (\App\Social\TimelineScope::cases() as $scope)
                            <button
                                type="button"
                                role="tab"
                                aria-selected="{{ $this->scope() === $scope ? 'true' : 'false' }}"
                                wire:click="switchTab('{{ $scope->value }}')"
                                @class(['sn-segment', 'sn-segment-active' => $this->scope() === $scope])
                            >
                                <x-filament::icon :icon="$scope === \App\Social\TimelineScope::Following ? 'heroicon-m-rss' : 'heroicon-m-globe-alt'" class="size-4" />
                                {{ $scope->label() }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="grid gap-4" wire:loading.class="opacity-60" wire:target="switchTab,loadMore">
                    @forelse ($posts as $post)
                        <article wire:key="post-{{ $post->id }}" class="sn-card p-4 sm:p-5">
                            <header class="flex items-start gap-3">
                                <x-social.avatar :author="$post->author" />

                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-bold text-gray-950 dark:text-white">{{ $post->author->displayName() }}</p>
                                    <p class="flex flex-wrap items-center gap-x-1.5 text-xs text-gray-500 dark:text-gray-400">
                                        <span>{{ '@'.$post->author->handle }}</span>
                                        <span aria-hidden="true">&middot;</span>
                                        <time datetime="{{ $post->publishedAt->toIso8601String() }}" title="{{ $post->publishedAt->toDayDateTimeString() }}">{{ $post->publishedAt->diffForHumans() }}</time>
                                        <span aria-hidden="true">&middot;</span>
                                        <span class="inline-flex items-center gap-1" title="{{ __('Visible to') }}: {{ $audiences[$post->audience]['label'] ?? $post->audience }}">
                                            <x-filament::icon :icon="$audiences[$post->audience]['icon'] ?? 'heroicon-m-globe-alt'" class="size-3.5" />
                                            <span class="sr-only">{{ $audiences[$post->audience]['label'] ?? $post->audience }}</span>
                                        </span>
                                    </p>
                                </div>

                                @if ($post->isOwn)
                                    <x-filament::icon-button
                                        icon="heroicon-m-trash"
                                        color="gray"
                                        size="sm"
                                        :label="__('Delete post')"
                                        wire:click="deletePost('{{ $post->id }}')"
                                        wire:confirm="{{ __('Delete this post? This cannot be undone.') }}"
                                    />
                                @endif
                            </header>

                            <p class="sn-post-body mt-3 text-[0.9375rem] leading-relaxed text-gray-800 dark:text-gray-200">{{ $post->body }}</p>

                            <footer class="mt-4 flex items-center gap-1">
                                <button
                                    type="button"
                                    wire:click="toggleLike('{{ $post->id }}')"
                                    wire:loading.attr="disabled"
                                    wire:target="toggleLike('{{ $post->id }}')"
                                    aria-pressed="{{ $post->likedByViewer ? 'true' : 'false' }}"
                                    @class(['sn-action', 'sn-action-liked' => $post->likedByViewer])
                                >
                                    <x-filament::icon :icon="$post->likedByViewer ? 'heroicon-s-heart' : 'heroicon-o-heart'" class="size-5" />
                                    <span class="tabular-nums">{{ $post->likes }}</span>
                                    <span class="sr-only">{{ $post->likedByViewer ? __('Unlike') : __('Like') }}</span>
                                </button>

                                <button
                                    type="button"
                                    wire:click="toggleComments('{{ $post->id }}')"
                                    aria-expanded="{{ $openPostId === $post->id ? 'true' : 'false' }}"
                                    aria-controls="comments-{{ $post->id }}"
                                    @class(['sn-action', 'sn-action-active' => $openPostId === $post->id])
                                >
                                    <x-filament::icon icon="heroicon-o-chat-bubble-oval-left" class="size-5" />
                                    <span class="tabular-nums">{{ $post->comments }}</span>
                                    <span class="sr-only">{{ __('Comments') }}</span>
                                </button>
                            </footer>

                            @if ($openPostId === $post->id)
                                <div id="comments-{{ $post->id }}" class="mt-3 grid gap-3 rounded-xl bg-gray-50 p-3 dark:bg-white/5">
                                    @forelse ($this->comments as $comment)
                                        <div wire:key="comment-{{ $comment->id }}" class="flex items-start gap-2.5">
                                            <x-social.avatar :author="$comment->author" size="sm" />
                                            <div class="min-w-0 flex-1 rounded-xl bg-white px-3 py-2 ring-1 ring-gray-200/70 dark:bg-gray-900 dark:ring-white/10">
                                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                                    <span class="font-semibold text-gray-950 dark:text-white">{{ $comment->author->displayName() }}</span>
                                                    <span aria-hidden="true">&middot;</span>
                                                    <time datetime="{{ $comment->postedAt->toIso8601String() }}">{{ $comment->postedAt->diffForHumans() }}</time>
                                                </p>
                                                <p class="sn-post-body text-sm text-gray-800 dark:text-gray-200">{{ $comment->body }}</p>
                                            </div>
                                        </div>
                                    @empty
                                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('No comments yet. Start the conversation.') }}</p>
                                    @endforelse

                                    <form wire:submit="addComment" class="flex items-start gap-2">
                                        <label for="comment-{{ $post->id }}" class="sr-only">{{ __('Write a comment') }}</label>
                                        <div class="flex-1">
                                            <x-filament::input.wrapper :valid="! $errors->has('comment')">
                                                <x-filament::input id="comment-{{ $post->id }}" type="text" wire:model="comment" :placeholder="__('Write a comment')" autocomplete="off" />
                                            </x-filament::input.wrapper>
                                            @error('comment')
                                                <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                                            @enderror
                                        </div>
                                        <x-filament::button type="submit" size="sm" wire:loading.attr="disabled" wire:target="addComment">
                                            {{ __('Reply') }}
                                        </x-filament::button>
                                    </form>
                                </div>
                            @endif
                        </article>
                    @empty
                        <x-social.empty-state
                            icon="heroicon-o-rss"
                            :heading="$this->scope() === \App\Social\TimelineScope::Following ? __('Your timeline is quiet') : __('Nothing has been posted yet')"
                            :description="$this->scope() === \App\Social\TimelineScope::Following
                                ? __('Your posts and posts from people you follow appear here. Write something above, or see what everyone is sharing.')
                                : __('Public posts from across the network appear here.')"
                        >
                            @if ($this->scope() === \App\Social\TimelineScope::Following)
                                <x-filament::button color="gray" size="sm" wire:click="switchTab('{{ \App\Social\TimelineScope::Everyone->value }}')">
                                    {{ __('Browse everyone') }}
                                </x-filament::button>
                            @endif
                        </x-social.empty-state>
                    @endforelse

                    @if ($this->hasMorePosts(count($posts)))
                        <div class="flex justify-center">
                            <x-filament::button color="gray" wire:click="loadMore" wire:loading.attr="disabled" wire:target="loadMore">
                                {{ __('Show more') }}
                            </x-filament::button>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        {{-- Right: people and places to go next --}}
        <aside class="sn-home-aside" aria-label="{{ __('Discover') }}">
            <x-social.panel :heading="__('People you may know')">
                @if ($suggestions === [])
                    <p class="px-4 py-5 text-sm text-gray-500 sm:px-5 dark:text-gray-400">{{ __('No suggestions right now. Check back as the network grows.') }}</p>
                @else
                    <ul class="sn-list">
                        @foreach ($suggestions as $person)
                            <x-social.row :title="$person->displayName()" :meta="'@'.$person->handle" wire:key="suggestion-{{ $person->profileId }}">
                                <x-slot name="leading">
                                    <x-social.avatar :author="$person" size="sm" />
                                </x-slot>
                                <livewire:follow-button :profile-id="$person->profileId" :key="'follow-'.$person->profileId" />
                            </x-social.row>
                        @endforeach
                    </ul>
                @endif

                @if (Route::has('filament.app.pages.suggestions'))
                    <a href="{{ route('filament.app.pages.suggestions') }}" class="flex items-center justify-center gap-1 border-t border-gray-100 px-4 py-3 text-sm font-semibold text-primary-600 hover:bg-primary-50 dark:border-white/5 dark:text-primary-400 dark:hover:bg-white/5">
                        {{ __('See all suggestions') }}
                        <x-filament::icon icon="heroicon-m-arrow-right" class="size-4" />
                    </a>
                @endif
            </x-social.panel>

            @if ($this->exploreLinks() !== [])
                <nav class="sn-card p-4" aria-label="{{ __('Explore') }}">
                    <p class="pb-3 text-xs font-semibold tracking-wider text-gray-400 uppercase dark:text-gray-500">{{ __('Explore') }}</p>
                    <ul class="grid grid-cols-2 gap-2">
                        @foreach ($this->exploreLinks() as $link)
                            <li>
                                <a href="{{ $link['url'] }}" class="sn-tile">
                                    <x-filament::icon :icon="$link['icon']" class="size-8" />
                                    {{ $link['label'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </nav>
            @endif
        </aside>
    </div>
</x-filament-panels::page>
