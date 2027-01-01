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

    <x-slot:styles>
        @vite(['resources/css/library.css'])
    </x-slot:styles>

    <x-slot:scripts>
        @vite(['resources/js/library.js'])
    </x-slot:scripts>

    <main>
        <div
            class="min-h-screen pb-6"
            data-paginated="library"
            data-library="{{ $kind }}.{{ $listStatus ?? \App\Support\LibraryDisplay::SINGLE_LIST }}"
            @if ($titlesUrl) data-library-titles-url="{{ $titlesUrl }}" @endif
            @if ($display->isOwner) data-is-owner @endif
            @if ($display->isOwner || !$user) data-library-keeps-place @endif
        >
            @if ($display->isOwner)
                <x-library.selection-bar :kind="$kind" />
            @endif

            <div class="sticky top-0 z-20" style="height: 0;" data-library-header-edge>
                <x-edge-blur height="calc(var(--library-list-top) - var(--library-chips-overlap, 0px) + 2rem + var(--page-header-accessory-height, 0px))" plateau="calc(100% - 2rem)" />
            </div>

            <x-page-header :title="__('Library')" :has-edge-blur="false">
                <p
                    class="text-sm text-secondary"
                    style="min-height: 20px;"
                    data-library-total="{{ $total }}"
                    data-one-label="{{ __(':x Item', ['x' => '__count__']) }}"
                    data-many-label="{{ __(':x Items', ['x' => '__count__']) }}"
                    @if ($display->isOwner)
                        data-one-sync-label="{{ __('Syncing :x Item…', ['x' => '__count__']) }}"
                        data-many-sync-label="{{ __('Syncing :x Items…', ['x' => '__count__']) }}"
                    @endif
                >{{ $total === null ? '' : __($total === 1 ? ':x Item' : ':x Items', ['x' => number_format($total)]) }}</p>

                <x-library.kind-control
                    :class="$display->isOwner || !$user ? 'xl:hidden' : ''"
                    :urls="$kindURLs"
                    :kind="$kind"
                    data-library-browsing
                    data-library-kinds="{{ json_encode((object) $kindURLsByStatus, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES) }}"
                />

                <div data-library-browsing>
                    <x-search-bar
                        :criteria="$openPage['criteria']"
                        :action="$canonicalUrl"
                        :hidden="$listStatus === null ? [] : ['status' => $status]"
                        :has-pages="false"
                        :has-default-order="$openPage['hasDefaultOrder']"
                    >
                        <x-slot:rightBarButtonItems>
                            @if ($user)
                                <x-square-link href="{{ $randomUrl }}" wire:navigate data-library-random data-needs-connection>
                                    @svg('dice', 'fill-current', ['aria-labelledby' => $randomLabel, 'width' => '28'])
                                </x-square-link>

                                <x-library.menu :user="$user" :kind="$kind" :display="$display" :view-mode="$viewMode" :statuses="$statuses" :share-url="$canonicalUrl" />
                            @else
                                <x-square-button data-needs-connection x-data x-on:click="window.localLibrary.openRandom({{ $kind }}, Number($el.closest('[data-library]').dataset.library.split('.')[1]), '{{ $randomUrl }}')">
                                    @svg('dice', 'fill-current', ['aria-labelledby' => $randomLabel, 'width' => '28'])
                                </x-square-button>
                            @endif
                        </x-slot:rightBarButtonItems>
                    </x-search-bar>
                </div>
            </x-page-header>

            <div>
                @livewire('components.library-results', $results + ['parameters' => ['status' => $listStatus, 'openedStatus' => $openedStatus, 'kind' => $kind], 'owner' => $user])
            </div>

            @if ($display->isOwner || $listStatus !== null)
                <div class="sticky mt-2 pointer-events-none xl:safe-area-inset" data-library-bottom-bars>
                    <div class="pl-4 pr-4">
                        <div class="relative max-w-2xl mx-auto" style="height: 44px;">
                            <x-library.status-bar :statuses="$statuses" :status="$listStatus" />

                            @if ($display->isOwner)
                                <x-library.action-bar :statuses="$statuses" />
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            @if (collect($pages)->unique(fn (array $page) => $page['criteria']->order)->count() > 1)
                @foreach ($pages as $page)
                    <template data-library-order-menu="{{ $page['status'] }}">
                        <x-search-order-dropdown :criteria="$page['criteria']" :has-pages="false" :has-default-order="$page['hasDefaultOrder']" />
                    </template>
                @endforeach
            @endif

            @if ($display->isOwner)
                <template data-library-band>
                    <div class="absolute z-20 border border-tint pointer-events-none">
                        <span class="absolute top-0 left-0 w-full h-full bg-tint" style="opacity: 0.2;"></span>
                    </div>
                </template>
            @endif
        </div>
    </main>
</x-base-layout>
