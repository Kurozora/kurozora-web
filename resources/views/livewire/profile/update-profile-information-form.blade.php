<form
    class="flex flex-col"
    style="min-height: 100%;"
    wire:submit="updateProfileInformation"
>
    <div>
        {{-- Banner Image --}}
        <div>
            <x-image-picker.field
                kind="banner"
                property="bannerImage"
                removal="removesBannerImage"
                decoration-property="bannerDecoration"
                :decorations="$bannerDecorations"
                :user="$this->user"
                :image="$this->user->getFirstMedia(\App\Enums\MediaCollection::Banner)?->getFullUrl()"
                :label="__('Change Banner')"
                :remove-label="__('Remove Banner')"
                :decoration-label="__('Change Banner Decoration')"
                :remove-decoration-label="__('Remove Banner Decoration')"
            >
                <x-user.banner-image :user="$this->user" />
            </x-image-picker.field>

            <x-input-error for="bannerImage" class="mt-2 pl-4 pr-4" />
            <x-input-error for="bannerDecoration" class="mt-2 pl-4 pr-4" />
        </div>

        {{-- Profile Image --}}
        <div class="relative -mt-14 pl-4 pr-4 pointer-events-none sm:-mt-20">
            <x-image-picker.field
                class="w-16 h-16 pointer-events-auto sm:w-24 sm:h-24"
                kind="profile"
                property="profileImage"
                removal="removesProfileImage"
                decoration-property="profileDecoration"
                :decorations="$profileDecorations"
                :user="$this->user"
                :image="$this->user->getFirstMedia(\App\Enums\MediaCollection::Profile)?->getFullUrl()"
                :label="__('Change Profile Image')"
                :remove-label="__('Remove Profile Image')"
                :decoration-label="__('Change Decoration')"
                :remove-decoration-label="__('Remove Decoration')"
            >
                <x-user.profile-image :user="$this->user" />
            </x-image-picker.field>

            <x-input-error for="profileImage" class="mt-2" />
            <x-input-error for="profileDecoration" class="mt-2" />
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
            <div class="flex items-center justify-between">
                <p class="font-medium text-sm text-secondary">{{ __('Profile Theme') }}</p>

                <button
                    type="button"
                    class="text-sm text-red-500 hover:underline disabled:opacity-50"
                    wire:click="removeProfileTheme"
                    @disabled($profileTheme === null)
                >
                    {{ __('Remove') }}
                </button>
            </div>

            <div class="mt-1 bg-secondary border border-primary rounded-lg overflow-hidden">
                <x-settings.row
                    style="height: 5rem;"
                    :href="route('profile.settings.theme', ['embed' => \App\Models\UserSetting::PROFILE_THEME_TARGET])"
                    :title="$profileTheme?->name ?? __('None')"
                >
                    <x-slot:icon>
                        <span class="flex justify-center shrink-0 bg-tertiary rounded-lg overflow-hidden" style="width: 56px; height: 56px; padding-top: 8px;">
                            <x-settings.theme-preview :colors="$previewColors" />
                        </span>
                    </x-slot:icon>
                </x-settings.row>
            </div>
        </div>

        {{-- Profile Decoration --}}
        <x-profile-decoration.row
            kind="profile"
            property="profileDecoration"
            :title="__('Profile Decoration')"
            :decorations="$profileDecorations"
        />

        {{-- Banner Decoration --}}
        <x-profile-decoration.row
            kind="banner"
            property="bannerDecoration"
            :title="__('Banner Decoration')"
            :decorations="$bannerDecorations"
        />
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
