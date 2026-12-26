@props(['user' => null])

@php
    $hasUnreadNotifications = $user !== null && $user->hasUnreadNotifications();
@endphp

<aside class="hidden absolute flex-col h-screen z-999 xl:flex" data-navigation-sidebar @if ($user) data-nav-notification="{{ $user->id }}" @endif>
    <nav
        class="fixed flex flex-col mt-2 ml-2 border-primary rounded-xl shadow-lg"
        style="width: calc(var(--sidebar-width) - 0.5rem); height: calc(100% - 1rem); border-width: 0.5px"
    >
        <div class="absolute top-0 right-0 bottom-0 left-0 bg-blur backdrop-blur-sm navigation-tint rounded-xl"></div>

        <div class="absolute top-0 left-0 right-0 z-20">
            {{-- Scroll Edge Effect --}}
            <x-edge-blur class="rounded-t-xl" :tint="false" plateau="96px" />

            <div class="relative flex flex-col gap-4 mt-4 mr-4 ml-4">
                <a
                    class="inline-flex items-center w-full space-x-2 text-secondary transition duration-150 ease-in-out hover:text-primary focus:text-primary"
                    href="/"
                    wire:navigate
                    x-transition:enter="ease-out duration-150 delay-100 transform sm:delay-[0ms]"
                    x-transition:enter-start="opacity-0 scale-75"
                    x-transition:enter-end="opacity-100 scale-100"
                    x-transition:leave="ease-in duration-200 delay-50 transform sm:delay-400"
                    x-transition:leave-start="opacity-100 scale-100"
                    x-transition:leave-end="opacity-0 scale-75"
                >
                    <x-app-icon />

                    <p class="text-2xl font-bold">{{ config('app.name') }}</p>
                </a>

                <x-sidebar-search />
            </div>
        </div>

        <div class="relative flex flex-col justify-between w-full h-full pb-20 overflow-y-auto">
            <div class="mr-2 ml-2">
                <div class="h-28"></div>

                <x-navigation-sections class="ml-2 mr-2" :user="$user" :has-unread-notifications="$hasUnreadNotifications" />
            </div>
        </div>

        <div class="absolute bottom-0 left-0 right-0 z-10">
            <x-edge-blur class="rounded-b-xl" edge="bottom" :tint="false" height="80px" />

            <x-dropdown align="top" width="48" content-classes="left-4 bg-secondary" class="left-4">
                <x-slot:trigger>
                    <button class="flex items-center w-full pl-4 pt-4 pr-4 pb-4">
                        @auth
                            <x-user.avatar class="w-10" :user="$user" lazy />

                            <div class="ml-3">
                                <div class="font-medium text-base text-primary">{{ $user->username }}</div>
                            </div>
                        @else
                            <x-user.avatar class="w-10" :user="$user" />

                            <div class="ml-3">
                                <div class="font-medium text-base text-primary">{{ str(__('Sign in'))->title() }}</div>
                            </div>
                        @endauth
                    </button>
                </x-slot:trigger>

                <x-slot:content>
                    <div>
                        <x-dropdown-link href="{{ route('me') }}" wire:navigate>
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        @auth
                            {{-- Account Management --}}
                            <div class="block pl-2 pr-2 pt-4 pb-2 text-xs text-secondary font-semibold">
                                {{ __('Manage Account') }}
                            </div>
                        @endauth

                        <x-dropdown-link href="{{ route('profile.settings') }}" wire:navigate data-settings-open>
                            {{ __('Settings') }}
                        </x-dropdown-link>

                        <x-hr class="mt-2 mb-2" />

                        {{-- Authentication --}}
                        @auth
                            @if (app(\App\Services\ImpersonationService::class)->isImpersonating())
                                <form method="POST" action="{{ route('impersonation.stop') }}">
                                    @method('DELETE')
                                    @csrf

                                    <x-dropdown-link href="{{ route('impersonation.stop') }}"
                                                     onclick="event.preventDefault(); this.closest('form').submit();">
                                        {{ __('Stop impersonation') }}
                                    </x-dropdown-link>
                                </form>
                            @endif

                            <form method="POST" action="{{ route('sign-out') }}">
                                @csrf

                                <x-dropdown-link href="{{ route('sign-out') }}"
                                                 onclick="event.preventDefault(); this.closest('form').submit();">
                                    {{ __('Sign out') }}
                                </x-dropdown-link>
                            </form>
                        @else
                            <x-dropdown-link href="{{ route('sign-in') }}" wire:navigate>
                                {{ __('Sign in') }}
                            </x-dropdown-link>

                            @if (Route::has('sign-up'))
                                <x-dropdown-link href="{{ route('sign-up') }}" wire:navigate>
                                    {{ __('Create Account') }}
                                </x-dropdown-link>
                            @endif
                        @endauth
                    </div>
                </x-slot:content>
            </x-dropdown>
        </div>
    </nav>
</aside>
