@props(['href' => null, 'title', 'key' => null, 'image' => null, 'brand' => null, 'detail' => null, 'external' => false, 'navigates' => true, 'separated' => false])

@php
    $tag = $href ? 'a' : 'button';
@endphp

@if ($separated)
    <x-settings.separator />
@endif

<{{ $tag }}
    {{ $attributes->merge(['class' => 'flex items-center gap-3 w-full h-11 pl-4 pr-4 text-left transition duration-150 ease-in-out hover:bg-tertiary']) }}
    @if ($href)
        href="{{ $href }}"
    @else
        type="button"
    @endif
    @if ($key)
        data-settings-row="{{ $key }}"
    @endif
    @if ($external)
        target="_blank"
        rel="noopener"
    @elseif ($href && $navigates)
        wire:navigate
        data-navigation-link
    @endif
>
    @if ($image || $brand)
        <span class="shrink-0">
            <x-settings.icon :image="$image" :brand="$brand" />
        </span>
    @elseif (isset($icon))
        {{ $icon }}
    @endif

    <span class="flex-1 min-w-0 truncate">{{ $slot->isEmpty() ? $title : $slot }}</span>

    @if (isset($accessory))
        {{ $accessory }}
    @elseif ($detail)
        <span class="shrink-0 text-secondary">{{ $detail }}</span>
    @endif

    @if ($navigates && !$external)
        <span class="shrink-0 text-secondary">
            @svg('chevron_forward', 'fill-current', ['width' => 12])
        </span>
    @endif
</{{ $tag }}>
