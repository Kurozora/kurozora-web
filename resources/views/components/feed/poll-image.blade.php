@props(['option', 'height'])

@php
    $type = $option->subjectType();
    $kind = match ($type->value) {
        \App\Enums\MentionableType::Anime => \App\Enums\UserLibraryKind::Anime,
        \App\Enums\MentionableType::Manga => \App\Enums\UserLibraryKind::Manga,
        \App\Enums\MentionableType::Game => \App\Enums\UserLibraryKind::Game,
        \App\Enums\MentionableType::LiveAction => \App\Enums\UserLibraryKind::LiveAction,
        default => null,
    };
    $width = in_array($kind, [\App\Enums\UserLibraryKind::Anime, \App\Enums\UserLibraryKind::Manga, \App\Enums\UserLibraryKind::LiveAction], true)
        ? "calc($height * 0.7)"
        : $height;
    $sizeStyle = "width: $width; height: $height;";
@endphp

@if ($kind !== null)
    <x-media-artwork {{ $attributes->merge(['style' => $sizeStyle]) }} :kind="$kind">
        <img class="w-full h-full object-cover" src="{{ $type->image($option->subject) }}" loading="lazy" alt="{{ $option->name() }} Poster">
    </x-media-artwork>
@else
    @php($radius = $type->is(\App\Enums\MentionableType::Song) ? '6%' : '9999px')

    <span {{ $attributes->merge(['class' => 'relative block shrink-0 overflow-hidden', 'style' => "$sizeStyle border-radius: $radius;"]) }}>
        <img class="w-full h-full object-cover" style="object-position: top;" src="{{ $type->image($option->subject) }}" loading="lazy" alt="{{ $option->name() }} Image">

        <span class="absolute top-0 left-0 h-full w-full border border-solid border-black/20" style="border-radius: inherit;"></span>
    </span>
@endif