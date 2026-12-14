<div>
    @if ($this->videos->isEmpty() && $this->getPage() === 1)
        <x-empty-state :image="$emptyState['image']" :heading="$emptyState['heading']" :description="$emptyState['description']" />
    @else
        <section class="mt-4 xl:safe-area-inset">
            <x-rows.container lockup="trailer" :is-row="false" class="relative">
                @island(name: 'trailers')
                    @foreach ($this->videos as $video)
                        <x-lockups.trailer-lockup :video="$video" :is-row="false" :in-library="auth()->check() && $video->videoable?->library?->isNotEmpty()" />
                    @endforeach

                    <x-load-more :paginator="$this->videos" island="trailers" />
                @endisland
            </x-rows.container>

            <div class="flex justify-center">
                <x-spinner class="pt-4 pb-4" wire:target="loadMore" />
            </div>
        </section>
    @endif
</div>
