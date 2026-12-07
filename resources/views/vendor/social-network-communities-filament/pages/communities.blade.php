{{-- Host override of the communities module's list. --}}
<x-filament-panels::page>
    @php($communities = app()->call([$this, 'communities']))

    <x-social.panel :heading="__('Communities')" :description="__('Groups you can browse and join.')" :count="$communities->count()">
        @if ($communities->isEmpty())
            <x-social.empty-state class="rounded-none shadow-none ring-0" icon="heroicon-o-user-group" :heading="__('No communities yet')" />
        @else
            <ul class="sn-list">
                @foreach ($communities as $community)
                    <x-social.row wire:key="community-{{ $community->getKey() }}" icon="heroicon-o-user-group" :title="$community->name" :meta="\Illuminate\Support\Str::limit((string) $community->description, 100)">
                        <x-filament::badge color="gray" size="sm">{{ ucfirst((string) $community->visibility) }}</x-filament::badge>
                    </x-social.row>
                @endforeach
            </ul>
        @endif
    </x-social.panel>
</x-filament-panels::page>
