@foreach ($titles as $title)
    @php
        $status = $title->library->first()?->status;
        $rating = (float) $title->mediaRatings->first()?->rating;
    @endphp

    <button
        class="flex items-center gap-3 w-full pt-2 pb-2 border-b border-primary text-left disabled:opacity-40"
        type="button"
        role="checkbox"
        aria-checked="false"
        data-library-choice="{{ $title->slug }}"
    >
        <x-share-card.library-artwork :title="$title" />

        <span class="flex flex-col flex-1 min-w-0">
            <span class="font-semibold truncate" data-library-name>{{ $title->title }}</span>

            <span class="flex items-center gap-1 text-sm text-secondary">
                {{ $status === null ? '' : __(\App\Enums\UserLibraryStatus::getKindDescription($kind, $status)) }}

                @if ($rating > 0)
                    <span>·</span>
                    @svg('star_fill', 'fill-current', ['width' => 12])
                    <span>{{ $rating }}</span>
                @endif
            </span>
        </span>

        <span class="shrink-0 text-secondary" data-library-mark="empty">@svg('circle', 'fill-current', ['width' => 24])</span>
        <span class="shrink-0 text-tint" data-library-mark="picked">@svg('checkmark_circle_fill', 'fill-current', ['width' => 24])</span>
    </button>
@endforeach

@if ($titles->isEmpty() && $titles->currentPage() === 1)
    <p class="pt-8 text-center text-secondary">{{ __('Nothing matches the search.') }}</p>
@endif

@if ($titles->hasMorePages())
    <div style="height: 1px;" data-library-next-page="{{ $titles->currentPage() + 1 }}"></div>
@endif
