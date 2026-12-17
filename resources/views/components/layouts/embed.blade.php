@props(['usesSiteTheme' => true])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8" />
        <meta id="app-viewport" name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover" />
        <meta name="apple-mobile-web-app-capable" content="yes" />
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent" />
        <meta property="og:url" content="{{ url()->current() }}" />
        <meta property="og:site_name" content="{{ config('app.name') }}" />
        <meta property="twitter:site" content="{{ '@' . config('social.twitter.username') }}" />
        <meta name="color-scheme" content="dark light">
        <meta name="theme-color" content="#F3F4F6">
        <meta name="theme-color" content="#F3F4F6" media="(prefers-color-scheme: light)">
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
        @if ($usesSiteTheme)
            @vite([
                'resources/css/app.css',
                'resources/js/livewire.js',
                'resources/js/settings.js',
                'resources/js/app.js',
            ])
        @else
            @vite([
                'resources/css/app.css',
                'resources/js/livewire.js',
                'resources/js/app.js',
            ])
        @endif
        @if (app()->isLocal())
            @vite(['resources/js/debug.js'])
        @endif
        @livewireStyles
        {{ $styles ?? '' }}

        {{-- Search --}}
        <link rel="search" type="application/opensearchdescription+xml" title="{{ config('app.name') }}" href="{{ asset('opensearch.xml') }}">

        <!-- CSRF Token -->
        <meta name="csrf-token" content="{{ csrf_token() }}" />

        @auth
            <meta name="is-authenticated" />
        @endauth

        @if ($usesSiteTheme)
            <x-saved-theme />
        @endif
    </head>

    <body class="app-theme bg-primary text-primary">
        {{ $slot }}

        {{ $scripts ?? '' }}
    </body>
</html>
