@props(['entry', 'series', 'scale', 'presenter'])

@php
    $locale = app()->getLocale();
    $arrangement = $presenter->arrangement;
    $color = \App\Support\Journal\JournalPresenter::laneColor($series->colorIndex);
@endphp

@foreach ($entry->viewings as $viewing)
    @php
        $isRewatch = $viewing->isRewatch && $series->isCompleted;
        $date = $arrangement->date($viewing->localTimestamp)->locale($locale)->isoFormat($viewing->hasTime() ? 'lll' : 'll');
        $x = $scale->x($viewing->localTimestamp);
    @endphp

    <div class="relative" style="height: 61px;">
        <span class="absolute text-xs text-secondary whitespace-nowrap" style="left: {{ $x }}; top: calc(50% - 24px);">{{ $presenter->episodeTitle($viewing) }} · {{ $date }}</span>

        <span
            class="absolute rounded-full"
            style="left: calc({{ $x }} - 5px); top: calc(50% - 5px); width: 10px; height: 10px; background-color: {{ $isRewatch ? 'var(--bg-primary-color)' : 'var(--primary-text-color)' }}; border: 2px solid {{ $color }};"
            data-journal-mark
        ></span>
    </div>
@endforeach
