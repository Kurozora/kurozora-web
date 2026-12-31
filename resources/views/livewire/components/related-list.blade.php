<section class="xl:safe-area-inset">
    <x-rows.container :lockup="$lockup" :is-row="false" class="relative">
        @island(name: 'entries')
            @if ($this->startsList)
                <x-load-previous :paginator="$this->entries" island="entries" />
            @endif

            @foreach ($this->entries as $entry)
                @php
                    $rank = ($this->entries->currentPage() - 1) * $this->entries->perPage() + $loop->iteration;
                @endphp

                @switch ($relation)
                    @case ('anime')
                        <x-lockups.small-lockup :anime="$entry" :rank="$rank" :is-row="false" />
                        @break
                    @case ('manga')
                        <x-lockups.small-lockup :manga="$entry" :rank="$rank" :is-row="false" />
                        @break
                    @case ('games')
                        <x-lockups.small-lockup :game="$entry" :rank="$rank" :is-row="false" />
                        @break
                    @case ('live-action')
                        <x-lockups.small-lockup :live-action="$entry" :rank="$rank" :is-row="false" />
                        @break
                    @case ('episodes')
                        <x-lockups.episode-lockup :episode="$entry" :rank="$rank" :is-row="false" />
                        @break
                    @case ('people')
                        <x-lockups.person-lockup :person="$entry" :rank="$rank" :is-row="false" />
                        @break
                    @case ('characters')
                        <x-lockups.character-lockup :character="$entry" :rank="$rank" :is-row="false" />
                        @break
                    @case ('songs')
                        <x-lockups.music-lockup :song="$entry" :show-episodes="false" :rank="$rank" :is-row="false" />
                        @break
                @endswitch
            @endforeach

            @if ($this->endsList)
                <x-load-more :paginator="$this->entries" island="entries" />
            @endif
        @endisland
    </x-rows.container>

    <div class="flex justify-center">
        <x-spinner class="pt-4 pb-4" wire:target="loadMore" />
    </div>
</section>
