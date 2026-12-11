@props(['user' => null, 'active' => null, 'closeUrl', 'standalone' => false])

@php
    $profileMedia = $user?->getFirstMedia(\App\Enums\MediaCollection::Profile);
@endphp

<nav
    class="fixed hidden flex-col z-20 mt-2 ml-2 border-primary rounded-xl shadow-lg xl:flex"
    style="width: calc(var(--sidebar-width) - 0.5rem); height: calc(100% - 1rem); border-width: 0.5px"
    aria-label="{{ __('Settings') }}"
    data-settings-sidebar
>
    <div class="absolute top-0 right-0 bottom-0 left-0 bg-blur backdrop-blur-sm navigation-tint rounded-xl"></div>

    <div class="absolute top-0 left-0 right-0 z-20">
        <x-edge-blur class="rounded-t-xl" :tint="false" height="80px" plateau="48px" />

        <header class="relative flex items-center gap-3 mt-4 mr-4 ml-4">
            <x-settings.close-button :href="$closeUrl" :standalone="$standalone" />

            <h2 class="text-2xl font-bold">{{ __('Settings') }}</h2>
        </header>
    </div>

    <div class="relative w-full h-full pb-4 overflow-y-auto">
        <div class="mr-2 ml-2">
            <div class="h-12"></div>

            <section class="mt-4">
                <div class="mb-2 pl-2 pr-2">
                    <h3 class="text-secondary text-xs font-semibold">{{ __('Account') }}</h3>
                </div>

                <div class="ml-2 mr-2">
                    <x-sidebar-nav-link
                        :href="$user ? route('profile.settings.account') : route('sign-in')"
                        :active="$active === 'account'"
                        :data-settings-row="$user ? 'account' : null"
                    >
                        <picture
                            class="relative shrink-0 w-10 h-10 border-2 border-black/5 rounded-full overflow-hidden"
                            style="align-self: center; {{ $profileMedia?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-tertiary-color);' }}"
                        >
                            <img
                                class="w-full h-full object-cover"
                                src="{{ $user?->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) ?? asset('images/static/placeholders/user_profile.webp') }}"
                                alt=""
                                width="40"
                                height="40"
                                loading="lazy"
                            >
                        </picture>

                        <div class="flex flex-col min-w-0" style="align-self: center">
                            <p class="font-medium leading-tight line-clamp-2">{{ $user?->username ?? __('Sign in to your :x account', ['x' => config('app.name')]) }}</p>

                            <p class="text-xs leading-tight">
                                @if ($user)
                                    {{ __(':x Account, Sign in with Apple & Passkeys', ['x' => config('app.name')]) }}
                                @else
                                    {{ __('Setup :x Account and more.', ['x' => config('app.name')]) }}
                                @endif
                            </p>
                        </div>
                    </x-sidebar-nav-link>
                </div>
            </section>

            <section class="mt-4">
                <div class="mb-2 pl-2 pr-2">
                    <h3 class="text-secondary text-xs font-semibold">{{ __('General') }}</h3>
                </div>

                <div class="ml-2 mr-2">
                    <x-settings.sidebar-link :href="route('profile.settings.display')" key="display" image="display" :title="__('Display & Blindness')" :active="$active === 'display'" />

                    <x-settings.sidebar-link :href="route('profile.settings.icon')" key="icon" :title="__('Icon')" :active="$active === 'icon'">
                        <x-slot:icon>
                            <x-app-icon size="28px" />
                        </x-slot:icon>

                        <x-slot:accessory>
                            <span class="shrink-0 text-xs" data-app-icon-name>{{ config('app.name') }}</span>
                        </x-slot:accessory>
                    </x-settings.sidebar-link>

                    @if ($user)
                        <x-settings.sidebar-link :href="route('profile.settings.library')" key="library" image="rectangle.stack.fill" :title="__('Library')" :active="$active === 'library'" />
                    @endif

                    <x-settings.sidebar-link :href="route('profile.settings.music')" key="music" image="music" :title="__('Music')" :active="$active === 'music'" />

                    <x-settings.sidebar-link :href="route('profile.settings.theme')" key="theme" image="theme" :title="__('Theme')" :active="$active === 'theme'" />
                </div>
            </section>

            @if ($user)
                <section class="mt-4">
                    <div class="mb-2 pl-2 pr-2">
                        <h3 class="text-secondary text-xs font-semibold">{{ __('Alerts') }}</h3>
                    </div>

                    <div class="ml-2 mr-2">
                        <x-settings.sidebar-link :href="route('profile.settings.reminders')" key="reminders" image="reminder" :title="__('Reminders')" :active="$active === 'reminders'" />
                    </div>
                </section>
            @endif

            <section class="mt-4">
                <div class="mb-2 pl-2 pr-2">
                    <h3 class="text-secondary text-xs font-semibold">{{ __('Stickers') }}</h3>
                </div>

                <div class="ml-2 mr-2">
                    <x-settings.sidebar-link :href="route('profile.settings.stickers')" key="stickers" image="stickers" :title="__('Kuro-chan Stickers')" :active="$active === 'stickers'" />
                </div>
            </section>

            <section class="mt-4">
                <div class="mb-2 pl-2 pr-2">
                    <h3 class="text-secondary text-xs font-semibold">{{ __('Security') }}</h3>
                </div>

                <div class="ml-2 mr-2">
                    <x-settings.sidebar-link :href="route('profile.settings.privacy')" key="privacy" image="privacy" :title="__('Privacy')" :active="$active === 'privacy'" />
                </div>
            </section>

            <section class="mt-4">
                <div class="mb-2 pl-2 pr-2">
                    <h3 class="text-secondary text-xs font-semibold">{{ __('Support Us') }}</h3>
                </div>

                <div class="ml-2 mr-2">
                    <x-settings.sidebar-link :href="route('profile.settings.unlock-features')" key="unlock-features" image="unlock" :title="__('Unlock Features')" :active="$active === 'unlock-features'" />

                    <x-settings.sidebar-link :href="route('profile.settings.tip-jar')" key="tip-jar" image="tip.jar" :title="__('Tip Jar')" :active="$active === 'tip-jar'" />
                </div>
            </section>

            <section class="mt-4">
                <div class="mb-2 pl-2 pr-2">
                    <h3 class="text-secondary text-xs font-semibold">{{ __('Social') }}</h3>
                </div>

                <div class="ml-2 mr-2">
                    <x-settings.sidebar-link :href="config('social.discord.url')" brand="discord" :title="__('Join our Discord Community')" :external="true" />

                    <x-settings.sidebar-link :href="config('social.github.url')" brand="github" :title="__('Follow us on GitHub')" :external="true" />

                    <x-settings.sidebar-link :href="config('social.mastodon.url')" brand="mastodon" :title="__('Follow us on Mastodon')" :external="true" />

                    <x-settings.sidebar-link :href="config('social.twitter.url')" brand="twitter" :title="__('Follow us on Twitter')" :external="true" />
                </div>
            </section>
        </div>
    </div>
</nav>
