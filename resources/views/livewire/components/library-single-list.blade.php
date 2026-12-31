@php
    use App\Enums\LibraryLayout;

    $display = $this->display;
    $layout = $display->shownLayout();
    $isTable = $layout->is(LibraryLayout::Table);
    $gridName = $layout->is(LibraryLayout::Compact) ? 'compact' : 'wide';
    $isEmpty = array_sum($this->statusCounts) === 0;
@endphp

<div data-library-results @if ($isEmpty) data-is-empty @endif>
    @if ($isEmpty)
        <x-library-empty-state :kind="$emptyState['libraryKind']" />
    @else
        <section class="xl:safe-area-inset">
            @if ($this->typeSummary !== '')
                <p class="pt-2 pr-4 pb-2 pl-4 text-sm font-semibold text-center" data-library-types>{{ $this->typeSummary }}</p>
            @endif

            <div data-library-list>
                <x-library.status-strip :kind="$kind" :statuses="$statuses" :counts="$this->statusCounts" />

                <div
                    data-library-items
                    data-library-sections
                    data-library-order="{{ $this->order }}"
                    @if (isset($this->parameters['openedStatus'])) data-library-opened="{{ $this->parameters['openedStatus'] }}" @endif
                    @if ($isTable)
                        style="{{ $display->columnStyle() }}"
                        data-library-table="{{ $kind }}"
                        data-library-rules="{{ json_encode($display->columnRules(), JSON_THROW_ON_ERROR) }}"
                        @if ($display->showsPoster) data-shows-poster @endif
                    @endif
                    wire:ignore
                >
                    @foreach ($statuses as $status => $title)
                        <section data-library-section="{{ $status }}" data-library-drop="{{ $status }}" data-library-size="{{ $this->statusCounts[$status] }}" @if ($this->statusCounts[$status] === 0) hidden @endif>
                            <x-library.section-header :title="__($title)" :count="$this->statusCounts[$status]" :display="$isTable ? $display : null" />

                            <div role="list" aria-label="{{ __($title) }}" data-library-groups>
                                <div @if (!$isTable) data-library-grid="{{ $gridName }}" @endif data-library-group>
                                    @foreach ($this->firstTitles[$status] ?? [] as $model)
                                        @if ($isTable)
                                            <x-library.table-row :model="$model" :kind="$display->kind" :display="$display" :text="$this->columnText(...)" is-grouped />
                                        @else
                                            <x-library.item :model="$model" :kind="$display->kind" :display="$display" />
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        </section>
                    @endforeach
                </div>

                <template data-library-template="{{ $layout->value }}">
                    @if ($isTable)
                        <x-library.table-row :model="$this->placeholder" :kind="$display->kind" :display="$display" :text="fn () => ''" is-grouped />
                    @else
                        <x-library.item :model="$this->placeholder" :kind="$display->kind" :display="$display" is-template />
                    @endif
                </template>

                @if ($this->matches !== null)
                    <script type="application/json" data-library-matches>{!! json_encode($this->matches, JSON_THROW_ON_ERROR | JSON_HEX_TAG) !!}</script>
                @endif
            </div>
        </section>
    @endif
</div>
