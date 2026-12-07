{{-- Host override of the social graph's profile lists. --}}
<x-filament-panels::page>
    <x-social.panel :heading="__('Lists')" :description="__('Groups of profiles you have collected.')" :count="count($listRows)">
        @if ($listRows === [])
            <x-social.empty-state class="rounded-none shadow-none ring-0" icon="heroicon-o-list-bullet" :heading="__('No lists yet')" />
        @else
            <ul class="sn-list" aria-label="{{ __('Profile lists') }}">
                @foreach ($listRows as $list)
                    <x-social.row
                        wire:key="list-{{ $list['id'] }}"
                        icon="heroicon-o-list-bullet"
                        :title="$list['name']"
                        :meta="trans_choice('{0} No profiles|{1} :count profile|[2,*] :count profiles', $list['profile_count'], ['count' => $list['profile_count']])"
                    >
                        <x-filament::badge color="gray" size="sm">{{ ucfirst($list['visibility']) }}</x-filament::badge>
                    </x-social.row>
                @endforeach
            </ul>
        @endif
    </x-social.panel>
</x-filament-panels::page>
