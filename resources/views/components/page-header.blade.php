@props(['title' => null, 'inlineTitle' => null, 'hasEdgeBlur' => true])

<section {{ $attributes->merge(['class' => 'sticky top-0 z-10 pt-4 pb-8 xl:safe-area-inset']) }} data-page-header>
    @if ($hasEdgeBlur)
        <x-edge-blur height="calc(100% + var(--page-header-accessory-height, 0px))" plateau="calc(100% - 2rem)" />
    @endif

    <div class="relative flex flex-col gap-1 pl-4 pr-4">
        {{ $navigation ?? '' }}

        @if ($inlineTitle)
            <p class="font-semibold text-center truncate opacity-0 transition-opacity duration-150" aria-hidden="true" data-page-header-inline-title>{{ $inlineTitle }}</p>
        @endif

        @if ($title || isset($actions))
            <div class="flex flex-wrap items-center justify-between gap-2">
                @if ($title)
                    <h1 class="text-2xl font-bold">{{ $title }}</h1>
                @endif

                @isset($actions)
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        {{ $actions }}
                    </div>
                @endisset
            </div>
        @endif

        {{ $slot }}
    </div>
</section>
