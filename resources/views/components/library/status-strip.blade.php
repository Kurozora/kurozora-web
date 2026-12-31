@props(['kind', 'statuses', 'counts'])

@php
    use App\Enums\UserLibraryStatus;

    $shown = array_find_key($counts, fn (int $count) => $count > 0) ?? array_key_first($statuses);
@endphp

<div data-library-strip wire:ignore>
    <div
        class="absolute top-0"
        style="right: 4px; width: 28px; touch-action: none;"
        role="slider"
        tabindex="0"
        aria-label="{{ __('Status') }}"
        aria-orientation="vertical"
        aria-valuemin="1"
        aria-valuemax="{{ count($statuses) }}"
        aria-valuenow="{{ array_search($shown, array_keys($statuses), true) + 1 }}"
        aria-valuetext="{{ __($statuses[$shown]) }}"
        data-library-strip-track
    >
        @foreach ($statuses as $status => $title)
            <span
                class="flex items-center justify-center pointer-events-none"
                style="height: 28px;"
                data-library-strip-status="{{ $status }}"
                data-title="{{ __($title) }}"
                @if ($counts[$status] === 0) data-is-empty @endif
            >@svg(UserLibraryStatus::symbol($kind, $status), 'fill-current', ['width' => 13, 'height' => 13])</span>
        @endforeach

        <span
            class="absolute font-semibold whitespace-nowrap rounded-full bg-blur backdrop-blur-sm border border-primary pointer-events-none"
            style="right: 40px; padding: 8px 16px;"
            aria-hidden="true"
            data-library-strip-bubble
        ></span>
    </div>
</div>
