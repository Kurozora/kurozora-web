<div class="{{ ($showsHeader ?? true) ? 'pt-4 pb-6' : 'pb-6' }}" data-paginated="themes">
    <x-default-themes />

    <section class="mb-4 xl:safe-area-inset">
        <div>
            @if ($showsHeader ?? true)
                <div class="flex gap-1 pl-4 pr-4">
                    <div class="flex flex-wrap items-center w-full">
                        <h1 class="text-2xl font-bold">{{ __('Theme Store') }}</h1>
                    </div>

                    <div class="flex flex-wrap justify-end items-center w-full">
                        <x-theme-creator.create-button />
                    </div>
                </div>
            @endif

            <x-search-bar :criteria="$criteria" :action="$searchAction" :hidden="array_filter(['slot' => $slot, 'embed' => $embed ?? null])" />
        </div>
    </section>

    @auth
        @if (!$criteria->isSearching() && (auth()->user()->is_pro || auth()->user()->is_subscribed))
            <section id="your-themes" class="mb-4 xl:safe-area-inset">
                <div class="pl-4 pr-4">
                    <h2 class="text-lg font-bold">{{ __('Your Themes') }}</h2>
                </div>

                <div class="flex flex-wrap gap-4 pl-4 pr-4 mt-4">
                    @foreach (auth()->user()->customAppThemes as $userAppTheme)
                        <x-theme-creator.theme-tile :user-app-theme="$userAppTheme" :slot-name="$slot" />
                    @endforeach

                    <x-theme-creator.new-theme-tile />
                </div>
            </section>
        @endif
    @endauth

    @if (!$criteria->isSearching())
        <section id="default" class="mb-4 xl:safe-area-inset">
            <div class="pl-4 pr-4">
                <h2 class="text-lg font-bold">{{ __('Default') }}</h2>
            </div>

            <div class="flex flex-wrap gap-4 justify-between pl-4 pr-4">
                @foreach(\App\Enums\KTheme::defaultCases() as $theme)
                    <x-lockups.local-platform-theme-lockup
                        :title="$theme->stringValue()"
                        :subtitle="$theme->descriptionValue()"
                        :color="$theme->colorValue()"
                        :images="$theme->imageValues()"
                        :slot-name="$slot"
                        :embed="$embed ?? null"
                        :embed-theme-id="$embedThemeId ?? null"
                    />
                @endforeach

                <div class="w-64 md:w-80 grow"></div>
                <div class="w-64 md:w-80 grow"></div>
                <div class="w-64 md:w-80 grow"></div>
                <div class="w-64 md:w-80 grow"></div>
            </div>
        </section>
    @endif

    <section id="premium" class="{{ !$criteria->isSearching() ? 'pt-4 xl:safe-area-inset' : 'xl:safe-area-inset' }}">
        <div class="pt-4 pl-4 pr-4">
            <h2 class="text-lg font-bold">{{ __('Premium') }}</h2>
        </div>

        @if ($themes->count())
            <div class="flex flex-wrap gap-4 justify-between pl-4 pr-4">
                @foreach ($themes as $platformTheme)
                    <x-lockups.platform-theme-lockup :theme="$platformTheme" :slot-name="$slot" :embed="$embed ?? null" :embed-theme-id="$embedThemeId ?? null" />
                @endforeach

                <div class="w-64 md:w-80 grow"></div>
                <div class="w-64 md:w-80 grow"></div>
                <div class="w-64 md:w-80 grow"></div>
                <div class="w-64 md:w-80 grow"></div>
            </div>
        @else
            <x-empty-state class="flex flex-col items-center justify-center mt-4 text-center" image="empty_anime_library.webp" alt="Empty Theme Store" :heading="__('Themes Not Found')" :description="__('No themes found with the selected criteria.')" />
        @endif
    </section>
</div>
