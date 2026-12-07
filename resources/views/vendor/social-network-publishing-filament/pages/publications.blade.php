{{-- Host override of the publishing module's list: cards with state and audience instead of a text dump. --}}
<x-filament-panels::page>
    @php
        $publications = app()->call([$this, 'publications']);
        $stateColors = ['published' => 'success', 'scheduled' => 'info', 'draft' => 'gray', 'archived' => 'warning'];
    @endphp

    <x-social.panel :heading="__('Your publications')" :description="__('Everything you have drafted, scheduled or published, newest first.')" :count="$publications->count()">
        <x-slot name="actions">
            <x-filament::button tag="a" size="sm" icon="heroicon-m-pencil-square" :href="\App\Filament\App\Pages\Home::getUrl()">
                {{ __('Write a post') }}
            </x-filament::button>
        </x-slot>

        @if ($publications->isEmpty())
            <x-social.empty-state class="rounded-none shadow-none ring-0" icon="heroicon-o-document-text" :heading="__('No publications yet')" :description="__('Posts you write on Home show up here.')" />
        @else
            <ul class="sn-list">
                @foreach ($publications as $publication)
                    <x-social.row
                        wire:key="publication-{{ $publication->getKey() }}"
                        :icon="$publication->kind === 'article' ? 'heroicon-o-newspaper' : 'heroicon-o-chat-bubble-bottom-center-text'"
                        :title="$publication->title ?: \Illuminate\Support\Str::limit((string) $publication->body, 90)"
                        :meta="($publication->published_at ?? $publication->created_at)?->diffForHumans()"
                    >
                        <x-filament::badge color="gray" size="sm">{{ ucfirst((string) $publication->audience) }}</x-filament::badge>
                        <x-filament::badge :color="$stateColors[$publication->state] ?? 'gray'" size="sm">{{ ucfirst((string) $publication->state) }}</x-filament::badge>
                    </x-social.row>
                @endforeach
            </ul>
        @endif
    </x-social.panel>
</x-filament-panels::page>
