{{-- Host override of the moderation queue. Deciding reports is an administrative ability
     (SocialNetworkGate), so other members see an explanation rather than a 403 page. --}}
<x-filament-panels::page>
    @php
        $canModerate = auth()->check() && \Illuminate\Support\Facades\Gate::allows('social-network.moderation.decide', [new \Liberu\SocialNetwork\Profiles\Models\Profile(['user_id' => auth()->id()])]);
        $reports = $canModerate ? $this->reports() : collect();
        $stateColors = ['open' => 'warning', 'resolved' => 'success', 'dismissed' => 'gray', 'escalated' => 'danger'];
    @endphp

    @if (! $canModerate)
        <x-social.empty-state icon="heroicon-o-shield-exclamation" :heading="__('Moderation is for administrators')" :description="__('Reports members file are reviewed and decided by an administrator.')" />
    @else
        <x-social.panel :heading="__('Moderation queue')" :description="__('Reports waiting for a decision, newest first.')" :count="$reports->count()">
            @if ($reports->isEmpty())
                <x-social.empty-state class="rounded-none shadow-none ring-0" icon="heroicon-o-check-badge" :heading="__('Nothing to review')" />
            @else
                <ul class="sn-list">
                    @foreach ($reports as $report)
                        <x-social.row
                            wire:key="report-{{ $report->getKey() }}"
                            icon="heroicon-o-flag"
                            :title="ucfirst((string) $report->reason)"
                            :meta="\Illuminate\Support\Str::headline((string) $report->target_type).' · '.$report->created_at?->diffForHumans()"
                        >
                            <x-filament::badge :color="$stateColors[$report->state] ?? 'gray'" size="sm">{{ ucfirst((string) $report->state) }}</x-filament::badge>
                        </x-social.row>
                    @endforeach
                </ul>
            @endif
        </x-social.panel>
    @endif
</x-filament-panels::page>
