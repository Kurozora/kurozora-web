<form class="flex flex-col" style="min-height: 100%;" wire:submit="updateProfileInformation">
    <div>
        {{-- Banner Image --}}
        <div>
            <x-image-picker.field
                kind="banner"
                property="bannerImage"
                delete-action="deleteBannerImage"
                :user="$this->user"
                :image="$this->user->getFirstMedia(\App\Enums\MediaCollection::Banner)?->getFullUrl()"
                :label="__('Change Banner Image')"
            >
                <x-user.banner-image :user="$this->user" />
            </x-image-picker.field>

            <x-input-error for="bannerImage" class="mt-2 pl-4 pr-4" />
        </div>

        {{-- Profile Image --}}
        <div class="relative -mt-14 pl-4 pr-4 pointer-events-none sm:-mt-20">
            <x-image-picker.field
                class="w-16 h-16 pointer-events-auto sm:w-24 sm:h-24"
                kind="profile"
                property="profileImage"
                delete-action="deleteProfileImage"
                :user="$this->user"
                :image="$this->user->getFirstMedia(\App\Enums\MediaCollection::Profile)?->getFullUrl()"
                :label="__('Change Profile Image')"
            >
                <x-user.profile-image :user="$this->user" />
            </x-image-picker.field>

            <x-input-error for="profileImage" class="mt-2" />
        </div>
    </div>

    <div class="grow flex flex-col gap-6 pt-4 pb-4 pl-4 pr-4">
        {{-- Nickname --}}
        <div>
            <x-label for="nickname" value="{{ __('Display Name') }}" />
            <x-input id="nickname" type="text" class="mt-1 block w-full" placeholder="{{ $this->user->slug }}" wire:model="state.nickname" autocomplete="nickname" />
            <x-input-error for="nickname" class="mt-2" />
        </div>

        {{-- Biography --}}
        <div>
            <x-label for="biography" value="{{ __('Biography') }}" />
            <x-textarea id="biography" class="mt-1 block w-full" rows="5" placeholder="{{ __('Describe yourself') }}" wire:model="state.biography" />
            <x-input-error for="biography" class="mt-2" />
        </div>

        {{-- Profile Theme --}}
        @php
            $profileTheme = $this->user->settings?->profileTheme();
            $previewColors = $profileTheme?->previewColors() ?? [
                'background' => 'var(--bg-primary-color)',
                'cell' => 'var(--bg-secondary-color)',
                'tint' => 'var(--tint-color)',
            ];
        @endphp

        <div>
            <x-label value="{{ __('Profile Theme') }}" />

            <div class="flex gap-4 items-center mt-1">
                <x-settings.theme-preview :colors="$previewColors" />

                <div class="flex flex-col gap-2 items-start min-w-0">
                    <p class="max-w-full font-semibold truncate">{{ $profileTheme?->name ?? __('None') }}</p>

                    <a class="text-sm text-tint hover:underline" href="{{ route('profile.settings.theme', ['embed' => \App\Models\UserSetting::PROFILE_THEME_TARGET]) }}" wire:navigate>{{ __('Theme Store') }}</a>

                    <button
                        type="button"
                        class="text-sm text-red-500 hover:underline disabled:opacity-50"
                        wire:click="removeProfileTheme"
                        @disabled($profileTheme === null)
                    >
                        {{ __('Remove') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    <x-dialog-modal.toolbar>
        <div class="flex items-center justify-end">
            <x-action-message class="mr-3" on="saved">
                {{ __('Saved.') }}
            </x-action-message>

            <x-button wire:loading.attr="disabled" wire:target="profileImage,bannerImage">
                {{ __('Save') }}
            </x-button>
        </div>
    </x-dialog-modal.toolbar>
</form>
