<div>
    @if ($this->entries->isNotEmpty() || $this->getPage() > 1)
        <section @class(['xl:safe-area-inset', 'mt-4' => $lockup === 'season'])>
            @if ($lockup === 'season')
                <div class="relative flex flex-wrap gap-4 justify-between pl-4 pr-4">
                    @island(name: 'seasons')
                        @if ($this->startsList)
                            <x-load-previous :paginator="$this->entries" island="seasons" />
                        @endif

                        @foreach ($this->entries as $season)
                            <x-lockups.season-lockup :season="$season" :isRow="false" />
                        @endforeach

                        @if ($this->endsList)
                            <x-load-more :paginator="$this->entries" island="seasons" />
                        @endif
                    @endisland

                    <div class="w-64 md:w-80 grow"></div>
                    <div class="w-64 md:w-80 grow"></div>
                    <div class="w-64 md:w-80 grow"></div>
                    <div class="w-64 md:w-80 grow"></div>
                </div>
            @elseif ($lockup === 'cast')
                <div class="relative flex flex-wrap gap-4 justify-start pl-4 pr-4">
                    @island(name: 'cast')
                        @if ($this->startsList)
                            <x-load-previous :paginator="$this->entries" island="cast" />
                        @endif

                        @foreach ($this->entries as $castEntry)
                            <x-lockups.cast-lockup :cast="$castEntry" :isRow="false" />
                        @endforeach

                        @if ($this->endsList)
                            <x-load-more :paginator="$this->entries" island="cast" />
                        @endif
                    @endisland

                    <div class="w-full sm:w-96 grow"></div>
                    <div class="w-full sm:w-96 grow"></div>
                    <div class="w-full sm:w-96 grow"></div>
                    <div class="w-full sm:w-96 grow"></div>
                </div>
            @else
                <x-rows.container :lockup="$lockup" :is-row="false" class="relative">
                    @island(name: 'entries')
                        @if ($this->startsList)
                            <x-load-previous :paginator="$this->entries" island="entries" />
                        @endif

                        @foreach ($this->entries as $entry)
                            @php
                                $rank = ($this->entries->currentPage() - 1) * $this->entries->perPage() + $loop->iteration;
                            @endphp

                            @switch ($list)
                                @case ('cast')
                                    <x-lockups.character-lockup :character="$entry->character" :cast-role="$entry->castRole->name" :rank="$rank" :is-row="false" />
                                    @break
                                @case ('staff')
                                    <x-lockups.person-lockup :person="$entry->person" :staff-role="$entry->staffRole->name" :rank="$rank" :is-row="false" />
                                    @break
                                @case ('studios')
                                    <x-lockups.studio-lockup :studio="$entry" :rank="$rank" :is-row="false" />
                                    @break
                                @case ('related-anime')
                                    <x-lockups.small-lockup :anime="$entry->related" :relation="$entry->relation" :rank="$rank" :is-row="false" />
                                    @break
                                @case ('related-manga')
                                    <x-lockups.small-lockup :manga="$entry->related" :relation="$entry->relation" :rank="$rank" :is-row="false" />
                                    @break
                                @case ('related-games')
                                    <x-lockups.small-lockup :game="$entry->related" :relation="$entry->relation" :rank="$rank" :is-row="false" />
                                    @break
                                @case ('related-live-action')
                                    <x-lockups.small-lockup :live-action="$entry->related" :relation="$entry->relation" :rank="$rank" :is-row="false" />
                                    @break
                            @endswitch
                        @endforeach

                        @if ($this->endsList)
                            <x-load-more :paginator="$this->entries" island="entries" />
                        @endif
                    @endisland
                </x-rows.container>
            @endif

            <div class="flex justify-center">
                <x-spinner class="pt-4 pb-4" wire:target="loadMore" />
            </div>
        </section>
    @endif
</div>
