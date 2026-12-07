{{-- Host override of the social graph's suggestions: a grid of profile cards, each with a Follow button. --}}
<x-filament-panels::page>
    @php
        $authors = app(\App\Social\ProfileDirectory::class)->authors(array_column($suggestionRows, 'id'));
    @endphp

    <x-social.panel :heading="__('People you may know')" :description="__('Active public profiles you are not connected with yet.')" :count="count($suggestionRows)">
        @if ($suggestionRows === [])
            <x-social.empty-state class="rounded-none shadow-none ring-0" icon="heroicon-o-sparkles" :heading="__('No suggestions available')" :description="__('Check back as more people join.')" />
        @else
            <ul class="grid gap-3 p-4 sm:grid-cols-2 sm:p-5 xl:grid-cols-3" aria-label="{{ __('Profile suggestions') }}">
                @foreach ($suggestionRows as $suggestion)
                    @php
                        $author = $authors[$suggestion['id']] ?? new \App\Social\Author($suggestion['id'], $suggestion['handle'], null);
                    @endphp
                    <li wire:key="suggestion-{{ $suggestion['id'] }}" class="flex items-center gap-3 rounded-xl p-3 ring-1 ring-gray-950/5 dark:ring-white/10">
                        <x-social.avatar :author="$author" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-gray-950 dark:text-white">{{ $author->displayName() }}</p>
                            <p class="sn-meta truncate">{{ '@'.$author->handle }}</p>
                        </div>
                        <livewire:follow-button :profile-id="$suggestion['id']" :key="'follow-'.$suggestion['id']" />
                    </li>
                @endforeach
            </ul>
        @endif
    </x-social.panel>
</x-filament-panels::page>
