@props(['topEntries'])

<section class="pt-10 pl-4 pr-4 xl:safe-area-inset-scroll">
    <div class="flex items-center justify-between pb-3">
        <h2 class="text-lg font-semibold text-primary">{{ __('Today\'s Fastest') }}</h2>

        <x-simple-link :href="route('kotodama.leaderboards')" wire:navigate>
            {{ __('See All') }}
        </x-simple-link>
    </div>

    @if($topEntries->isEmpty())
        <p class="text-sm text-secondary">{{ __('Nobody has solved today\'s puzzle yet.') }}</p>
    @else
        <div class="flex flex-col gap-2">
            @foreach($topEntries as $index => $entry)
                <x-kotodama.leaderboard-row :entry="$entry" :rank="$index + 1" />
            @endforeach
        </div>
    @endif
</section>
