<div class="flex flex-col gap-10 pl-4 pr-4">
    <section>
        @foreach ($this->staff as $member)
            <article class="flex flex-wrap items-center justify-between gap-3 pt-4 pb-4 border-b border-primary" wire:key="staff-{{ $member->id }}">
                <div class="flex flex-col gap-1">
                    <x-simple-link class="font-semibold" href="{{ route('profile.details', $member) }}" wire:navigate>{{ $member->username }}</x-simple-link>

                    <p class="text-sm">
                        {{ collect($member->role_flags?->getFlags() ?? [])->map(fn ($role) => $role->description)->join(', ') ?: __('No roles') }}
                    </p>

                    <p class="text-sm text-secondary">{{ $this->states[$member->id] }}</p>
                </div>

                @if (!$member->isSuperAdmin())
                    <div class="flex items-center gap-4">
                        @if ($member->roles_suspended_at !== null)
                            <button type="button" class="text-sm text-tint hover:opacity-75 cursor-pointer" wire:click="confirmReinstatement({{ $member->id }})">{{ __('Reinstate') }}</button>
                        @endif

                        <button type="button" class="text-sm text-tint hover:opacity-75 cursor-pointer" wire:click="editRoles({{ $member->id }})">{{ __('Change Roles') }}</button>
                    </div>
                @endif
            </article>
        @endforeach
    </section>

    <section class="flex flex-col gap-3">
        <h2 class="text-lg font-semibold">{{ __('Give Roles') }}</h2>

        <form wire:submit="findUser" class="flex items-start gap-2">
            <div class="grow">
                <x-input type="text" class="block w-full" placeholder="{{ __('Username') }}" wire:model="username" />
                <x-input-error for="username" class="mt-1" />
            </div>

            <x-button>{{ __('Continue') }}</x-button>
        </form>
    </section>

    <x-dialog-modal model="isConfirming">
        <x-slot:title>
            {{ $isReinstating ? __('Reinstate Roles') : __('Change Roles') }}
        </x-slot:title>

        <x-slot:content>
            <div class="flex flex-col gap-4 pt-4 pb-4 pl-4 pr-4">
                @if ($isReinstating)
                    <p>{{ __('The roles work again until the next lapse.') }}</p>
                @else
                    <div class="flex flex-col gap-2">
                        @foreach ($this->grantableRoles as $role => $name)
                            <x-checkbox value="{{ $role }}" wire:model="roles">{{ $name }}</x-checkbox>
                        @endforeach

                        <x-input-error for="roles" />
                    </div>
                @endif

                <x-auth.identity-confirmation :methods="$this->identityMethods" :method="$this->identityMethod" focus-on="confirming-roles">
                    <x-slot:passkey>
                        <p>{{ __('Use your passkey to confirm it’s you.') }}</p>
                    </x-slot:passkey>

                    <x-slot:apple>
                        <p>{{ __('Sign in with Apple to confirm it’s you.') }}</p>
                    </x-slot:apple>

                    <x-slot:password>
                        <p>{{ __('Enter your password to confirm it’s you.') }}</p>
                    </x-slot:password>

                    <x-input type="password" class="mt-1 block w-3/4" placeholder="{{ __('Password') }}"
                             data-identity-password
                             wire:model="password"
                             wire:keydown.enter="confirmChange" />
                </x-auth.identity-confirmation>

                <x-input-error for="password" />
            </div>
        </x-slot:content>

        <x-slot:footer>
            <x-outlined-button wire:click="$toggle('isConfirming')" wire:loading.attr="disabled">
                {{ __('Cancel') }}
            </x-outlined-button>

            <x-button class="ml-2" type="button" data-confirms-identity="confirmChange" wire:loading.attr="disabled">
                {{ $isReinstating ? __('Reinstate') : __('Save') }}
            </x-button>
        </x-slot:footer>
    </x-dialog-modal>
</div>
