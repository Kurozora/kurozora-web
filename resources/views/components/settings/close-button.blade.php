@props(['href', 'standalone' => false])

<a
    class="inline-flex items-center justify-center w-8 h-8 shrink-0 bg-secondary border border-transparent rounded-full shadow-md transition ease-in-out duration-150 hover:bg-tertiary active:bg-secondary active:border-tint"
    href="{{ $href }}"
    title="{{ __('Close') }}"
    aria-label="{{ __('Close') }}"
    data-settings-close
    @if ($standalone)
        wire:navigate
    @endif
>
    @svg('xmark', 'fill-current', ['width' => 12])
</a>
