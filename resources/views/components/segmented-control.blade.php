@props(['label', 'options', 'selected' => null, 'wireModel' => null, 'expression' => null, 'variant' => 'primary'])

@php
    $trackCSS = match ($variant) {
        'secondary' => 'bg-secondary',
        default => 'bg-primary',
    };
@endphp

<div {{ $attributes->merge(['class' => 'flex gap-1 pt-0.5 pb-0.5 pl-0.5 pr-0.5 rounded-full ' . $trackCSS]) }} role="radiogroup" aria-label="{{ $label }}">
    @foreach ($options as $value => $title)
        <button
            class="flex-1 min-w-0 pt-1.5 pb-1.5 pl-2 pr-2 rounded-full text-sm font-medium truncate transition-colors duration-150 aria-checked:bg-tertiary aria-checked:shadow-sm"
            type="button"
            role="radio"
            aria-checked="{{ (string) $value === (string) $selected ? 'true' : 'false' }}"
            data-segment="{{ $value }}"
            @if ($expression) x-bind:aria-checked="String({{ $expression }}) === '{{ $value }}'" @endif
            @if ($wireModel) wire:click="$set('{{ $wireModel }}', '{{ $value }}')" @endif
        >{{ $title }}</button>
    @endforeach
</div>
