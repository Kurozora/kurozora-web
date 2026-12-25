<x-base-layout>
    <x-slot:title>
        {{ $volume->display_title }} | {!! $manga->title !!}
    </x-slot:title>

    <x-slot:description>
        {{ $volume->synopsis ?: __(':x of :y on :z, the largest, free online anime, manga, game & music database in the world.', ['x' => $volume->label, 'y' => $manga->title, 'z' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ $volume->display_title }} | {{ $manga->title }} — {{ config('app.name') }}" />
        <meta property="og:image" content="{{ $posterURL ?? asset('images/placeholders/anime_poster.webp') }}" />
        <link rel="canonical" href="{{ canonical_url(route('volumes.details', $volume)) }}">
    </x-slot:meta>

    <main>
        <div class="pb-6">
            <x-back-link
                :url="route('manga.volumes', $manga)"
                :label="__(':x Volumes', ['x' => $manga->title])"
                :title="$volume->display_title"
            >
                <x-slot:actions>
                    @can('contribute')
                        <x-simple-link class="text-sm" href="{{ route('volumes.edit', $volume) }}" wire:navigate>{{ __('Edit') }}</x-simple-link>
                    @endcan

                    @auth
                        <span x-data x-on:manga-reading-updated.window="if ($event.detail.id === {{ $manga->id }}) window.Livewire.navigate(window.location.href)">
                            <x-manga-read-button event="manga-volume-read" :id="$volume->id" :is-read="(bool) $volume->is_read" />
                        </span>
                    @endauth
                </x-slot:actions>
            </x-back-link>

            <section class="flex flex-nowrap gap-4 pt-4 pb-6 pl-4 pr-4 xl:safe-area-inset">
                <picture class="relative shrink-0 w-32 h-48 rounded-lg overflow-hidden bg-secondary">
                    <img class="w-full h-full object-cover @if (!$hasPoster) opacity-40 @endif" src="{{ $posterURL ?? asset('images/placeholders/anime_poster.webp') }}" alt="{{ $volume->display_title }}">

                    @if (!$hasPoster)
                        <div class="absolute inset-0 flex items-center justify-center">
                            <p class="text-4xl font-bold">{{ $volume->number_label }}</p>
                        </div>
                    @endif

                    <div class="absolute top-0 left-0 h-full w-full border border-solid border-black/20 rounded-lg"></div>
                </picture>

                <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm self-end">
                    <dt class="opacity-75">{{ __('Volume') }}</dt>
                    <dd>{{ $volume->label }}</dd>

                    <dt class="opacity-75">{{ __('Released') }}</dt>
                    <dd>{{ $volume->released_at?->toFormattedDateString() ?? '—' }}</dd>

                    <dt class="opacity-75">{{ __('Chapters') }}</dt>
                    <dd>{{ $chapterCount ?: '—' }}</dd>

                    @if ($volume->page_count)
                        <dt class="opacity-75">{{ __('Pages') }}</dt>
                        <dd>{{ $volume->page_count }}</dd>
                    @endif

                    @if ($volume->isbn)
                        <dt class="opacity-75">{{ __('ISBN') }}</dt>
                        <dd>{{ $volume->isbn }}</dd>
                    @endif
                </dl>
            </section>

            @if (!empty($volume->synopsis))
                <section class="pb-8 xl:safe-area-inset">
                    <x-section-nav class="flex flex-nowrap justify-between mb-5 pt-4">
                        <x-slot:title>
                            {{ __('Synopsis') }}
                        </x-slot:title>
                    </x-section-nav>

                    <x-truncated-text class="max-w-7xl ml-4 mr-4">
                        <x-slot:text>
                            {!! nl2br(e($volume->synopsis)) !!}
                        </x-slot:text>
                    </x-truncated-text>
                </section>
            @endif

            <livewire:manga.chapters :manga="$manga" :volume="$volume" />

            <nav class="flex justify-between gap-4 pt-6 pl-4 pr-4 text-sm xl:safe-area-inset">
                <div>
                    @if ($previousVolume)
                        <x-simple-link href="{{ route('volumes.details', $previousVolume) }}" wire:navigate>← {{ $previousVolume->label }}</x-simple-link>
                    @endif
                </div>

                <div>
                    @if ($nextVolume)
                        <x-simple-link href="{{ route('volumes.details', $nextVolume) }}" wire:navigate>{{ $nextVolume->label }} →</x-simple-link>
                    @endif
                </div>
            </nav>
        </div>
    </main>
</x-base-layout>
