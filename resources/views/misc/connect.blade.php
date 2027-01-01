@php
    $name = config('app.name') . ' Connect';
    $features = [
        [
            'symbol' => 'play_fill',
            'title' => __('Tracks What You Watch'),
            'description' => __('Play an episode in IINA, mpv, VLC or QuickTime Player and it’s added to your library, with your place saved when you stop halfway.'),
        ],
        [
            'symbol' => 'bubble_left_and_bubble_right_fill',
            'title' => __('Rooms'),
            'description' => __('Watch an episode together from your own player, in time with friends in a browser or on another Mac.'),
        ],
        [
            'symbol' => 'gamecontroller_fill',
            'title' => __('Discord Rich Presence'),
            'description' => __('Show the episode you’re on in your Discord status. It works for what you watch in your browser too.'),
        ],
        [
            'symbol' => 'macbook',
            'title' => __('Lives in the Menu Bar'),
            'description' => __('It stays out of your way and updates itself.'),
        ],
    ];
@endphp

<x-base-layout>
    <x-slot:title>
        {{ $name }}
    </x-slot:title>

    <x-slot:description>
        {{ __(':x connects the video players on your Mac to your anime library. Track what you watch in IINA, mpv, VLC and QuickTime Player, and watch together in rooms.', ['x' => $name]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ $name }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __(':x connects the video players on your Mac to your anime library. Track what you watch in IINA, mpv, VLC and QuickTime Player, and watch together in rooms.', ['x' => $name]) }}" />
        <meta property="og:image" content="{{ asset('images/logos/connect_icon.webp') }}" />
        <meta property="og:type" content="website" />
        <link rel="canonical" href="{{ route('misc.connect') }}">
    </x-slot:meta>

    <main>
        <div class="pt-4 pb-6">
            <section class="xl:safe-area-inset">
                <div class="flex flex-col items-center pt-10 pr-4 pb-10 pl-4 text-center">
                    <x-picture>
                        <img width="128" height="128" src="{{ asset('images/logos/connect_icon.webp') }}" alt="{{ $name }}">
                    </x-picture>

                    <h1 class="mt-4 text-4xl font-bold leading-tight tracking-tight">{{ $name }}</h1>

                    <p class="mt-2 max-w-2xl text-lg text-secondary">{{ __('The players on your Mac, connected to your library.') }}</p>

                    <x-link-button class="mt-6" href="{{ $release->url }}">{{ __('Download for Mac') }}</x-link-button>

                    <p class="mt-3 text-sm text-secondary">{{ __('Version :version', ['version' => $release->version]) }} • {{ $release->size }} • {{ $release->releasedAt->isoFormat('LL') }}</p>
                    <p class="text-sm text-secondary">{{ __('Requires macOS :version or later.', ['version' => $release->minimumSystemVersion]) }}</p>
                </div>
            </section>

            <section class="xl:safe-area-inset">
                <div class="flex flex-wrap gap-4 m-auto pr-4 pl-4 max-w-4xl">
                    @foreach ($features as $feature)
                        <div class="flex gap-4 grow w-64 md:w-80 pt-4 pr-4 pb-4 pl-4 bg-secondary rounded-lg">
                            <div class="shrink-0 text-tint">
                                @svg($feature['symbol'], 'fill-current', ['width' => 28])
                            </div>

                            <div>
                                <h2 class="font-semibold">{{ $feature['title'] }}</h2>
                                <p class="mt-1 text-sm text-secondary">{{ $feature['description'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>
    </main>
</x-base-layout>
