@props(['user' => null, 'active' => null, 'closeUrl', 'standalone' => false])

@inject('accountSwitcherService', 'App\Services\AccountSwitcherService')

<nav
    class="fixed hidden flex-col z-20 mt-2 ml-2 border-primary rounded-xl shadow-lg xl:flex"
    style="width: calc(var(--sidebar-width) - 0.5rem); height: calc(100% - 1rem); border-width: 0.5px"
    aria-label="{{ __('Settings') }}"
    data-settings-sidebar
>
    <div class="absolute top-0 right-0 bottom-0 left-0 bg-blur backdrop-blur-sm navigation-tint rounded-xl"></div>

    <div class="absolute top-0 left-0 right-0 z-20">
        <x-edge-blur class="rounded-t-xl" :tint="false" height="80px" plateau="48px" solid-height="64px" surface="sidebar" />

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
                        wire:navigate
                    >
                        <x-user.avatar class="w-10" :user="$user" />

                        <div class="flex flex-col min-w-0">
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

                    @if ($accountSwitcherService->isAvailable())
                        <x-settings.sidebar-link :href="route('profile.settings.switch-account')" key="switch-account" image="person.arrow.trianglehead.2.circle.fill" :title="__('Switch Account')" :active="$active === 'switch-account'" />
                    @endif

                    @if ($user?->can('contribute') || $user?->hasMoreContributionPages())
                        <x-settings.sidebar-link :href="route('profile.settings.contributions')" key="contributions" image="checkmark.seal" :title="$user->hasMoreContributionPages() ? __('Contributions') : __('Your Contributions')" :active="$active === 'contributions'" />
                    @endif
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
                            <span class="shrink-0 text-xs" data-app-icon-name data-automatic-title="{{ __('Automatic') }}">{{ config('app.name') }}</span>
                        </x-slot:accessory>
                    </x-settings.sidebar-link>

                    <x-settings.sidebar-link :href="route('profile.settings.library')" key="library" image="rectangle.stack.fill" :title="__('Library')" :active="$active === 'library'" />

                    <x-settings.sidebar-link :href="route('profile.settings.motion')" key="motion" image="motion" :title="__('Motion')" :active="$active === 'motion'" />

                    <x-settings.sidebar-link :href="route('profile.settings.music')" key="music" image="music" :title="__('Music')" :active="$active === 'music'" />

                    <x-settings.sidebar-link :href="route('profile.settings.theme')" key="theme" image="theme" :title="__('Theme')" :active="$active === 'theme'" />
                </div>
            </section>

            <section class="mt-4">
                <div class="mb-2 pl-2 pr-2">
                    <h3 class="text-secondary text-xs font-semibold">{{ __('Alerts') }}</h3>
                </div>

                <div class="ml-2 mr-2">
                    <x-settings.sidebar-link :href="route('profile.settings.notifications')" key="notifications" image="notifications" :title="__('Notifications')" :active="$active === 'notifications'" />

                    <x-settings.sidebar-link :href="route('profile.settings.reminders')" key="reminders" image="reminder" :title="__('Reminders')" :active="$active === 'reminders'" />
                </div>
            </section>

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

            <section class="mt-4">
                <div class="mb-2 pl-2 pr-2">
                    <h3 class="text-secondary text-xs font-semibold">{{ __('About') }}</h3>
                </div>

                <div class="ml-2 mr-2">
                    <x-settings.sidebar-link :href="route('stats.index')" image="chart.bar.fill" :title="__(':x in Numbers', ['x' => config('app.name')])" />
                </div>

                <x-settings.credit class="mt-2 pl-2 pr-2" />
            </section>
        </div>
    </div>
</nav>
