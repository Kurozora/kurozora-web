@props(['title'])

<span
    {{ $attributes->merge(['class' => 'flex items-center justify-center gap-2 pl-2 pr-2 bg-tertiary font-semibold text-center cursor-pointer pointer-events-auto']) }}
    aria-hidden="true"
    data-text-cover-label
    x-data="{
        // Takes the place of whole lines in the middle of the text.
        center() {
            const lineHeight = parseFloat(getComputedStyle(this.$el).lineHeight)
            const freeLines = Math.round((this.$el.previousElementSibling.offsetHeight - this.$el.offsetHeight) / lineHeight)
            this.$el.style.marginTop = `${Math.max(0, Math.floor(freeLines / 2)) * lineHeight}px`
        },
    }"
    x-resize="center()"
>
    @svg('eye_slash_fill', 'fill-current shrink-0', ['width' => '20'])
    <span>{{ $title }}</span>
</span>
