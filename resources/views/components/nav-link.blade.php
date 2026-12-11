@props(['active', 'disabled' => false])

@php
    $classes = ($active ?? false)
                ? 'hidden md:inline-flex items-center h-full pl-1 pr-1 pt-1 border-b border-tint text-sm font-medium whitespace-nowrap leading-5 text-primary focus:outline-hidden focus:border-tint transition duration-150 ease-in-out'
                : 'hidden md:inline-flex items-center h-full pl-1 pr-1 pt-1 border-b border-transparent text-sm font-medium whitespace-nowrap leading-5 text-secondary hover:text-primary hover:border-primary focus:outline-hidden focus:text-primary focus:border-primary transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }} {{ $disabled ? 'disabled' : '' }}>
    {{ $slot }}
</a>
