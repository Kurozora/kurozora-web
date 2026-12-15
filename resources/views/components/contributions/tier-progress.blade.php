@props(['progress'])

@php
    $tiers = [
        \App\Enums\ContributorTier::Newcomer => ['color' => 'bg-slate-400', 'summary' => __('Every change is reviewed by staff.')],
        \App\Enums\ContributorTier::Contributor => ['color' => 'bg-amber-500', 'summary' => __('Descriptions, taglines, and other names go live right away, and you can review other people’s changes.')],
        \App\Enums\ContributorTier::Trusted => ['color' => 'bg-green-500', 'summary' => __('Titles, dates, schedules, and details go live right away too.')],
    ];
    $currentTier = $progress['tier']->value;
@endphp

<section {{ $attributes->merge(['class' => 'flex flex-col gap-4 pt-4 pb-4 pl-4 pr-4 bg-secondary rounded-xl']) }}>
    <div class="flex items-center gap-3">
        <span class="flex items-center justify-center shrink-0 w-11 h-11 text-white text-lg font-bold rounded-full {{ $tiers[$currentTier]['color'] }}">{{ $currentTier + 1 }}</span>

        <div class="min-w-0">
            <p class="text-lg font-semibold">{{ $progress['tier']->description }}</p>
            <p class="text-sm text-secondary">{{ $tiers[$currentTier]['summary'] }}</p>
        </div>
    </div>

    @if ($progress['nextTier'] !== null)
        <div class="flex flex-col gap-2">
            <p class="text-sm">
                @if ($progress['acceptedNeeded'] > 0 && $progress['daysNeeded'] > 0)
                    {{ trans_choice('{1} :count more accepted change and :days more days to :tier.|[2,*] :count more accepted changes and :days more days to :tier.', $progress['acceptedNeeded'], ['days' => $progress['daysNeeded'], 'tier' => $progress['nextTier']->description]) }}
                @elseif ($progress['acceptedNeeded'] > 0)
                    {{ trans_choice('{1} :count more accepted change to :tier.|[2,*] :count more accepted changes to :tier.', $progress['acceptedNeeded'], ['tier' => $progress['nextTier']->description]) }}
                @elseif ($progress['daysNeeded'] > 0)
                    {{ trans_choice('{1} :count more day to :tier.|[2,*] :count more days to :tier.', $progress['daysNeeded'], ['tier' => $progress['nextTier']->description]) }}
                @elseif ($progress['isBadRateTooHigh'])
                    {{ __('Too many of your recent changes were rejected or reverted to reach :tier. Accepted changes bring it back down.', ['tier' => $progress['nextTier']->description]) }}
                @else
                    {{ __('You reach :tier with your next reviewed change.', ['tier' => $progress['nextTier']->description]) }}
                @endif
            </p>

            <div class="h-2 bg-tertiary rounded-full overflow-hidden" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ (int) round($progress['progress'] * 100) }}">
                <div class="h-full bg-tint" style="width: {{ round($progress['progress'] * 100) }}%;"></div>
            </div>
        </div>
    @endif

    <div class="flex flex-col">
        @foreach ($tiers as $tier => $details)
            <div class="flex items-center gap-3 pt-3 pb-3 [&+&]:border-t [&+&]:border-primary">
                <span class="flex items-center justify-center shrink-0 w-8 h-8 text-white text-sm font-bold rounded-full {{ $details['color'] }}">{{ $tier + 1 }}</span>

                <div class="flex-1 min-w-0">
                    <p @class(['font-semibold', 'text-secondary' => $tier > $currentTier])>{{ \App\Enums\ContributorTier::fromValue($tier)->description }}</p>
                    <p class="text-sm text-secondary">
                        @if ($tier === \App\Enums\ContributorTier::Newcomer)
                            {{ $details['summary'] }}
                        @else
                            {{ __(':count accepted changes and an account :days days old.', ['count' => \App\Enums\ContributorTier::fromValue($tier)->minimumAcceptedChanges(), 'days' => \App\Enums\ContributorTier::fromValue($tier)->minimumAccountDays()]) }} {{ $details['summary'] }}
                        @endif
                    </p>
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
