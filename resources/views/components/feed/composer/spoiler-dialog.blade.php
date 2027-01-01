<x-feed.composer.dialog
    name="spoiler"
    :title="__('What does it spoil?')"
    :title-expression="'spoilerAnime?.title ?? ' . Js::from(__('What does it spoil?'))"
    back-when="spoilerAnime !== null"
    back-action="leaveSpoilerAnime()"
>
    <x-slot:accessory>
        <x-search-field
            :placeholder="__('Search anime, manga and games')"
            x-bind:placeholder="spoilerAnime === null ? {{ Js::from(__('Search anime, manga and games')) }} : {{ Js::from(__('Search episodes')) }}"
            x-bind:aria-label="spoilerAnime === null ? {{ Js::from(__('Search anime, manga and games')) }} : {{ Js::from(__('Search episodes')) }}"
            x-model="spoilerQuery"
            x-on:input.debounce.200ms="loadSpoilerSubjects()"
        />
    </x-slot:accessory>

    <p class="pr-4 pb-2 pl-4 text-sm text-secondary">{{ __('People who are past it see your post right away. It’s covered for everyone else.') }}</p>

    <div class="flex justify-center pt-8" x-show="spoilerSubjects === null">
        <x-spinner :width="32" />
    </div>

    <p
        class="pt-8 pr-4 pl-4 text-center text-secondary"
        x-show="spoilerSubjects?.length === 0"
        x-text="spoilerQuery.trim() === '' && spoilerAnime === null ? {{ Js::from(__('Search for the title you’re writing about')) }} : {{ Js::from(__('No matches')) }}"
    ></p>

    <template x-if="spoilerAnime !== null && spoilerQuery.trim() === '' && spoilerSubjects !== null">
        <button type="button" class="flex items-center gap-3 w-full pt-3 pr-4 pb-3 pl-4 text-left hover:bg-tertiary" x-on:click="pickSpoiler(spoilerAnime)">
            <span class="grow font-semibold">{{ __('The whole anime') }}</span>

            <span class="w-4 shrink-0 text-tint" x-bind:class="{ 'invisible': !isPickedSpoiler(spoilerAnime) }">
                @svg('checkmark', 'fill-current', ['width' => '16', 'aria-hidden' => 'true'])
            </span>
        </button>
    </template>

    <template x-for="subject in spoilerSubjects ?? []" :key="subject.type + '-' + subject.id">
        <button type="button" class="flex items-center gap-3 w-full pt-2 pr-4 pb-2 pl-4 text-left hover:bg-tertiary" x-on:contextmenu.prevent x-on:click="onSpoilerSubjectClick(subject)">
            <template x-if="spoilerAnime === null">
                <span class="flex items-center justify-center w-10 h-14 shrink-0">
                    <x-feed.composer.title-image
                        type="{ anime: 'Anime', manga: 'Manga', game: 'Game', 'live-action': 'LiveAction' }[subject.imageType]"
                        image="subject.imageURL"
                    />
                </span>
            </template>

            <span class="flex flex-col grow min-w-0">
                <span class="font-semibold line-clamp-2" x-text="spoilerAnime === null ? subject.title : subject.subtitle"></span>
                <span class="text-sm text-secondary truncate" x-text="spoilerAnime === null ? subject.subtitle : subject.episodeTitle"></span>
            </span>

            <span class="w-4 shrink-0">
                <span class="text-secondary" x-show="opensEpisodes(subject)">
                    @svg('chevron_forward', 'fill-current', ['width' => '10', 'aria-hidden' => 'true'])
                </span>
                <span class="text-tint" x-show="!opensEpisodes(subject) && isPickedSpoiler(subject)">
                    @svg('checkmark', 'fill-current', ['width' => '16', 'aria-hidden' => 'true'])
                </span>
            </span>
        </button>
    </template>

    <x-slot:footer>
        <x-button type="button" class="w-full h-10" x-show="!isSpoiler" x-on:click="toggleUnnamedSpoiler()">{{ __('Cover It Without a Title') }}</x-button>
        <x-danger-button class="w-full h-10" style="display: none;" x-show="isSpoiler" x-on:click="toggleUnnamedSpoiler()">{{ __('Remove Spoiler') }}</x-danger-button>
    </x-slot:footer>
</x-feed.composer.dialog>
