<div
    class="{{ ($showsHeader ?? true) ? 'pt-4 pb-6' : 'pb-6' }}"
    @unless (auth()->user()?->is_pro || auth()->user()?->is_subscribed)
        data-premium-subscription-sheet="{{ json_encode(['title' => __('Stylish App Icons'), 'message' => __('Make your home screen stand out with premium and limited time app icons.'), 'tipJarEnabled' => true]) }}"
    @endunless
>
    @if ($showsHeader ?? true)
        <section class="mb-4 xl:safe-area-inset">
            <div>
                <div class="flex gap-1 pl-4 pr-4">
                    <div class="flex flex-wrap items-center w-full">
                        <h1 class="text-2xl font-bold">{{ __('App Icon') }}</h1>
                    </div>

                    <div class="flex flex-wrap justify-end items-center w-full">
                    </div>
                </div>
            </div>
        </section>
    @endif

    <div class="space-y-4">
        @if ($appIcons->count())
            @foreach ($appIcons as $categoryName => $categoryIcons)
                <section id="{{ str($categoryName)->slug() }}" class="space-y-4 xl:safe-area-inset">
                    <div class="pl-4 pr-4">
                        <h2 class="text-lg font-bold uppercase">{{ __($categoryName) }}</h2>
                    </div>

                    <div
                        class="flex flex-wrap gap-4 pl-4 pr-4"
                    >
                        @foreach ($categoryIcons as $appIcon)
                            <button
                                class="relative flex flex-col items-center gap-2 pt-2 pb-2 pl-2 pr-2 rounded-xl hover:bg-tertiary"
                                style="width: 128px"
                                title="{{ $appIcon->getTitle() }}"
                                key="app-icon-{{ str($appIcon->name)->slug() }}"
                                x-data="appIconButton({{ Js::from(['name' => $appIcon->name, 'url' => $appIcon->getImage(), 'premium' => $appIcon->isPremium()]) }})"
                                x-on:app-icon-changed.window="sync($event.detail)"
                                x-on:present-subscription-sheet.window="busy = false"
                                x-on:user-actions-failed.window="busy = false"
                                x-on:click="select()"
                                x-bind:class="{ 'bg-secondary': selected }"
                                x-bind:disabled="busy"
                                @if ($appIcon->isPremium()) data-needs-connection @endif
                            >
                                @if ($appIcon->isAutomatic())
                                    <x-app-icon size="64px" :image-urls="$categoryIcons->reject->isAutomatic()->map->getImage()->values()->all()" />
                                @else
                                    <x-app-icon size="64px" :image-url="$appIcon->getImage()" />
                                @endif

                                <p class="text-center leading-tight line-clamp-2" title="{{ $appIcon->getTitle() }}">{{ $appIcon->getTitle() }}</p>
                            </button>
                        @endforeach
                    </div>
                </section>
            @endforeach
        @else
            <x-empty-state image="empty_anime_library.webp" alt="Empty App Icon" :heading="__('App Icons Not Found')" :description="__('No app icons found with the selected criteria.')" />
        @endif
    </div>
</div>
