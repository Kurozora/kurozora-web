@props(['pin'])

@auth
    @php
        $pinKind = \App\Enums\SidebarPinKind::fromValue($pin['kind']);
        $label = $pinKind->pinLabel();
    @endphp

    <x-square-button
        :attributes="$attributes"
        :title="$label"
        :aria-label="$label"
        aria-pressed="false"
        :data-sidebar-pin-button="json_encode($pin, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)"
        :data-sidebar-pin-label="$label"
        :data-sidebar-unpin-label="$pinKind->unpinLabel()"
    >
        <span data-sidebar-unpinned-icon>@svg('pin', 'fill-current', ['width' => '28'])</span>
        <span hidden data-sidebar-pinned-icon>@svg('pin_fill', 'fill-current', ['width' => '28'])</span>
    </x-square-button>
@endauth
