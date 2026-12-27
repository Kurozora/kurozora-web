@props(['link' => 'dropdown-link'])

@inject('accountSwitcherService', 'App\Services\AccountSwitcherService')

@if ($accountSwitcherService->isAvailable())
    @if ($accountSwitcherService->accounts()->isNotEmpty())
        <div class="block pl-2 pr-2 pt-4 pb-2 text-xs text-secondary font-semibold">
            {{ __('Switch Account') }}
        </div>

        <div class="overflow-y-auto" style="max-height: 14rem">
            @foreach ($accountSwitcherService->accounts() as $account)
                <x-account-switcher.form :action="route('accounts.switch', $account)">
                    <x-dynamic-component
                        :component="$link"
                        href="{{ route('profile.settings.switch-account') }}"
                        onclick="event.preventDefault(); this.closest('form').requestSubmit();"
                    >
                        <span class="flex grow items-center gap-2 min-w-0">
                            <x-user.avatar class="w-6" :user="$account" />

                            <span class="flex-1 min-w-0 truncate">{{ $account->username }}</span>

                            @unless ($accountSwitcherService->signedInAccounts()->contains($account))
                                <span class="shrink-0 text-xs text-secondary">{{ __('Sign In') }}</span>
                            @endunless
                        </span>
                    </x-dynamic-component>
                </x-account-switcher.form>
            @endforeach
        </div>
    @endif

    @auth
        <x-account-switcher.form :action="route('accounts.create')" method="GET">
            <x-dynamic-component
                :component="$link"
                href="{{ route('accounts.create') }}"
                onclick="event.preventDefault(); this.closest('form').requestSubmit();"
            >
                {{ __('Add Account') }}
            </x-dynamic-component>
        </x-account-switcher.form>
    @endauth

    <x-hr class="mt-2 mb-2" />
@endif
