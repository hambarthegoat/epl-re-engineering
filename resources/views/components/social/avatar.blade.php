@props(['author', 'size' => 'md'])

{{-- Initials drawn locally: no third-party avatar service sees member names. --}}
<span
    aria-hidden="true"
    {{ $attributes->class([
        'sn-avatar',
        'size-16 text-xl' => $size === 'lg',
        'size-10 text-sm' => $size === 'md',
        'size-7 text-xs' => $size === 'sm',
    ]) }}
>{{ $author->initials() }}</span>
