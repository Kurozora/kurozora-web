<x-settings.account-header :user="$user" :subtitle="$user === auth()->user() ? $user->email : __('@:x', ['x' => $user->slug])" />

<div class="xl:safe-area-inset">
    <div class="flex flex-col gap-6 pl-4 pr-4">
        @if ($user === auth()->user())
            <x-settings.section>
                <x-settings.row :href="route('profile.settings.account.personal-information')" image="person.text.rectangle.fill" :title="__('Personal Information')" />
            </x-settings.section>

            @if ($user->parent_id === null)
                <x-settings.section>
                    <x-settings.row :href="route('profile.settings.family')" image="person.3.fill" :title="__('Family')" />
                </x-settings.section>
            @endif
        @endif

        <div class="flex flex-col gap-2">
            <x-settings.section>
                <livewire:profile.select-preferred-language-form :user="$user" />

                <x-settings.separator />

                <livewire:profile.select-preferred-tv-rating-form :user="$user" />

                <x-settings.separator />

                <livewire:profile.select-preferred-timezone-form :user="$user" />

                <x-settings.row
                    :href="$user === auth()->user() ? route('profile.settings.account.rating-style') : route('profile.settings.user.rating-style', $user)"
                    image="star.fill"
                    :title="__('Rating Style')"
                    :detail="($user->settings?->rating_style ?? \App\Enums\RatingStyle::fromValue(\App\Enums\RatingStyle::Standard))->description"
                    separated
                />
            </x-settings.section>

            @if ($user->parent !== null && auth()->user()->cannot('update_tv_rating', $user))
                <p class="pl-4 pr-4 text-sm text-secondary">{{ __('Your TV rating is set by :x.', ['x' => $user->parent->username]) }}</p>
            @endif
        </div>

        @if ($user === auth()->user())
            <x-settings.section>
                <x-settings.row :href="route('profile.settings.account.password')" image="key.circle" :title="__('Password')" />
                <x-settings.row :href="route('profile.settings.account.passkeys')" image="person.badge.key.fill" :title="__('Passkeys')" separated />
                <x-settings.row
                    :href="route('profile.settings.account.two-factor-authentication')"
                    image="lock"
                    :title="__('Two-Factor Authentication')"
                    :detail="$user->hasEnabledTwoFactorAuthentication() ? __('On') : __('Off')"
                    separated
                />

                @if ($user->siwa_id === null)
                    <x-settings.row :href="route('profile.settings.account.sign-in-with-apple')" brand="apple" :title="__('Start using Sign in with Apple')" separated />
                @endif

                <x-settings.row
                    :href="route('profile.settings.account.patreon')"
                    brand="patreon"
                    :title="__('Patreon')"
                    :detail="$user->patreonConnection === null ? __('Off') : __('On')"
                    separated
                />
                <x-settings.row
                    :href="route('profile.settings.account.discord')"
                    brand="discord"
                    :title="__('Discord')"
                    :detail="$user->discordConnection === null ? __('Off') : __('On')"
                    separated
                />
            </x-settings.section>

            <x-settings.section>
                <x-settings.row :href="route('profile.settings.sessions')" image="session" :title="__('Manage Active Sessions')" />
            </x-settings.section>

            <x-settings.section>
                <form method="POST" action="{{ route('sign-out') }}">
                    @csrf

                    <x-settings.action-row variant="destructive" type="submit">
                        {{ __('Sign Out') }}
                    </x-settings.action-row>
                </form>

                <x-settings.separator />

                <livewire:profile.delete-user-form />
            </x-settings.section>
        @else
            <livewire:profile.unlink-user-form :user="$user" />
        @endif
    </div>
</div>
