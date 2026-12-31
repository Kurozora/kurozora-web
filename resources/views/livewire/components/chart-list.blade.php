<section class="mt-4 xl:safe-area-inset">
    <x-rows.container :lockup="$lockup" :is-row="false" class="relative">
        @island(name: 'chart')
            @if ($this->startsList)
                <x-load-previous :paginator="$this->chart" island="chart" />
            @endif

            @foreach ($this->chart as $entry)
                @php
                    $rank = ($this->chart->currentPage() - 1) * $this->chart->perPage() + $loop->iteration;
                @endphp

                @switch ($chartKind)
                    @case (\App\Enums\ChartKind::Anime)
                        <x-lockups.small-lockup :anime="$entry" :rank="$rank" :is-ranked="true" :is-row="false" :in-library="auth()->check() && $entry->library->isNotEmpty()" />
                        @break
                    @case (\App\Enums\ChartKind::Characters)
                        <x-lockups.character-lockup :character="$entry" :rank="$rank" :is-ranked="true" :is-row="false" />
                        @break
                    @case (\App\Enums\ChartKind::Episodes)
                        <x-lockups.episode-lockup :episode="$entry" :rank="$rank" :is-ranked="true" :is-row="false" />
                        @break
                    @case (\App\Enums\ChartKind::Games)
                        <x-lockups.small-lockup :game="$entry" :rank="$rank" :is-ranked="true" :is-row="false" :in-library="auth()->check() && $entry->library->isNotEmpty()" />
                        @break
                    @case (\App\Enums\ChartKind::LiveAction)
                        <x-lockups.small-lockup :live-action="$entry" :rank="$rank" :is-ranked="true" :is-row="false" :in-library="auth()->check() && $entry->library->isNotEmpty()" />
                        @break
                    @case (\App\Enums\ChartKind::Manga)
                    @case (\App\Enums\ChartKind::Novels)
                        <x-lockups.small-lockup :manga="$entry" :rank="$rank" :is-ranked="true" :is-row="false" :in-library="auth()->check() && $entry->library->isNotEmpty()" />
                        @break
                    @case (\App\Enums\ChartKind::People)
                        <x-lockups.person-lockup :person="$entry" :rank="$rank" :is-ranked="true" :is-row="false" />
                        @break
                    @case (\App\Enums\ChartKind::Songs)
                        <x-lockups.music-lockup :song="$entry" :show-episodes="true" :show-model="false" :rank="$rank" :is-ranked="true" :is-row="false" />
                        @break
                    @case (\App\Enums\ChartKind::Studios)
                        <x-lockups.studio-lockup :studio="$entry" :rank="$rank" :is-ranked="true" :is-row="false" />
                        @break
                @endswitch
            @endforeach

            @if ($this->endsList)
                <x-load-more :paginator="$this->chart" island="chart" />
            @endif
        @endisland
    </x-rows.container>

    <div class="flex justify-center">
        <x-spinner class="pt-4 pb-4" wire:target="loadMore" />
    </div>
</section>
