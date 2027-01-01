@props(['page', 'kind', 'display', 'statuses', 'counts', 'titles' => [], 'text' => null, 'isOpen' => false, 'isLocal' => false, 'hasTypes' => false, 'typeSummary' => '', 'openedStatus' => null, 'part' => 1])

@php
    use App\Enums\LibraryLayout;

    $isSingleList = $page['status'] === null;
    $layout = $display->shownLayout();
    $isTable = $layout->is(LibraryLayout::Table);
    $gridName = $layout->is(LibraryLayout::Compact) ? 'compact' : 'wide';
    $sections = $isSingleList ? $statuses : [$page['status'] => $statuses[$page['status']]];
    $isEmpty = !$isLocal && array_sum(array_intersect_key($counts, $sections)) === 0;
@endphp

<div
    data-library-page="{{ $page['status'] }}"
    data-library-display="{{ $page['display'] }}"
    data-library-order="{{ $page['order'] }}"
    @if ($isOpen) data-is-open @endif
    @if ($isEmpty) data-is-empty @endif
    @if ($openedStatus !== null) data-library-opened="{{ $openedStatus }}" @endif
    @if ($part > 1) data-library-part="{{ $part }}" @endif
>
    <section class="xl:safe-area-inset" data-library-filled>
        @if ($hasTypes)
            <div class="flex flex-col gap-0.5 pt-2 pr-4 pb-2 pl-4 text-sm text-center" data-library-summary>
                <p class="font-semibold" style="min-height: 20px;" data-library-types>{{ $typeSummary }}</p>

                <p class="text-secondary" style="min-height: 20px;" data-library-sync-status>{{ $isLocal ? __('Never synced') : '' }}</p>
            </div>
        @endif

        <div data-library-list>
            @if ($isSingleList)
                <x-library.status-strip :kind="$kind" :statuses="$statuses" :counts="$counts" />
            @endif

            <div
                data-library-items
                @if ($isSingleList) data-library-sections @endif
                @if ($isTable)
                    style="{{ $display->columnStyle() }}"
                    data-library-table="{{ $kind }}"
                    @if ($display->showsPoster) data-shows-poster @endif
                @endif
            >
                @if ($isTable && !$isSingleList)
                    <x-library.table-header :display="$display" />
                @endif

                @foreach ($sections as $status => $title)
                    <section
                        data-library-section="{{ $status }}"
                        data-library-size="{{ $counts[$status] }}"
                        @if ($isSingleList) data-library-drop="{{ $status }}" @endif
                        @if ($isSingleList && $counts[$status] === 0) hidden @endif
                    >
                        @if ($isSingleList)
                            <x-library.section-header :title="__($title)" :count="$counts[$status]" :display="$isTable ? $display : null" />
                        @endif

                        <div role="list" aria-label="{{ __($title) }}" data-library-groups>
                            <div @if (!$isTable) data-library-grid="{{ $gridName }}" @endif data-library-group>
                                @foreach ($titles[$status] ?? [] as $model)
                                    @if ($isTable)
                                        <x-library.table-row :model="$model" :kind="$kind" :display="$display" :text="$text" />
                                    @else
                                        <x-library.item :model="$model" :kind="$kind" :display="$display" />
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </section>
                @endforeach
            </div>
        </div>
    </section>

    <div data-library-empty>
        @if ($isEmpty)
            <x-library-empty-state :kind="$kind" :status="strtolower($isSingleList ? '' : $statuses[$page['status']])" />
        @else
            <template>
                <x-library-empty-state :kind="$kind" :status="strtolower($isSingleList ? '' : $statuses[$page['status']])" :is-local="$isLocal" />
            </template>
        @endif
    </div>
</div>
