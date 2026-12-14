<div>
    @if ($this->results->isEmpty() && $this->getPage() === 1)
        <x-empty-state :image="$emptyState['image']" :heading="$emptyState['heading']" :description="$emptyState['description']" />
    @else
        <section class="mt-4 xl:safe-area-inset">
            <x-rows.container :is-row="false" class="relative">
                @island(name: 'results')
                    @foreach ($this->results as $title)
                        @switch ($kind)
                            @case (\App\Enums\UserLibraryKind::Anime)
                                <x-lockups.small-lockup :anime="$title" :is-row="false" />
                                @break
                            @case (\App\Enums\UserLibraryKind::Manga)
                                <x-lockups.small-lockup :manga="$title" :is-row="false" />
                                @break
                            @case (\App\Enums\UserLibraryKind::Game)
                                <x-lockups.small-lockup :game="$title" :is-row="false" />
                                @break
                        @endswitch
                    @endforeach

                    <x-load-more :paginator="$this->results" island="results" />
                @endisland
            </x-rows.container>

            <div class="flex justify-center">
                <x-spinner class="pt-4 pb-4" wire:target="loadMore" />
            </div>
        </section>
    @endif
</div>
