@props(['label'])

<div
    x-data="dropdown(true)"
    x-on:close.stop="open = false"
    x-on:menu-opened.window="closeUnless($event)"
    x-on:settings-opened.window="open = false"
    {{ $attributes }}
>
    <x-dropdown.panel class="fixed z-1000 w-max min-w-56" role="menu" :aria-label="$label" x-on:click.outside="closeFromOutside($event)">
        <div class="p-1 rounded-xl border border-primary shadow-xl bg-secondary" data-dropdown-surface>
            {{ $slot }}
        </div>
    </x-dropdown.panel>
</div>
