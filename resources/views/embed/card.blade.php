<x-layouts.embed :uses-site-theme="false">
    <x-slot:title>
        {{ $content->name }}
    </x-slot:title>

    <x-slot:description>
        {{ $content->detail ?? $content->name }}
    </x-slot:description>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
        <link rel="canonical" href="{{ $content->url }}">
    </x-slot:meta>

    <x-slot:styles>
        <style>
            html, body.app-theme { background: transparent; }
            [data-share-card] { min-height: 100vh; }
        </style>
    </x-slot:styles>

    <x-slot:scripts>
        @vite(['resources/js/listen.js'])
    </x-slot:scripts>

    <main class="flex justify-center">
        <x-share-card :content="$content" :style="$style" :is-interactive="true" />
    </main>
</x-layouts.embed>
