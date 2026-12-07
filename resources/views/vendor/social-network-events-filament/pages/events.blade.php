{{-- Host override of the events module's list: a date tile per event. --}}
<x-filament-panels::page>
    @php($events = app()->call([$this, 'events']))

    <x-social.panel :heading="__('Events')" :description="__('Upcoming and past gatherings you can see.')" :count="$events->count()">
        @if ($events->isEmpty())
            <x-social.empty-state class="rounded-none shadow-none ring-0" icon="heroicon-o-calendar-days" :heading="__('No events scheduled')" />
        @else
            <ul class="sn-list">
                @foreach ($events as $event)
                    <x-social.row wire:key="event-{{ $event->getKey() }}" :title="$event->title" :meta="$event->starts_at?->toDayDateTimeString()">
                        <x-slot name="leading">
                            <span class="flex size-10 shrink-0 flex-col items-center justify-center rounded-lg bg-primary-50 leading-none text-primary-700 dark:bg-primary-500/10 dark:text-primary-300">
                                <span class="text-[0.625rem] font-semibold uppercase">{{ $event->starts_at?->format('M') }}</span>
                                <span class="text-sm font-bold">{{ $event->starts_at?->format('j') }}</span>
                            </span>
                        </x-slot>
                        @if ($event->starts_at?->isFuture())
                            <x-filament::badge color="success" size="sm">{{ __('Upcoming') }}</x-filament::badge>
                        @endif
                    </x-social.row>
                @endforeach
            </ul>
        @endif
    </x-social.panel>
</x-filament-panels::page>
