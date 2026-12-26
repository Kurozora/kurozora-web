<main
    class="grow pt-4 pb-6"
    data-search-overlay
    data-search-title="{{ __('Search') }} — {{ config('app.name') }}"
    hidden
>
    <header class="xl:safe-area-inset">
        <div class="flex items-center justify-between gap-1 pl-4 pr-4">
            <h1 class="text-2xl font-bold">{{ __('Search') }}</h1>

            <button
                class="inline-flex items-center justify-center w-8 h-8 shrink-0 bg-secondary border border-transparent rounded-full shadow-md transition ease-in-out duration-150 hover:bg-tertiary active:bg-secondary active:border-tint"
                type="button"
                title="{{ __('Close') }}"
                aria-label="{{ __('Close') }}"
                data-search-close
            >
                @svg('xmark', 'fill-current', ['width' => 12])
            </button>
        </div>

        <form class="flex items-center gap-2 mt-4 mb-4 pl-4 pr-4" action="{{ route('search.index') }}" method="get" role="search" data-search-overlay-form>
            <div class="relative flex-1">
                <x-input
                    class="w-full"
                    style="padding-right: 2.5rem;"
                    type="search"
                    name="q"
                    maxlength="255"
                    autocomplete="off"
                    enterkeyhint="search"
                    placeholder="{{ __('I’m searching for…') }}"
                    aria-label="{{ __('Search') }}"
                    data-search-overlay-input
                />

                <div class="absolute inline-flex items-center top-0 right-0 pr-3 h-full pointer-events-none">
                    <x-spinner :wire-loading-enabled="false" data-search-overlay-spinner hidden />
                </div>
            </div>

            <x-search-hint-button />
        </form>

        <x-hr class="ml-4 mr-4" />
    </header>

    <div class="pt-6 xl:safe-area-inset" data-search-view="landing">
        <x-search.landing />
    </div>

    <div class="pt-4 xl:safe-area-inset" data-search-view="suggestions" aria-live="polite" hidden></div>

    <div data-search-view="results" hidden></div>
</main>
