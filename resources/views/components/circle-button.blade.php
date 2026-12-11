@props(['color' => null, 'size' => 'md', 'disabled' => false])

@php
    $sizeCSS = match ($size) {
        'lg' => 'w-9 h-9',
        default => 'w-8 h-8',
    };

    $colorCSS = match ($color) {
        'transparent' => '',
        'glass' => 'bg-blur backdrop-blur-sm text-primary shadow-md hover:bg-tertiary active:bg-blur active:border-tint active:ring-tint',
        default => 'bg-secondary text-tint shadow-md hover:bg-tertiary hover:text-tint-800 active:bg-secondary active:text-tint active:border-tint active:ring-tint',
    };
@endphp

<button {{ $attributes->merge(['class' => 'inline-flex items-center justify-center pl-2 pr-2 pt-1 pb-1 border border-transparent text-xs font-semibold uppercase tracking-widest rounded-full transition ease-in-out duration-150 disabled:bg-gray-200 disabled:border-gray-300 disabled:text-gray-400 disabled:cursor-default ' . $sizeCSS . ' ' . $colorCSS ]) }} {{ $disabled ? 'disabled' : '' }}>
    {{ $slot }}
</button>
