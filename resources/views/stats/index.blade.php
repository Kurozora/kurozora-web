<x-base-layout>
    <x-slot:title>
        {{ __(':x in Numbers', ['x' => config('app.name')]) }}
    </x-slot:title>

    <x-slot:description>
        {{ __('How many anime, manga, games, episodes, characters, people, studios and songs :x tracks, and how fast the catalog grows.', ['x' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __(':x in Numbers', ['x' => config('app.name')]) }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('How many anime, manga, games, episodes, characters, people, studios and songs :x tracks, and how fast the catalog grows.', ['x' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ asset('images/promotional/social_preview_icon_only.webp') }}" />
        <meta property="og:type" content="website" />
        <link rel="canonical" href="{{ route('stats.index') }}">
    </x-slot:meta>

    <x-slot:scripts>
        @vite($onlineCounts === null ? ['resources/js/column-chart.js'] : ['resources/js/column-chart.js', 'resources/js/online-now.js'])
    </x-slot:scripts>

    @php
        $kindNames = [
            'anime' => __('Anime'),
            'manga' => __('Manga'),
            'games' => __('Games'),
            'episodes' => __('Episodes'),
            'characters' => __('Characters'),
            'people' => __('People'),
            'studios' => __('Studios'),
            'songs' => __('Songs'),
        ];
    @endphp

    <main>
        <div class="pb-6">
            <x-page-header :title="__(':x in Numbers', ['x' => config('app.name')])" />

            <section class="xl:safe-area-inset">
                <div class="flex flex-col gap-8 pl-4 pr-4">
                    <section>
                        <h2 class="mb-3 pl-1 text-lg font-bold">{{ __('Catalog') }}</h2>

                        <div class="flex flex-wrap gap-3">
                            @foreach ($catalogTotals as $kind => $counts)
                                <x-stats.tile class="flex-1 min-w-52" :label="$kindNames[$kind]" :value="$counts['total']" :detail="trans_choice('{0} None new in 30 days|[1,*] +:count in 30 days', $counts['recent'], ['count' => number_format($counts['recent'])])" />
                            @endforeach
                        </div>
                    </section>

                    <section>
                        <h2 class="mb-3 pl-1 text-lg font-bold">{{ __('Added Each Month') }}</h2>

                        <div class="flex flex-wrap gap-3">
                            @foreach ($monthlyAdditions as $kind => $points)
                                <x-stats.column-chart class="flex-1 min-w-72 basis-96" :title="$kindNames[$kind]" :points="$points" :labels="$monthLabels" />
                            @endforeach
                        </div>
                    </section>

                    <section>
                        <h2 class="mb-3 pl-1 text-lg font-bold">{{ __('Mature Titles') }}</h2>

                        <div class="flex flex-wrap gap-3">
                            @foreach ($matureShares as $kind => $counts)
                                <x-stats.donut-chart
                                    class="flex-1 min-w-72"
                                    :title="$kindNames[$kind]"
                                    :segments="[
                                        ['label' => __('Mature'), 'value' => $counts['mature'], 'color' => 'tint'],
                                        ['label' => __('Not Mature'), 'value' => $counts['total'] - $counts['mature'], 'color' => 'rest'],
                                    ]"
                                    :is-center-share="true"
                                    :center-label="__('Mature')"
                                />
                            @endforeach
                        </div>
                    </section>

                    <section>
                        <h2 class="mb-3 pl-1 text-lg font-bold">{{ __('Episodes by Story') }}</h2>

                        <x-stats.donut-chart
                            :title="__('Episodes')"
                            :segments="collect($fillerSplit)->map(fn (int $count, int $kind) => ['label' => \App\Enums\EpisodeFillerKind::getDescription($kind), 'value' => $count])->values()->all()"
                        />
                    </section>

                    <section>
                        <h2 class="mb-3 pl-1 text-lg font-bold">{{ __('Community') }}</h2>

                        <div class="flex flex-col gap-3">
                            <div class="flex flex-wrap gap-3">
                                <x-stats.tile class="flex-1 min-w-40" :label="__('Users')" :value="$community['total']" :detail="trans_choice('{0} None new in 30 days|[1,*] +:count in 30 days', $community['recent'], ['count' => number_format($community['recent'])])" />
                                <x-stats.tile class="flex-1 min-w-40" :label="__('Page Views')" :value="$community['views']" :detail="__('In the last 30 days')" />
                            </div>

                            <x-stats.column-chart :title="__('New Users')" :points="$community['daily']" :labels="collect($community['daily'])->keys()->mapWithKeys(fn (string $day) => [$day => \Illuminate\Support\Carbon::parse($day)->isoFormat('MMM D')])->all()" :tick-every="7" />
                        </div>
                    </section>

                    @if ($accounts !== null)
                        <section>
                            <h2 class="mb-3 pl-1 text-lg font-bold">{{ __('User Insights') }}</h2>

                            <div class="flex flex-col gap-3">
                                <x-stats.online-now :counts="$onlineCounts" />

                                <div class="flex flex-wrap gap-3">
                                    @foreach ([
                                        [__('Pro'), $accounts['pro'], __('Pro'), __('Not Pro')],
                                        [__('Kurozora+'), $accounts['subscribed'], __('Subscribed'), __('Not Subscribed')],
                                        [__('Email'), $accounts['unconfirmed'], __('Unconfirmed'), __('Confirmed')],
                                    ] as [$chartTitle, $count, $countName, $restName])
                                        <x-stats.donut-chart
                                            class="flex-1 min-w-72"
                                            :title="$chartTitle"
                                            :segments="[
                                                ['label' => $countName, 'value' => $count, 'color' => 'tint'],
                                                ['label' => $restName, 'value' => max(0, $community['total'] - $count), 'color' => 'rest'],
                                            ]"
                                            :is-center-share="true"
                                            :center-label="$countName"
                                        />
                                    @endforeach
                                </div>

                                <x-stats.donut-chart
                                    :title="__('Users per Plan')"
                                    :segments="collect($accounts['plans'])->sortKeys()->map(fn (int $count, string $productName) => ['label' => $productName, 'value' => $count])->values()->all()"
                                />
                            </div>
                        </section>

                        <section>
                            <h2 class="mb-3 pl-1 text-lg font-bold">{{ __('Apple Root Certificates') }}</h2>

                            @include('stats.partials.root-certs', ['rootCertsStatus' => $rootCertsStatus])
                        </section>
                    @endif
                </div>
            </section>
        </div>
    </main>
</x-base-layout>
