@props(['title', 'count', 'display' => null])

<div class="sticky z-20 select-none" data-library-header>
    <h2 data-library-section-title>
        <button class="flex items-center w-full text-left" style="gap: 8px; padding: 10px 38px 10px 20px;" type="button" aria-expanded="true" data-library-fold>
            <span class="shrink-0 text-secondary" data-library-chevron>@svg('chevron_forward', 'fill-current', ['width' => 13, 'height' => 13])</span>
            <span class="grow min-w-0 font-semibold leading-tight break-words">{{ $title }}</span>
            <span
                class="shrink-0 text-sm text-secondary"
                data-one-label="{{ __(':x Item', ['x' => '__count__']) }}"
                data-many-label="{{ __(':x Items', ['x' => '__count__']) }}"
                data-library-section-count
            >{{ __($count === 1 ? ':x Item' : ':x Items', ['x' => number_format($count)]) }}</span>
        </button>
    </h2>

    @if ($display)
        <div style="padding-left: 10px; padding-right: 38px;" data-library-section-columns>
            <x-library.table-header :display="$display" :is-pinned="false" />
        </div>
    @endif
</div>
