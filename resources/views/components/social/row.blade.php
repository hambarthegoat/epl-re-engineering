@props(['icon' => null, 'title', 'meta' => null])

{{-- One row of a social list: an icon or avatar, a title with a line of detail, and trailing badges. --}}
<li {{ $attributes->class(['sn-list-row']) }}>
    @isset($leading)
        {{ $leading }}
    @elseif (filled($icon))
        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-gray-50 text-gray-500 dark:bg-white/5 dark:text-gray-400">
            <x-filament::icon :icon="$icon" class="size-5" />
        </span>
    @endisset

    <div class="min-w-0 flex-1">
        <p class="truncate text-sm font-medium text-gray-950 dark:text-white">{{ $title }}</p>
        @if (filled($meta))
            <p class="sn-meta truncate">{{ $meta }}</p>
        @endif
    </div>

    @if ($slot->isNotEmpty())
        <div class="flex shrink-0 items-center gap-2">{{ $slot }}</div>
    @endif
</li>
