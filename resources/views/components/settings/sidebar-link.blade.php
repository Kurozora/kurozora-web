@props(['href', 'title', 'key' => null, 'image' => null, 'active' => false, 'external' => false])

<x-sidebar-nav-link
    :href="$href"
    :active="$active"
    :external="$external"
    :data-settings-row="$key"
    :class="$external ? 'no-external-icon' : ''"
    :target="$external ? '_blank' : null"
    :rel="$external ? 'noopener' : null"
>
    @if ($image || isset($icon))
        <span class="shrink-0" style="align-self: center">
            @if ($image)
                <x-app-icon size="28px" :image-url="asset('images/static/settings/' . $image . '.webp')" />
            @else
                {{ $icon }}
            @endif
        </span>
    @endif

    <span class="flex-1 min-w-0">{{ $title }}</span>

    {{ $accessory ?? '' }}
</x-sidebar-nav-link>
