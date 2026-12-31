@php
    $kinds = \App\Enums\PostBoardKind::getInstances();
    $kindTitles = collect($kinds)->mapWithKeys(fn ($kind) => [$kind->value => $kind->title()]);
    $libraryTrays = ['anime' => __('Anime'), 'manga' => __('Manga'), 'game' => __('Games'), 'liveaction' => __('Live Action'), 'search' => __('Search')];
    $tierList = \App\Enums\PostBoardKind::TierList;
    $challenge = \App\Enums\PostBoardKind::Challenge;
    $removeLabel = Js::from(__('Remove :x')) . ".replace(':x', () => item.name)";
    $slotLayouts = [
        ['kind' => \App\Enums\PostBoardKind::Grid(), 'columns' => 3, 'width' => 3.85],
        ['kind' => \App\Enums\PostBoardKind::TopTen(), 'columns' => 5, 'width' => 3.85],
    ];
@endphp

<x-feed.composer.dialog
    name="board"
    :title="__('Tier Lists and Grids')"
    :title-expression="Js::from($kindTitles) . '[boardKind] ?? ' . Js::from(__('Tier Lists and Grids'))"
    back-when="boardKind !== null"
    back-action="boardKind = null"
>
    <div class="flex flex-col" style="height: 38rem;">
        <div class="flex flex-col gap-3 pt-2 pr-4 pl-4" x-show="boardKind === null">
            @foreach ($kinds as $kind)
                <button type="button" class="flex items-center gap-4 w-full p-3 bg-secondary rounded-xl text-left hover:bg-tertiary" x-on:click="pickBoardKind({{ $kind->value }})">
                    <x-feed.composer.board-thumbnail :kind="$kind" />

                    <span class="flex flex-col min-w-0">
                        <span class="font-semibold">{{ $kind->title() }}</span>
                        <span class="text-sm text-secondary">{{ $kind->summary() }}</span>
                    </span>
                </button>
            @endforeach
        </div>

        <div class="flex flex-col gap-3 grow" style="min-height: 0;" x-show="boardKind !== null">
            <div class="pr-4 pl-4">
                <x-input
                    class="w-full"
                    type="text"
                    maxlength="{{ \App\Models\PostBoard::MAX_TITLE_LENGTH }}"
                    placeholder="{{ __('Name') }}"
                    aria-label="{{ __('Name') }}"
                    x-model="boardTitle"
                />
            </div>

            <div class="grow overflow-y-auto pr-4 pl-4" style="min-height: 9rem;" x-on:contextmenu.prevent>
                <div class="bg-secondary rounded-xl overflow-hidden" x-show="boardKind === {{ $tierList }}">
                    @foreach (array_keys(\App\Models\PostBoard::TIERS) as $tier => $letter)
                        <div class="flex {{ $loop->last ? '' : 'border-b border-primary' }}" style="min-height: 3rem;">
                            <button
                                type="button"
                                class="flex items-center justify-center w-10 shrink-0 text-lg font-bold"
                                style="background-color: {{ \App\Models\PostBoard::TIERS[$letter] }}; color: #1d2030;"
                                title="{{ __('Add to :x', ['x' => $letter]) }}"
                                aria-label="{{ __('Add to :x', ['x' => $letter]) }}"
                                x-bind:aria-pressed="boardSlot === {{ $tier }}"
                                x-bind:style="{ boxShadow: boardSlot === {{ $tier }} ? 'inset 0 0 0 3px #fff' : 'none' }"
                                x-on:click="boardSlot = {{ $tier }}"
                            >{{ $letter }}</button>

                            <div
                                class="flex flex-wrap items-center gap-1 grow min-w-0 pt-1 pr-1 pb-1 pl-1"
                                x-sort="dropBoardItem($item, $position, {{ $tier }})"
                                x-sort:group="board"
                                x-on:click.self="boardSlot = {{ $tier }}"
                            >
                                <template x-for="item in boardItemsIn({{ $tier }})" :key="boardItemKey(item) + '-' + boardVersion">
                                    <button type="button" class="shrink-0" x-sort:item="boardItemKey(item)" x-bind:title="{{ $removeLabel }}" x-bind:aria-label="{{ $removeLabel }}" x-on:click="toggleBoardItem(item)">
                                        <x-feed.composer.board-image item="item" height="2.5rem" />
                                    </button>
                                </template>
                            </div>
                        </div>
                    @endforeach
                </div>

                @foreach ($slotLayouts as ['kind' => $kind, 'columns' => $columns, 'width' => $width])
                    @php
                        $rows = $kind->maximumItems() / $columns;
                        $height = $width / 0.7;
                    @endphp

                    <div class="relative" style="width: {{ $columns * $width + ($columns - 1) * 0.5 }}rem; height: {{ $rows * $height + ($rows - 1) * 0.5 }}rem; margin: 0 auto;" x-show="boardKind === {{ $kind->value }}">
                        <div class="absolute inset-0 flex flex-wrap gap-2 pointer-events-none" aria-hidden="true">
                            @for ($slot = 1; $slot <= $kind->maximumItems(); $slot++)
                                <span class="flex items-center justify-center bg-secondary rounded-sm text-lg font-bold text-secondary" style="width: {{ $width }}rem; height: {{ $height }}rem;">{{ $kind->is(\App\Enums\PostBoardKind::TopTen) ? $slot : '' }}</span>
                            @endfor
                        </div>

                        <div class="absolute inset-0 flex flex-wrap gap-2" style="align-content: flex-start;" x-sort="dropBoardItem($item, $position, null)">
                            <template x-for="item in boardKind === {{ $kind->value }} ? boardItems : []" :key="boardItemKey(item) + '-' + boardVersion">
                                <button type="button" class="flex items-center justify-center shrink-0 bg-primary" style="width: {{ $width }}rem; height: {{ $height }}rem;" x-sort:item="boardItemKey(item)" x-bind:title="{{ $removeLabel }}" x-bind:aria-label="{{ $removeLabel }}" x-on:click="toggleBoardItem(item)">
                                    <x-feed.composer.board-image item="item" height="{{ $height }}rem" square-height="{{ $width }}rem" />
                                </button>
                            </template>
                        </div>
                    </div>
                @endforeach

                <div class="flex flex-wrap gap-2" x-show="boardKind === {{ $challenge }}">
                    @foreach (\App\Enums\PostBoardKind::defaultPrompts() as $slot => $prompt)
                        <div class="flex flex-col items-center gap-1" style="width: calc((100% - 1rem) / 3);">
                            <button
                                type="button"
                                class="flex items-center justify-center bg-secondary rounded-sm"
                                style="width: 4.2rem; height: 6rem;"
                                x-bind:title="boardPrompts[{{ $slot }}]"
                                x-bind:aria-label="boardPrompts[{{ $slot }}]"
                                x-bind:aria-pressed="boardSlot === {{ $slot }}"
                                x-bind:style="{ outline: boardSlot === {{ $slot }} ? '2px solid var(--tint-color)' : 'none', outlineOffset: '-2px' }"
                                x-on:click="pressBoardSlot({{ $slot }})"
                            >
                                <template x-for="item in boardKind === {{ $challenge }} ? boardItems.filter(item => item.tier === {{ $slot }}) : []" :key="boardItemKey(item)">
                                    <span class="flex">
                                        <x-feed.composer.board-image item="item" height="6rem" square-height="4.2rem" />
                                    </span>
                                </template>
                            </button>

                            <input
                                type="text"
                                class="w-full h-8 pt-0 pr-1 pb-0 pl-1 bg-transparent border-0 rounded-sm text-xs font-semibold text-center"
                                maxlength="{{ \App\Models\PostBoard::MAX_PROMPT_LENGTH }}"
                                placeholder="{{ $prompt }}"
                                aria-label="{{ __('Prompt :x', ['x' => $slot + 1]) }}"
                                x-model="boardPrompts[{{ $slot }}]"
                                x-on:focus="boardSlot = {{ $slot }}"
                            >
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-col gap-2 shrink-0 pt-3 pb-4 bg-secondary" x-on:click="if ($event.target.dataset.segment) showBoardTray($event.target.dataset.segment)">
                <div class="pr-4 pl-4">
                    <x-segmented-control :label="__('Titles')" :options="$libraryTrays" expression="boardTray" x-show="boardSource === null" />
                    <x-segmented-control :label="__('Titles')" :options="['post' => __('Post'), ...$libraryTrays]" expression="boardTray" x-show="boardSource !== null" />
                </div>

                <div class="h-10 pr-4 pl-4">
                    <div x-show="boardTray === 'search'">
                        <x-search-field :placeholder="__('Search titles, songs and people')" x-model="boardQuery" x-on:input.debounce.200ms="searchBoardItems()" />
                    </div>

                    <p class="pt-2 text-sm text-center text-secondary truncate" x-show="boardTray !== 'search' && boardKind === {{ $challenge }}" x-text="boardPrompts[boardSlot]"></p>

                    <x-button type="button" class="w-full h-10" x-show="boardTray !== 'search' && boardKind !== {{ $challenge }}" x-bind:disabled="ratedBoardItems.length === 0" x-on:click="addRatedBoardItems()">
                        <span x-show="boardKind === {{ $tierList }}">{{ __('Sort by My Ratings') }}</span>
                        <span x-show="boardKind !== {{ $tierList }}">{{ __('Add My Highest Rated') }}</span>
                    </x-button>
                </div>

                <div class="relative" style="height: 5rem;" x-on:contextmenu.prevent>
                    <div class="flex justify-center pt-4" x-show="boardTrayItems === null">
                        <x-spinner :width="32" />
                    </div>

                    <p
                        class="pt-6 pr-4 pl-4 text-center text-sm text-secondary"
                        x-show="boardTrayItems?.length === 0"
                        x-text="boardTray !== 'search' ? {{ Js::from(__('Nothing here yet')) }} : boardQuery.trim() === '' ? {{ Js::from(__('Search for a character, song or title')) }} : {{ Js::from(__('No matches')) }}"
                    ></p>

                    <div class="flex items-center gap-2 h-full pr-4 pl-4 overflow-x-auto" x-show="boardTrayItems?.length > 0" x-ref="boardTray">
                        <template x-for="item in boardTrayItems ?? []" :key="boardTray + '-' + boardItemKey(item)">
                            <button
                                type="button"
                                class="shrink-0 transition"
                                x-bind:style="{ opacity: isOnBoard(item) ? 0.3 : 1 }"
                                x-bind:aria-pressed="isOnBoard(item)"
                                x-bind:title="item.name"
                                x-bind:aria-label="item.name"
                                x-on:click="toggleBoardItem(item)"
                            >
                                <x-feed.composer.board-image item="item" height="4.5rem" />
                            </button>
                        </template>
                    </div>
                </div>

                <div class="flex items-center gap-3 pr-4 pl-4">
                    <span class="grow text-sm text-secondary tabular-nums" x-text="boardCount"></span>
                    <x-button type="button" x-bind:disabled="!canFinishBoard || isFinishingBoard" x-on:click="finishBoard()">{{ __('Done') }}</x-button>
                </div>
            </div>
        </div>
    </div>
</x-feed.composer.dialog>
