@props(['href', 'title', 'key' => null, 'image' => null, 'brand' => null, 'detail' => null, 'external' => false, 'separated' => false])

@if ($separated)
    <x-settings.separator />
@endif

<a
    {{ $attributes->merge(['class' => 'flex items-center gap-3 h-11 pl-4 pr-4 transition duration-150 ease-in-out hover:bg-tertiary']) }}
    href="{{ $href }}"
    @if ($key)
        data-settings-row="{{ $key }}"
    @endif
    @if ($external)
        target="_blank"
        rel="noopener"
    @else
        wire:navigate
    @endif
>
    @if ($image || $brand)
        <span class="shrink-0">
            <x-settings.icon :image="$image" :brand="$brand" />
        </span>
    @elseif (isset($icon))
        {{ $icon }}
    @endif

    <span class="flex-1 min-w-0 truncate">{{ $title }}</span>

    @if (isset($accessory))
        {{ $accessory }}
    @elseif ($detail)
        <span class="shrink-0 text-secondary">{{ $detail }}</span>
    @endif

    @unless ($external)
        <span class="shrink-0 text-secondary">
            @svg('chevron_forward', 'fill-current', ['width' => 12])
        </span>
    @endunless
</a>
