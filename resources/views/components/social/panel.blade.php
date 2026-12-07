@props(['heading' => null, 'description' => null, 'count' => null])

{{-- A card that frames one list on a social page, with an optional header and actions. --}}
<section {{ $attributes->class(['sn-card overflow-hidden']) }}>
    @if (filled($heading) || isset($actions))
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-4 py-3 sm:px-5 dark:border-white/5">
            <div class="min-w-0">
                @if (filled($heading))
                    <h2 class="flex items-center gap-2 text-base font-semibold text-gray-950 dark:text-white">
                        {{ $heading }}
                        @if ($count !== null)
                            <x-filament::badge color="gray" size="sm">{{ $count }}</x-filament::badge>
                        @endif
                    </h2>
                @endif
                @if (filled($description))
                    <p class="sn-meta mt-0.5">{{ $description }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex items-center gap-2">{{ $actions }}</div>
            @endisset
        </header>
    @endif

    {{ $slot }}
</section>
