@props(['icon' => null, 'subtitle' => null, 'href' => null, 'newTab' => true])

@php
    $itemClasses = 'flex items-center gap-2 w-full pl-2 pr-2 pt-1.5 pb-1.5 text-xs text-left rounded-lg hover:bg-tint hover:btn-text-tinted focus:bg-tint focus:btn-text-tinted focus:outline-hidden';
@endphp

@if ($href)
    <a href="{{ $href }}" @if ($newTab) target="_blank" @endif data-menu-item {{ $attributes->merge(['class' => $itemClasses . ' no-external-icon']) }}>
        <x-menu.label :icon="$icon" :subtitle="$subtitle">{{ $slot }}</x-menu.label>
    </a>
@else
    <button type="button" data-menu-item {{ $attributes->merge(['class' => $itemClasses]) }}>
        <x-menu.label :icon="$icon" :subtitle="$subtitle">{{ $slot }}</x-menu.label>
    </button>
@endif
