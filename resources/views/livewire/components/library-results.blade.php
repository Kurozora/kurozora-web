<div data-library-results @if ($this->results->isEmpty() && $this->getPage() === 1) data-is-empty @endif>
    @if ($this->results->isEmpty() && $this->getPage() === 1)
        <x-library-empty-state :kind="$emptyState['libraryKind']" :status="$emptyState['libraryStatus']" :is-local="$listing === 'guest-library'" />
    @else
        <section class="xl:safe-area-inset">
            @if ($this->typeSummary !== '')
                <p class="pt-2 pr-4 pb-2 pl-4 text-sm font-semibold text-center" data-library-types>{{ $this->typeSummary }}</p>
            @endif

            <div data-library-list>
                @if ($this->display->shownLayout()->is(\App\Enums\LibraryLayout::Table))
                    <div
                        style="{{ $this->display->columnStyle() }}"
                        data-library-table="{{ $kind }}"
                        data-library-rules="{{ json_encode($this->display->columnRules(), JSON_THROW_ON_ERROR) }}"
                        @if ($this->display->showsPoster) data-shows-poster @endif
                        wire:ignore.self
                    >
                        <x-library.table-header :display="$this->display" />

                        <div data-library-items>
                            @island(name: 'results')
                                @if ($this->startsList)
                                    <x-load-previous :paginator="$this->results" island="results" />
                                @endif

                                @foreach ($this->results as $result)
                                    <x-library.table-row :model="$result" :kind="$this->display->kind" :display="$this->display" :text="$this->columnText(...)" />
                                @endforeach

                                @if ($this->endsList)
                                    <x-load-more :paginator="$this->results" island="results" />
                                @endif
                            @endisland
                        </div>
                    </div>
                @else
                    <div data-library-grid="{{ $this->display->shownLayout()->is(\App\Enums\LibraryLayout::Compact) ? 'compact' : 'wide' }}" data-library-items>
                        @island(name: 'results')
                            @if ($this->startsList)
                                <x-load-previous :paginator="$this->results" island="results" />
                            @endif

                            @foreach ($this->results as $result)
                                <x-library.item :model="$result" :kind="$this->display->kind" :display="$this->display" />
                            @endforeach

                            @if ($this->endsList)
                                <x-load-more :paginator="$this->results" island="results" />
                            @endif
                        @endisland
                    </div>
                @endif
            </div>

            <div class="flex justify-center">
                <x-spinner class="pt-4 pb-4" wire:target="loadMore" />
            </div>
        </section>
    @endif
</div>
