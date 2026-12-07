{{-- Host override of the messaging module's conversation list. --}}
<x-filament-panels::page>
    @php($conversations = app()->call([$this, 'conversations']))

    <x-social.panel :heading="__('Conversations')" :description="__('Direct and group conversations you take part in.')" :count="$conversations->count()">
        @if ($conversations->isEmpty())
            <x-social.empty-state class="rounded-none shadow-none ring-0" icon="heroicon-o-chat-bubble-left-right" :heading="__('No conversations yet')" />
        @else
            <ul class="sn-list">
                @foreach ($conversations as $conversation)
                    <x-social.row
                        wire:key="conversation-{{ $conversation->getKey() }}"
                        icon="heroicon-o-chat-bubble-left-right"
                        :title="$conversation->title ?: __('Untitled conversation')"
                        :meta="$conversation->updated_at?->diffForHumans()"
                    >
                        <x-filament::badge :color="$conversation->state === 'active' ? 'success' : 'gray'" size="sm">{{ ucfirst((string) $conversation->state) }}</x-filament::badge>
                    </x-social.row>
                @endforeach
            </ul>
        @endif
    </x-social.panel>
</x-filament-panels::page>
