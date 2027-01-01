@props(['paginator', 'island', 'action' => 'loadMore', 'marksEnd' => true])

@php
    $removesEarlierSentinels = "\$el.parentElement.querySelectorAll('[data-load-more]').forEach((sentinel) => sentinel === \$el || sentinel.remove())";
@endphp

@if ($paginator->hasMorePages())
    <a
        {{ $attributes->merge(['class' => 'sr-only bottom-0 left-1/2']) }}
        href="{{ $paginator->nextPageUrl() }}"
        tabindex="-1"
        aria-hidden="true"
        wire:navigate
        data-load-more
        x-init="{{ $removesEarlierSentinels }}"
        wire:intersect.once.margin.50%.0px="{{ $action }}"
        wire:island.append="{{ $island }}"
    ></a>
@elseif (!$marksEnd)
    <span hidden data-load-more x-init="{{ $removesEarlierSentinels }}"></span>
@elseif (!$paginator->onFirstPage())
    <x-end-of-list style="order: 9999" data-load-more x-init="{{ $removesEarlierSentinels }}" />
@endif
