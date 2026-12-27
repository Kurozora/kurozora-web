<x-base-layout>
    <x-slot:title>
        {{ __('My Stats') }}
    </x-slot:title>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
        <link rel="canonical" href="{{ route('kotodama.stats') }}">
    </x-slot:meta>

    <x-slot:appArgument>
        kotodama/me/stats
    </x-slot:appArgument>

    <main>
        <x-back-link :url="route('kotodama.daily')" :label="__('Kotodama')" :title="__('My Stats')" />

        <div class="pb-10">

            <section class="pt-4 pl-4 pr-4 xl:safe-area-inset-scroll">
                @if(!$stats)
                    <p class="text-secondary">{{ __('Solve today\'s puzzle to start your streak.') }}</p>
                @else
                    <x-kotodama.stat-tiles class="mb-6" :stats="$stats" :winRate="$winRate" />

                    <h2 class="text-lg font-semibold mb-3 text-primary">{{ __('Guess distribution') }}</h2>

                    <div class="flex flex-col gap-2">
                        @foreach($distribution as $bar)
                            <div class="flex items-center gap-2">
                                <span class="w-4 text-sm font-semibold text-primary">{{ $bar->bucket }}</span>

                                <div class="flex-1 bg-secondary rounded-sm h-5 relative">
                                    <div class="h-full rounded-sm bg-tint" style="width: {{ $bar->percent }}%;"></div>
                                    <span class="absolute inset-0 flex items-center justify-end pr-2 text-xs font-semibold btn-text-tinted">{{ $bar->count }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <p class="mt-4 text-sm text-secondary">{{ __('Avg guesses') }}: {{ $averageGuesses }}</p>
                @endif
            </section>
        </div>
    </main>
</x-base-layout>
