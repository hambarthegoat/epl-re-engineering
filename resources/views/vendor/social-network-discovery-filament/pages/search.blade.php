{{-- Host override of the discovery search page: a styled search field and result cards. --}}
<x-filament-panels::page>
    @php($results = app()->call([$this, 'results']))

    <div class="grid gap-6">
        <form wire:submit="refresh" role="search" class="flex flex-col gap-2 sm:flex-row sm:items-center">
            <label for="discovery-query" class="sr-only">{{ __('Search') }}</label>
            <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass" class="flex-1">
                <x-filament::input id="discovery-query" type="search" wire:model="query" :placeholder="__('Search posts, communities and events')" autocomplete="off" />
            </x-filament::input.wrapper>
            <x-filament::button type="submit" wire:loading.attr="disabled" wire:target="refresh">{{ __('Search') }}</x-filament::button>
        </form>

        @if (trim($this->query) === '')
            <x-social.empty-state icon="heroicon-o-magnifying-glass" :heading="__('Search the network')" :description="__('Results include public content and anything you own.')" />
        @elseif ($results->isEmpty())
            <x-social.empty-state icon="heroicon-o-face-frown" :heading="__('No results for “:query”', ['query' => $this->query])" :description="__('Try a shorter or different word.')" />
        @else
            <x-social.panel :heading="__('Results')" :count="$results->count()">
                <ul class="sn-list">
                    @foreach ($results as $result)
                        <x-social.row wire:key="result-{{ $result->getKey() }}" icon="heroicon-o-document-magnifying-glass" :title="\Illuminate\Support\Str::limit((string) $result->body, 120)" :meta="$result->created_at?->diffForHumans()" />
                    @endforeach
                </ul>
            </x-social.panel>
        @endif
    </div>
</x-filament-panels::page>
