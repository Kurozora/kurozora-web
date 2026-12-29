@props(['word'])

@php
    $subjectKind = $word->getSubjectKind();
    $subjectTitle = $word->getSubjectTitle();
@endphp

@switch($subjectKind)
    @case('characters')
    @case('people')
    @case('studios')
        <x-picture class="shrink-0 w-24 h-24 rounded-full overflow-hidden" :border="true" borderRoundness="rounded-full">
            <img
                class="w-full h-full object-cover"
                src="{{ $word->getHintImageUrl() }}"
                title="{{ $subjectTitle }}"
                alt="{{ $subjectTitle }}"
            >
        </x-picture>
        @break
    @case('songs')
        <x-picture class="shrink-0 w-24 h-24 rounded-lg overflow-hidden" :border="true">
            <img
                class="w-full h-full object-cover"
                src="{{ $word->getHintImageUrl() }}"
                title="{{ $subjectTitle }}"
                alt="{{ $subjectTitle }}"
            >
        </x-picture>
        @break
    @default
        @php
            $kind = match ($subjectKind) {
                'literatures' => \App\Enums\UserLibraryKind::Manga,
                'games' => \App\Enums\UserLibraryKind::Game,
                default => \App\Enums\UserLibraryKind::Anime,
            };
        @endphp

        <x-media-artwork :kind="$kind" style="width: {{ $kind === \App\Enums\UserLibraryKind::Game ? '6rem' : '4.2rem' }}; height: 6rem;">
            <img
                class="w-full h-full object-cover"
                src="{{ $word->getHintImageUrl() }}"
                title="{{ $subjectTitle }}"
                alt="{{ $subjectTitle }}"
            >
        </x-media-artwork>
@endswitch
