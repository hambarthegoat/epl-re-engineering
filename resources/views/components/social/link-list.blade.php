@props(['heading', 'links'])

{{-- A short card of links, each an icon and a label. Renders nothing when no link is available. --}}
@if ($links !== [])
    <nav {{ $attributes->class(['sn-card p-2']) }} aria-label="{{ $heading }}">
        <p class="px-3 pt-2 pb-1 text-xs font-semibold tracking-wider text-gray-400 uppercase dark:text-gray-500">{{ $heading }}</p>
        <ul class="grid gap-0.5">
            @foreach ($links as $link)
                <li>
                    <a href="{{ $link['url'] }}" class="sn-side-link">
                        <x-filament::icon :icon="$link['icon']" class="size-5" />
                        <span class="flex-1">{{ $link['label'] }}</span>
                        <x-filament::icon icon="heroicon-m-chevron-right" class="size-4" />
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
@endif
