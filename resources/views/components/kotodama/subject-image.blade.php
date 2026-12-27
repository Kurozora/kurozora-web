@props(['word'])

@php
    $square = 'w-24 h-24';
    $portrait = 'w-16 h-24';
    $squareRoundness = 'rounded-2xl';
    $artworkRoundness = 'rounded-lg';
@endphp

@switch($word->getSubjectKind())
    @case('literatures')
        <x-book-cover class="{{ $portrait }}">
            <img
                class="w-full h-full object-cover"
                src="{{ $word->getHintImageUrl() }}"
                title="{{ $word->getSubjectTitle() }}"
                alt="{{ $word->getSubjectTitle() }}"
            >
        </x-book-cover>
        @break
    @case('games')
        <x-picture class="shrink-0 {{ $square }} {{ $squareRoundness }} overflow-hidden" :border="true" :borderRoundness="$squareRoundness">
            <img
                class="w-full h-full object-cover"
                src="{{ $word->getHintImageUrl() }}"
                title="{{ $word->getSubjectTitle() }}"
                alt="{{ $word->getSubjectTitle() }}"
            >
        </x-picture>
        @break
    @case('characters')
    @case('people')
    @case('studios')
        <x-picture class="shrink-0 {{ $square }} rounded-full overflow-hidden" :border="true" borderRoundness="rounded-full">
            <img
                class="w-full h-full object-cover"
                src="{{ $word->getHintImageUrl() }}"
                title="{{ $word->getSubjectTitle() }}"
                alt="{{ $word->getSubjectTitle() }}"
            >
        </x-picture>
        @break
    @case('songs')
        <x-picture class="shrink-0 {{ $square }} {{ $artworkRoundness }} overflow-hidden" :border="true">
            <img
                class="w-full h-full object-cover"
                src="{{ $word->getHintImageUrl() }}"
                title="{{ $word->getSubjectTitle() }}"
                alt="{{ $word->getSubjectTitle() }}"
            >
        </x-picture>
        @break
    @default
        <x-picture class="shrink-0 {{ $portrait }} {{ $artworkRoundness }} overflow-hidden" :border="true">
            <img
                class="w-full h-full object-cover"
                src="{{ $word->getHintImageUrl() }}"
                title="{{ $word->getSubjectTitle() }}"
                alt="{{ $word->getSubjectTitle() }}"
            >
        </x-picture>
@endswitch
