<x-feed.composer.dialog name="card" :title="__('Add a Card')">
    <div class="pr-4 pl-4 pb-2">
        <x-search-field
            :placeholder="__('Search titles, songs and people')"
            x-model="cardQuery"
            x-on:input.debounce.200ms="loadCardSubjects()"
        />
    </div>

    <div class="relative h-80 overflow-y-auto" x-ref="cardSubjects">
        <div class="flex justify-center pt-8" x-show="cardSubjects === null">
            <x-spinner :width="32" />
        </div>

        <p
            class="pt-8 pr-4 pl-4 text-center text-secondary"
            x-show="cardSubjects?.length === 0"
            x-text="cardQuery.trim() === '' ? {{ Js::from(__('Search for what you’re writing about')) }} : {{ Js::from(__('No matches')) }}"
        ></p>

        <template x-for="subject in cardSubjects ?? []" :key="subject.type + '-' + subject.id">
            <button type="button" class="flex items-center gap-3 w-full pt-2 pr-4 pb-2 pl-4 text-left hover:bg-tertiary" x-bind:disabled="isLoadingCard" x-on:contextmenu.prevent x-on:click="pickCard(subject)">
                <span class="flex items-center justify-center w-10 h-14 shrink-0">
                    <x-feed.composer.title-image type="subject.type" image="subject.image" />
                </span>

                <span class="flex flex-col grow min-w-0">
                    <span class="font-semibold line-clamp-2" x-text="subject.title"></span>
                    <span class="text-sm text-secondary truncate" x-text="cardKindTitles[subject.type]"></span>
                </span>
            </button>
        </template>
    </div>
</x-feed.composer.dialog>
