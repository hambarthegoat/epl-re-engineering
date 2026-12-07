@props(['icon' => 'heroicon-o-inbox', 'heading', 'description' => null])

<div {{ $attributes->class(['sn-card flex flex-col items-center gap-3 px-6 py-10 text-center']) }}>
    <span class="flex size-12 items-center justify-center rounded-full bg-primary-50 text-primary-600 dark:bg-primary-500/10 dark:text-primary-400">
        <x-filament::icon :icon="$icon" class="size-6" />
    </span>
    <div class="grid gap-1">
        <p class="text-base font-semibold text-gray-950 dark:text-white">{{ $heading }}</p>
        @if (filled($description))
            <p class="mx-auto max-w-md text-sm text-gray-500 dark:text-gray-400">{{ $description }}</p>
        @endif
    </div>
    @if ($slot->isNotEmpty())
        <div class="mt-1 flex flex-wrap justify-center gap-2">{{ $slot }}</div>
    @endif
</div>
