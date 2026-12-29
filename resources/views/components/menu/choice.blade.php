@props(['name' => null, 'value' => '', 'selected' => false, 'expression' => null])

<x-menu.item
    role="menuitemradio"
    aria-checked="{{ $selected ? 'true' : 'false' }}"
    :x-bind:aria-checked="$expression"
    value="{{ $value }}"
    :data-search-choice="$name"
    {{ $attributes }}
>
    <span class="flex items-center gap-2">
        <span
            class="shrink-0 {{ $selected ? '' : 'invisible' }}"
            @if ($expression) x-bind:class="{ 'invisible': !({{ $expression }}) }" @endif
        >@svg('checkmark', 'fill-current', ['width' => 12])</span>
        {{ $slot }}
    </span>
</x-menu.item>
