<div x-data="upNextList" x-on:episode-synced="replace($event)">
    @if ($this->episodes->isEmpty() && $this->getPage() === 1)
        <section id="up-next-empty" class="mb-16 xl:safe-area-inset">
            <div class="flex flex-col items-center justify-center mt-4 text-center">
                <x-picture>
                    <img class="w-full max-w-sm" src="{{ asset('images/illustrations/empty_anime_library.webp') }}" alt="Empty Up-Next" title="Empty Up-Next">
                </x-picture>

                <p class="font-bold">{{ __('You watched them all!') }}</p>

                <p class="text-sm text-secondary">{{ __('You’re up to date with every episode. Start a new anime to see episodes appear here!') }}</p>
            </div>
        </section>
    @else
        <section id="up-next" class="mb-16 xl:safe-area-inset">
            <x-rows.container lockup="episode" :is-row="false" class="relative">
                @island(name: 'episodes')
                    @if ($this->startsList)
                        <x-load-previous :paginator="$this->episodes" island="episodes" />
                    @endif

                    @foreach ($this->episodes as $episode)
                        <x-lockups.episode-lockup :episode="$episode" :is-row="false" />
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
