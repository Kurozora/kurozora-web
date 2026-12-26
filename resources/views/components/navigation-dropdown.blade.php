@props(['user' => null])

<div
    data-navigation-dropdown
    x-data="{
        isSearchEnabled: false,
        isNavOpen: false,
        showScrollEdgeEffect: false
    }"
    x-on:settings-opened.window="isNavOpen = false"
    x-intersect:enter="showScrollEdgeEffect = false"
    x-intersect:leave="showScrollEdgeEffect = true"
>
    <div class="xl:hidden">
        <nav class="relative bg-primary text-primary border-b border-black/20 z-300">
            {{-- Primary Navigation Menu --}}
            <div class="pl-4 pr-2">
                <div class="flex justify-between gap-2 h-12">
                    {{-- Hamburger --}}
                    <div
                        class="-mr-2 flex items-center md:hidden"
                        x-show="! isSearchEnabled"
                        x-transition:enter="ease-out duration-150 delay-50 transform sm:delay-300"
                        x-transition:enter-start="opacity-0 scale-75"
                        x-transition:enter-end="opacity-100 scale-100"
                        x-transition:leave="ease-in duration-200 delay-100 transform sm:delay-50"
                        x-transition:leave-start="opacity-100 scale-100"
                        x-transition:leave-end="opacity-0 scale-75"
                    >
                        <button
                            class="inline-flex items-center justify-center pt-2 pr-2 pb-2 pl-2 rounded-md text-secondary hover:text-primary hover:bg-tertiary focus:bg-secondary focus:text-primary transition duration-150 ease-in-out"
                            x-on:click="isNavOpen = ! isNavOpen"
                        >
                            <svg stroke="currentColor" fill="none" viewBox="0 0 24 24" width="24">
                                <path
                                    class="inline-flex transform origin-center"
                                    x-show="! isNavOpen"
                                    x-transition:enter="ease-out duration-200"
                                    x-transition:enter-start="opacity-0 scale-75 rotate-180"
                                    x-transition:enter-end="opacity-100 scale-100 rotate-0"
                                    x-transition:leave="ease-in duration-200"
                                    x-transition:leave-start="opacity-100 scale-100 rotate-0"
                                    x-transition:leave-end="opacity-0 scale-75 rotate-180"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M4 6h16M4 12h16M4 18h16"
                                />

                                <path
                                    class="inline-flex transform origin-center"
                                    x-cloak
                                    x-show="isNavOpen"
                                    x-transition:enter="ease-out duration-200"
                                    x-transition:enter-start="opacity-0 scale-75 rotate-180"
                                    x-transition:enter-end="opacity-100 scale-100 rotate-0"
                                    x-transition:leave="ease-in duration-200"
                                    x-transition:leave-start="opacity-100 scale-100 rotate-0"
                                    x-transition:leave-end="opacity-0 scale-75 rotate-180"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12"
                                />
                            </svg>
                        </button>
                    </div>

                    <div class="flex gap-2 w-full">
                        {{-- Logo --}}
                        <a class="inline-flex items-center h-full m-auto text-secondary transition duration-150 ease-in-out hover:text-primary focus:text-primary md:hidden"
                           href="/"
                           wire:navigate
                           x-show="! isSearchEnabled"
                           x-transition:enter="ease-out duration-150 delay-100 transform sm:delay-[0ms]"
                           x-transition:enter-start="opacity-0 scale-75"
                           x-transition:enter-end="opacity-100 scale-100"
                           x-transition:leave="ease-in duration-200 delay-50 transform sm:delay-400"
                           x-transition:leave-start="opacity-100 scale-100"
                           x-transition:leave-end="opacity-0 scale-75"
                        >
                            <x-app-icon />
                        </a>

                        {{-- Navigation Links --}}
                        <div class="flex items-center justify-between md:-my-px md:w-full">
                            {{-- Logo --}}
                            <a class="hidden md:inline-flex items-center h-full text-secondary transition duration-150 ease-in-out hover:text-primary focus:text-primary md:pt-1"
                               href="/"
                               wire:navigate
                               x-show="! isSearchEnabled"
                               x-transition:enter="ease-out duration-150 delay-100 transform sm:delay-[0ms]"
                               x-transition:enter-start="opacity-0 scale-75"
                               x-transition:enter-end="opacity-100 scale-100"
                               x-transition:leave="ease-in duration-200 delay-50 transform sm:delay-400"
                               x-transition:leave-start="opacity-100 scale-100"
                               x-transition:leave-end="opacity-0 scale-75"
                            >
                                <x-app-icon />
                            </a>

                            <x-navigation-links :user="$user" />

                            <x-nav-notification />

                            {{-- Search --}}
                            <button class="inline-flex h-full w-8 items-center justify-center text-secondary cursor-pointer transition duration-150 ease-in-out hover:text-primary focus:text-primary"
                                    x-show="! isSearchEnabled"
                                    x-on:click="isNavOpen = false; isSearchEnabled = ! isSearchEnabled;"
                                    x-transition:enter="ease-out duration-150 delay-150 transform sm:delay-300"
                                    x-transition:enter-start="opacity-0 scale-75"
                                    x-transition:enter-end="opacity-100 scale-100"
                                    x-transition:leave="ease-in duration-200 transform sm:delay-50"
                                    x-transition:leave-start="opacity-100 scale-100"
                                    x-transition:leave-end="opacity-0 scale-75"
                            >
                                @svg('magnifyingglass', 'fill-current', ['width' => '18'])
                            </button>

                            {{-- Settings Dropdown --}}
                            <x-dropdown id="more-settings" align="right" width="48" content-classes="hidden bg-secondary md:block">
                                <x-slot:trigger>
                                    <button
                                        class="hidden md:flex text-sm border-2 border-transparent rounded-full transition duration-150 ease-in-out focus:border-primary"
                                        x-show="! isSearchEnabled"
                                        x-transition:enter="ease-out duration-150 delay-350 transform"
                                        x-transition:enter-start="opacity-0 scale-75"
                                        x-transition:enter-end="opacity-100 scale-100"
                                        x-transition:leave="ease-in duration-200 transform"
                                        x-transition:leave-start="opacity-100 scale-100"
                                        x-transition:leave-end="opacity-0 scale-75"
                                    >
                                        <x-user.avatar class="w-6" :user="$user" />
                                    </button>
                                </x-slot:trigger>

                                <x-slot:content>
                                    <x-dropdown-link href="{{ route('me') }}" wire:navigate>
                                        {{ __('Profile') }}
                                    </x-dropdown-link>

                                    @auth
                                        {{-- Manage Account --}}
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
                                </x-slot:content>
                            </x-dropdown>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Responsive Navigation Menu --}}
            <div
                class="block absolute pl-4 pr-2 w-full bg-primary rounded-b-2xl z-300 md:hidden"
                x-cloak
                x-show="isNavOpen"
                x-collapse.duration.400ms=""
            >
                <x-navigation-sections :user="$user" :has-unread-notifications="$user !== null && $user->hasUnreadNotifications()" />

                {{-- Responsive Settings Options --}}
                <div class="pt-4 pb-2">
                    @guest
                        <x-sidebar-nav-link href="{{ route('me') }}" wire:navigate>
                            {{ __('Profile') }}
                        </x-sidebar-nav-link>
                    @endguest

                    @auth
                        <div class="pt-4">
                            {{-- Profile --}}
                            <x-sidebar-nav-link href="{{ route('me') }}"
                                                wire:navigate
                                                :active="request()->routeIs('profile.details', auth()->user())"
                                                title="{{ __('Profile') }}"
                            >
                                <x-user.avatar class="w-10" :user="$user" />

                                <div>
                                    <div class="font-medium text-base">{{ $user->username }}</div>
                                    <div class="font-medium text-sm">{{ $user->email }}</div>
                                </div>
                            </x-sidebar-nav-link>
                        </div>
                    @endauth

                    {{-- Manage Account --}}
                    <div class="pt-4">
                        @auth
                            <div class="block pl-2 pr-2 pt-2 pb-2 text-xs text-secondary font-semibold">
                                {{ __('Manage Account') }}
                            </div>
                        @endauth

                        <x-sidebar-nav-link href="{{ route('profile.settings') }}"
                                               wire:navigate
                                               data-settings-open
                                               :active="request()->routeIs('profile.settings*')">
                            {{ __('Settings') }}
                        </x-sidebar-nav-link>
                    </div>

                    <x-hr class="mt-4 mb-4" />

                    {{-- Authentication --}}
                    <div>
                        @auth
                            @if (app(\App\Services\ImpersonationService::class)->isImpersonating())
                                <form method="POST" action="{{ route('impersonation.stop') }}">
                                    @method('DELETE')
                                    @csrf

                                    <x-sidebar-nav-link href="{{ route('impersonation.stop') }}"
                                                           onclick="event.preventDefault(); this.closest('form').submit();">
                                        {{ __('Stop impersonation') }}
                                    </x-sidebar-nav-link>
                                </form>
                            @endif

                            <form method="POST" action="{{ route('sign-out') }}">
                                @csrf

                                <x-sidebar-nav-link href="{{ route('sign-out') }}"
                                                       onclick="event.preventDefault(); this.closest('form').submit();">
                                    {{ __('Sign out') }}
                                </x-sidebar-nav-link>
                            </form>
                        @else
                            <x-sidebar-nav-link href="{{ route('sign-in') }}" wire:navigate>
                                {{ __('Sign in') }}
                            </x-sidebar-nav-link>

                            @if (Route::has('sign-up'))
                                <x-sidebar-nav-link href="{{ route('sign-up') }}" wire:navigate>
                                    {{ __('Create Account') }}
                                </x-sidebar-nav-link>
                            @endif
                        @endauth
                    </div>
                </div>
            </div>
        </nav>

        {{-- Responsive Overlay --}}
        <div
            class="fixed inset-0 transform transition-all z-299 md:hidden"
            x-cloak
            x-show="isNavOpen"
            x-on:click="isNavOpen = false;"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
        >
            <div class="absolute inset-0 bg-black opacity-75"></div>
        </div>

        {{-- Nav Search --}}
        <x-nav-search />
    </div>

    {{-- Scroll Edge Effect --}}
    <x-edge-blur
        style="z-index: 1;"
        position="fixed"
        x-show="showScrollEdgeEffect"
        x-cloak
        x-transition:enter-start="edge-blur-hidden"
        x-transition:leave-end="edge-blur-hidden"
    />
</div>
