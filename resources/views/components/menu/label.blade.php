@props(['icon' => null])

@if ($icon && file_exists(public_path("images/symbols/$icon.svg")))
    <span class="shrink-0">@svg($icon, 'fill-current', ['width' => 12])</span>
@endif

<span class="grow whitespace-nowrap">{{ $slot }}</span>
