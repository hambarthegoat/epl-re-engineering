{{-- Host override of the notifications module's list: unread first in emphasis, with time. --}}
<x-filament-panels::page>
    @php
        $notifications = app()->call([$this, 'notifications']);
        $unread = $notifications->where('state', 'unread')->count();
    @endphp

    <x-social.panel :heading="__('Notifications')" :description="trans_choice('{0} You are all caught up.|{1} :count unread notification.|[2,*] :count unread notifications.', $unread, ['count' => $unread])" :count="$notifications->count()">
        @if ($notifications->isEmpty())
            <x-social.empty-state class="rounded-none shadow-none ring-0" icon="heroicon-o-bell" :heading="__('No notifications')" :description="__('When something needs your attention, it appears here.')" />
        @else
            <ul class="sn-list">
                @foreach ($notifications as $notification)
                    @php
                        $isUnread = $notification->state === 'unread';
                        $summary = data_get($notification->payload, 'message') ?? data_get($notification->payload, 'title');
                    @endphp
                    <x-social.row
                        wire:key="notification-{{ $notification->getKey() }}"
                        :class="$isUnread ? 'bg-primary-50/50 dark:bg-primary-500/5' : ''"
                        :icon="$isUnread ? 'heroicon-s-bell-alert' : 'heroicon-o-bell'"
                        :title="is_string($summary) && $summary !== '' ? $summary : \Illuminate\Support\Str::headline((string) $notification->kind)"
                        :meta="$notification->created_at?->diffForHumans()"
                    >
                        <x-filament::badge :color="$isUnread ? 'primary' : 'gray'" size="sm">{{ $isUnread ? __('Unread') : __('Read') }}</x-filament::badge>
                    </x-social.row>
                @endforeach
            </ul>
        @endif
    </x-social.panel>
</x-filament-panels::page>
