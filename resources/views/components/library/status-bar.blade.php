@props(['statuses', 'status' => null])

<div
    class="absolute inset-0 rounded-full border border-primary bg-blur backdrop-blur-sm shadow-lg overflow-hidden pointer-events-auto"
    data-library-status-bar
    @if ($status === null) data-is-drop-only @endif
>
    <div class="flex h-full pl-1 pr-1 overflow-x-scroll no-scrollbar select-none" role="radiogroup" aria-label="{{ __('Status') }}" data-library-status-track data-segments>
        @foreach ($statuses as $value => $title)
            <button
                class="relative grow shrink-0 h-full pl-3 pr-3 font-semibold whitespace-nowrap text-secondary"
                type="button"
                role="radio"
                aria-checked="{{ $value === $status ? 'true' : 'false' }}"
                form="search-bar"
                value="{{ strtolower($title) }}"
                @if ($status !== null) data-search-choice="status" @endif
                data-library-status="{{ $value }}"
                data-library-drop="{{ $value }}"
            >
                <span class="absolute inset-x-0 rounded-full" style="top: 4px; bottom: 4px;" data-segment-pill></span>
                <span class="relative z-10 pointer-events-none">{{ __($title) }}</span>
            </button>
        @endforeach
    </div>

    @if ($status !== null)
        <script>
            (() => {
                const track = document.currentScript.previousElementSibling;
                const selected = track.querySelector('[aria-checked="true"]');

                track.scrollLeft = selected.offsetLeft - (track.clientWidth - selected.offsetWidth) / 2;
            })();
        </script>
    @endif
</div>
