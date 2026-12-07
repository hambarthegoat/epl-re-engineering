{{-- Host override of the social graph's block list: handles instead of profile UUIDs. --}}
<x-filament-panels::page>
    @php($handles = app(\App\Social\ProfileDirectory::class)->handles(array_column($blockRows, 'target')))

    <x-social.panel :heading="__('Blocked profiles')" :description="__('Blocked profiles cannot see your posts, and you will not see theirs.')" :count="count($blockRows)">
        @if ($blockRows === [])
            <x-social.empty-state class="rounded-none shadow-none ring-0" icon="heroicon-o-no-symbol" :heading="__('You have not blocked anyone')" />
        @else
            <ul class="sn-list" aria-label="{{ __('Blocked profiles') }}">
                @foreach ($blockRows as $block)
                    <x-social.row wire:key="block-{{ $block['id'] }}" icon="heroicon-o-no-symbol" :title="\App\Social\ProfileDirectory::label($handles, $block['target'])">
                        <x-filament::badge color="danger" size="sm">{{ __('Blocked') }}</x-filament::badge>
                    </x-social.row>
                @endforeach
            </ul>
        @endif
    </x-social.panel>
</x-filament-panels::page>
