<div class="shrink-0">
    @if ($following)
        <x-filament::button size="xs" color="gray" icon="heroicon-m-check" disabled>
            {{ __('Following') }}
        </x-filament::button>
    @else
        <x-filament::button size="xs" icon="heroicon-m-user-plus" wire:click="follow" wire:loading.attr="disabled" wire:target="follow">
            {{ __('Follow') }}
        </x-filament::button>
    @endif
</div>
