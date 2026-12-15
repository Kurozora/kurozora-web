@props(['user' => null])

@php
    $hasUnreadNotifications = $user !== null && $user->unreadNotifications()->exists();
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

                <section class="mt-4 ml-2 mr-2">
                    <x-sidebar-nav-link href="{{ route('home') }}" wire:navigate :active="request()->routeIs('home')">
                        @svg('house', 'fill-current', ['width' => '18']) {{ __('Explore') }}
                    </x-sidebar-nav-link>

                    <x-sidebar-nav-link href="{{ route('schedule') }}" wire:navigate :active="request()->routeIs('schedule')">
                        @svg('calendar', 'fill-current', ['width' => '18']) {{ __('Schedule') }}
                    </x-sidebar-nav-link>

                    <x-sidebar-nav-link href="{{ route('charts.index') }}" wire:navigate :active="request()->routeIs('charts.index')">
                        @svg('chart_bar', 'fill-current', ['width' => '18']) {{ __('Charts') }}
                    </x-sidebar-nav-link>
                </section>

                <section class="mt-4">
                    <div class="mb-2 pl-2 pr-2">
                        <h2 class="text-secondary text-xs font-semibold">{{ __('Catalog') }}</h2>
                    </div>

                    <div class="ml-2 mr-2">
                        <x-sidebar-nav-link href="{{ route('anime.index') }}" wire:navigate :active="request()->routeIs('anime.index')">
                            @svg('tv', 'fill-current', ['width' => '18'])  {{ __('Anime') }}
                        </x-sidebar-nav-link>

                        <x-sidebar-nav-link href="{{ route('manga.index') }}" wire:navigate :active="request()->routeIs('manga.index')">
                            @svg('book', 'fill-current', ['width' => '18'])  {{ __('Manga') }}
                        </x-sidebar-nav-link>

                        <x-sidebar-nav-link href="{{ route('games.index') }}" wire:navigate :active="request()->routeIs('games.index')">
                            @svg('gamecontroller', 'fill-current', ['width' => '18']) {{ __('Game') }}
                        </x-sidebar-nav-link>

                        @if (app()->isLocal())
                            <x-sidebar-nav-link href="#">
                                @svg('person_tv', 'fill-current', ['width' => '18']) {{ __('Live Action') }}
                            </x-sidebar-nav-link>
                        @endif

                        <x-sidebar-nav-link href="{{ route('songs.index') }}" wire:navigate :active="request()->routeIs('songs.index')">
                            @svg('music_note', 'fill-current', ['width' => '18']) {{ __('Songs') }}
                        </x-sidebar-nav-link>

                        <x-sidebar-nav-link href="{{ route('characters.index') }}" wire:navigate :active="request()->routeIs('characters.index')">
                            @svg('totoro', 'fill-current', ['width' => '18']) {{ __('Characters') }}
                        </x-sidebar-nav-link>

                        <x-sidebar-nav-link href="{{ route('people.index') }}" wire:navigate :active="request()->routeIs('people.index')">
                            @svg('person', 'fill-current', ['width' => '18']) {{ __('People') }}
                        </x-sidebar-nav-link>

                        <x-sidebar-nav-link href="{{ route('studios.index') }}" wire:navigate :active="request()->routeIs('studios.index')">
                            @svg('building_2', 'fill-current', ['width' => '18']) {{ __('Studios') }}
                        </x-sidebar-nav-link>

                        @if (app()->isLocal())
                        <x-sidebar-nav-link href="{{ route('platforms.index') }}" wire:navigate :active="request()->routeIs('platforms.index')">
                            @svg('tv_and_mediabox', 'fill-current', ['width' => '18']) {{ __('Platforms') }}
                        </x-sidebar-nav-link>
                        @endif
                    </div>
                </section>

                @auth
                    <section
                        class="mt-2"
                        x-data="{ collapsed: $persist(false).as('sidebar.library.collapsed') }"
                    >
                        <button
                            class="flex items-center justify-between w-full pt-2 pb-2 pl-2 pr-2 text-secondary cursor-pointer"
                            x-on:click="collapsed = !collapsed"
                            x-bind:title="collapsed ? '{{ __('Library section collapsed') }}' : '{{ __('Library section expanded') }}'"
                            role="button"
                        >
                            <h2 class="text-xs font-semibold">{{ __('Library') }}</h2>

                            <div class='transform transition duration-300 ease-in-out' :class="{'rotate-90': !collapsed,' -translate-y-0.0': collapsed }">
                                @svg('chevron_forward', 'fill-current', ['width' => 10])
                            </div>
                        </button>

                        <div
                            class="ml-2 mr-2"
                            x-show="!collapsed"
                            x-collapse
                            x-collapse.duration.500ms
                        >
                            <x-sidebar-nav-link href="{{ route('profile.anime.library', $user) }}" wire:navigate :active="request()->routeIs('profile.anime.library', $user)">
                                @svg('tv', 'fill-current', ['width' => '18']) {{ __('Anime') }}
                            </x-sidebar-nav-link>

                            <x-sidebar-nav-link href="{{ route('profile.manga.library', $user) }}" wire:navigate :active="request()->routeIs('profile.manga.library', $user)">
                                @svg('book', 'fill-current', ['width' => '18']) {{ __('Manga') }}
                            </x-sidebar-nav-link>

                            <x-sidebar-nav-link href="{{ route('profile.games.library', $user) }}" wire:navigate :active="request()->routeIs('profile.games.library', $user)">
                                @svg('gamecontroller', 'fill-current', ['width' => '18']) {{ __('Games') }}
                            </x-sidebar-nav-link>
                        </div>
                    </section>

                    <section
                        class="mt-2"
                        x-data="{ collapsed: $persist(false).as('sidebar.favorite.collapsed') }"
                    >
                        <button
                            class="flex items-center justify-between w-full pt-2 pb-2 pl-2 pr-2 text-secondary cursor-pointer"
                            x-on:click="collapsed = !collapsed"
                            x-bind:title="collapsed ? '{{ __('Favorite section collapsed') }}' : '{{ __('Favorite section expanded') }}'"
                        >
                            <h2 class="text-xs font-semibold">{{ __('Favorite') }}</h2>

                            <div class='transform transition duration-300 ease-in-out' :class="{'rotate-90': !collapsed,' -translate-y-0.0': collapsed }">
                                @svg('chevron_forward', 'fill-current', ['width' => 10])
                            </div>
                        </button>

                        <div
                            class="ml-2 mr-2"
                            x-show="!collapsed"
                            x-collapse
                            x-collapse.duration.500ms
                        >
                            <x-sidebar-nav-link href="{{ route('profile.anime.favorites', $user) }}" wire:navigate :active="request()->routeIs('profile.anime.favorites', $user)">
                                @svg('tv', 'fill-current', ['width' => '18']) {{ __('Anime') }}
                            </x-sidebar-nav-link>

                            <x-sidebar-nav-link href="{{ route('profile.manga.favorites', $user) }}" wire:navigate :active="request()->routeIs('profile.manga.favorites', $user)">
                                @svg('book', 'fill-current', ['width' => '18']) {{ __('Manga') }}
                            </x-sidebar-nav-link>

                            <x-sidebar-nav-link href="{{ route('profile.games.favorites', $user) }}" wire:navigate :active="request()->routeIs('profile.games.favorites', $user)">
                                @svg('gamecontroller', 'fill-current', ['width' => '18']) {{ __('Games') }}
                            </x-sidebar-nav-link>
                        </div>
                    </section>

                    <section
                        class="mt-2"
                        x-data="{ collapsed: $persist(false).as('sidebar.reminder.collapsed') }"
                    >
                        <button
                            class="flex items-center justify-between w-full pt-2 pb-2 pl-2 pr-2 text-secondary cursor-pointer"
                            x-on:click="collapsed = !collapsed"
                            x-bind:title="collapsed ? '{{ __('Reminder section collapsed') }}' : '{{ __('Reminder section expanded') }}'"
                        >
                            <h2 class="text-xs font-semibold">{{ __('Reminder') }}</h2>

                            <div class='transform transition duration-300 ease-in-out' :class="{'rotate-90': !collapsed,' -translate-y-0.0': collapsed }">
                                @svg('chevron_forward', 'fill-current', ['width' => 10])
                            </div>
                        </button>

                        <div
                            class="ml-2 mr-2"
                            x-show="!collapsed"
                            x-collapse
                            x-collapse.duration.500ms
                        >
                            <x-sidebar-nav-link href="{{ route('profile.anime.reminders', $user) }}" wire:navigate :active="request()->routeIs('profile.anime.reminders', $user)">
                                @svg('tv', 'fill-current', ['width' => '18']) {{ __('Anime') }}
                            </x-sidebar-nav-link>
                        </div>
                    </section>
                @endauth
            </div>
        </div>

        <div class="absolute bottom-0 left-0 right-0 z-10">
            <x-edge-blur class="rounded-b-xl" edge="bottom" :tint="false" height="80px" />

            <x-dropdown align="top" width="48" content-classes="left-4 bg-secondary" class="left-4">
                <x-slot:trigger>
                    <button class="flex items-center w-full pl-4 pt-4 pr-4 pb-4">
                        @auth
                            <div class="relative shrink-0">
                                <x-picture>
                                    <img
                                        class="w-10 h-10 object-cover rounded-full lazyload"
                                        data-sizes="auto"
                                        data-src="{{ $user->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) }}"
                                        alt="{{ $user->username }} Profile Image"
                                        title="{{ $user->username }}"
                                    >

                                    <div class="absolute top-0 left-0 h-full w-full border border-solid border-black/20 rounded-full"></div>
                                </x-picture>

                                <span class="absolute bg-tint aspect-square rounded-full z-1" style="top: -0.1rem; right: -0.1rem; width: 0.40rem;" data-nav-notification-badge @if (!$hasUnreadNotifications) hidden @endif></span>
                            </div>

                            <div class="ml-3">
                                <div class="font-medium text-base text-primary">{{ $user->username }}</div>
                            </div>
                        @else
                            <div class="shrink-0">
                                <div
                                    class="h-10 w-10 bg-cover rounded-full"
                                    style="background-image: url({{ $user?->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) ?? asset('images/placeholders/user_profile.webp') }});"
                                    alt="{{ $user?->username ?? __('Guest') }} {{ __('Profile') }}"
                                    title="{{ $user?->username ?? __('Guest') }}"
                                    role="img"
                                ></div>
                            </div>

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
                            <x-dropdown-link href="{{ route('notifications.index') }}" wire:navigate data-release-reminders-ask>
                                <span class="flex items-center justify-between w-full">
                                    {{ __('Notifications') }}
                                    <span class="bg-tint aspect-square rounded-full" style="width: 0.40rem;" data-nav-notification-badge @if (!$hasUnreadNotifications) hidden @endif></span>
                                </span>
                            </x-dropdown-link>
                        @endauth

                        @can('contribute')
                            <x-dropdown-link href="{{ route('profile.contributions') }}" wire:navigate>
                                {{ __('Your Contributions') }}
                            </x-dropdown-link>
                        @endcan

                        @if (auth()->user()?->can('review-contributions') && auth()->user()->cannot('edit-catalog'))
                            <x-dropdown-link href="{{ route('contributions.review') }}" wire:navigate>
                                {{ __('Review Changes') }}
                            </x-dropdown-link>
                        @endif

                        @can('edit-catalog')
                            {{-- Staff Pages --}}
                            <div class="block pl-2 pr-2 pt-4 pb-2 text-xs text-secondary font-semibold">
                                {{ __('Staff') }}
                            </div>

                            <x-dropdown-link href="{{ route('staff.review') }}" wire:navigate>
                                {{ __('Review') }}
                            </x-dropdown-link>

                            <x-dropdown-link href="{{ route('staff.suggestions.index') }}" wire:navigate>
                                {{ __('Suggestions') }}
                            </x-dropdown-link>

                            @can('administer')
                                <x-dropdown-link href="{{ route('staff.deleted') }}" wire:navigate>
                                    {{ __('Deleted Titles') }}
                                </x-dropdown-link>
                            @endcan

                            @can('manage-roles')
                                <x-dropdown-link href="{{ route('staff.roles') }}" wire:navigate>
                                    {{ __('Roles') }}
                                </x-dropdown-link>
                            @endcan
                        @endcan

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
                            @if (session()->has('nova_impersonated_by'))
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
