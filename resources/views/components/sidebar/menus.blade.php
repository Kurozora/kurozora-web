<x-menu.panel :label="__('Library')" data-sidebar-menu="heading">
    <x-menu.item role="menuitem" data-sidebar-action="customize">{{ __('Customize…') }}</x-menu.item>

    <x-menu.item role="menuitemcheckbox" data-sidebar-action="toggle-counts">
        <span class="flex items-center justify-between gap-2">
            {{ __('Show Counts') }}
            <span class="invisible" data-sidebar-check>@svg('checkmark', 'fill-current', ['width' => 10])</span>
        </span>
    </x-menu.item>

    <x-menu.item role="menuitem" data-sidebar-action="reset">{{ __('Reset') }}</x-menu.item>

    <x-menu.item role="menuitem" data-sidebar-action="done">{{ __('Done') }}</x-menu.item>
</x-menu.panel>

<template data-sidebar-pin-template>
    <x-sidebar.pin />
</template>
