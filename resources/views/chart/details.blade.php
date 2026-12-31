<x-base-layout>
    <x-slot:title>
        {{ __(':x Top Charts on :y', ['x' => str($chartKind)->headline(), 'y' => config('app.name')]) }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Browse the top free anime on :x, like One Piece, Attack on Titan, Demon Slayer, My Hero Academia, Bleach and more!', ['x' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __(':x Top Charts on :y', ['x' => str($chartKind)->headline(), 'y' => config('app.name')]) }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('Browse the top free anime on :x, like One Piece, Attack on Titan, Demon Slayer, My Hero Academia, Bleach and more!', ['x' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ asset('images/promotional/social_preview_icon_only.webp') }}" />
        <meta property="og:type" content="website" />
        <link rel="canonical" href="{{ canonical_url(route('charts.details', ['chart' => $chartKind])) }}">
    </x-slot:meta>

    <x-slot:scripts>
        @vite(['resources/js/charts.js'])
    </x-slot:scripts>

    <main data-charts>
        <div class="pt-4 pb-6">
            <section class="mb-4 xl:safe-area-inset">
                <div>
                    <div class="flex gap-1 pl-4 pr-4">
                        <div class="flex flex-wrap items-center w-full">
                            <h1 class="text-2xl font-bold">{{ __(':x Top Charts', ['x' => str($chartKind)->headline()]) }}</h1>
                        </div>

                        <div class="flex flex-wrap flex-1 justify-end items-center w-full">
                            @auth
                                @if (in_array($chartKind, [App\Enums\ChartKind::Anime, App\Enums\ChartKind::Games, App\Enums\ChartKind::Manga, App\Enums\ChartKind::Novels, App\Enums\ChartKind::LiveAction]))
                                    <x-toggle-button data-charts-library-toggle title="{{ __('Dim library') }}" aria-label="{{ __('Dim library') }}">
                                        <span data-charts-library-icon-off>@svg('rectangle_stack_fill', 'fill-current', ['width' => '16'])</span>
                                        <span data-charts-library-icon-on hidden>@svg('rectangle_stack_slash_fill', 'fill-current', ['width' => '16'])</span>
                                    </x-toggle-button>
                                @endif
                            @endauth
                        </div>
                    </div>
                </div>
            </section>

            <livewire:components.chart-list :chart-kind="$chartKind" />
        </div>
    </main>
</x-base-layout>
