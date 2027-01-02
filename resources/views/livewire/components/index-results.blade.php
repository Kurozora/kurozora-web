<div>
    @if ($this->results->isEmpty() && $this->getPage() === 1)
        @if (isset($emptyState['libraryStatus']))
            <x-library-empty-state :kind="$emptyState['libraryKind']" :status="$emptyState['libraryStatus']" :is-local="$listing === 'guest-library'" />
        @else
            <x-empty-state :image="$emptyState['image']" :alt="$emptyState['alt'] ?? null" :heading="$emptyState['heading']" :description="$emptyState['description']" />
        @endif
    @else
        <section class="mt-4 xl:safe-area-inset">
            <x-rows.container :lockup="$lockup" :is-row="false" class="relative">
                @island(name: 'results')
                    @if ($this->startsList)
                        <x-load-previous :paginator="$this->results" island="results" />
                    @endif

                    @foreach ($this->results as $result)
                        @php
                            $rank = ($this->results->currentPage() - 1) * $this->results->perPage() + $loop->iteration;
                            $inLibrary = $listing === 'adapted' && auth()->check() && $result->library->isNotEmpty();
                        @endphp

                        @switch ($model)
                            @case (\App\Models\Anime::class)
                                <x-lockups.small-lockup :anime="$result" :rank="$rank" :is-row="false" :in-library="$inLibrary" />
                                @break
                            @case (\App\Models\Manga::class)
                                <x-lockups.small-lockup :manga="$result" :rank="$rank" :is-row="false" :in-library="$inLibrary" :detail="$this->libraryProgress->get($result->id)?->progressLabel()" />
                                @break
                            @case (\App\Models\Game::class)
                                <x-lockups.small-lockup :game="$result" :rank="$rank" :is-row="false" :in-library="$inLibrary" />
                                @break
                            @case (\App\Models\LiveAction::class)
                                <x-lockups.small-lockup :live-action="$result" :rank="$rank" :is-row="false" :in-library="$inLibrary" />
                                @break
                            @case (\App\Models\Episode::class)
                                <x-lockups.episode-lockup :episode="$result" :rank="$rank" :is-row="false" />
                                @break
                            @case (\App\Models\Character::class)
                                <x-lockups.character-lockup :character="$result" :rank="$rank" :is-row="false" />
                                @break
                            @case (\App\Models\Person::class)
                                <x-lockups.person-lockup :person="$result" :rank="$rank" :is-row="false" />
                                @break
                            @case (\App\Models\Studio::class)
                                <x-lockups.studio-lockup :studio="$result" :rank="$rank" :is-row="false" />
                                @break
                            @case (\App\Models\Song::class)
                                <x-lockups.music-lockup :song="$result" :show-episodes="true" :show-model="false" :rank="$rank" :is-row="false" />
                                @break
                            @case (\App\Models\Platform::class)
                                <x-lockups.platform-lockup :platform="$result" :rank="$rank" :is-row="false" />
                                @break
                        @endswitch
                    @endforeach

                    @if ($this->endsList)
                        <x-load-more :paginator="$this->results" island="results" />
                    @endif
                @endisland
            </x-rows.container>

            <div class="flex justify-center">
                <x-spinner class="pt-4 pb-4" wire:target="loadMore" />
            </div>
        </section>
    @endif
</div>
