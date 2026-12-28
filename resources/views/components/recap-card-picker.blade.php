@props(['period', 'cards'])

@php
    $shareCards = $period->shareCards();
    $summaryCards = collect($shareCards['cards'])->map(fn (array $card) => match ($card['layout']) {
        'comparison' => $card['subtitle'],
        'summary' => __('Summary'),
        default => $card['title'],
    });
    $titles = [...$cards->titles(), ...$summaryCards];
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
            data-file-name="{{ $shareCards['fileName'] }}"
            data-cards-url="{{ route('recap.cards', [$period->year, $period->month], false) }}"
            @if (Locale::isRightToLeft(app()->getLocale())) data-right-to-left @endif
        >
            <p class="pl-4 pr-4 text-sm text-secondary text-center" aria-live="polite" data-recap-picker-count data-format="{{ __(':x of :y selected') }}">{{ __(':x of :y selected', ['x' => 1, 'y' => count($titles)]) }}</p>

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
                        @if ($summaryCards->has($key)) data-is-summary @endif
                    >
                        <img class="absolute inset-0 w-full h-full object-cover" alt="">

                        <span class="absolute inset-0 rounded-2xl border border-black/20"></span>

                        <span class="absolute bottom-4 right-4 w-6 h-6 rounded-full" style="background: rgb(0 0 0 / 30%); box-shadow: inset 0 0 0 2px rgb(255 255 255 / 80%);">
                            <span class="absolute inset-0 rounded-full bg-tint text-white" data-recap-card-checkmark @if (!$loop->first) hidden @endif>
                                <span class="flex items-center justify-center w-full h-full">@svg('checkmark', 'fill-current', ['width' => 12])</span>
                            </span>
                        </span>
                    </button>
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
                <x-share-destination icon="photo_on_rectangle_angled" :title="__('Save Images')" data-recap-picker-action="save" />
                <x-share-destination icon="ellipsis" :title="__('More')" data-recap-picker-action="more" />
            </div>
        </div>
    </x-slot:content>
</x-dialog-modal>
