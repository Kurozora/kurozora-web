@props(['warning'])

<button
    type="button"
    class="absolute inset-0 z-9 w-full pointer-events-auto"
    title="{{ $warning }}"
    aria-label="{{ $warning }}"
    data-post-cover
    x-on:click.stop.prevent="$el.remove()"
>
    <span class="flex flex-col items-center justify-center gap-1 w-full h-full pl-2 pr-2 text-center">
        @svg('eye_slash_fill', 'fill-current shrink-0', ['width' => '24', 'aria-hidden' => 'true'])

        <span class="font-semibold line-clamp-3" data-post-cover-label>{{ $warning }}</span>
        <span class="text-sm" data-post-cover-label data-post-cover-hint>{{ __('Click to view') }}</span>
    </span>
</button>
