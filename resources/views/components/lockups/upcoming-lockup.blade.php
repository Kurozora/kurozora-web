@props(['anime' => null, 'manga' => null, 'game' => null, 'liveAction' => null])

@if (!empty($liveAction))
    <x-lockups.upcoming-body :model="$liveAction">
        @auth
            <x-reminder-button :model="$liveAction" />
        @else
            <x-library-button :model="$liveAction" />
        @endauth
    </x-lockups.upcoming-body>
@elseif (!empty($anime))
    <x-lockups.upcoming-body :model="$anime">
        @auth
            <x-reminder-button :model="$anime" />
        @else
            <x-library-button :model="$anime" />
        @endauth
    </x-lockups.upcoming-body>
@elseif (!empty($game))
    <x-lockups.upcoming-body :model="$game">
        @auth
{{--            <x-reminder-button :model="$game" />--}}
            <x-library-button :model="$game" />
        @else
            <x-library-button :model="$game" />
        @endauth
    </x-lockups.upcoming-body>
@elseif (!empty($manga))
    <x-lockups.upcoming-body :model="$manga">
        @auth
{{--            <x-reminder-button :model="$manga" />--}}
            <x-library-button :model="$manga" />
        @else
            <x-library-button :model="$manga" />
        @endauth
    </x-lockups.upcoming-body>
@endif
