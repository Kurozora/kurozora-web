<x-settings-layout
    active="switch-account"
    :page-title="__('Switch Account')"
    header-image="person.arrow.trianglehead.2.circle.fill"
    :header-description="__('Stay signed in to more than one account and switch between them.')"
>
    <div class="xl:safe-area-inset">
        <div class="flex flex-col gap-6 pl-4 pr-4">
            @if ($user || $accounts->isNotEmpty())
                <x-settings.section>
                    @if ($user)
                        <div class="flex items-center gap-3 pt-2 pb-2 pl-4 pr-4" aria-current="true">
                            <x-user.avatar class="w-12" :user="$user" />

                            <p class="flex-1 min-w-0 truncate">{{ $user->username }}</p>

                            <span class="shrink-0 text-tint">
                                @svg('checkmark', 'fill-current', ['width' => 16])
                            </span>
                        </div>
                    @endif

                    @foreach ($accounts as $account)
                        @if ($user || !$loop->first)
                            <x-settings.separator />
                        @endif

                        <div class="flex items-center transition duration-150 ease-in-out hover:bg-tertiary">
                            <x-account-switcher.form class="flex-1 min-w-0" :action="route('accounts.switch', $account)">
                                <button class="flex items-center gap-3 w-full pt-2 pb-2 pl-4 pr-4 text-left" type="submit">
                                    <x-user.avatar class="w-12" :user="$account" />

                                    <span class="flex-1 min-w-0 truncate">{{ $account->username }}</span>

                                    @unless ($signedInAccounts->contains($account))
                                        <span class="shrink-0 text-tint">{{ __('Sign In') }}</span>
                                    @endunless
                                </button>
                            </x-account-switcher.form>

                            <form class="shrink-0" method="POST" action="{{ route('accounts.destroy', $account) }}">
                                @csrf
                                @method('DELETE')

                                @if ($signedInAccounts->contains($account))
                                    <button class="h-11 pl-4 pr-4 text-red-500" type="submit" aria-label="{{ __('Sign out of :x', ['x' => $account->username]) }}">
                                        {{ __('Sign Out') }}
                                    </button>
                                @else
                                    <button class="h-11 pl-4 pr-4 text-red-500" type="submit">
                                        {{ __('Remove') }}
                                    </button>
                                @endif
                            </form>
                        </div>
                    @endforeach
                </x-settings.section>
            @endif

            <x-settings.section>
                <x-account-switcher.form :action="route('accounts.create')" method="GET">
                    <x-settings.action-row type="submit">{{ __('Add Account') }}</x-settings.action-row>
                </x-account-switcher.form>
            </x-settings.section>
        </div>
    </div>
</x-settings-layout>
