<div
    class="{{ ($showsHeader ?? true) ? 'pt-4 pb-6' : 'pb-6' }}"
    @unless (auth()->user()?->is_pro || auth()->user()?->is_subscribed)
        data-premium-subscription-sheet="{{ json_encode(['title' => __('Dynamic Themes'), 'message' => __('Choose from a range of themes to create a look that reflects your personality and style.'), 'tipJarEnabled' => true]) }}"
    @endunless
>
    <x-default-themes />

    @if ($showsHeader ?? true)
        <section class="mb-4 xl:safe-area-inset">
            <div class="flex gap-1 pl-4 pr-4">
                <div class="flex flex-wrap items-center w-full">
                    <h1 class="text-2xl font-bold">{{ __('Theme Store') }}</h1>
                </div>

                <div class="flex flex-wrap justify-end items-center w-full">
                    <x-theme-creator.create-button />
                </div>
            </div>
        </section>
    @endif

    @auth
        @if ((auth()->user()->is_pro || auth()->user()->is_subscribed) && in_array($embed ?? null, [null, \App\Models\UserSetting::PROFILE_THEME_TARGET], true))
            <section id="your-themes" class="mb-4 xl:safe-area-inset">
                <div class="pl-4 pr-4">
                    <h2 class="text-lg font-bold">{{ __('Your Themes') }}</h2>
                </div>

                <div class="flex flex-wrap gap-4 pl-4 pr-4 mt-4">
                    @foreach (auth()->user()->customAppThemes as $userAppTheme)
                        <x-theme-creator.theme-tile :user-app-theme="$userAppTheme" :slot-name="$slot" :embed="$embed ?? null" :embed-theme-id="$embedThemeId ?? null" />
                    @endforeach

                    <x-theme-creator.new-theme-tile />
                </div>
            </section>
        @endif
    @endauth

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

    <section id="premium" class="pt-4 xl:safe-area-inset">
        <div class="pt-4 pl-4 pr-4">
            <h2 class="text-lg font-bold">{{ __('Premium') }}</h2>
        </div>

        <div class="flex flex-wrap gap-4 justify-between pl-4 pr-4">
            @foreach ($themes as $platformTheme)
                <x-lockups.platform-theme-lockup :theme="$platformTheme" :slot-name="$slot" :embed="$embed ?? null" :embed-theme-id="$embedThemeId ?? null" />
            @endforeach

            <div class="w-64 md:w-80 grow"></div>
            <div class="w-64 md:w-80 grow"></div>
            <div class="w-64 md:w-80 grow"></div>
            <div class="w-64 md:w-80 grow"></div>
        </div>
    </section>
</div>
