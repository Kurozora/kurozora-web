<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8" />
        <meta content="{{ config('app.name') }}" name="Author">
        <meta id="app-viewport" name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover" />
        <meta name="apple-mobile-web-app-capable" content="yes" />
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent" />
        <meta name="apple-itunes-app" content="app-id={{ config('app.ios.id') }}, app-argument={{ config('app.ios.protocol') }}{{ $appArgument ?? request()->path() }}" />
        <meta property="al:ios:url" content="{{ config('app.ios.protocol') }}{{ $appArgument ?? request()->path() }}" />
        <meta property="al:ios:app_store_id" content="{{ config('app.ios.id') }}" />
        <meta property="al:ios:app_name" content="{{ config('app.name') }}" />
        <meta property="og:url" content="{{ url()->current() }}" />
        <meta property="og:site_name" content="{{ config('app.name') }}" />
        <meta property="twitter:site" content="{{ '@' . config('social.twitter.username') }}" />
        <meta name="color-scheme" content="dark light">
        <meta name="theme-color" content="#353A50">
        <meta name="theme-color" content="#353A50" media="(prefers-color-scheme: light)">
        <meta name="theme-color" content="#353A50" media="(prefers-color-scheme: dark)">
        {{ $meta ?? '' }}

        @if (empty($title))
            <title>{{ config('app.name') }}</title>
        @else
            <title>{!! title_text($title) !!} — {{ config('app.name') }}</title>
        @endif

        @if (empty($description))
            <meta name="description" content="{{ __('A community for anime fans with an extensive library of anime, manga, music, games, movies, specials, OVA, and ONA. Only on :x, the largest, free online anime, manga, game & music database in the world. Track, share and discover anime with friends.', ['x' => config('app.name')]) }}" />
        @else
            <meta name="description" content="{{ $description }}" />
        @endif

        <!-- Favicon -->
        <link rel="shortcut icon" href="{{ url(asset('favicon.ico')) }}" />

        <!-- CDN -->
        <link rel="preconnect" href="{{ config('filesystems.disks.s3.url') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:100,200,300,400,500,600,700,800,900&display=swap" rel="stylesheet" />

        <!-- Styles & Scripts -->
        @livewireScriptConfig
        @vite([
            'resources/css/app.css',
            'resources/js/livewire.js',
            'resources/js/settings.js',
            'resources/js/history.js',
            'resources/js/submenu.js',
            'resources/js/dropdown.js',
            'resources/js/theme-creator.js',
            'resources/js/user-actions.js',
            'resources/js/notice.js',
            'resources/js/app.js',
            'resources/js/db.js',
            'resources/js/glyphs-db.js',
            'resources/js/worker.js',
        ])
        @if (app()->isLocal())
            @vite(['resources/js/debug.js'])
        @endif
        {{ $styles ?? '' }}

        <!-- Search -->
        <link rel="search" type="application/opensearchdescription+xml" title="{{ config('app.name') }}" href="{{ asset('opensearch.xml') }}">

        <!-- PWA -->
        <link rel="manifest" href="{{ url('manifest.json') }}" />

        <!-- CSRF Token -->
        <meta name="csrf-token" content="{{ csrf_token() }}" />

        @auth
            <meta name="is-authenticated" />
        @endauth

        <x-saved-theme />
    </head>

    <body class="app-theme bg-primary text-primary">
        <x-book-cover-definitions />

        <x-film-cover-definitions />

        <x-sticker-effect-definitions />

        <svg viewBox="0 0 1 1" style="position: absolute; pointer-events: none; top: -1px; left: -1px; width: 1px; height: 1px;">
            <defs>
                <mask id="svg-mask-avatar-status-round-80" maskContentUnits="objectBoundingBox" viewBox="0 0 1 1">
                    <circle fill="white" cx="0.5" cy="0.5" r="0.5" mask="url(#svg-mask-status-cutout-80)"></circle>
                </mask>

                <mask id="svg-mask-status-cutout-80" maskContentUnits="objectBoundingBox" viewBox="0 0 1 1">
                    <rect fill="white" width="1" height="1"></rect>
                    <circle fill="black" cx="0.85" cy="0.85" r="0.155"></circle>
                </mask>

                <mask id="svg-mask-decoration-status-80" maskContentUnits="objectBoundingBox" viewBox="0 0 1 1">
                    <rect fill="white" width="1" height="1"></rect>
                    <circle fill="black" cx="0.7917" cy="0.7917" r="0.1292"></circle>
                </mask>

                <mask id="svg-mask-status-online" maskContentUnits="objectBoundingBox" viewBox="0 0 1 1">
                    <circle fill="white" cx="0.5" cy="0.5" r="0.5"></circle>
                </mask>
            </defs>
        </svg>

        <x-library.sync :user="auth()->user()" />

        <div class="flex flex-col grow w-full">
            @if ($showsNavigation)
                <x-navigation-sidebar :user="auth()->user()" />

                <x-navigation-dropdown :user="auth()->user()" />

                <x-sidebar.script :user="auth()->user()" />

                <x-settings.overlay />
            @endif

            <div class="flex flex-col grow">
                @if ($showsNavigation && !request()->routeIs('search.index'))
                    <x-search.overlay />
                @endif

                <div @class(['grow', 'min-h-screen' => $showsNavigation]) data-page-content>
                    @if (!(auth()->user()?->hasVerifiedEmail() ?? true))
                        <a class="flex items-center gap-2 bg-yellow-500 text-white text-sm pl-4 pr-4 pt-3 pb-3" role="alert" href="{{ route('profile.settings.account.personal-information') }}" wire:navigate>
                            @svg('exclamationmark_circle', 'fill-current', ['width' => 20])

                            <p class="flex">{{ __('You have not confirmed your email address yet. Please check your email inbox or spam folder.') }}</p>
                        </a>
                    @endif

                    {{ $slot }}
                </div>

                @if ($showsNavigation)
                    <x-footer />
                @endif
            </div>

            <x-alert />
            <x-unsaved-changes-dialog />

            @if (session()->has('success'))
                <x-flash-message :message="session('success')" />
            @endif

            @if (session()->has('error'))
                <x-flash-message :message="session('error')" type="error" />
            @endif

            <x-settings.turn-off-schedule-dialog />
            <x-subscription-sheet />

            @auth
                <livewire:user-actions />
                <x-episode.viewing-dialogs />

                <div
                    hidden
                    data-release-reminders
                    data-release-reminders-url="{{ route('profile.settings.reminders.push-subscription.store', absolute: false) }}"
                    data-release-reminders-key="{{ config('webpush.vapid.public_key') }}"
                    @if (\App\Models\PushSubscription::isLinked(request()))
                        data-release-reminders-attached
                    @endif
                ></div>
            @endauth
        </div>

        <x-music.connect-prompt />
        <x-music.library-removal-prompt />

        @persist('music-player')
            <x-music.player />
        @endpersist

        @auth
            @if (auth()->user()->is_pro || auth()->user()->is_subscribed)
                @php $themeCreatorDefaults = App\Models\AppTheme::kurozoraDefaults(); @endphp

                <x-theme-creator.toolbar
                    :colors="$themeCreatorDefaults"
                    :status-bar-style="(int) $themeCreatorDefaults['ui_status_bar_style']"
                    :visual-effect-view="(int) $themeCreatorDefaults['ui_visual_effect_view']"
                    :store-url="route('theme-store.store-mine')"
                    :update-url-base="url('theme-store/mine')"
                />
            @endif

            <x-notices />
        @endauth

        <div data-lyrics-root></div>
        <x-share-dialog />

        @vite(['resources/js/listen.js', 'resources/js/lyrics.js'])
        {{ $scripts ?? '' }}
    </body>
</html>
