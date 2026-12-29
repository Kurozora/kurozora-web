@props(['label', 'source' => null])

<button
    type="button"
    title="{{ $label }}"
    aria-label="{{ $label }}"
    @if ($source)
        role="radio"
        x-bind:aria-checked="source === '{{ $source }}'"
        x-bind:class="source === '{{ $source }}' ? 'border-tint text-tint' : 'border-transparent'"
        x-bind:style="source === '{{ $source }}' && 'background-color: color-mix(in srgb, var(--tint-color) 10%, transparent);'"
        x-on:click="selectSource('{{ $source }}')"
    @endif
    {{ $attributes->merge(['class' => 'inline-flex items-center justify-center shrink-0 w-full h-full border-2 bg-secondary rounded-full font-semibold hover:bg-tertiary disabled:opacity-50 disabled:cursor-default' . ($source ? '' : ' border-transparent')]) }}
>
    {{ $slot }}
</button>
