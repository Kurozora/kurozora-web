@props(['item', 'width', 'isPreview' => false])

@php($isTall = in_array($item->shape(), ['poster', 'book', 'film'], true))

<div class="flex items-center justify-center shrink-0" style="width: {{ $width }}; aspect-ratio: 112 / 160;">
    <x-feed.board-item :item="$item" :height="$isTall ? 'calc(' . $width . ' / 0.7)' : $width" :is-preview="$isPreview" />
</div>
