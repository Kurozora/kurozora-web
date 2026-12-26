@props(['selected' => false, 'href' => null])

@php
    $tabClasses = 'flex-1 pt-3 pb-3 text-sm text-center font-semibold border-b-2 ' . ($selected ? 'border-tint text-tint' : 'border-transparent text-secondary');
@endphp

@if ($href)
    <a href="{{ $href }}" @if ($selected) aria-current="page" @endif {{ $attributes->merge(['class' => $tabClasses]) }}>{{ $slot }}</a>
@else
    <button type="button" @if ($selected) aria-current="true" @endif {{ $attributes->merge(['class' => $tabClasses]) }}>{{ $slot }}</button>
@endif
