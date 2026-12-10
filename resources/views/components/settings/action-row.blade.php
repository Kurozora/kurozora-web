@props(['href' => null, 'variant' => 'tinted', 'navigates' => true])

@php
    $class = 'flex items-center w-full h-11 pl-4 pr-4 transition duration-150 ease-in-out hover:bg-tertiary ' . match ($variant) {
        'destructive' => 'justify-center text-red-500',
        default => 'text-tint',
    };
@endphp

@if ($href)
    <a
        {{ $attributes->merge(['class' => $class]) }}
        href="{{ $href }}"
        @if ($navigates)
            wire:navigate
        @endif
    >{{ $slot }}</a>
@else
    <button
        {{ $attributes->merge(['class' => $class, 'type' => 'button']) }}
    >{{ $slot }}</button>
@endif
