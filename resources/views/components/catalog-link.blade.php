@props(['model'])

@if ($model === null)
    <a {{ $attributes }}>{{ $slot }}</a>
@else
    @php
        $pinService = app(\App\Services\SidebarPinService::class);
    @endphp

    <a
        {{ $attributes->merge($pinService->menuAttributes($model)) }}
        href="{{ url($pinService->url($model)) }}"
        wire:navigate
    >{{ $slot }}</a>
@endif
