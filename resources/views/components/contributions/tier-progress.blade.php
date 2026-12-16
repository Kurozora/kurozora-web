@props(['progress'])

@php
    $tierColors = [
        \App\Enums\ContributorTier::Newcomer => 'bg-slate-400',
        \App\Enums\ContributorTier::Contributor => 'bg-amber-500',
        \App\Enums\ContributorTier::Trusted => 'bg-green-500',
    ];
    $currentTier = $progress['tier']->value;
@endphp

<section {{ $attributes->merge(['class' => 'flex flex-col gap-4 pt-4 pb-4 pl-4 pr-4 bg-secondary rounded-xl']) }}>
    <div class="flex items-center gap-3">
        <span class="flex items-center justify-center shrink-0 w-11 h-11 text-white text-lg font-bold rounded-full {{ $tierColors[$currentTier] }}">{{ $currentTier + 1 }}</span>

        <div class="min-w-0">
            <p class="text-lg font-semibold">{{ $progress['tier']->description }}</p>
            <p class="text-sm text-secondary">{{ $progress['tier']->summary() }}</p>
        </div>
    </div>

    @if ($progress['nextTier'] !== null)
        <div class="flex flex-col gap-2">
            <p class="text-sm">{{ $progress['nextStep'] }}</p>

            <div class="h-2 bg-tertiary rounded-full overflow-hidden" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ (int) round($progress['progress'] * 100) }}">
                <div class="h-full bg-tint" style="width: {{ round($progress['progress'] * 100) }}%;"></div>
            </div>
        </div>
    @endif

    <div class="flex flex-col">
        @foreach ($tierColors as $tier => $tierColor)
            @php($contributorTier = \App\Enums\ContributorTier::fromValue($tier))

            <div class="flex items-center gap-3 pt-3 pb-3 [&+&]:border-t [&+&]:border-primary">
                <span class="flex items-center justify-center shrink-0 w-8 h-8 text-white text-sm font-bold rounded-full {{ $tierColor }}">{{ $tier + 1 }}</span>

                <div class="flex-1 min-w-0">
                    <p @class(['font-semibold', 'text-secondary' => $tier > $currentTier])>{{ $contributorTier->description }}</p>
                    <p class="text-sm text-secondary">{{ trim($contributorTier->requirement() . ' ' . $contributorTier->summary()) }}</p>
                </div>

                <span class="shrink-0 text-sm text-secondary">
                    @if ($tier === $currentTier)
                        {{ __('Current') }}
                    @elseif ($tier < $currentTier)
                        {{ __('Done') }}
                    @else
                        @svg('lock_fill', 'fill-current', ['width' => 14])
                    @endif
                </span>
            </div>
        @endforeach
    </div>

    <x-simple-link class="text-sm" href="{{ route('kb.contributing') }}" wire:navigate>{{ __('How contributing works') }}</x-simple-link>
</section>
