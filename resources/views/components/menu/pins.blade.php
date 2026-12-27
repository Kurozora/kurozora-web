@props(['kinds'])

@auth
    @foreach ($kinds as $kind)
        <x-menu.item role="menuitem" icon="pin" data-sidebar-kind="{{ $kind->value }}" data-sidebar-action="pin" data-sidebar-when="unpinned">{{ $kind->pinLabel() }}</x-menu.item>
        <x-menu.item role="menuitem" icon="pin_slash" data-sidebar-kind="{{ $kind->value }}" data-sidebar-action="unpin" data-sidebar-when="pinned">{{ $kind->unpinLabel() }}</x-menu.item>
    @endforeach
@endauth
