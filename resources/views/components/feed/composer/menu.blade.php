@props(['name', 'title', 'message' => null, 'showsTitle' => true])

<x-menu.panel
    :label="$title"
    data-composer-menu="{{ $name }}"
    x-on:mousedown="$event.target.closest('[data-menu-item]') && $event.preventDefault()"
    x-on:click="if ($event.target.closest('[data-menu-item]')) open = false"
    {{ $attributes }}
>
    @if ($showsTitle)
        <x-menu.heading>{{ $title }}</x-menu.heading>
    @endif

    @if ($message)
        <p class="pl-2 pr-2 pb-2 text-xs text-secondary" style="max-width: 16rem;">{{ $message }}</p>
    @endif

    {{ $slot }}
</x-menu.panel>
