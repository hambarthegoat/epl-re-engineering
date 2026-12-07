{{-- The network mark beside the application name: three linked members on a blue tile. A panel may add a caption, such as "Admin". --}}
<span class="sn-brand">
    <svg class="sn-brand-mark" viewBox="0 0 32 32" fill="none" aria-hidden="true">
        <rect width="32" height="32" rx="9" class="fill-primary-600" />
        <path d="M10.5 12.5h11M10.5 12.5 16 21.5M21.5 12.5 16 21.5" class="stroke-primary-200" stroke-width="1.8" stroke-linecap="round" />
        <circle cx="10.5" cy="12.5" r="3" class="fill-white" />
        <circle cx="21.5" cy="12.5" r="3" class="fill-white" />
        <circle cx="16" cy="21.5" r="3" class="fill-white" />
    </svg>
    <span class="sn-brand-name">{{ config('app.name') }}</span>
    @if (filled($caption ?? null))
        <span class="sn-brand-caption">{{ $caption }}</span>
    @endif
</span>
