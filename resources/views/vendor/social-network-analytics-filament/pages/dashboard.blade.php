{{-- Host override of the analytics page: stat tiles, and an explanation instead of a 403
     for members without the analytics permission. --}}
<x-filament-panels::page>
    @php
        $canView = auth()->check() && \Illuminate\Support\Facades\Gate::allows('social-network.analytics.view', 'growth');
        $snapshots = $canView ? app()->call([$this, 'snapshots']) : collect();
    @endphp

    @if (! $canView)
        <x-social.empty-state icon="heroicon-o-chart-bar" :heading="__('Network analytics are restricted')" :description="__('Growth figures are visible to administrators and members granted the analytics permission.')" />
    @elseif ($snapshots->isEmpty())
        <x-social.empty-state icon="heroicon-o-chart-bar" :heading="__('No snapshots yet')" :description="__('Growth snapshots appear once enough activity has been recorded.')" />
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" aria-label="{{ __('Social network analytics') }}">
            @foreach ($snapshots as $snapshot)
                <div wire:key="snapshot-{{ $snapshot->getKey() }}" class="sn-card p-4">
                    <p class="sn-meta">{{ \Illuminate\Support\Str::headline((string) $snapshot->metric) }}</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums text-gray-950 dark:text-white">{{ \Illuminate\Support\Number::format((float) $snapshot->value) }}</p>
                    @if ($snapshot->period_end)
                        <p class="sn-meta mt-1">{{ __('to :date', ['date' => \Illuminate\Support\Carbon::parse($snapshot->period_end)->toFormattedDateString()]) }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</x-filament-panels::page>
