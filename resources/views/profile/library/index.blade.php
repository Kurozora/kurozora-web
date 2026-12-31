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

        @if (!$user)
            <meta name="robots" content="noindex" />
        @endif
    </x-slot:meta>

    <main>
        <div class="pt-4 pb-6" data-paginated="library">
            <div class="xl:safe-area-inset">
                <div class="flex flex-nowrap gap-4 justify-between pl-4 pr-4 text-center whitespace-nowrap overflow-x-scroll no-scrollbar">
                    @foreach ($statuses as $value)
                        @php
                            $slug = strtolower($value);
                        @endphp

                        <button
                            class="pl-4 pr-4 pb-2 border-b hover:border-tint {{ $status === $slug ? 'border-tint' : 'border-primary' }}"
                            type="button"
                            form="search-bar"
                            value="{{ $slug === $defaultStatus ? '' : $slug }}"
                            data-search-choice="status"
                            data-toggle="tab"
                        >{{ __($value) }}</button>
                    @endforeach
                </div>
            </div>

            <div class="mt-8">
                <section class="xl:safe-area-inset">
                    <x-search-bar :criteria="$criteria" :action="$canonicalUrl" :hidden="['status' => $status === $defaultStatus ? '' : $status]">
                        <x-slot:rightBarButtonItems>
                            @if ($sidebarPin)
                                <x-sidebar.pin-button :pin="$sidebarPin" />
                            @endif

                            @if ($user)
                                <x-square-link href="{{ $randomUrl }}?status={{ $status }}" wire:navigate>
                                    @svg('dice', 'fill-current', ['aria-labelledby' => $randomLabel, 'width' => '28'])
                                </x-square-link>
                            @else
                                <x-square-button x-data x-on:click="window.localLibrary.openRandom({{ $kind }}, {{ $statusValue }}, '{{ $randomUrl }}')">
                                    @svg('dice', 'fill-current', ['aria-labelledby' => $randomLabel, 'width' => '28'])
                                </x-square-button>
                            @endif
                        </x-slot:rightBarButtonItems>
                    </x-search-bar>
                </section>

                @if ($user)
                    @livewire('components.index-results', $results + ['parameters' => ['status' => $statusValue, 'kind' => $kind], 'owner' => $user])
                @else
                    <livewire:components.guest-library :kind="$kind" :status="$statusValue" results="components.index-results" :options="$results" />
                @endif
            </div>
        </div>
    </main>
</x-base-layout>
