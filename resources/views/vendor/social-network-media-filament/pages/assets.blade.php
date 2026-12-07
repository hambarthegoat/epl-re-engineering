{{-- Host override of the media module's asset list: file name, size and processing state. --}}
<x-filament-panels::page>
    @php
        $assets = app()->call([$this, 'assets']);
        $icons = ['image' => 'heroicon-o-photo', 'video' => 'heroicon-o-film', 'audio' => 'heroicon-o-musical-note'];
        $stateColors = ['ready' => 'success', 'processing' => 'info', 'pending' => 'warning', 'failed' => 'danger'];
    @endphp

    <x-social.panel :heading="__('Media')" :description="__('Images, video and audio you have uploaded.')" :count="$assets->count()">
        @if ($assets->isEmpty())
            <x-social.empty-state class="rounded-none shadow-none ring-0" icon="heroicon-o-photo" :heading="__('No media uploaded yet')" />
        @else
            <ul class="sn-list">
                @foreach ($assets as $asset)
                    <x-social.row
                        wire:key="asset-{{ $asset->getKey() }}"
                        :icon="$icons[$asset->type] ?? 'heroicon-o-document'"
                        :title="$asset->alt_text ?: basename((string) $asset->path)"
                        :meta="collect([$asset->mime_type, $asset->size ? \Illuminate\Support\Number::fileSize($asset->size) : null])->filter()->implode(' · ')"
                    >
                        <x-filament::badge :color="$stateColors[$asset->state] ?? 'gray'" size="sm">{{ ucfirst((string) $asset->state) }}</x-filament::badge>
                    </x-social.row>
                @endforeach
            </ul>
        @endif
    </x-social.panel>
</x-filament-panels::page>
