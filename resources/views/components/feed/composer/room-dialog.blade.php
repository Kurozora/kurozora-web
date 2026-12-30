<x-feed.composer.dialog
    name="room"
    :title="__('Watch Together')"
    :title-expression="'roomEpisode?.label ?? roomAnime?.title ?? ' . Js::from(__('Watch Together'))"
    back-when="roomEpisode !== null || roomAnime !== null"
    back-action="leaveRoomStep()"
>
    <div class="flex flex-col" style="height: 26rem;">
        <div class="flex flex-col grow" style="min-height: 0;" x-show="roomEpisode === null">
            <div class="flex flex-col gap-2 pr-4 pl-4 pb-2">
                <p class="text-sm text-secondary">{{ __('Pick an episode. Everyone watches it in their own player, at the same time.') }}</p>

                <x-search-field
                    :placeholder="__('Search anime')"
                    x-bind:placeholder="roomAnime === null ? {{ Js::from(__('Search anime')) }} : {{ Js::from(__('Search episodes')) }}"
                    x-bind:aria-label="roomAnime === null ? {{ Js::from(__('Search anime')) }} : {{ Js::from(__('Search episodes')) }}"
                    x-model="roomQuery"
                    x-on:input.debounce.200ms="loadRoomEpisodes()"
                />
            </div>

            <div class="relative grow overflow-y-auto" x-ref="roomEpisodes">
                <div class="flex justify-center pt-8" x-show="roomEpisodes === null">
                    <x-spinner :width="32" />
                </div>

                <p
                    class="pt-8 pr-4 pl-4 text-center text-secondary"
                    x-show="roomEpisodes?.length === 0"
                    x-text="roomQuery.trim() === '' && roomAnime === null ? {{ Js::from(__('Search for the anime you want to watch')) }} : {{ Js::from(__('No matches')) }}"
                ></p>

                <template x-for="subject in roomEpisodes ?? []" :key="subject.type + '-' + subject.id">
                    <button type="button" class="flex items-center gap-3 w-full pt-2 pr-4 pb-2 pl-4 text-left hover:bg-tertiary" x-on:contextmenu.prevent x-on:click="pickRoomSubject(subject)">
                        <template x-if="roomAnime === null">
                            <span class="flex items-center justify-center w-10 h-14 shrink-0">
                                <x-feed.composer.title-image type="'Anime'" image="subject.imageURL" />
                            </span>
                        </template>

                        <span class="flex flex-col grow min-w-0">
                            <span class="font-semibold line-clamp-2" x-text="roomAnime === null ? subject.title : subject.subtitle"></span>
                            <span class="text-sm text-secondary truncate" x-text="roomAnime === null ? subject.subtitle : subject.episodeTitle"></span>
                        </span>

                        <span class="shrink-0 text-secondary">
                            @svg('chevron_forward', 'fill-current', ['width' => '10', 'aria-hidden' => 'true'])
                        </span>
                    </button>
                </template>
            </div>
        </div>

        <div class="flex flex-col grow overflow-y-auto" x-show="roomEpisode !== null">
            <h3 class="pr-4 pl-4 pb-1 font-semibold">{{ __('Who Can Join') }}</h3>

            <div role="radiogroup" aria-label="{{ __('Who Can Join') }}">
                @foreach (\App\Enums\RoomAccess::getInstances() as $option)
                    <x-feed.composer.option
                        :option="$option"
                        :summary="$option->summary()"
                        selected="roomAccess === {{ $option->value }}"
                        x-on:click="roomAccess = {{ $option->value }}"
                    />
                @endforeach
            </div>

            <h3 class="pt-2 pr-4 pl-4 pb-1 font-semibold">{{ __('Who Has the Remote') }}</h3>

            <div role="radiogroup" aria-label="{{ __('Who Has the Remote') }}">
                @foreach (\App\Enums\RoomRemote::getInstances() as $option)
                    <x-feed.composer.option
                        :option="$option"
                        :summary="$option->summary()"
                        selected="roomRemote === {{ $option->value }}"
                        x-on:click="roomRemote = {{ $option->value }}"
                    />
                @endforeach
            </div>
        </div>

        <div class="pt-2 pr-4 pb-4 pl-4 border-t border-primary">
            <x-button type="button" class="w-full" x-bind:disabled="roomEpisode === null || isStartingRoom" x-on:click="startRoom()">{{ __('Start Room') }}</x-button>
        </div>
    </div>
</x-feed.composer.dialog>
