{{-- Host override of the social graph's relationships list: handles instead of profile UUIDs. --}}
<x-filament-panels::page>
    @php
        $handles = app(\App\Social\ProfileDirectory::class)->handles(array_column($relationshipRows, 'target'));
        $statusColors = ['accepted' => 'success', 'pending' => 'warning', 'rejected' => 'danger'];
    @endphp

    <x-social.panel :heading="__('Relationships')" :description="__('Profiles you follow or have asked to befriend.')" :count="count($relationshipRows)">
        @if ($relationshipRows === [])
            <x-social.empty-state class="rounded-none shadow-none ring-0" icon="heroicon-o-user-group" :heading="__('No relationships yet')" :description="__('Follow someone from Suggestions and they appear here.')" />
        @else
            <ul class="sn-list">
                @foreach ($relationshipRows as $relationship)
                    <x-social.row
                        wire:key="relationship-{{ $loop->index }}"
                        :icon="$relationship['type'] === 'friend' ? 'heroicon-o-hand-raised' : 'heroicon-o-user-plus'"
                        :title="\App\Social\ProfileDirectory::label($handles, $relationship['target'])"
                        :meta="ucfirst((string) $relationship['type']).' · '.__('visible to :audience', ['audience' => $relationship['visibility']])"
                    >
                        <x-filament::badge :color="$statusColors[$relationship['status']] ?? 'gray'" size="sm">{{ ucfirst((string) $relationship['status']) }}</x-filament::badge>
                    </x-social.row>
                @endforeach
            </ul>
        @endif
    </x-social.panel>
</x-filament-panels::page>
