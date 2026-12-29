@props(['user', 'entries'])

@php
    $viewer = auth()->user();
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-col ml-4 mr-4 pt-1 pb-1 pl-4 pr-4 bg-secondary rounded-2xl']) }}>
    <div class="flex gap-2 justify-end pt-3 pb-3 text-sm text-secondary text-center" aria-hidden="true">
        @foreach ([[__('You'), $viewer], [$user->username, $user]] as [$name, $person])
            <div class="flex flex-col gap-1 items-center w-20 sm:w-40">
                <x-user.avatar class="w-8" :user="$person" />

                <span class="max-w-full leading-tight break-words">{{ $name }}</span>
            </div>
        @endforeach
    </div>

    @foreach ($entries as $entry)
        <div class="border-t border-primary"></div>

        <div class="relative flex gap-3 items-center min-w-0 pt-3 pb-3">
            <x-lockups.media-poster :model="$entry['title']" :kind="\App\Services\ProfileShowcaseService::kind($entry['title'])" :compact="true" />

            <p class="flex-1 min-w-0 font-semibold leading-tight">{{ $entry['title']->title }}</p>

            <dl class="flex shrink-0 gap-2">
                @foreach ([[__('You'), $entry['viewerRating']], [$user->username, $entry['rating']]] as [$name, $rating])
                    <div class="w-20 sm:w-40">
                        <dt class="sr-only">{{ $name }}</dt>
                        <dd class="flex gap-1 items-center justify-center font-bold">
                            {{ round($rating, 1) }}
                            @svg('star_fill', 'fill-current text-tint', ['width' => '14', 'aria-hidden' => 'true'])
                        </dd>
                    </div>
                @endforeach
            </dl>

            <x-catalog-link class="absolute top-0 left-0 w-full h-full" :model="$entry['title']" aria-label="{{ $entry['title']->title }}" />
        </div>
    @endforeach
</div>
