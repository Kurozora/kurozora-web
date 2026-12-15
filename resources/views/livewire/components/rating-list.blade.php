<div>
    @if ($this->mediaRatings->isNotEmpty() || $this->getPage() > 1)
        <section class="xl:safe-area-inset">
            <x-rows.container lockup="media-rating" :is-row="false" class="relative">
                @island(name: 'ratings')
                    @if ($this->startsList)
                        <x-load-previous :paginator="$this->mediaRatings" island="ratings" />
                    @endif

                    @foreach ($this->mediaRatings as $mediaRating)
                        <x-lockups.media-rating-lockup :media-rating="$mediaRating" :is-row="false" wire:key="{{ uniqid($mediaRating->id, true) }}" />
                    @endforeach

                    @if ($this->endsList)
                        <x-load-more :paginator="$this->mediaRatings" island="ratings" />
                    @endif
                @endisland
            </x-rows.container>

            <div class="flex justify-center">
                <x-spinner class="pt-4 pb-4" wire:target="loadMore" />
            </div>
        </section>
    @elseif ($this->criteria->isFiltering() || $this->criteria->typeValue !== null)
        <x-empty-state image="empty_anime_library.webp" alt="No reviews" :heading="__('No Reviews')" :description="__('No reviews found with the selected criteria.')" />
    @else
        <x-empty-state image="empty_anime_library.webp" alt="No reviews" :heading="__('No Reviews')" :description="__(':x has not reviewed any titles yet.', ['x' => $user->username])" />
    @endif
</div>
