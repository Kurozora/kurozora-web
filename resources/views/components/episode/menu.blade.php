<template id="episode-watch-menu">
    <x-dropdown.panel open="menuOpen" class="fixed z-1000 w-64 rounded-md shadow-lg" x-on:click.outside="closeMenuFromOutside()">
        <div data-dropdown-surface role="menu" x-bind:aria-label="menuTitle" class="rounded-xl border border-primary bg-secondary p-1" x-on:keydown="navigateMenu($event)">
            @auth
                <template x-if="!watched">
                    <div role="none">
                        <x-menu.item role="menuitem" tabindex="-1" icon="checkmark" x-on:click="menuAction('watch')">{{ __('Mark as Watched') }}</x-menu.item>
                        <x-menu.item role="menuitem" tabindex="-1" icon="calendar_badge_clock" x-on:click="menuAction('past')">{{ __('Watched Earlier…') }}</x-menu.item>
                    </div>
                </template>

                <template x-if="watched">
                    <div role="none">
                        <x-menu.item role="menuitem" tabindex="-1" icon="arrow_clockwise" x-on:click="menuAction('again')">{{ __('Watched Again') }}</x-menu.item>
                        <x-menu.item role="menuitem" tabindex="-1" icon="calendar_badge_clock" x-on:click="menuAction('past')">{{ __('Add Past Viewing…') }}</x-menu.item>
                        <x-menu.item role="menuitem" tabindex="-1" icon="list_bullet_rectangle" x-on:click="menuAction('history')">{{ __('Viewing History') }}</x-menu.item>
                    </div>
                </template>

                <template x-if="showsRange">
                    <div role="none">
                        <x-hr class="my-1" />

                        <div role="group" x-id="['episode-menu-range']" x-bind:aria-labelledby="$id('episode-menu-range')">
                            <x-menu.heading aria-hidden="true" x-bind:id="$id('episode-menu-range')" x-text="rangeLabel"></x-menu.heading>
                            <template x-if="rangeHasUnwatched">
                                <div role="none">
                                    <x-menu.item role="menuitem" tabindex="-1" icon="checkmark_circle" x-on:click="menuAction('through-watched')">{{ __('Mark All as Watched') }}</x-menu.item>
                                </div>
                            </template>
                            <template x-if="rangeHasWatched">
                                <div role="none">
                                    <x-menu.item role="menuitem" tabindex="-1" icon="xmark_circle" x-on:click="menuAction('through-unwatched')">{{ __('Mark All as Unwatched') }}</x-menu.item>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>

                <template x-if="watched">
                    <div role="none">
                        <x-hr class="my-1" />

                        <x-menu.item role="menuitem" tabindex="-1" icon="xmark" class="text-red-500" x-on:click="menuAction('unwatch')">{{ __('Mark as Unwatched') }}</x-menu.item>
                    </div>
                </template>

                <x-hr class="my-1" />
            @endauth

            <template x-if="!pinned">
                <x-menu.item role="menuitem" tabindex="-1" icon="pin" x-bind:disabled="!pinnable" x-on:click="menuAction('pin')">{{ \App\Enums\SidebarPinKind::Episode()->pinLabel() }}</x-menu.item>
            </template>

            <template x-if="pinned">
                <x-menu.item role="menuitem" tabindex="-1" icon="pin_slash" x-on:click="menuAction('pin')">{{ \App\Enums\SidebarPinKind::Episode()->unpinLabel() }}</x-menu.item>
            </template>

            <x-menu.item role="menuitem" tabindex="-1" icon="bubble_left_and_bubble_right_fill" x-on:click="menuAction('posts')">{{ __('See Posts') }}</x-menu.item>

            <x-menu.submenu icon="document_on_document_fill" :label="__('Copy')" :is-menu="true">
                <x-menu.item role="menuitem" tabindex="-1" icon="document_on_document_fill" x-on:click="menuAction('copy-title')">{{ __('Copy Title') }}</x-menu.item>
                <x-menu.item role="menuitem" tabindex="-1" icon="document_on_document_fill" x-on:click="menuAction('copy-link')">{{ __('Copy Link') }}</x-menu.item>
            </x-menu.submenu>

            <x-menu.item role="menuitem" tabindex="-1" icon="square_and_arrow_up_fill" x-on:click="menuAction('share')">{{ __('Share') }}</x-menu.item>

            @can('contribute')
                <x-hr class="my-1" />

                <x-menu.item role="menuitem" tabindex="-1" icon="person_and_pencil_and_ruler_fill" x-on:click="menuAction('edit')">{{ __('Suggest an Edit') }}</x-menu.item>
            @endcan
        </div>
    </x-dropdown.panel>
</template>

<template data-episode-menu-host>
    <x-episode.menu-host x-ref="host" />
</template>
