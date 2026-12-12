@props(['disabled' => false, 'chevronClass' => 'btn-text-tinted', 'chevronStrokeWidth' => '2', 'rounded' => 'md', 'borderEnabled' => true])

@php
    $rounded = match ($rounded) {
        'full' => 'rounded-full',
        default => 'rounded-md'
    }
@endphp

<div class="inline-block relative">
    <select {{ $disabled ? 'disabled' : '' }} {!! $attributes->merge(['class' => 'form-select bg-none w-full shadow-xs ' . $rounded . ' transition ease-in-out duration-150 focus:outline-hidden focus:ring-tint ' . ($borderEnabled ? 'border border-transparent focus:border-tint disabled:border-gray-300' : 'border-0')]) !!}>
        {{ $slot }}
    </select>

    <div class="absolute inset-y-0 right-0 flex items-center pr-1 pl-1 pointer-events-none">
        @svg('chevron_down_stroke', 'stroke-current ' . $chevronClass, ['fill' => 'none', 'width' => 24, 'stroke-width' => $chevronStrokeWidth])
    </div>
</div>
