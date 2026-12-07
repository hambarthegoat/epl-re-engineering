{{-- Host override of the engagement module's list: what the viewer liked and commented on, in words. --}}
<x-filament-panels::page>
    @php
        $engagements = app()->call([$this, 'engagements']);
        $icons = ['reaction' => 'heroicon-o-heart', 'comment' => 'heroicon-o-chat-bubble-oval-left', 'reply' => 'heroicon-o-arrow-uturn-left', 'share' => 'heroicon-o-arrow-path-rounded-square', 'bookmark' => 'heroicon-o-bookmark'];
    @endphp

    <x-social.panel :heading="__('Your activity')" :description="__('Reactions, comments and shares you have made.')" :count="$engagements->count()">
        @if ($engagements->isEmpty())
            <x-social.empty-state class="rounded-none shadow-none ring-0" icon="heroicon-o-heart" :heading="__('No activity yet')" :description="__('Like or comment on a post on Home and it is recorded here.')" />
        @else
            <ul class="sn-list">
                @foreach ($engagements as $engagement)
                    @php
                        $title = match ($engagement->kind) {
                            'reaction' => __('You reacted :reaction to a :target', ['reaction' => $engagement->reaction_type, 'target' => $engagement->target_type]),
                            'comment', 'reply' => __('You commented: ":body"', ['body' => \Illuminate\Support\Str::limit((string) $engagement->body, 80)]),
                            default => __('You :kind a :target', ['kind' => $engagement->kind, 'target' => $engagement->target_type]),
                        };
                    @endphp
                    <x-social.row wire:key="engagement-{{ $engagement->getKey() }}" :icon="$icons[$engagement->kind] ?? 'heroicon-o-sparkles'" :title="$title" :meta="$engagement->created_at?->diffForHumans()">
                        <x-filament::badge color="gray" size="sm">{{ ucfirst((string) $engagement->kind) }}</x-filament::badge>
                    </x-social.row>
                @endforeach
            </ul>
        @endif
    </x-social.panel>
</x-filament-panels::page>
