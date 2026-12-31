@props(['state', 'label', 'on', 'off', 'isOn' => false, 'size' => 14, 'isInteractive' => false])

@if ($isInteractive)
    <button
        {{ $attributes->merge(['class' => 'relative z-10 shrink-0 text-tint', 'style' => 'padding: 2px;']) }}
        type="button"
        title="{{ $label }}"
        aria-label="{{ $label }}"
        aria-pressed="{{ $isOn ? 'true' : 'false' }}"
        data-library-toggle="{{ $state }}"
    >
        <span data-library-on @if (!$isOn) hidden @endif>@svg($on, 'fill-current', ['width' => $size, 'height' => $size])</span>
        <span data-library-off @if ($isOn) hidden @endif>@svg($off, 'fill-current', ['width' => $size, 'height' => $size])</span>
    </button>
@else
    <span {{ $attributes->merge(['class' => 'shrink-0 text-tint', 'style' => 'padding: 2px;']) }} title="{{ $label }}" data-library-mark="{{ $state }}">
        <span data-library-on @if (!$isOn) hidden @endif>@svg($on, 'fill-current', ['width' => $size, 'height' => $size])</span>
        <span data-library-off @if ($isOn) hidden @endif>@svg($off, 'fill-current', ['width' => $size, 'height' => $size])</span>
    </span>
@endif
