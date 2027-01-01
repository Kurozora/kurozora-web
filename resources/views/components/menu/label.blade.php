@props(['icon' => null, 'subtitle' => null])

@if ($icon && file_exists(public_path("images/symbols/$icon.svg")))
    <span class="shrink-0">@svg($icon, 'fill-current', ['width' => 12])</span>
@endif

<span class="grow whitespace-nowrap">
    {{ $slot }}

    @if ($subtitle !== null)
        <span class="block" style="font-size: 0.625rem; line-height: 0.875rem; opacity: 0.7;" data-menu-subtitle>{{ $subtitle }}</span>
    @endif
</span>
