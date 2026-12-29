@props(['icon' => null, 'label', 'subtitle' => null, 'states' => [], 'isMenu' => false])

@php
    $states = $states ?: [['icon' => $icon, 'label' => $label, 'when' => null]];
@endphp

<div class="relative" data-submenu {{ $attributes }}>
    <button type="button" data-submenu-trigger @if ($isMenu) role="menuitem" aria-haspopup="menu" tabindex="-1" @endif class="flex items-center gap-2 w-full pl-2 pr-2 pt-1.5 pb-1.5 text-xs text-left rounded-lg focus:outline-hidden focus-visible:bg-tint focus-visible:btn-text-tinted">
        @foreach ($states as $state)
            <span class="flex grow items-center gap-2" @if ($state['when']) data-sidebar-when="{{ $state['when'] }}" @endif>
                <x-menu.label :icon="$state['icon']" :subtitle="$subtitle">{{ $state['label'] }}</x-menu.label>
            </span>
        @endforeach

        <span class="shrink-0">
            @svg('chevron_forward', 'fill-current', ['width' => 10])
        </span>
    </button>

    <div data-submenu-flyout @if ($isMenu) role="menu" aria-label="{{ $label }}" @endif class="invisible opacity-0 transition-opacity duration-150 absolute z-10 p-1 w-max max-w-xs rounded-xl border border-primary shadow-xl bg-secondary">
        <button type="button" data-submenu-header class="hidden items-center gap-2 w-full pl-2 pr-2 pt-1.5 pb-1.5 text-xs text-left rounded-lg">
            @foreach ($states as $state)
                <span class="flex grow items-center gap-2" @if ($state['when']) data-sidebar-when="{{ $state['when'] }}" @endif>
                    <x-menu.label :icon="$state['icon']" :subtitle="$subtitle">{{ $state['label'] }}</x-menu.label>
                </span>
            @endforeach

            <span data-submenu-chevron class="shrink-0 rotate-90">
                @svg('chevron_forward', 'fill-current', ['width' => 10])
            </span>
        </button>

        <x-hr data-overlay-divider class="hidden my-1" />

        {{ $slot }}
    </div>
</div>
