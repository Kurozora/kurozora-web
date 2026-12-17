<div class="flex flex-col gap-6 pl-4 pr-4">
    <div
        class="relative"
        x-data="{ isOpen: false }"
        x-on:click.outside="isOpen = false"
        x-on:keydown.escape.stop="isOpen = false"
    >
        <x-input
            class="w-full"
            type="search"
            autocomplete="off"
            placeholder="{{ __('Search for someone by name') }}"
            aria-label="{{ __('Search for someone by name') }}"
            wire:model.live.debounce.250ms="search"
            x-on:focus="isOpen = true"
            x-on:input="isOpen = true"
        />

        @if (mb_strlen(trim($search)) >= 2)
            <div class="absolute left-0 right-0 z-20 mt-2 pt-2 pb-2 pl-2 pr-2 bg-secondary border border-primary rounded-xl shadow-lg" x-show="isOpen">
                @forelse ($this->matches as $match)
                    <button
                        type="button"
                        class="flex items-center w-full gap-3 pt-1.5 pb-1.5 pl-2 pr-2 text-left rounded-md cursor-pointer hover:bg-tertiary"
                        wire:key="role-match-{{ $match->id }}"
                        wire:click="pick({{ $match->id }})"
                        x-on:click="isOpen = false"
                    >
                        <x-user.avatar class="w-8 h-8" :user="$match" />

                        <span class="flex flex-col flex-1 min-w-0">
                            <span class="text-sm break-words">{{ $match->username }}</span>
                            <span class="text-xs text-secondary break-words">{{ '@' . $match->slug }} · {{ $this->states[$match->id] }}</span>
                        </span>
                    </button>
                @empty
                    <p class="pt-1.5 pb-1.5 pl-2 pr-2 text-sm text-secondary">{{ __('Nobody has that name.') }}</p>
                @endforelse
            </div>
        @endif
    </div>

    <section class="flex flex-col h-[26rem] bg-secondary rounded-xl overflow-hidden" aria-label="{{ __('Roles') }}">
        @if ($this->member === null)
            <p class="flex items-center justify-center h-full pl-8 pr-8 text-sm text-secondary text-center">{{ __('Search for someone, or pick a staff member below, to change their roles.') }}</p>
        @else
            @php
                $member = $this->member;
            @endphp

            <div class="flex items-center gap-3 ml-4 mr-4 min-h-16 pt-3 pb-3 border-b border-primary" wire:key="role-member-{{ $member->id }}">
                <x-profile-image-view class="w-10 h-10 shrink-0" :user="$member" />

                <div class="flex flex-col flex-1 min-w-0">
                    <p class="font-semibold break-words">{{ $member->username }}</p>
                    <p class="text-xs text-secondary break-words">{{ '@' . $member->slug }} · {{ $this->states[$member->id] }}</p>
                </div>
            </div>

            @foreach ($this->grantableRoles as $role => $roleName)
                <x-edit.row :label="$roleName" :for="'role-' . $role" wire:key="role-row-{{ $role }}">
                    <input id="role-{{ $role }}" type="checkbox" value="{{ $role }}" class="form-checkbox shrink-0 w-4 h-4 text-tint rounded-sm shadow-xs cursor-pointer focus:border-tint focus:ring-tint" wire:model.live="roles">
                </x-edit.row>
            @endforeach

            <x-edit.row :label="__('Suspended')" for="role-suspended" :help="$member->roles_suspended_at === null ? __('Roles lapse after 180 days without a staff action.') : __('Since :x. Turn it off to reinstate the roles.', ['x' => $member->roles_suspended_at->toFormattedDateString()])">
                <input id="role-suspended" type="checkbox" class="form-checkbox shrink-0 w-4 h-4 text-tint rounded-sm shadow-xs cursor-pointer focus:border-tint focus:ring-tint disabled:opacity-50 disabled:cursor-default" @disabled($member->roles_suspended_at === null) wire:model.live="isSuspended">
            </x-edit.row>

            <div class="flex flex-wrap items-end gap-4 mt-auto pt-3 pb-3 pl-4 pr-4 border-t border-primary">
                <div class="flex-1 min-w-64 text-sm">
                    <x-auth.identity-confirmation :methods="$this->identityMethods" :method="$this->identityMethod" focus-on="picked-member">
                        <x-slot:passkey>
                            <p class="text-secondary">{{ __('Saving asks for your passkey to confirm it’s you.') }}</p>
                        </x-slot:passkey>

                        <x-slot:apple>
                            <p class="text-secondary">{{ __('Saving asks you to sign in with Apple to confirm it’s you.') }}</p>
                        </x-slot:apple>

                        <x-slot:password>
                            <p class="text-secondary">{{ __('Enter your password to confirm it’s you.') }}</p>
                        </x-slot:password>

                        <x-input type="password" class="block w-full max-w-sm" placeholder="{{ __('Password') }}" autocomplete="current-password" data-identity-password wire:model="password" />
                    </x-auth.identity-confirmation>

                    <x-input-error for="password" class="mt-1" />
                    <x-input-error for="roles" class="mt-1" />
                </div>

                <div class="flex items-center gap-4 ml-auto">
                    <p class="text-sm font-semibold">
                        @if ($this->changeCount > 0)
                            {{ trans_choice('{1} 1 change|[2,*] :count changes', $this->changeCount) }}
                        @elseif ($isSaved)
                            {{ __('Saved') }}
                        @else
                            {{ __('No changes') }}
                        @endif
                    </p>

                    <button type="button" @class(['text-sm text-tint cursor-pointer hover:underline', 'invisible' => $this->changeCount === 0]) wire:click="discard">{{ __('Discard') }}</button>

                    <button
                        type="button"
                        @class([
                            'pt-2 pb-2 pl-4 pr-4 text-sm font-semibold rounded-lg',
                            'bg-tint btn-text-tinted cursor-pointer hover:bg-tint-800' => $this->changeCount > 0,
                            'bg-tertiary text-secondary cursor-default' => $this->changeCount === 0,
                        ])
                        data-confirms-identity="confirmChange"
                        wire:loading.attr="disabled"
                        @disabled($this->changeCount === 0)
                    >
                        {{ __('Save') }}
                    </button>
                </div>
            </div>
        @endif
    </section>

    <x-settings.section :title="__('Staff')">
        @foreach ($this->staff as $staffMember)
            @if (!$loop->first)
                <x-settings.separator />
            @endif

            <div wire:key="staff-{{ $staffMember->id }}">
                @if ($staffMember->isSuperAdmin())
                    <div class="flex items-center w-full gap-3 min-h-14 pt-2 pb-2 pl-4 pr-4">
                        <x-user.avatar class="w-8 h-8" :user="$staffMember" />

                        <div class="flex flex-col flex-1 min-w-0">
                            <p class="break-words">{{ $staffMember->username }}</p>
                            <p class="text-xs text-secondary break-words">{{ '@' . $staffMember->slug }} · {{ $this->states[$staffMember->id] }}</p>
                        </div>

                        <span class="w-5 h-5 shrink-0"></span>
                    </div>
                @else
                    <button type="button" class="flex items-center w-full gap-3 min-h-14 pt-2 pb-2 pl-4 pr-4 text-left cursor-pointer hover:bg-tertiary" wire:click="pick({{ $staffMember->id }})">
                        <x-user.avatar class="w-8 h-8" :user="$staffMember" />

                        <span class="flex flex-col flex-1 min-w-0">
                            <span class="break-words">{{ $staffMember->username }}</span>
                            <span class="text-xs text-secondary break-words">{{ '@' . $staffMember->slug }} · {{ $this->states[$staffMember->id] }}</span>
                        </span>

                        <span class="flex items-center justify-center w-5 h-5 shrink-0 text-tint" aria-hidden="true">
                            @if ($staffMember->id === $userID)
                                @svg('checkmark', 'fill-current', ['width' => 14])
                            @endif
                        </span>
                    </button>
                @endif
            </div>
        @endforeach
    </x-settings.section>
</div>
