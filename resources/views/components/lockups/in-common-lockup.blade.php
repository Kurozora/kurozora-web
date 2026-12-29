@props(['user', 'entry', 'isNew' => false])

@php
    $title = $entry['title'];
    $kind = \App\Services\ProfileShowcaseService::kind($title);
    $opinions = [[$user->username, $user, $entry['rating'], $entry['status'], $entry['isFavorited']]];

    if (!$isNew) {
        array_unshift($opinions, [__('You'), auth()->user(), $entry['viewerRating'], $entry['viewerStatus'], $entry['isViewerFavorited']]);
    }

    $gap = $entry['rating'] === null || $entry['viewerRating'] === null ? null : round($entry['viewerRating'] - $entry['rating'], 1);
    $note = match (true) {
        $gap === null => null,
        $gap === 0.0 => __('You agree'),
        $gap > 0 => __('You rated it :x higher', ['x' => $gap]),
        default => __(':x rated it :y higher', ['x' => $user->username, 'y' => abs($gap)]),
    };
@endphp

<div {{ $attributes->merge(['class' => 'relative flex gap-3']) }} style="flex: 1 1 40%; min-width: min(100%, 22rem);">
    <x-lockups.media-poster :model="$title" :kind="$kind" />

    <x-catalog-link class="absolute top-0 left-0 w-full h-full" :model="$title" aria-label="{{ $title->title }}" />

    <div class="flex flex-col flex-1 gap-1 items-start min-w-0">
        <p class="font-semibold leading-tight">{{ $title->title }}</p>

        <p class="text-sm text-secondary line-clamp-1">{{ $title->genres->take(2)->pluck('name')->join(', ') }}</p>

        <dl class="flex flex-col gap-2 mt-2">
            @foreach ($opinions as [$name, $person, $rating, $status, $isFavorited])
                <div class="flex gap-2 items-center">
                    <dt>
                        <span class="sr-only">{{ $name }}</span>
                        <x-user.avatar class="w-6" :user="$person" aria-hidden="true" />
                    </dt>
                    <dd class="flex gap-2 items-center">
                        <span class="flex gap-1 items-center font-bold" style="width: 2.75rem;">
                            @if ($rating === null)
                                <span class="text-secondary" aria-label="{{ __('Not rated') }}">&ndash;</span>
                            @else
                                {{ round($rating, 1) }}
                                @svg('star_fill', 'fill-current text-tint', ['width' => '14', 'aria-hidden' => 'true'])
                            @endif
                        </span>

                        @if ($status !== null)
                            <span class="text-sm text-secondary whitespace-nowrap">{{ __(\App\Enums\UserLibraryStatus::getKindDescription($kind, $status)) }}</span>
                        @endif

                        @if ($isFavorited)
                            <span class="text-red-500" title="{{ __('Favorited') }}">
                                @svg('heart_fill', 'fill-current', ['width' => '14'])
                            </span>
                        @endif
                    </dd>
                </div>
            @endforeach
        </dl>

        @if ($note)
            <p class="mt-1 text-sm font-semibold text-tint">{{ $note }}</p>
        @endif

        @if ($isNew)
            <div class="mt-auto">
                <x-library-button :model="$title" />
            </div>
        @endif
    </div>
</div>
