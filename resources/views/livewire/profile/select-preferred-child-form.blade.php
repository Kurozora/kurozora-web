<div>
    <x-settings.header image="family" :title="__('Family')" :description="__('Child accounts can be created by a parent or legal guardian for children 12 and younger.')" />

    <div class="xl:safe-area-inset">
        <div class="flex flex-col gap-6 pl-4 pr-4">
            @if ($children->count() < \App\Models\User::MAX_CHILDREN)
                <form class="flex flex-col gap-2" wire:submit="inviteAccount" data-family-invitation>
                    <x-settings.section :title="__('Invite Child')">
                        <div class="flex items-center h-11">
                            <input
                                class="flex-1 min-w-0 h-full pt-0 pb-0 pl-4 pr-4 bg-transparent border-0 focus:ring-0"
                                type="email"
                                pattern="[^@\s]+@[^@\s]+\.[^@\s]+"
                                required
                                autocapitalize="off"
                                autocomplete="email"
                                spellcheck="false"
                                placeholder="{{ __('Email Address') }}"
                                aria-label="{{ __('Email Address') }}"
                                wire:model="email"
                                data-family-invitation-email
                            >
                        </div>

                        <x-settings.separator />

                        <x-settings.action-row type="submit" :disabled="blank($email)" data-family-invitation-send>
                            {{ __('Send Invitation') }}
                        </x-settings.action-row>
                    </x-settings.section>

                    @if ($errorMessage = $errors->first('email') ?: $errors->first('rate_limit'))
                        <p class="pl-4 pr-4 text-sm text-red-600">{{ $errorMessage }}</p>
                    @else
                        <x-action-message class="pl-4 pr-4 text-sm text-secondary" on="invitation-sent">
                            {{ __('An invitation has been sent to the provided email address if an account exists.') }}
                        </x-action-message>
                    @endif
                </form>

                <div class="flex flex-col gap-2">
                    <x-settings.section>
                        <x-settings.action-row :href="route('sign-up.child')">
                            {{ __('Create Child Account') }}
                        </x-settings.action-row>
                    </x-settings.section>

                    <p class="pl-4 pr-4 text-sm text-secondary">{{ __('Instead of sharing an account with your child, which can give them unwanted access to your personal data, invite them to join your family or create a :x Account for them. Then you can easily set age-based parental controls, and they can use Family Sharing, and other :x services.', ['x' => config('app.name')]) }}</p>
                </div>
            @endif

            @if ($children->isNotEmpty())
                <x-settings.section>
                    @foreach ($children as $child)
                        @unless ($loop->first)
                            <x-settings.separator />
                        @endunless

                        <x-settings.user-row
                            :user="$child"
                            :href="route('profile.settings.user', $child)"
                            :subtitle="$child->hasVerifiedEmail() ? __('@:x', ['x' => $child->slug]) : __('Pending verification')"
                        />
                    @endforeach
                </x-settings.section>
            @endif
        </div>
    </div>
</div>
