@props(['name' => null, 'value' => '', 'selected' => false, 'expression' => null, 'icon' => null])

<x-menu.item
    role="menuitemradio"
    aria-checked="{{ $selected ? 'true' : 'false' }}"
    :x-bind:aria-checked="$expression"
    value="{{ $value }}"
    :data-search-choice="$name"
    :icon="$icon"
    {{ $attributes }}
>
    <span class="flex items-center gap-2 {{ $icon ? 'justify-between' : '' }}">
        <span
            class="shrink-0 {{ $selected ? '' : 'invisible' }}"
            data-menu-check
            @if ($icon) style="order: 1;" @endif
            @if ($expression) x-bind:class="{ 'invisible': !({{ $expression }}) }" @endif
        >@svg('checkmark', 'fill-current', ['width' => 12])</span>
        {{ $slot }}
    </span>
</x-menu.item>
