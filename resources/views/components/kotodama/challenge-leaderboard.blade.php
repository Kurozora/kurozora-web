@props(['entries'])

<section class="w-full max-w-md pt-4">
    <h2 class="text-lg font-semibold text-primary pb-3">{{ __('Challenge Leaderboard') }}</h2>

    <div class="flex flex-col gap-2">
        @foreach($entries as $index => $entry)
            <x-kotodama.leaderboard-row :entry="$entry" :rank="$index + 1" />
        @endforeach
    </div>

    @if($entries->count() === 1)
        <p class="text-sm text-secondary pt-3">{{ __('Nobody else has finished this challenge yet.') }}</p>
    @endif
</section>
