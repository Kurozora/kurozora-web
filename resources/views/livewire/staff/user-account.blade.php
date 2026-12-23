<div class="flex flex-col gap-6 pl-4 pr-4" data-unsaved-changes="{{ empty($this->changedKeys) ? 'false' : 'true' }}">
    <section class="bg-secondary rounded-xl overflow-hidden">
        <div class="relative h-28 bg-tertiary">
            @if ($this->images[\App\Enums\MediaCollection::Banner] !== null)
                <img class="w-full h-full object-cover" src="{{ $this->images[\App\Enums\MediaCollection::Banner] }}" alt="{{ __(':x’s banner', ['x' => $user->username]) }}">
                <div class="absolute inset-0"></div>
            @endif
        </div>

        <div class="flex flex-wrap items-end gap-x-4 gap-y-2 pl-4 pr-4 pb-4">
            <x-user.avatar class="-mt-10 w-20 h-20 border-4 border-[var(--bg-secondary-color)]" :user="$user" />

            <div class="flex flex-col flex-1 min-w-48 pt-3 pb-1">
                <p class="text-lg font-bold break-words">{{ $user->username }}</p>
                <p class="text-sm text-secondary">{{ '@' . $user->slug }} · {{ __('Joined :x', ['x' => $user->created_at?->isoFormat('ll')]) }}</p>
            </div>

            <a class="pb-1 text-sm text-tint hover:underline" href="{{ route('profile.details', $user) }}" wire:navigate>{{ __('View Profile') }}</a>
        </div>
    </section>

    <x-settings.section :title="__('Account')">
        <x-edit.row field="username" for="account-username" :label="__('Username')" :is-changed="in_array('username', $this->changedKeys, true)">
            <x-edit.input id="account-username" width="w-1/2" placeholder="{{ __('Username') }}" autocomplete="off" wire:model.live.debounce.300ms="values.username" />
        </x-edit.row>

        <x-edit.row field="email" for="account-email" :label="__('Email')" :is-changed="in_array('email', $this->changedKeys, true)" :help="$user->email_verified_at === null ? __('Not confirmed yet.') : __('Confirmed :x.', ['x' => \Illuminate\Support\Carbon::parse($user->email_verified_at)->isoFormat('ll')])">
            <x-edit.input id="account-email" width="w-1/2" type="email" placeholder="{{ __('Email') }}" autocomplete="off" wire:model.live.debounce.300ms="values.email" />
        </x-edit.row>

        <x-edit.row field="biography" for="account-biography" :label="__('Biography')" :is-changed="in_array('biography', $this->changedKeys, true)" :is-stacked="true">
            <textarea id="account-biography" class="w-full min-h-20 p-0 bg-transparent border-0 text-primary leading-relaxed shadow-none resize-y focus:ring-0 focus:outline-none placeholder:text-secondary" rows="3" placeholder="{{ __('Biography') }}" wire:model.live.debounce.500ms="values.biography"></textarea>
        </x-edit.row>
    </x-settings.section>

    <x-settings.section :title="__('Badges & Plans')">
        @foreach ($this->flagNames as $flag => $flagName)
            <x-edit.row :field="$flag" :for="'account-' . $flag" :label="$flagName" :is-changed="in_array($flag, $this->changedKeys, true)" wire:key="account-flag-{{ $flag }}">
                <input id="account-{{ $flag }}" type="checkbox" class="form-checkbox shrink-0 w-4 h-4 text-tint rounded-sm shadow-xs cursor-pointer focus:border-tint focus:ring-tint" wire:model.live="values.{{ $flag }}">
            </x-edit.row>
        @endforeach

        <x-edit.row field="subscribed_at" for="account-subscribed-at" :label="__('Subscribed Since')" :is-changed="in_array('subscribed_at', $this->changedKeys, true)">
            <x-edit.input id="account-subscribed-at" width="w-auto" type="date" wire:model.live="values.subscribed_at" />
        </x-edit.row>

        <div class="flex items-center gap-4 ml-4 mr-4 min-h-14 border-t border-primary">
            <p class="flex-1 min-w-0 text-sm font-semibold">
                @if (count($this->changedKeys) > 0)
                    {{ trans_choice('{1} 1 change|[2,*] :count changes', count($this->changedKeys)) }}
                @elseif ($isSaved)
                    {{ __('Saved') }}
                @else
                    {{ __('No changes') }}
                @endif
            </p>

            <button type="button" @class(['text-sm text-tint cursor-pointer hover:underline', 'invisible' => count($this->changedKeys) === 0]) wire:click="discard">{{ __('Discard') }}</button>

            <button
                type="button"
                @class([
                    'pt-2 pb-2 pl-4 pr-4 text-sm font-semibold rounded-lg',
                    'bg-tint btn-text-tinted cursor-pointer hover:bg-tint-800' => count($this->changedKeys) > 0,
                    'bg-tertiary text-secondary cursor-default' => count($this->changedKeys) === 0,
                ])
                wire:click="save"
                wire:loading.attr="disabled"
                @disabled(count($this->changedKeys) === 0)
            >
                {{ __('Save') }}
            </button>
        </div>
    </x-settings.section>

    <x-settings.section :title="__('Pictures')">
        @foreach ([\App\Enums\MediaCollection::Profile => __('Profile Picture'), \App\Enums\MediaCollection::Banner => __('Banner')] as $collection => $collectionName)
            @php
                $imageURL = $this->images[$collection];
            @endphp

            <div class="flex items-center gap-3 ml-4 mr-4 min-h-16 pt-2 pb-2 [&+&]:border-t [&+&]:border-primary" x-data="{ isConfirming: false }" wire:key="account-image-{{ $collection }}">
                <span @class(['relative flex shrink-0 bg-tertiary overflow-hidden', 'w-12 h-12 rounded-full' => $collection === \App\Enums\MediaCollection::Profile, 'w-32 h-12 rounded-lg' => $collection === \App\Enums\MediaCollection::Banner])>
                    @if ($imageURL !== null)
                        <a class="relative w-full h-full" href="{{ $imageURL }}" target="_blank" rel="noopener">
                            <img class="w-full h-full object-cover" src="{{ $imageURL }}" alt="{{ $collectionName }}">
                            <span @class(['absolute inset-0 border border-solid border-black/20', 'rounded-full' => $collection === \App\Enums\MediaCollection::Profile, 'rounded-lg' => $collection === \App\Enums\MediaCollection::Banner])></span>
                        </a>
                    @endif
                </span>

                <div class="flex flex-col flex-1 min-w-0">
                    <p>{{ $collectionName }}</p>
                    <p class="text-xs text-secondary" x-text="isConfirming ? @js(__('Press Remove again to delete it.')) : @js($imageURL === null ? __('None') : __('Opens full size when pressed.'))">{{ $imageURL === null ? __('None') : __('Opens full size when pressed.') }}</p>
                </div>

                <span class="inline-flex justify-end w-16">
                    <button type="button" class="text-sm text-red-500 cursor-pointer hover:underline disabled:opacity-50 disabled:cursor-default disabled:no-underline" x-show="!isConfirming" x-on:click="isConfirming = true" @disabled($imageURL === null)>{{ __('Remove') }}</button>
                    <button type="button" class="text-sm text-red-500 cursor-pointer hover:underline" x-show="isConfirming" x-cloak wire:click="removeImage('{{ $collection }}')">{{ __('Remove') }}</button>
                </span>
            </div>
        @endforeach
    </x-settings.section>

    <x-settings.section :title="__('Achievements')">
        @foreach ($this->achievements as $achievement)
            <div class="flex items-center gap-3 ml-4 mr-4 min-h-14 pt-2 pb-2 [&+&]:border-t [&+&]:border-primary" wire:key="account-achievement-{{ $achievement->id }}">
                <x-staff.table-image :image="$achievement->getRelation('media')->isNotEmpty() ? $achievement->getFirstMediaUrl(\App\Enums\MediaCollection::Symbol) : null" shape="circle" symbol="star_fill" />

                <div class="flex flex-col flex-1 min-w-0">
                    <p class="break-words">{{ $achievement->name }}</p>
                    <p class="text-xs text-secondary break-words">{{ $achievement->description }}</p>
                </div>

                <button type="button" class="shrink-0 text-sm text-red-500 cursor-pointer hover:underline" wire:click="revokeAchievement({{ $achievement->id }})">{{ __('Remove') }}</button>
            </div>
        @endforeach

        <div
            class="relative ml-4 mr-4 [&+&]:border-t [&+&]:border-primary"
            x-data="{ isOpen: false }"
            x-on:click.outside="isOpen = false"
            x-on:keydown.escape.stop="isOpen = false"
        >
            <button type="button" class="flex items-center w-full h-11 text-tint cursor-pointer disabled:text-secondary disabled:cursor-default" x-on:click="isOpen = !isOpen" @disabled($this->grantableAchievements->isEmpty())>{{ __('Grant an Achievement') }}</button>

            <div class="absolute left-0 right-0 z-20 max-h-80 mt-1 pt-2 pb-2 pl-2 pr-2 bg-secondary border border-primary rounded-xl shadow-lg overflow-y-auto" x-show="isOpen" x-cloak>
                @foreach ($this->grantableAchievements as $achievement)
                    <button type="button" class="flex items-center w-full gap-3 pt-1.5 pb-1.5 pl-2 pr-2 text-left rounded-md cursor-pointer hover:bg-tertiary" wire:key="grantable-achievement-{{ $achievement->id }}" wire:click="grantAchievement({{ $achievement->id }})" x-on:click="isOpen = false">
                        <x-staff.table-image :image="$achievement->getRelation('media')->isNotEmpty() ? $achievement->getFirstMediaUrl(\App\Enums\MediaCollection::Symbol) : null" shape="circle" symbol="star_fill" />

                        <span class="flex flex-col flex-1 min-w-0">
                            <span class="text-sm break-words">{{ $achievement->name }}</span>
                            <span class="text-xs text-secondary break-words">{{ $achievement->description }}</span>
                        </span>
                    </button>
                @endforeach
            </div>
        </div>
    </x-settings.section>

    @if ($this->family['parent'] !== null || $this->family['children']->isNotEmpty())
        <x-settings.section :title="__('Family')">
            @foreach (array_filter([$this->family['parent']]) as $relative)
                <a class="flex items-center gap-3 min-h-14 pt-2 pb-2 pl-4 pr-4 hover:bg-tertiary" href="{{ route('staff.users.show', $relative) }}" wire:navigate>
                    <x-user.avatar class="w-10 h-10" :user="$relative" />
                    <span class="flex flex-col flex-1 min-w-0">
                        <span class="break-words">{{ $relative->username }}</span>
                        <span class="text-xs text-secondary">{{ __('Parent account') }}</span>
                    </span>
                    <span class="shrink-0 text-secondary">@svg('chevron_forward', 'fill-current', ['width' => 12])</span>
                </a>
            @endforeach

            @foreach ($this->family['children'] as $relative)
                <x-settings.separator />

                <a class="flex items-center gap-3 min-h-14 pt-2 pb-2 pl-4 pr-4 hover:bg-tertiary" href="{{ route('staff.users.show', $relative) }}" wire:key="account-child-{{ $relative->id }}" wire:navigate>
                    <x-user.avatar class="w-10 h-10" :user="$relative" />
                    <span class="flex flex-col flex-1 min-w-0">
                        <span class="break-words">{{ $relative->username }}</span>
                        <span class="text-xs text-secondary">{{ __('Child account') }}</span>
                    </span>
                    <span class="shrink-0 text-secondary">@svg('chevron_forward', 'fill-current', ['width' => 12])</span>
                </a>
            @endforeach
        </x-settings.section>
    @endif

    <x-settings.section :title="__('Access')">
        <x-edit.row :label="__('Password')" :help="$passwordResetStatus ?? __('Sends them a link to choose a new password.')">
            <button type="button" class="text-sm text-tint cursor-pointer hover:underline" wire:click="sendPasswordReset" wire:loading.attr="disabled">{{ __('Send Reset Link') }}</button>
        </x-edit.row>

        @can('impersonate')
            @if ($user->canBeImpersonated() && $user->id !== auth()->id())
                <x-edit.row :label="__('Impersonate')" :help="__('Use Kurozora as them. Stop from the account menu.')">
                    <form method="POST" action="{{ route('staff.users.impersonate', $user) }}">
                        @csrf
                        <button type="submit" class="text-sm text-tint cursor-pointer hover:underline">{{ __('Impersonate') }}</button>
                    </form>
                </x-edit.row>
            @endif
        @endcan
    </x-settings.section>
</div>
