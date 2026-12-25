<div>
    @if ($this->volumes->isNotEmpty() || $this->unvolumedChapterCount > 0)
        @if ($isShelf)
            <section id="volumes" class="pb-8">
                <x-section-nav class="pt-4 xl:safe-area-inset-scroll">
                    <x-slot:title>
                        {{ __('Volumes') }}
                    </x-slot:title>

                    <x-slot:action>
                        <x-section-nav-link href="{{ route('manga.volumes', $manga) }}">{{ __('See All') }}</x-section-nav-link>
                    </x-slot:action>
                </x-section-nav>

                @if ($this->nextChapter)
                    <p class="mb-4 pl-4 pr-4 text-sm xl:safe-area-inset-scroll">
                        <span class="opacity-75">{{ __('Up Next') }}</span>
                        <x-simple-link href="{{ $this->nextChapterURL }}" wire:navigate>
                            {{ filled($this->nextChapter->title) ? __(':x · :y', ['x' => $this->nextChapter->label, 'y' => $this->nextChapter->title]) : $this->nextChapter->label }}
                        </x-simple-link>
                    </p>
                @endif

                <div class="flex flex-nowrap gap-4 justify-start pl-4 pr-4 snap-mandatory snap-x scroll-pl-4 overflow-x-scroll no-scrollbar xl:safe-area-inset-scroll">
                    @foreach ($this->volumes->take(\App\Livewire\Manga\Volumes::SHELF_LIMIT) as $volume)
                        <x-lockups.volume-lockup :volume="$volume" :fallback-poster-url="$this->fallbackPosterURL" />
                    @endforeach

                    @if ($this->unvolumedChapterCount > 0)
                        <a class="lockup-poster flex flex-col justify-center items-center gap-1 h-40 rounded-lg bg-secondary text-center" href="{{ route('manga.chapters', $manga) }}" wire:navigate>
                            <p class="font-semibold">{{ __('Not Yet in a Volume') }}</p>
                            <p class="text-sm opacity-75">{{ trans_choice('{1} :count chapter|[2,*] :count chapters', $this->unvolumedChapterCount) }}</p>
                        </a>
                    @endif
                </div>
            </section>
        @else
            <section class="xl:safe-area-inset">
                <div class="relative flex flex-wrap gap-4 justify-between pl-4 pr-4">
                    @foreach ($this->volumes as $volume)
                        <x-lockups.volume-lockup :volume="$volume" :fallback-poster-url="$this->fallbackPosterURL" :is-row="false" />
                    @endforeach
                </div>
            </section>

            @if ($this->unvolumedChapterCount > 0)
                <p class="mt-6 pl-4 pr-4 xl:safe-area-inset">
                    <x-simple-link href="{{ route('manga.chapters', $manga) }}" wire:navigate>
                        {{ trans_choice('{1} :count chapter not yet in a volume|[2,*] :count chapters not yet in a volume', $this->unvolumedChapterCount) }}
                    </x-simple-link>
                </p>
            @endif
        @endif
    @elseif (!$isShelf)
        <section class="flex flex-col items-center mt-4 text-center xl:safe-area-inset">
            <p class="font-bold">{{ __('No Volumes Yet') }}</p>
            <p class="text-sm text-secondary">{{ __('Volumes added to the catalog show up here.') }}</p>
        </section>
    @endif
</div>
