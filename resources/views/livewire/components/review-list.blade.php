<div>
    <section class="xl:safe-area-inset">
        <x-rows.container lockup="review" :is-row="false" class="relative">
            @if ($ownReviewID === null && auth()->check())
                <livewire:components.own-review :reviewable="$reviewable" :review-box-id="$reviewBoxID" :key="'written-review'" />
            @endif

            @island(name: 'reviews')
                @foreach ($this->reviews as $review)
                    @if ($review->id === $this->ownReviewID)
                        <livewire:components.own-review :reviewable="$this->reviewable" :review-box-id="$this->reviewBoxID" :review="$review" :key="'own-review'" />
                    @else
                        <x-lockups.review-lockup :review="$review" :is-row="false" :review-box-id="$this->reviewBoxID" />
                    @endif
                @endforeach

                <x-load-more :paginator="$this->reviews" island="reviews" :action="'loadMore(' . \Illuminate\Support\Js::from($this->reviews->nextCursor()?->encode()) . ')'" :marks-end="!$this->hasShortReviews" />
            @endisland
        </x-rows.container>

        @if ($hasShortReviews)
            <div class="mt-4" x-data="{ isExpanded: false }">
                <div class="pl-4 pr-4">
                    <button
                        type="button"
                        class="flex items-center gap-1 pl-2 pr-2 pt-1 pb-1 text-sm text-secondary rounded-md bg-secondary"
                        x-on:click="isExpanded = !isExpanded"
                    >
                        <span x-show="!isExpanded">{{ __('Show short reviews') }}</span>
                        <span x-show="isExpanded" x-cloak>{{ __('Hide short reviews') }}</span>
                    </button>
                </div>

                <x-rows.container lockup="review" :is-row="false" class="relative mt-4" x-show="isExpanded" x-cloak>
                    @island(name: 'short-reviews')
                        @foreach ($this->shortReviews as $review)
                            @if ($review->id === $this->ownReviewID)
                                <livewire:components.own-review :reviewable="$this->reviewable" :review-box-id="$this->reviewBoxID" :review="$review" :key="'own-review'" />
                            @else
                                <x-lockups.review-lockup :review="$review" :is-row="false" :review-box-id="$this->reviewBoxID" />
                            @endif
                        @endforeach

                        <x-load-more :paginator="$this->shortReviews" island="short-reviews" :action="'loadMoreShort(' . \Illuminate\Support\Js::from($this->shortReviews->nextCursor()?->encode()) . ')'" />
                    @endisland
                </x-rows.container>
            </div>
        @endif

        <div class="flex justify-center">
            <x-spinner class="pt-4 pb-4" wire:target="loadMore, loadMoreShort" />
        </div>
    </section>
</div>
