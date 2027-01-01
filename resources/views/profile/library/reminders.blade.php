<x-base-layout>
    <x-slot:title>
        {{ $title }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Join :x and build your own anime, manga and game library for free. Keep track of the series you love, and the ones you will love next.', ['x' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ $title }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('Join :x and build your own anime, manga and game library for free. Keep track of the series you love, and the ones you will love next.', ['x' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ asset('images/promotional/social_preview_icon_only.webp') }}" />
        <meta property="og:type" content="website" />
    </x-slot:meta>

    <main>
        <div class="pt-4 pb-6" data-paginated="reminders">
            <div class="xl:safe-area-inset">
                <div class="flex flex-nowrap gap-4 justify-between pl-4 pr-4 text-center whitespace-nowrap overflow-x-scroll no-scrollbar safe-area-inset-bleed">
                    @foreach ($kindLinks as $linkKind => $link)
                        <a
                            class="grow pl-4 pr-4 pb-2 border-b hover:border-tint {{ $linkKind === $kind ? 'border-tint' : 'border-primary' }}"
                            href="{{ $link['url'] }}"
                            @if ($linkKind === $kind) aria-current="page" @endif
                            wire:navigate
                        >{{ $link['title'] }}</a>
                    @endforeach
                </div>
            </div>

            <section class="mt-4 mb-4 xl:safe-area-inset">
                <div>
                    <div class="flex gap-1 pl-4 pr-4">
                        <div class="flex flex-wrap items-center w-full">
                            <h1 class="text-2xl font-bold">{{ $title }}</h1>
                        </div>

                        <div class="flex flex-wrap flex-1 justify-end items-center w-full">
                        </div>
                    </div>

                    <x-search-bar :criteria="$criteria" :action="$canonicalUrl">
                        <x-slot:rightBarButtonItems>
                            <x-square-link href="{{ $randomUrl }}" wire:navigate>
                                @svg('dice', 'fill-current', ['aria-labelledby' => $randomLabel, 'width' => '28'])
                            </x-square-link>
                        </x-slot:rightBarButtonItems>
                    </x-search-bar>
                </div>
            </section>

            <livewire:components.index-results
                :model="$model"
                :query="$query"
                :search-types="$searchTypes"
                :empty-state="['image' => $emptyImage, 'heading' => $emptyHeading, 'description' => $emptyDescription]"
                listing="reminders"
                :parameters="['kind' => $kind]"
                :owner="$user"
            />
        </div>
    </main>
</x-base-layout>
