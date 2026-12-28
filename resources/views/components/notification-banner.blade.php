@props(['icon', 'title', 'description', 'id' => null, 'href' => null, 'linkLabel' => null])

<article
    class="relative flex items-start gap-3 pt-3 pr-3 pb-3 pl-4 border border-primary rounded-xl bg-secondary shadow-lg pointer-events-auto"
    data-notification-banner="{{ $id }}"
>
    {{ $icon }}

    <div class="flex-1 min-w-0">
        <p class="text-sm font-semibold leading-tight truncate">{{ $title }}</p>

        <p class="text-sm leading-snug line-clamp-2">{{ $description }}</p>

        {{ $slot }}
    </div>

    @if ($href)
        <a
            class="absolute inset-0 rounded-xl"
            href="{{ $href }}"
            wire:navigate
            aria-label="{{ $linkLabel ?? $description }}"
            data-notification-banner-link
        ></a>
    @endif

    <button class="relative z-10 shrink-0 text-secondary hover:text-primary" type="button" aria-label="{{ __('Close') }}" title="{{ __('Close') }}" data-notification-banner-close>
        @svg('xmark', 'fill-current', ['width' => 14])
    </button>
</article>
