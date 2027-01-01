@php
    $episode = $room->episode;
    $description = __('Watching :x', ['x' => collect([$animeTitle, $episode->season === null ? null : __('Season :x', ['x' => $episode->season->number]), __('Episode :x', ['x' => $episode->number])])->filter()->join(', ')]);
@endphp

<x-base-layout>
    <x-slot:title>
        {{ $title }}
    </x-slot:title>

    <x-slot:description>
        {{ $description }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ $title }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ $description }}" />
        <meta property="og:image" content="{{ $bannerUrl }}" />
        <meta property="og:type" content="website" />
        <meta property="twitter:card" content="summary_large_image" />
        <meta name="robots" content="noindex" />
        <link rel="canonical" href="{{ route('rooms.details', $room) }}">
    </x-slot:meta>

    <x-slot:scripts>
        @vite(['resources/js/room.js'])
    </x-slot:scripts>

    <main class="xl:safe-area-inset">
        <div class="flex flex-col gap-4 w-full max-w-lg mx-auto pt-4 pr-4 pb-6 pl-4">
            <x-lockups.banner-tile :name="$animeTitle ?? $episode->title" :banner-url="$bannerUrl" :banner-media="$bannerMedia" />

            <div class="flex flex-col gap-1 text-center">
                <h1 class="text-2xl font-bold">{{ $isOwner ? __('Your Room') : $title }}</h1>

                <p class="text-secondary">
                    <x-link href="{{ route('episodes.details', $episode) }}" wire:navigate>{{ $description }}</x-link>
                </p>
            </div>

            @if ($refusal !== null)
                <p class="text-center font-semibold">{{ $refusal }}</p>

                @guest
                    <x-link-button class="self-center" href="{{ route('sign-in') }}" wire:navigate>{{ __('Sign In') }}</x-link-button>
                @endguest
            @else
                <form class="flex flex-col gap-4" data-room-form data-join-url="{{ route('rooms.join', $room, false) }}">
                    @guest
                        <div class="flex flex-col gap-1">
                            <x-label for="room-name" :value="__('Your Name')" />
                            <x-input id="room-name" type="text" name="name" maxlength="50" autocomplete="nickname" required />
                        </div>
                    @else
                        <p class="text-center text-sm text-secondary">{{ __('Joining as :x', ['x' => $username]) }}</p>
                    @endguest

                    <x-button class="w-full" data-room-join>{{ __('Join Room') }}</x-button>

                    @if ($isOnMac)
                        <x-button type="button" variant="secondary" class="w-full" data-room-connect="kurozora-connect://rooms/{{ $room->getRouteKey() }}">{{ __('Open in Kurozora Connect') }}</x-button>
                    @endif

                    @guest
                        <p class="text-center text-sm text-secondary">
                            {{ __('Have an account?') }}
                            <x-link href="{{ route('sign-in') }}" wire:navigate>{{ __('Sign In') }}</x-link>
                        </p>
                    @endguest
                </form>

                <div class="grid text-center text-sm" role="status" data-room-status="ready">
                    <p data-room-message="ready">{{ __('The video opens in a new tab and stays in time with everyone else’s.') }}</p>
                    <p data-room-message="joining">{{ __('Joining…') }}</p>
                    <p data-room-message="joined">{{ __('You’re in. Open the episode where you watch it, then choose Watch Here.') }}</p>
                    <p data-room-message="opened">{{ __('You’re in. The video is open in another tab.') }}</p>
                    <p data-room-message="connect">
                        {{ __('The room opens in Kurozora Connect. If nothing happens, Kurozora Connect isn’t installed on this Mac.') }}
                        @if (\App\Support\ConnectRelease::isAvailable())
                            <x-link href="{{ route('misc.connect') }}" target="_blank">{{ __('Get Kurozora Connect') }}</x-link>
                        @endif
                    </p>
                    <p data-room-message="blocked">{{ __('Your network or VPN blocks the connection to this room. Try another network, or turn off the VPN.') }}</p>
                    <p data-room-message="failed" data-room-failure>{{ __('Something went wrong. Try again.') }}</p>
                    <p data-room-message="missing">
                        {{ __('Rooms use the Kurozora extension for Chrome or Firefox on a computer.') }}
                        <x-link href="https://github.com/kurozora/kurozora-extension" target="_blank">{{ __('Get the Extension') }}</x-link>
                    </p>
                </div>

                <p class="text-center text-xs text-secondary">{{ __('You connect directly to the people in this room. They may be able to see your IP address, even if you use iCloud Private Relay.') }}</p>
            @endif
        </div>
    </main>

    <style>
        [data-room-message] {
            grid-area: 1 / 1;
            visibility: hidden;
        }
        /* An iPad calls itself a Mac. */
        @media (pointer: coarse) {
            [data-room-connect] {
                display: none;
            }
        }
        @foreach (['ready', 'joining', 'joined', 'opened', 'connect', 'blocked', 'failed', 'missing'] as $status)
            [data-room-status="{{ $status }}"] [data-room-message="{{ $status }}"]{{ $loop->last ? '' : ',' }}
        @endforeach
        {
            visibility: visible;
        }
    </style>
</x-base-layout>
