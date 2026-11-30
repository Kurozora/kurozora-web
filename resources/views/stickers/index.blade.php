<x-base-layout>
    <x-slot:title>
        {{ __('Stickers') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Add Kuro-chan stickers to Telegram, Signal, and WhatsApp from :x, the largest, free online anime, manga, game & music database in the world.', ['x' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('Stickers') }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('Add Kuro-chan stickers to Telegram, Signal, and WhatsApp from :x, the largest, free online anime, manga, game & music database in the world.', ['x' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ asset('stickers/whatsapp/kurochan/tray.png') }}" />
        <meta property="og:type" content="website" />
        <link rel="canonical" href="{{ route('stickers.index') }}">
    </x-slot:meta>

    <x-slot:appArgument>
        stickers
    </x-slot:appArgument>

    <main>
        @include('stickers.partials.content')
    </main>
</x-base-layout>
