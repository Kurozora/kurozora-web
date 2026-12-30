<x-base-layout>
    <x-slot:title>
        {{ __('Rooms') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Watch anime together with other people on :x.', ['x' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('Rooms') }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('Watch anime together with other people on :x.', ['x' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ asset('images/promotional/social_preview_icon_only.webp') }}" />
        <meta property="og:type" content="website" />
        <link rel="canonical" href="{{ route('rooms.index') }}">
    </x-slot:meta>

    <main>
        <div class="pb-6">
            <x-page-header :title="__('Rooms')" />

            @if ($rooms->isEmpty())
                <x-empty-state icon="tv" :heading="__('No Open Rooms')" :description="__('Rooms open to everyone show up here while people are in them.')" />
            @else
                <div class="flex flex-wrap gap-4 justify-between pr-4 pl-4 xl:safe-area-inset">
                    @foreach ($rooms as $room)
                        @php($animeTitle = $room->episode->season?->anime?->title)

                        <a class="flex flex-col gap-2 w-64 md:w-80 grow" href="{{ route('rooms.details', $room) }}" wire:navigate>
                            <x-lockups.banner-tile
                                :name="$animeTitle ?? $room->episode->title"
                                :banner-url="$room->episode->getFirstMediaFullUrl(\App\Enums\MediaCollection::Banner()) ?? asset('images/placeholders/episode_banner.webp')"
                                :banner-media="$room->episode->getFirstMedia(\App\Enums\MediaCollection::Banner)"
                            />

                            <span class="flex items-center gap-2">
                                <x-user.avatar class="w-10" :user="$room->user" lazy />

                                <span class="flex flex-col min-w-0">
                                    <span class="font-semibold">{{ $room->name() }}</span>
                                    <span class="text-sm text-secondary">{{ collect([$animeTitle, __('Episode :x', ['x' => $room->episode->number])])->filter()->join(', ') }}</span>
                                </span>
                            </span>
                        </a>
                    @endforeach

                    <div class="w-64 md:w-80 grow"></div>
                    <div class="w-64 md:w-80 grow"></div>
                </div>
            @endif
        </div>
    </main>
</x-base-layout>
