<div class="xl:safe-area-inset">
    <div class="flex flex-col gap-10 pl-4 pr-4">
        @if ($user === auth()->user())
            <livewire:profile.update-account-information-form :user="$user" />

            <livewire:profile.update-profile-information-form />
        @endif

        @if ($user === auth()->user() && $user->parent_id === null)
            <x-settings.section>
                <x-settings.row :href="route('profile.settings.family')" image="family" :title="__('Family')" />
            </x-settings.section>
        @endif

        <livewire:profile.select-preferred-language-form :user="$user" />

        <livewire:profile.select-preferred-tv-rating-form :user="$user" />

        <livewire:profile.select-preferred-timezone-form :user="$user" />

        <livewire:profile.select-preferred-rating-style-form :user="$user" />

        @if ($user === auth()->user())
            <livewire:profile.update-password-form />

            <livewire:profile.manage-passkeys-form />

            <livewire:profile.two-factor-authentication-form />

            @if ($user->siwa_id === null)
                <livewire:profile.link-sign-in-with-apple-form />
            @endif

            <livewire:profile.active-sessions-form />

            <x-action-section>
                <x-slot:title>
                    {{ __('Sign Out') }}
                </x-slot:title>

                <x-slot:description>
                    {{ __('Sign out of your :x Account on this browser.', ['x' => config('app.name')]) }}
                </x-slot:description>

                <x-slot:content>
                    <form method="POST" action="{{ route('sign-out') }}">
                        @csrf

                        <x-outlined-button type="submit">
                            {{ __('Sign Out') }}
                        </x-outlined-button>
                    </form>
                </x-slot:content>
            </x-action-section>

            <livewire:profile.delete-user-form />
        @else
            <livewire:profile.unlink-user-form :user="$user" />
        @endif
    </div>
</div>
