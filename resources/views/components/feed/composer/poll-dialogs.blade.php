<x-feed.composer.menu name="poll-image" :title="__('Image')" :shows-title="false">
    <x-menu.item role="menuitem" icon="magnifyingglass" x-on:click="showPollSubjects(pollOptionIndex, dialogAnchor)">{{ __('Select Another') }}</x-menu.item>
    <x-menu.item class="text-red-500" role="menuitem" icon="xmark" x-on:click="pickPollSubject(pollOptionIndex, null)">{{ __('Remove') }}</x-menu.item>
</x-feed.composer.menu>

<x-feed.composer.dialog name="poll-subject" :title="__('Add an Option')">
    <x-slot:accessory>
        <x-search-field
            :placeholder="__('Search titles, songs and people')"
            x-model="pollQuery"
            x-on:input.debounce.200ms="loadPollSubjects()"
        />
    </x-slot:accessory>

    <div class="flex justify-center pt-8" x-show="pollSubjects === null">
        <x-spinner :width="32" />
    </div>

    <p
        class="pt-8 pr-4 pl-4 text-center text-secondary"
        x-show="pollSubjects?.length === 0"
        x-text="pollQuery.trim() === '' ? {{ Js::from(__('Search for a character, song or title')) }} : {{ Js::from(__('No matches')) }}"
    ></p>

    <template x-for="subject in pollSubjects ?? []" :key="subject.type + '-' + subject.id">
        <button type="button" class="flex items-center gap-3 w-full pt-2 pr-4 pb-2 pl-4 text-left hover:bg-tertiary" x-on:contextmenu.prevent x-on:click="pickPollSubject(pollOptionIndex, subject); closeDialog()">
            <span class="flex items-center justify-center w-10 h-14 shrink-0">
                <x-feed.composer.title-image type="subject.type" image="subject.image" />
            </span>

            <span class="flex flex-col grow min-w-0">
                <span class="font-semibold line-clamp-2" x-text="subject.title"></span>
                <span class="text-sm text-secondary truncate" x-text="cardKindTitles[subject.type]"></span>
            </span>
        </button>
    </template>
</x-feed.composer.dialog>

<x-feed.composer.dialog name="poll-release" :title="__('What closes the poll?')">
    <x-slot:accessory>
        <x-search-field
            :placeholder="__('Search anime, manga and games')"
            x-model="pollQuery"
            x-on:input.debounce.200ms="loadPollReleases()"
        />
    </x-slot:accessory>

    <p class="pr-4 pb-2 pl-4 text-sm text-secondary">{{ __('Voting ends when it comes out, even if the date changes.') }}</p>

    <div class="flex justify-center pt-8" x-show="pollReleases === null">
        <x-spinner :width="32" />
    </div>

    <p
        class="pt-8 pr-4 pl-4 text-center text-secondary"
        x-show="pollReleases?.length === 0"
        x-text="pollQuery.trim() === '' ? {{ Js::from(__('Search for something that isn’t out yet')) }} : {{ Js::from(__('Nothing with a release date found')) }}"
    ></p>

    <template x-for="release in pollReleases ?? []" :key="release.type + '-' + release.id">
        <button type="button" class="flex items-center gap-3 w-full pt-2 pr-4 pb-2 pl-4 text-left hover:bg-tertiary" x-on:contextmenu.prevent x-on:click="pickPollRelease(release)">
            <span class="flex items-center justify-center w-10 h-14 shrink-0">
                <x-feed.composer.title-image
                    type="{ anime: 'Anime', manga: 'Manga', game: 'Game' }[release.imageType]"
                    image="release.imageURL"
                />
            </span>

            <span class="flex flex-col grow min-w-0">
                <span class="font-semibold line-clamp-2" x-text="release.title"></span>
                <span class="text-sm text-secondary truncate" x-text="release.subtitle"></span>
            </span>
        </button>
    </template>
</x-feed.composer.dialog>
