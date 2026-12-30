@props(['period', 'deck'])

@php
    $titles = $deck->titles();
    $summaryTitles = $deck->storyTitles();
    $boards = $deck->boards();
    $credit = '@' . $period->user->slug;
@endphp

<x-dialog-modal id="recap-cards" maxWidth="lg">
    <x-slot:title>
        <x-share-dialog.title :title="__('Share Your Re:CAP')" />
    </x-slot:title>

    <x-slot:content>
        <div
            class="flex flex-col gap-4"
            style="--card-height: 24rem; --card-ratio: 9 / 16;"
            data-recap-picker
            data-size="story"
            data-year="{{ $period->year }}"
            data-month="{{ $period->month }}"
            data-max-posted="{{ \App\Models\PostRecap::MAX_CARDS }}"
            data-post-url="{{ route('feed.index') }}"
            data-file-name="{{ $period->shareCards()['fileName'] }}"
            data-cards-url="{{ route('recap.cards', [$period->year, $period->month], false) }}"
            @if (Locale::isRightToLeft(app()->getLocale())) data-right-to-left @endif
        >
            <p class="pl-4 pr-4 text-sm text-secondary text-center" aria-live="polite" data-recap-picker-count data-format="{{ __(':x of :y selected') }}">{{ __(':x of :y selected', ['x' => 1, 'y' => count($titles) + count($boards)]) }}</p>

            <div class="flex flex-nowrap items-center gap-4 pl-4 pr-4 snap-mandatory snap-x overflow-x-scroll no-scrollbar" style="height: 24rem;" role="group" aria-label="{{ __('Cards') }}">
                @foreach ($titles as $key => $cardTitle)
                    <button
                        type="button"
                        role="checkbox"
                        class="relative shrink-0 snap-center rounded-2xl bg-secondary overflow-hidden"
                        style="height: var(--card-height); aspect-ratio: var(--card-ratio);"
                        aria-checked="{{ $loop->first ? 'true' : 'false' }}"
                        aria-label="{{ $cardTitle }}"
                        data-recap-card="{{ $key }}"
                        @if (isset($summaryTitles[$key])) data-is-summary @endif
                    >
                        <img class="absolute inset-0 w-full h-full object-cover" alt="">

                        <span class="absolute inset-0 rounded-2xl border border-black/20"></span>

                        <x-recap-card-checkmark :is-shown="$loop->first" />
                    </button>
                @endforeach

                @foreach ($boards as $key => $board)
                    <div
                        role="checkbox"
                        tabindex="0"
                        class="relative shrink-0 snap-center rounded-xl cursor-pointer"
                        style="width: 18rem;"
                        aria-checked="false"
                        aria-label="{{ $board->title }}"
                        data-recap-card="{{ $key }}"
                        data-board-content="{{ json_encode($board->forResource()) }}"
                    >
                        <div class="overflow-hidden rounded-xl pointer-events-none" style="max-height: 24rem;">
                            <x-feed.board :board="$board" :credit="$credit" :is-preview="true" />
                        </div>

                        <span class="absolute inset-0"></span>

                        <x-recap-card-checkmark :is-shown="false" />
                    </div>
                @endforeach
            </div>

            <x-segmented-control
                class="ml-4 mr-4"
                variant="secondary"
                :label="__('Size')"
                :options="['story' => __('Story (Size)'), 'square' => __('Square'), 'wide' => __('Wide')]"
                selected="story"
            />

            <div class="flex flex-wrap justify-center gap-2 pl-4 pr-4 pb-6">
                <x-share-destination icon="pencil" :title="__('Post')" data-recap-picker-action="post" />
                <x-share-destination icon="photo_on_rectangle_angled" :title="__('Save Images')" data-recap-picker-action="save" />
                <x-share-destination icon="ellipsis" :title="__('More')" data-recap-picker-action="more" />
            </div>
        </div>
    </x-slot:content>
</x-dialog-modal>
