@props(['kind', 'seasonOfYear' => season_of_year(), 'year' => now()->year, 'onEachSide' => 2])

@php
    $seasonIndexRouteName = match ($kind) {
        \App\Enums\UserLibraryKind::Game => 'games.seasons.index',
        \App\Enums\UserLibraryKind::Manga => 'manga.seasons.index',
        \App\Enums\UserLibraryKind::Novel => 'novels.seasons.index',
        \App\Enums\UserLibraryKind::LiveAction => 'live-action.seasons.index',
        default => 'anime.seasons.index'
    };
    $seasonYearRouteName = match ($kind) {
        \App\Enums\UserLibraryKind::Game => 'games.seasons.year.season',
        \App\Enums\UserLibraryKind::Manga => 'manga.seasons.year.season',
        \App\Enums\UserLibraryKind::Novel => 'novels.seasons.year.season',
        \App\Enums\UserLibraryKind::LiveAction => 'live-action.seasons.year.season',
        default => 'anime.seasons.year.season'
    };
    $scheduleKind = \App\Enums\ScheduleKind::fromValue((int) $kind);
    $seasonArchiveRouteName = match ($kind) {
        \App\Enums\UserLibraryKind::Game => 'games.seasons.archive',
        \App\Enums\UserLibraryKind::Manga => 'manga.seasons.archive',
        \App\Enums\UserLibraryKind::Novel => 'novels.seasons.archive',
        \App\Enums\UserLibraryKind::LiveAction => 'live-action.seasons.archive',
        default => 'anime.seasons.archive'
    };
@endphp

<div class="flex flex-wrap gap-4 justify-between items-baseline">
    <div class="flex gap-2 pl-4 pr-4 overflow-x-scroll no-scrollbar safe-area-inset-bleed">
        {{-- Previous page --}}
        @php
            // Capture current values
            $previousSeasonOfYear = $seasonOfYear;
            $previousYear = $year;

            // Determine next season and year
            $nextSeasonOfYear = $previousSeasonOfYear->previous();
            $nextYear = $previousSeasonOfYear->value === \App\Enums\SeasonOfYear::Winter ? $previousYear - 1 : $previousYear;

            // Update backing values
            $previousYear = $nextYear;
            $previousSeasonOfYear = $nextSeasonOfYear;
        @endphp

        @if ($nextYear < 1917 && $nextSeasonOfYear->value === \App\Enums\SeasonOfYear::Fall)
            <a class="pl-4 pr-4 pb-2 whitespace-nowrap border-b border-primary hover:border-tint" href="{{ route($seasonIndexRouteName) }}" wire:navigate>
                {{ __('Current') }}
            </a>
        @else
            <a class="pl-4 pr-4 pb-2 whitespace-nowrap border-b border-primary hover:border-tint" href="{{ route($seasonYearRouteName, [$nextYear, $nextSeasonOfYear->key]) }}" wire:navigate>
                {{ $nextSeasonOfYear->key . ' ' . $nextYear }}
            </a>
        @endif

        {{-- Current position --}}
        @php
            $active = request()->routeIs($seasonYearRouteName, [$year, $seasonOfYear->key]);
        @endphp
        <a class="pl-4 pr-4 pb-2 whitespace-nowrap border-b {{ $active ? 'border-tint' : 'border-primary hover:border-tint' }}" href="{{ route($seasonYearRouteName, [$year, $seasonOfYear->key]) }}" wire:navigate>
            {{ $seasonOfYear->key . ' ' . $year }}
        </a>

        {{-- Next position --}}
        @php
            // Capture current values
            $previousSeasonOfYear = $seasonOfYear;
            $previousYear = $year;
        @endphp

        @foreach (range(0, $onEachSide - 1) as $ignored)
            @php
                // Determine next season and year
                $nextSeasonOfYear = $previousSeasonOfYear->next();
                $nextYear = $previousSeasonOfYear->value === \App\Enums\SeasonOfYear::Fall ? $previousYear + 1 : $previousYear;

                // Update backing values
                $previousYear = $nextYear;
                $previousSeasonOfYear = $nextSeasonOfYear;
            @endphp
            <a class="pl-4 pr-4 pb-2 whitespace-nowrap border-b border-primary hover:border-tint" href="{{ route($seasonYearRouteName, [$nextYear, $nextSeasonOfYear->key]) }}" wire:navigate>
                {{ $nextSeasonOfYear->key . ' ' . $nextYear }}
            </a>
        @endforeach

        {{-- Schedule --}}
        @php
            $active = request()->routeIs('schedule');
        @endphp
        <a class="pl-4 pr-4 pb-2 whitespace-nowrap border-b {{ $active ? 'border-tint' : 'border-primary hover:border-tint' }}" href="{{ $scheduleKind->url() }}" wire:navigate>
            {{ __('Schedule') }}
        </a>

        {{-- Archive --}}
        @php
            $active = request()->routeIs($seasonArchiveRouteName, [$year, $seasonOfYear->key]);
        @endphp
        <a class="pl-4 pr-4 pb-2 whitespace-nowrap border-b {{ $active ? 'border-tint' : 'border-primary hover:border-tint' }}" href="{{ route($seasonArchiveRouteName) }}" wire:navigate>
            {{ __('Archive') }}
        </a>
    </div>

    <div
        class="flex flex-wrap gap-1 pl-4 pr-4"
        x-data="{
            year: null,
            season: '{{ $seasonOfYear->key }}',
            goToSeason() {
                let year = this.year;
                let season = this.season;

                if (year && typeof parseInt(year) === 'number' && typeof season === 'string') {
                    window.location = '{{ route($seasonIndexRouteName) }}/' + year  + '/' + season
                }
            }
        }"
    >
        <p class="m-auto">{{ __('Jump to') }}</p>

        <x-label>
            <x-select x-model="season">
                @foreach (\App\Enums\SeasonOfYear::asSelectArray() as $seasonOfYearValue)
                    <option value="{{ $seasonOfYearValue }}">{{ __($seasonOfYearValue) }}</option>
                @endforeach
            </x-select>
            <x-input-error for="season"></x-input-error>
        </x-label>

        <x-label>
            <x-input class="w-24" name="year" type="number" placeholder="{{ __('Year') }}" x-model="year" />
            <x-input-error for="year"></x-input-error>
        </x-label>

        <x-button x-on:click="goToSeason()">{{ __('Go') }}</x-button>
    </div>
</div>
