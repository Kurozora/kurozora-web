@props(['paginator', 'island', 'action' => 'loadMore'])

<a
    {{ $attributes->merge(['class' => 'sr-only bottom-0 left-0']) }}
    aria-hidden="true"
    data-load-more
    x-init="$el.parentElement.querySelectorAll('[data-load-more]').forEach((sentinel) => sentinel === $el || sentinel.remove())"
    @if ($paginator->hasMorePages())
        href="{{ $paginator->nextPageUrl() }}"
        tabindex="-1"
        wire:intersect.once.margin.50%.0px="{{ $action }}"
        wire:island.append="{{ $island }}"
    @endif
></a>
