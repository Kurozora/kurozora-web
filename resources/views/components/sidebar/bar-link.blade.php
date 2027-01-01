@props(['title', 'icon' => null, 'name' => null, 'active' => false, 'hiddenByDefault' => false])

<div
    class="flex items-center gap-1 min-w-0 h-full"
    @if ($name)
        data-sidebar-row="{{ $name }}"
    @endif
    @if ($hiddenByDefault)
        data-sidebar-hidden-by-default
        hidden
    @endif
>
    @if ($name)
        <x-sidebar.checkbox class="shrink-0" :label="$title" />
    @endif

    <x-nav-link {{ $attributes->class(['min-w-0 overflow-hidden']) }} wire:navigate :active="$active">{{ $title }}</x-nav-link>
</div>
