@props(['item'])

<span {{ $attributes->merge(['class' => 'flex items-center gap-2 min-w-0']) }}>
    <span class="relative flex items-center justify-center shrink-0 w-8 h-8 text-2xl">
        <span x-text="{{ $item }}.character ?? ''"></span>

        <img
            class="absolute inset-0 w-full h-full object-contain pointer-events-none"
            alt=""
            draggable="false"
            x-show="{{ $item }}.glyph"
            x-bind:src="{{ $item }}.glyph ? displayUrl({{ $item }}.glyph) : null"
            x-bind:data-sticker-effect="{{ $item }}.glyph?.isSticker ? effectOf({{ $item }}.glyph) : null"
        >
    </span>

    <span class="flex flex-col min-w-0">
        <span class="truncate" x-text="`:${ {{ $item }}.slug }:`"></span>
        <span class="text-xs text-secondary" x-show="{{ $item }}.type === 'Sticker'">{{ __('Sticker') }}</span>
    </span>
</span>
