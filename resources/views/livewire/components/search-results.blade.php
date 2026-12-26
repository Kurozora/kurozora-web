<div>
    @if ($this->results->isEmpty() && $this->getPage() === 1)
        <section class="mt-4 xl:safe-area-inset">
            <ul class="flex flex-col gap-4 items-center justify-center mr-4" style="min-height: 50vh;">
                @foreach ($suggestions as $suggestion)
                    <li>
                        <button class="pl-4 pr-4 pt-2 pb-2 text-tint" type="button" form="search-bar" value="{{ $suggestion }}" data-search-choice="q">
                            {{ $suggestion }}
                        </button>
                    </li>
                @endforeach

                @if ($this->newEntry !== null)
                    <li>
                        <a class="block pl-4 pr-4 pt-2 pb-2 text-tint" href="{{ $this->newEntry['url'] }}" wire:navigate>{{ $this->newEntry['label'] }}</a>
                    </li>
                @endif
            </ul>
        </section>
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
                        @endphp

                        @switch ($model)
                            @case (\App\Models\Anime::class)
                                <x-lockups.small-lockup :anime="$result" :rank="$rank" :is-row="false" />
                                @break
                            @case (\App\Models\Manga::class)
                                <x-lockups.small-lockup :manga="$result" :rank="$rank" :is-row="false" />
                                @break
                            @case (\App\Models\Game::class)
                                <x-lockups.small-lockup :game="$result" :rank="$rank" :is-row="false" />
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
                            @case (\App\Models\Song::class)
                                <x-lockups.music-lockup :song="$result" :show-episodes="true" :show-model="false" :rank="$rank" :is-row="false" />
                                @break
                            @case (\App\Models\Studio::class)
                                <x-lockups.studio-lockup :studio="$result" :rank="$rank" :is-row="false" />
                                @break
                            @case (\App\Models\FeedMessage::class)
                                <x-feed.message-lockup :feed-message="$result" />
                                @break
                            @case (\App\Models\User::class)
                                <x-lockups.user-lockup :user="$result" :is-row="false" />
                                @break
                        @endswitch
                    @endforeach

                    @if ($this->endsList)
                        <x-load-more :paginator="$this->results" island="results" :marks-end="!$this->hasUncountedResults" />
                    @endif
                @endisland
            </x-rows.container>

            <div class="flex justify-center">
                <x-spinner class="pt-4 pb-4" wire:target="loadMore" />
            </div>
        </section>
    @endif
</div>
