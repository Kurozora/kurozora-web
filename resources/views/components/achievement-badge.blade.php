@props(['achievement'])

@php
    $symbolUrl = $achievement->getFirstMediaFullUrl(\App\Enums\MediaCollection::Symbol());
@endphp

<div class="flex flex-1 flex-col gap-1 items-center min-w-0" title="{{ $achievement->description }}">
    <div
        class="relative flex items-center justify-center w-14 h-14 rounded-full overflow-hidden"
        style="background: linear-gradient(140deg, var(--bg-tertiary-color), var(--bg-secondary-color));"
    >
        @if ($symbolUrl)
            <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $symbolUrl }}" alt="">
        @else
            <span class="text-2xl font-bold" aria-hidden="true">{{ mb_substr($achievement->name, 0, 1) }}</span>
        @endif

        <div class="absolute top-0 left-0 h-full w-full border-2 border-black/20 rounded-full"></div>
    </div>

    <p class="w-full text-xs text-center text-secondary truncate">{{ $achievement->name }}</p>
</div>
