@props(['rating' => 0, 'size' => 16, 'isInteractive' => false])

<span
    {{ $attributes->merge(['class' => 'relative inline-flex shrink-0 text-tint' . ($isInteractive ? ' z-10 cursor-pointer' : '')]) }}
    data-library-stars
    @if ($isInteractive)
        role="slider"
        tabindex="0"
        aria-label="{{ __('Rating') }}"
        aria-valuemin="0"
        aria-valuemax="5"
        aria-valuenow="{{ $rating }}"
        data-library-rate
    @else
        role="img"
        aria-label="{{ __('Rating') }}: {{ $rating }}"
    @endif
>
    <span class="flex" style="gap: 1px;">
        @for ($star = 0; $star < 5; $star++)
            <span class="shrink-0" style="width: {{ $size }}px;">@svg('star', 'fill-current', ['width' => $size, 'height' => $size])</span>
        @endfor
    </span>

    <span class="absolute top-0 left-0 h-full overflow-hidden" style="width: {{ $rating * 20 }}%;" data-library-stars-fill>
        <span class="flex" style="gap: 1px;">
            @for ($star = 0; $star < 5; $star++)
                <span class="shrink-0" style="width: {{ $size }}px;">@svg('star_fill', 'fill-current', ['width' => $size, 'height' => $size])</span>
            @endfor
        </span>
    </span>
</span>
