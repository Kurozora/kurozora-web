@php
    $documentTitle = ($isIndex ? __('Settings') : ($pageTitle ?? __('Settings'))) . ' — ' . config('app.name');
    $showsHeaderCard = $headerImage !== null || $headerBrand !== null;
@endphp

@if ($rendersPaneOnly)
    <div data-settings-pane-content data-settings-active="{{ $active }}" data-settings-url="{{ url()->full() }}" data-settings-title="{{ $documentTitle }}">
        {{ $scripts ?? '' }}

        @if ($showsHeader)
            <x-settings.pane-header :title="$showsHeaderCard ? null : $pageTitle" :inline-title="$showsHeaderCard ? $pageTitle : null" :back-url="$backUrl" :back-label="$backLabel">
                @isset($headerActions)
                    <x-slot:actions>
                        {{ $headerActions }}
                    </x-slot:actions>
                @endisset
            </x-settings.pane-header>
        @endif

        @if ($showsHeaderCard)
            <x-settings.header :image="$headerImage" :brand="$headerBrand" :title="$pageTitle" :description="$headerDescription" :link-url="$headerLinkUrl" />
        @endif

        {{ $slot }}
    </div>
@else
    <x-base-layout :shows-navigation="false">
        <x-slot:title>
            {{ $isIndex ? __('Settings') : ($pageTitle ?? __('Settings')) }}
        </x-slot:title>

        @isset($description)
            <x-slot:description>
                {{ $description }}
            </x-slot:description>
        @endisset

        <x-slot:meta>
            <meta name="robots" content="noindex" />
            {{ $meta ?? '' }}
        </x-slot:meta>

        @isset($appArgument)
            <x-slot:appArgument>
                {{ $appArgument }}
            </x-slot:appArgument>
        @endisset

        <x-slot:scripts>
            {{ $scripts ?? '' }}
        </x-slot:scripts>

        <main>
            <x-settings.overlay :active="$active" :standalone="true" :shows-pane="!$isIndex">
                @if ($slot->isNotEmpty())
                    <div data-settings-pane-content data-settings-active="{{ $active }}" data-settings-url="{{ url()->full() }}" data-settings-title="{{ $documentTitle }}">
                        @if ($showsHeader)
                            <x-settings.pane-header :title="$showsHeaderCard ? null : $pageTitle" :inline-title="$showsHeaderCard ? $pageTitle : null" :back-url="$backUrl" :back-label="$backLabel">
                                @isset($headerActions)
                                    <x-slot:actions>
                                        {{ $headerActions }}
                                    </x-slot:actions>
                                @endisset
                            </x-settings.pane-header>
                        @endif

                        @if ($showsHeaderCard)
                            <x-settings.header :image="$headerImage" :brand="$headerBrand" :title="$pageTitle" :description="$headerDescription" :link-url="$headerLinkUrl" />
                        @endif

                        {{ $slot }}
                    </div>
                @endif
            </x-settings.overlay>
        </main>
    </x-base-layout>
@endif
