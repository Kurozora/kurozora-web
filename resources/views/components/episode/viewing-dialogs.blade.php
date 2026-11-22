@php
    $templates = [
        'subtitleTemplate' => __('Episode :number · :title'),
        'unwatchTemplate' => __('This removes all :count viewings of this episode, including their dates. To remove a single viewing, open Viewing History instead.'),
        'throughTemplate' => __('This removes every viewing of episodes 1 to :number, including their dates.'),
    ];
@endphp

<div
    x-data="episodeViewingDialogs({{ Js::from($templates) }})"
    x-on:episode-viewing-dialog.window="open($event.detail)"
    x-on:episode-viewings-updated.window="refresh($event.detail)"
>
    <x-dialog-modal id="episode-viewing-history" maxWidth="md">
        <x-slot:title>
            {{ __('Viewing History') }}
        </x-slot:title>

        <x-slot:description>
            <span x-text="subtitle"></span>
        </x-slot:description>

        <x-slot:content>
            <div x-html="historyHTML"></div>
        </x-slot:content>

        <x-slot:footer>
            <x-button type="button" variant="secondary" x-on:click="open({ ...episode, name: 'past' })">{{ __('Add Past Viewing') }}</x-button>
            <x-button type="button" class="ml-2" x-on:click="$dispatch('close-modal', { id: 'episode-viewing-history' })">{{ __('Done') }}</x-button>
        </x-slot:footer>
    </x-dialog-modal>

    <x-dialog-modal id="episode-viewing-past" maxWidth="md">
        <x-slot:title>
            {{ __('Add Past Viewing') }}
        </x-slot:title>

        <x-slot:description>
            <span x-text="subtitle"></span>
        </x-slot:description>

        <x-slot:content>
            <div class="flex flex-col gap-4 pl-4 pr-4 pt-4 pb-4">
                <x-episode.viewing-date-fields model="past" />

                <label class="flex flex-col gap-1 text-sm">
                    {{ __('Times watched') }}
                    <x-input type="number" min="1" max="99" class="w-24" x-model.number="past.times" />
                </label>
            </div>
        </x-slot:content>

        <x-slot:footer>
            <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', { id: 'episode-viewing-past' })">{{ __('Cancel') }}</x-button>
            <x-button type="button" class="ml-2" x-on:click="addPastViewing()">{{ __('Add Viewing') }}</x-button>
        </x-slot:footer>
    </x-dialog-modal>

    <x-dialog-modal id="episode-viewing-edit" maxWidth="md">
        <x-slot:title>
            {{ __('Edit Viewing') }}
        </x-slot:title>

        <x-slot:description>
            <span x-text="subtitle"></span>
        </x-slot:description>

        <x-slot:content>
            <div class="flex flex-col gap-4 pl-4 pr-4 pt-4 pb-4">
                <x-episode.viewing-date-fields model="edit" />
            </div>
        </x-slot:content>

        <x-slot:footer>
            <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', { id: 'episode-viewing-edit' })">{{ __('Cancel') }}</x-button>
            <x-button type="button" class="ml-2" x-on:click="saveViewing()">{{ __('Save') }}</x-button>
        </x-slot:footer>
    </x-dialog-modal>

    <x-dialog-modal id="episode-viewing-unwatch" maxWidth="md">
        <x-slot:title>
            {{ __('Mark as Unwatched?') }}
        </x-slot:title>

        <x-slot:description>
            <span x-text="subtitle"></span>
        </x-slot:description>

        <x-slot:content>
            <p class="pl-4 pr-4 pt-4 pb-4 text-sm" x-text="unwatchMessage"></p>
        </x-slot:content>

        <x-slot:footer>
            <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', { id: 'episode-viewing-unwatch' })">{{ __('Cancel') }}</x-button>
            <x-danger-button class="ml-2" x-on:click="confirmUnwatch()">{{ __('Mark as Unwatched') }}</x-danger-button>
        </x-slot:footer>
    </x-dialog-modal>

    <x-dialog-modal id="episode-viewing-through-unwatched" maxWidth="md">
        <x-slot:title>
            {{ __('Mark All as Unwatched?') }}
        </x-slot:title>

        <x-slot:description>
            <span x-text="subtitle"></span>
        </x-slot:description>

        <x-slot:content>
            <p class="pl-4 pr-4 pt-4 pb-4 text-sm" x-text="throughMessage"></p>
        </x-slot:content>

        <x-slot:footer>
            <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', { id: 'episode-viewing-through-unwatched' })">{{ __('Cancel') }}</x-button>
            <x-danger-button class="ml-2" x-on:click="confirmThroughUnwatch()">{{ __('Mark All as Unwatched') }}</x-danger-button>
        </x-slot:footer>
    </x-dialog-modal>
</div>

<div
    x-data="confirmModal({ modal: 'episode-viewing-remove', event: 'episode-viewing-remove' })"
    x-on:episode-viewing-remove-modal.window="open($event.detail)"
    x-on:episode-viewings-updated.window="settle()"
    x-on:user-actions-failed.window="busy = false"
>
    <x-dialog-modal id="episode-viewing-remove" maxWidth="md">
        <x-slot:title>
            {{ __('Remove Viewing') }}
        </x-slot:title>

        <x-slot:content>
            <p class="pl-4 pr-4 pt-4 pb-4 text-sm">{{ __('Remove this viewing? Its date can’t be recovered.') }}</p>
        </x-slot:content>

        <x-slot:footer>
            <x-button type="button" variant="secondary" x-on:click="close()" x-bind:disabled="busy">{{ __('Cancel') }}</x-button>
            <x-danger-button class="ml-2" x-on:click="confirm()" x-bind:disabled="busy">{{ __('Remove') }}</x-danger-button>
        </x-slot:footer>
    </x-dialog-modal>
</div>
