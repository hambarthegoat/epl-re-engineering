<div {{ $attributes->merge(['class' => 'md:grid md:grid-cols-3 md:gap-6']) }}>
    <x-section-title>
        <x-slot name="title">{{ $title }}</x-slot>
        <x-slot name="description">{{ $description }}</x-slot>
    </x-section-title>

    <div class="mt-5 md:mt-0 md:col-span-2">
        <div class="rounded-2xl bg-white px-4 py-5 shadow-sm ring-1 ring-slate-200/80 sm:p-6 dark:bg-slate-900 dark:ring-white/10">
            {{ $content }}
        </div>
    </div>
</div>
