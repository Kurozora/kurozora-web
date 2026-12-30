@props(['item', 'height', 'isPreview' => false])

@if ($isPreview)
    <x-feed.poll-image :option="$item" :height="$height" :data-board-shape="$item->shape()" />
@else
    <a href="{{ $item->subjectType()->url($item->subject) }}" title="{{ $item->name() }}" aria-label="{{ $item->name() }}" wire:navigate>
        <x-feed.poll-image :option="$item" :height="$height" :data-board-shape="$item->shape()" />
    </a>
@endif
