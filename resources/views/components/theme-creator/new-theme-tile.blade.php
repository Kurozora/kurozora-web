<div class="flex flex-col items-center" style="width: 100px">
    <button
        type="button"
        class="relative shrink-0 overflow-hidden flex items-center justify-center border-2 border-dashed border-primary"
        style="width: 62px; height: 120px; border-radius: 11px;"
        onclick="window.dispatchEvent(new CustomEvent('theme-creator-open'))"
    >
        <span class="text-secondary">@svg('plus', 'fill-current', ['width' => 20])</span>
    </button>

    <span class="max-w-full mt-1.5 text-sm font-semibold leading-5 truncate">{{ __('New Theme') }}</span>
</div>
