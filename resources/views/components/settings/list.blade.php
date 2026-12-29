@props(['user' => null])

@inject('accountSwitcherService', 'App\Services\AccountSwitcherService')

<nav {{ $attributes->merge(['class' => 'flex flex-col gap-6']) }}>
    <x-settings.section :title="__('Account')">
        <x-settings.account-row :user="$user" />

        @if ($accountSwitcherService->isAvailable())
            <x-settings.row :href="route('profile.settings.switch-account')" key="switch-account" image="person.arrow.trianglehead.2.circle.fill" :title="__('Switch Account')" :separated="true" />
        @endif

        @if ($user?->can('contribute') || $user?->hasMoreContributionPages())
            <x-settings.row :href="route('profile.settings.contributions')" key="contributions" image="checkmark.seal" :title="$user->hasMoreContributionPages() ? __('Contributions') : __('Your Contributions')" :separated="true" />
        @endif
    </x-settings.section>

    <x-settings.section :title="__('General')">
        <x-settings.row :href="route('profile.settings.display')" key="display" image="display" :title="__('Display & Blindness')" />

        <x-settings.row :href="route('profile.settings.icon')" key="icon" :title="__('Icon')" :separated="true">
            <x-slot:icon>
                <span class="shrink-0">
                    <x-app-icon size="28px" />
                </span>
            </x-slot:icon>

            <x-slot:accessory>
                <span class="shrink-0 text-secondary text-xs" data-app-icon-name data-automatic-title="{{ __('Automatic') }}">{{ config('app.name') }}</span>
            </x-slot:accessory>
        </x-settings.row>

        <x-settings.row :href="route('profile.settings.library')" key="library" image="rectangle.stack.fill" :title="__('Library')" :separated="true" />

        <x-settings.row :href="route('profile.settings.motion')" key="motion" image="motion" :title="__('Motion')" :separated="true" />

        <x-settings.row :href="route('profile.settings.music')" key="music" image="music" :title="__('Music')" :separated="true" />

        <x-settings.row :href="route('profile.settings.theme')" key="theme" image="theme" :title="__('Theme')" :separated="true" />
    </x-settings.section>

    <x-settings.section :title="__('Alerts')">
        <x-settings.row :href="route('profile.settings.notifications')" key="notifications" image="notifications" :title="__('Notifications')" />

        <x-settings.row :href="route('profile.settings.reminders')" key="reminders" image="reminder" :title="__('Reminders')" :separated="true" />
    </x-settings.section>

    <x-settings.section :title="__('Stickers')">
        <x-settings.row :href="route('profile.settings.stickers')" key="stickers" image="stickers" :title="__('Kuro-chan Stickers')" />
    </x-settings.section>

    <x-settings.section :title="__('Security')">
        <x-settings.row :href="route('profile.settings.privacy')" key="privacy" image="privacy" :title="__('Privacy')" />
    </x-settings.section>

    <x-settings.section :title="__('Support Us')">
        <x-settings.row :href="route('profile.settings.unlock-features')" key="unlock-features" image="unlock" :title="__('Unlock Features')" />

        <x-settings.row :href="route('profile.settings.tip-jar')" key="tip-jar" image="tip.jar" :title="__('Tip Jar')" :separated="true" />
    </x-settings.section>

    <x-settings.section :title="__('Social')">
        <x-settings.row :href="config('social.discord.url')" brand="discord" :title="__('Join our Discord Community')" :external="true" />

        <x-settings.row :href="config('social.github.url')" brand="github" :title="__('Follow us on GitHub')" :external="true" :separated="true" />

        <x-settings.row :href="config('social.mastodon.url')" brand="mastodon" :title="__('Follow us on Mastodon')" :external="true" :separated="true" />

        <x-settings.row :href="config('social.twitter.url')" brand="twitter" :title="__('Follow us on Twitter')" :external="true" :separated="true" />
    </x-settings.section>

    <div class="flex flex-col gap-2">
        <x-settings.section :title="__('About')">
            <x-settings.row :href="route('stats.index')" image="chart.bar.fill" :title="__(':x in Numbers', ['x' => config('app.name')])" />
        </x-settings.section>

        <x-settings.credit class="pl-4 pr-4" />
    </div>
</nav>
