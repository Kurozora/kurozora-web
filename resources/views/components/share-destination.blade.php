@props(['icon' => null, 'brand' => null, 'title', 'link' => null])

@php($class = 'group flex flex-col items-center gap-1.5 w-16 text-xs text-center')

@if ($link !== null)
    <a {{ $attributes->merge(['class' => $class . ' no-external-icon']) }} target="_blank" rel="noopener" data-share-link="{{ $link }}">
        <span class="relative flex items-center justify-center w-12 h-12 overflow-hidden" style="border-radius: 22%;" aria-hidden="true">
            @svg('brands-' . $brand, '', ['width' => 48, 'height' => 48])
        </span>

        <span>{{ $title }}</span>
    </a>
@else
    <button type="button" {{ $attributes->merge(['class' => $class . ' disabled:opacity-40 aria-busy:cursor-wait']) }}>
        <span class="relative flex items-center justify-center w-12 h-12 rounded-full bg-secondary overflow-hidden" aria-hidden="true">
            <span class="flex group-aria-busy:hidden">
                @svg($icon, 'fill-current', ['width' => 20, 'height' => 20])
            </span>

            <span class="hidden group-aria-busy:flex">
                <x-spinner variant="secondary" :wire-loading-enabled="false" width="20" />
            </span>

            <span class="absolute inset-0 rounded-full bg-tint text-white" data-share-result="done" hidden>
                <span class="flex items-center justify-center w-full h-full">@svg('checkmark', 'fill-current', ['width' => 18])</span>
            </span>

            <span class="absolute inset-0 rounded-full bg-secondary text-red-500" data-share-result="failed" hidden>
                <span class="flex items-center justify-center w-full h-full">@svg('xmark', 'fill-current', ['width' => 18])</span>
            </span>
        </span>

        <span>{{ $title }}</span>
    </button>
@endif
