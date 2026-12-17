<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta id="app-viewport" name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover" />
        <meta name="apple-mobile-web-app-capable" content="yes" />
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent" />
        <meta name="color-scheme" content="dark light">
        <meta name="theme-color" content="#353A50">
        <meta name="theme-color" content="#353A50" media="(prefers-color-scheme: light)">
        <meta name="theme-color" content="#353A50" media="(prefers-color-scheme: dark)">
        {{ $meta ?? '' }}

        @if (empty($title))
            <title>{{ config('app.name') }}</title>
        @else
            <title>{!! title_text($title) !!} - {{ config('app.name') }}</title>
        @endif

        <!-- Favicon -->
        <link rel="shortcut icon" href="{{ url(asset('favicon.ico')) }}">

        <!-- CDN -->
        <link rel="preconnect" href="{{ config('filesystems.disks.s3.url') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:100,200,300,400,500,600,700,800,900&display=swap" rel="stylesheet" />

        <!-- Styles & Scripts -->
        @vite([
            'resources/css/app.css',
            'resources/js/settings.js',
        ])

        {{-- Search --}}
        <link rel="search" type="application/opensearchdescription+xml" title="{{ config('app.name') }}" href="{{ asset('opensearch.xml') }}">

        <x-saved-theme />
    </head>

    <body class="app-theme bg-primary text-primary">
        {{ $slot }}
    </body>
</html>
