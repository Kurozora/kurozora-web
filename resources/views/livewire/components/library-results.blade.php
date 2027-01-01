@php
    use App\Enums\LibraryLayout;
    use App\Support\LibraryDisplay;

    $isLocal = $listing === 'guest-library';
    $isOwner = $this->display->isOwner;
    $rules = $this->display->columnRules();
@endphp

<div data-library-results>
    <div
        data-library-pages
        data-library-rules="{{ json_encode($rules, JSON_THROW_ON_ERROR) }}"
        data-library-type-names="{{ json_encode($this->typeNames, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) }}"
        @if ($this->isNarrowing) data-is-narrowed @endif
        @if (!$isSingleList) data-is-swipeable @endif
        wire:ignore
    >
        @foreach ($pages as $page)
            @php
                $isOpen = $page['status'] === $parameters['status'];
            @endphp

            <x-library.page
                :page="$page"
                :kind="$kind"
                :display="$isOpen ? $this->display : LibraryDisplay::fromValue($page['display'], $kind, $isOwner)"
                :statuses="$statuses"
                :counts="$this->statusCounts"
                :titles="$isOpen ? $this->firstTitles : []"
                :text="$this->columnText(...)"
                :is-open="$isOpen"
                :is-local="$isLocal"
                :has-types="$this->typeNames !== []"
                :type-summary="$isOpen ? $this->typeSummary : ''"
                :opened-status="$parameters['openedStatus']"
                :part="$isOpen ? $this->shownPart : 1"
            />
        @endforeach

        @foreach (LibraryLayout::getValues() as $layout)
            @php
                $templateDisplay = LibraryDisplay::fromValue((string) $layout, $kind, $isOwner);
            @endphp

            <template data-library-template="{{ $layout }}">
                @if ($layout === LibraryLayout::Table)
                    <x-library.table-row :model="$this->placeholder" :kind="$kind" :display="$templateDisplay" :text="fn () => ''" />
                @else
                    <x-library.item :model="$this->placeholder" :kind="$kind" :display="$templateDisplay" is-template />
                @endif
            </template>
        @endforeach

        <template data-library-columns-template>
            @if ($isSingleList)
                <x-library.section-columns :display="$this->display" />
            @else
                <x-library.table-header :display="$this->display" />
            @endif
        </template>

        @if ($this->matches !== null)
            <script type="application/json" data-library-matches>{!! json_encode($this->matches, JSON_THROW_ON_ERROR | JSON_HEX_TAG) !!}</script>
        @endif
    </div>

    @if ($this->shownPart < $this->partCount)
        <a class="sr-only" href="{{ request()->fullUrlWithQuery(['page' => $this->shownPart + 1]) }}" rel="next" tabindex="-1" aria-hidden="true"></a>
    @endif
</div>
