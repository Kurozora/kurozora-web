@props(['chip'])

@php
    $filterTitle = $chip['filterTitle'] === null ? '' : $chip['filterTitle'] . ': ';
@endphp

<button
    class="inline-flex items-center gap-1.5 shrink-0 h-8 pl-3 pr-3 bg-secondary text-tint text-sm font-semibold whitespace-nowrap rounded-full transition duration-150 ease-in-out hover:bg-tertiary"
    type="button"
    value="{{ $chip['value'] }}"
    aria-label="{{ __('Remove :x', ['x' => $filterTitle . ($chip['isExcluded'] ? __('Exclude :x', ['x' => $chip['title']]) : $chip['title'])]) }}"
    data-search-chip="{{ $chip['name'] }}"
>
    <span>{{ $filterTitle }}<span class="{{ $chip['isExcluded'] ? 'line-through' : '' }}">{{ $chip['title'] }}</span></span>

    @svg('xmark', 'fill-current shrink-0', ['width' => 9])
</button>
