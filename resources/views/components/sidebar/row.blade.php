@props(['title', 'icon', 'name' => null, 'active' => false, 'hiddenByDefault' => false, 'countKey' => null])

<div
    @class([
        'relative flex items-center rounded-xl transition duration-150 ease-in-out',
        'btn-text-tinted' => $active,
        'text-secondary hover:bg-tint-800 hover:btn-text-tinted' => !$active,
    ])
    @if ($name)
        data-sidebar-row="{{ $name }}"
    @endif
    @if ($hiddenByDefault)
        data-sidebar-hidden-by-default
        hidden
    @endif
>
    @if ($name)
        <x-sidebar.checkbox class="absolute z-10 ml-2" :label="$title" />
    @endif

    <x-sidebar-nav-link {{ $attributes->merge(['class' => 'grow min-w-0', 'style' => $name ? 'color: inherit;' : null]) }} wire:navigate :active="$active" :data-sidebar-library="$countKey">
        @if ($name)
            <span class="shrink-0 w-4" hidden data-sidebar-checkbox-space></span>
        @endif

        @svg($icon, 'fill-current shrink-0', ['width' => '18'])

        <span class="truncate">{{ $title }}</span>

        {{ $slot }}

        @if ($countKey !== null)
            <span class="ml-auto pl-2 text-xs tabular-nums transition-opacity duration-200 opacity-0" data-sidebar-count="{{ $countKey }}"></span>
        @endif
    </x-sidebar-nav-link>
</div>
