<div>
    @if ($this->episodes->isEmpty() && $this->getPage() === 1)
        <x-empty-state image="empty_anime_library.webp" alt="Empty Episodes" :heading="__('Episodes Not Found')" :description="__('No episodes found in the selected season.')" />
    @else
        <section class="xl:safe-area-inset">
            <x-rows.container lockup="episode" :is-row="false" class="relative">
                @island(name: 'episodes')
                    @if ($this->startsList)
                        <x-load-previous :paginator="$this->episodes" island="episodes" />
                    @endif

                    @foreach ($this->episodes as $episode)
                        <x-lockups.episode-lockup
                            :episode="$episode"
                            :rank="($this->episodes->currentPage() - 1) * $this->episodes->perPage() + $loop->iteration"
                            :is-row="false"
                            :shows-episode-range="true"
                        />
                    @endforeach

                    @if ($this->endsList)
                        <x-load-more :paginator="$this->episodes" island="episodes" />
                    @endif
                @endisland
            </x-rows.container>

            <div class="flex justify-center">
                <x-spinner class="pt-4 pb-4" wire:target="loadMore" />
            </div>
        </section>
    @endif
</div>
