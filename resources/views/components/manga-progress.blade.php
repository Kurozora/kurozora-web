@props(['manga'])

@php
    $library = $manga->library->first();
    $library?->setRelation('trackable', $manga);
    $mangaReading = [
        'id' => $manga->id,
        'type' => $manga->getMorphClass(),
        'label' => $library?->progressLabel(),
        'tracking' => $library !== null,
    ];
@endphp

{{-- How much the reader has read; chapters and volumes are marked on their own pages. --}}
<a
    class="pl-3 pr-3 pt-2 pb-2 bg-secondary text-xs font-semibold whitespace-nowrap rounded-full shadow-md hover:bg-tertiary"
    href="{{ route('manga.chapters', $manga) }}"
    wire:navigate
    x-data="{{ Js::from($mangaReading) }}"
    x-on:manga-reading-updated.window="if ($event.detail.id === id) label = $event.detail.label"
    x-on:library-updated.window="if ($event.detail.type === type && $event.detail.id === id) tracking = $event.detail.status >= 0"
    x-show="tracking"
    x-text="label ?? {{ Js::from(__('Chapters')) }}"
    title="{{ __('Mark chapters and volumes as read') }}"
    @style(['display: none' => $library === null])
>{{ $library?->progressLabel() ?? __('Chapters') }}</a>
