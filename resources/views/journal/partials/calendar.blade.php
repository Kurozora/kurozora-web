@php
    $locale = app()->getLocale();
    $today = \Carbon\CarbonImmutable::now($month->getTimezone())->toDateString();
@endphp

<section class="pb-6 xl:safe-area-inset" data-journal-calendar>
    <div class="flex flex-col gap-4" data-journal-calendar-layout>
        <div class="flex-1 min-w-0 pl-4 pr-4">
            <div class="flex items-center justify-between gap-2 pb-4">
                <div>
                    <h2 class="text-xl font-bold">{{ $month->locale($locale)->isoFormat('MMMM YYYY') }}</h2>

                    @if (!empty($monthViewings))
                        <p class="text-sm text-secondary">{{ $presenter->summary($monthViewings) }}</p>
                    @endif
                </div>

                <div class="flex items-center gap-1">
                    @if ($previousMonth)
                        <a class="inline-flex items-center justify-center pt-2 pr-2 pb-2 pl-2 rounded-md text-secondary hover:text-primary hover:bg-tertiary" href="{{ route('journal.index', ['view' => 'calendar', 'month' => $previousMonth->format('Y-m')]) }}" title="{{ __('Previous Month') }}" aria-label="{{ __('Previous Month') }}" data-journal-month="previous">
                            @svg('chevron_backward', 'fill-current', ['width' => '14', 'aria-hidden' => 'true'])
                        </a>
                    @endif

                    @if ($nextMonth)
                        <a class="inline-flex items-center justify-center pt-2 pr-2 pb-2 pl-2 rounded-md text-secondary hover:text-primary hover:bg-tertiary" href="{{ route('journal.index', ['view' => 'calendar', 'month' => $nextMonth->format('Y-m')]) }}" title="{{ __('Next Month') }}" aria-label="{{ __('Next Month') }}" data-journal-month="next">
                            @svg('chevron_forward', 'fill-current', ['width' => '14', 'aria-hidden' => 'true'])
                        </a>
                    @endif
                </div>
            </div>

            <div class="grid text-xs font-semibold text-center text-secondary pb-2" style="grid-template-columns: repeat(7, minmax(0, 1fr));" aria-hidden="true">
                @for ($weekday = 0; $weekday < 7; $weekday++)
                    <span>{{ $gridStart->addDays($weekday)->locale($locale)->isoFormat('ddd') }}</span>
                @endfor
            </div>

            <div class="grid" style="grid-template-columns: repeat(7, minmax(0, 1fr)); grid-auto-rows: 48px;" data-journal-calendar-grid>
                @for ($offset = 0; $offset < $weekCount * 7; $offset++)
                    @php
                        $date = $gridStart->addDays($offset);
                        $key = $date->toDateString();
                        $day = $monthDays->get($key);
                        $isSelected = $key === $selectedKey;
                        $isToday = $key === $today;
                        $shownEntries = $day ? array_slice($day->entries, 0, 2) : [];
                        $hiddenCount = $day ? count($day->entries) - count($shownEntries) : 0;
                    @endphp

                    @if (!$date->isSameMonth($month))
                        <span aria-hidden="true"></span>
                    @else
                        <button
                            class="relative flex flex-col items-center min-w-0 border-t border-primary"
                            type="button"
                            aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                            aria-label="{{ $date->locale($locale)->isoFormat('LL') }}{{ $day ? ', ' . $presenter->episodeCount(count($day->viewings())) : '' }}"
                            data-journal-day="{{ $key }}"
                            @if ($day && !$isSelected) data-journal-day-url="{{ route('journal.day', ['date' => $key], false) }}" @endif
                        >
                            <span
                                @class(['flex items-center justify-center shrink-0 mt-1 rounded-full text-lg', 'font-semibold' => $isToday || $isSelected, 'text-tint' => $isToday && !$isSelected, 'bg-tint btn-text-tinted' => $isSelected])
                                style="width: 32px; height: 32px;"
                                data-journal-day-number
                                @if ($isToday) data-journal-today @endif
                            >{{ $date->day }}</span>

                            @if ($day)
                                <span class="rounded-full" style="width: 5px; height: 5px; margin-top: 3px; background-color: var(--secondary-text-color);" data-journal-day-dot></span>

                                <span class="relative justify-center w-full" style="display: none; gap: 6px; padding: 0 6px; margin-top: 8px;" data-journal-day-posters>
                                    @foreach ($shownEntries as $entry)
                                        @php
                                            $anime = $presenter->anime($entry->animeID);
                                            $posterMedia = $anime?->getFirstMedia(\App\Enums\MediaCollection::Poster);
                                        @endphp

                                        <span
                                            class="relative block shrink-0 overflow-hidden"
                                            style="width: 100%; max-width: 80px; aspect-ratio: 2 / 3; border-radius: 27.5% / 18.333%; {{ $isSelected ? 'outline: 2px solid var(--tint-color); outline-offset: 1px;' : '' }} {{ $posterMedia?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
                                            data-journal-day-poster
                                        >
                                            <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $anime?->getFirstMediaFullUrl(\App\Enums\MediaCollection::Poster()) ?? asset('images/placeholders/anime_poster.webp') }}" alt="{{ $anime?->title }} Poster">

                                            <span class="absolute top-0 left-0 w-full h-full border border-solid border-black/20" style="border-radius: inherit;"></span>
                                        </span>
                                    @endforeach

                                    @if (count($day->entries) > 1)
                                        <span class="absolute text-xs font-bold text-white rounded-full" style="right: 10px; bottom: 4px; padding: 1px 6px; background-color: rgb(0 0 0 / 70%);" data-journal-day-remaining="{{ $hiddenCount }}" @if ($hiddenCount === 0) hidden @endif>{{ __('+:x', ['x' => max($hiddenCount, 1)]) }}</span>
                                    @endif
                                </span>
                            @endif
                        </button>
                    @endif
                @endfor
            </div>
        </div>

        <div class="min-w-0" data-journal-day-column>
            @if ($selectedDay)
                <div data-journal-day-list="{{ $selectedDay->key }}">
                    @foreach ($selectedDay->entries as $entry)
                        <x-journal.entry-row :entry="$entry" :presenter="$presenter" view-mode="calendar" />
                    @endforeach
                </div>
            @endif

            <p class="pt-8 pb-8 text-center text-secondary" data-journal-day-empty @if ($selectedDay) hidden @endif>{{ __('Nothing Watched') }}</p>
        </div>
    </div>
</section>
