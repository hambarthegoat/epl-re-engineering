@props(['overview'])

{{-- The viewer's own profile beside the timeline: who they are and how far their posts reach. --}}
<section {{ $attributes->class(['sn-card overflow-hidden']) }} aria-labelledby="profile-card-name">
    <div class="sn-profile-cover" aria-hidden="true"></div>

    <div class="px-5 pb-5">
        <x-social.avatar :author="$overview->author" size="lg" class="-mt-8 ring-4 ring-white dark:ring-gray-900" />

        <p id="profile-card-name" class="mt-3 truncate text-base font-bold text-gray-950 dark:text-white">{{ $overview->author->displayName() }}</p>
        <p class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
            <span class="truncate">{{ '@'.$overview->author->handle }}</span>
            <x-filament::badge :color="$overview->isPublic() ? 'primary' : 'gray'" size="sm" :icon="$overview->isPublic() ? 'heroicon-m-globe-alt' : 'heroicon-m-lock-closed'">
                {{ $overview->isPublic() ? __('Public') : __('Private') }}
            </x-filament::badge>
        </p>

        <dl class="sn-stats mt-4">
            <div class="sn-stat">
                <dt>{{ __('Posts') }}</dt>
                <dd>{{ $overview->posts }}</dd>
            </div>
            <div class="sn-stat">
                <dt>{{ __('Following') }}</dt>
                <dd>{{ $overview->following }}</dd>
            </div>
            <div class="sn-stat">
                <dt>{{ __('Followers') }}</dt>
                <dd>{{ $overview->followers }}</dd>
            </div>
        </dl>

        @if (Route::has('filament.app.pages.edit-profile'))
            <x-filament::button tag="a" :href="route('filament.app.pages.edit-profile')" color="gray" size="sm" icon="heroicon-m-pencil-square" class="mt-4 w-full">
                {{ __('Edit profile') }}
            </x-filament::button>
        @endif
    </div>
</section>
