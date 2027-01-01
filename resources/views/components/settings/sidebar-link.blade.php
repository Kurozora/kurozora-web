@props(['href', 'title', 'key' => null, 'image' => null, 'brand' => null, 'active' => false, 'external' => false])

<x-sidebar-nav-link
    :href="$href"
    :active="$active"
    :external="$external"
    :data-settings-row="$key"
    :class="$external ? 'no-external-icon' : ''"
    :target="$external ? '_blank' : null"
    :rel="$external ? 'noopener' : null"
    :wire:navigate="!$external"
>
    @if ($image || $brand || isset($icon))
        <span class="shrink-0">
            @if ($image || $brand)
                <x-settings.icon :image="$image" :brand="$brand" />
            @else
                {{ $icon }}
            @endif
        </span>
    @endif

    <span class="flex-1 min-w-0">{{ $title }}</span>

    {{ $accessory ?? '' }}
</x-sidebar-nav-link>
