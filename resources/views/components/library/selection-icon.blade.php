@props(['size' => 32])

<span {{ $attributes->merge(['class' => 'absolute z-10 text-tint pointer-events-none']) }} data-library-selection>
    <span data-library-unselected>@svg('circle', 'fill-current', ['width' => $size])</span>
    <span data-library-selected>@svg('checkmark_circle_fill', 'fill-current', ['width' => $size])</span>
</span>
