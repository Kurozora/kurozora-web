<section class="flex flex-col gap-4 ml-4 mr-4 pt-3 pb-3 pl-4 pr-4 bg-secondary rounded-xl">
    <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
        <h2 class="flex-1 min-w-0 font-semibold">{{ __('Account') }}</h2>

        @can('impersonate')
            @if (!$user->isSuperAdmin() && $user->id !== auth()->id())
                <form method="POST" action="{{ route('staff.users.impersonate', $user) }}">
                    @csrf
                    <button type="submit" class="text-sm text-tint cursor-pointer hover:underline">{{ __('Sign In as :x', ['x' => $user->username]) }}</button>
                </form>
            @endif
        @endcan
    </div>

    <div class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-48">
            <label class="block text-sm font-semibold mb-2" for="user-account-username">{{ __('Username') }}</label>
            <x-input id="user-account-username" class="w-full" type="text" autocomplete="off" placeholder="{{ __('Username') }}" wire:model="values.username" />
            <x-input-error for="values.username" class="mt-1" />
        </div>

        <div class="flex-1 min-w-48">
            <label class="block text-sm font-semibold mb-2" for="user-account-email">{{ __('Email') }}</label>
            <x-input id="user-account-email" class="w-full" type="email" autocomplete="off" placeholder="{{ __('Email') }}" wire:model="values.email" />
            <x-input-error for="values.email" class="mt-1" />
        </div>
    </div>

    <div>
        <label class="block text-sm font-semibold mb-2" for="user-account-biography">{{ __('Biography') }}</label>
        <x-textarea id="user-account-biography" rows="2" placeholder="{{ __('Biography') }}" wire:model="values.biography" />
        <x-input-error for="values.biography" class="mt-1" />
    </div>

    <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm">
        @foreach ($this->flagNames as $flag => $flagName)
            <x-checkbox wire:model="values.{{ $flag }}">{{ $flagName }}</x-checkbox>
        @endforeach

        <label class="flex items-center gap-2">
            <span>{{ __('Subscribed Since') }}</span>
            <x-input type="date" wire:model="values.subscribed_at" />
        </label>
    </div>

    <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
        <button type="button" class="text-tint cursor-pointer hover:underline" wire:click="sendPasswordReset">{{ __('Send Password Reset Link') }}</button>
        <button type="button" class="text-red-500 cursor-pointer hover:underline" wire:click="removeImage('{{ \App\Enums\MediaCollection::Profile }}')">{{ __('Remove Profile Picture') }}</button>
        <button type="button" class="text-red-500 cursor-pointer hover:underline" wire:click="removeImage('{{ \App\Enums\MediaCollection::Banner }}')">{{ __('Remove Banner') }}</button>

        <span class="flex-1"></span>

        <x-button wire:click="save" wire:loading.attr="disabled">{{ __('Save') }}</x-button>
    </div>

    <div class="min-h-5">
        <x-input-error for="password" />
    </div>

    <div class="flex flex-col gap-2">
        <h3 class="text-sm font-semibold">{{ __('Achievements') }}</h3>

        <div class="flex flex-wrap items-center gap-1.5">
            @foreach ($this->achievements as $achievement)
                <span class="inline-flex items-center gap-1 pt-1 pb-1 pl-2.5 pr-1.5 bg-tertiary text-sm rounded-md" wire:key="user-achievement-{{ $achievement->id }}">
                    {{ $achievement->name }}

                    <button type="button" class="text-secondary cursor-pointer hover:text-primary" wire:click="revokeAchievement({{ $achievement->id }})" title="{{ __('Remove') }}" aria-label="{{ __('Remove') }}">
                        @svg('xmark', 'fill-current', ['width' => 9])
                    </button>
                </span>
            @endforeach
        </div>

        <div class="flex items-center gap-3">
            <x-select class="flex-1 min-w-0" wire:model="achievementID" aria-label="{{ __('Achievement') }}">
                <option value="">{{ __('Pick an achievement') }}</option>
                @foreach ($this->grantableAchievements as $achievement)
                    <option value="{{ $achievement->id }}">{{ $achievement->name }}</option>
                @endforeach
            </x-select>

            <button type="button" class="shrink-0 text-sm text-tint cursor-pointer hover:underline" wire:click="grantAchievement">{{ __('Grant') }}</button>
        </div>

        <x-input-error for="achievementID" />
    </div>

    @if ($this->family['parent'] !== null || $this->family['children']->isNotEmpty())
        <div class="flex flex-col gap-1 text-sm">
            <h3 class="font-semibold">{{ __('Family') }}</h3>

            @if ($this->family['parent'] !== null)
                <p>{!! __('A child account of :x', ['x' => '<a class="text-tint hover:underline" href="' . e(route('staff.users.show', $this->family['parent'])) . '" wire:navigate>' . e($this->family['parent']->username) . '</a>']) !!}</p>
            @endif

            @foreach ($this->family['children'] as $child)
                <p wire:key="user-child-{{ $child->id }}">{!! __('The parent of :x', ['x' => '<a class="text-tint hover:underline" href="' . e(route('staff.users.show', $child)) . '" wire:navigate>' . e($child->username) . '</a>']) !!}</p>
            @endforeach
        </div>
    @endif
</section>
