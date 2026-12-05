<x-base-layout>
    <x-slot:title>
        {!! $pageTitle !!}
    </x-slot:title>

    <x-slot:description>
        {{ $metaDescription }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ $pageTitle }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ $metaDescription }}" />
        <meta property="og:image" content="{{ $parent->getFirstMediaFullUrl(\App\Enums\MediaCollection::Poster()) ?? asset('images/static/placeholders/' . $ogImagePoster) }}" />
        <meta property="og:type" content="{{ $ogType }}" />
        @switch ($kind)
            @case (\App\Enums\UserLibraryKind::Anime)
                <meta property="video:duration" content="{{ $parent->duration }}" />
                <meta property="video:release_date" content="{{ $parent->started_at?->toIso8601String() }}" />
                @break
            @case (\App\Enums\UserLibraryKind::Manga)
                <meta property="book:release_date" content="{{ $parent->started_at?->toIso8601String() }}" />
                @foreach ($parent->tags() as $tag)
                    <meta property="book:tag" content="{{ $tag->name }}" />
                @endforeach
                @break
            @case (\App\Enums\UserLibraryKind::Game)
                <meta property="video:duration" content="{{ $parent->duration }}" />
                <meta property="video:release_date" content="{{ $parent->started_at?->toIso8601String() }}" />
                @break
        @endswitch
        <link rel="canonical" href="{{ $canonicalUrl }}">
    </x-slot:meta>

    <x-slot:appArgument>
        {{ $appArgumentSegment }}/{{ $parent->id }}/cast
    </x-slot:appArgument>

    <main>
        <div class="pb-6">
            <x-back-link
                :url="$parent->schemaUrl()"
                :label="$parent->title"
                :title="__(':x’s Cast', ['x' => $parent->title])"
            >
                @if ($castLanguages->count() > 1)
                    <x-slot:actions>
                        <x-dropdown align="right" width="48">
                            <x-slot:trigger>
                                <x-square-button title="{{ __('Language') }}">
                                    @svg('character_bubble', 'fill-current', ['width' => '18'])
                                    <p class="ml-2 mr-2">{{ $castLanguage->name }}</p>
                                </x-square-button>
                            </x-slot:trigger>

                            <x-slot:content>
                                @foreach ($castLanguages as $language)
                                    <a
                                        class="block w-full pl-4 pr-4 pt-2 pb-2 text-primary text-xs text-center font-semibold hover:bg-tertiary focus:bg-secondary {{ $language->is($castLanguage) ? 'text-tint' : '' }}"
                                        href="{{ request()->fullUrlWithQuery(['language' => $language->code, 'page' => null]) }}"
                                        wire:navigate
                                    >
                                        {{ $language->name }}
                                    </a>
                                @endforeach
                            </x-slot:content>
                        </x-dropdown>
                    </x-slot:actions>
                @endif
            </x-back-link>

            @if ($cast->count())
                <section class="xl:safe-area-inset" data-paginated="cast">
                    @switch ($kind)
                        @case (\App\Enums\UserLibraryKind::Manga)
                            <x-rows.character-lockup :manga-casts="$cast" :is-row="false" />
                            @break
                        @default
                            <div class="flex flex-wrap gap-4 justify-start pl-4 pr-4">
                                @foreach ($cast as $castEntry)
                                    <x-lockups.cast-lockup :cast="$castEntry" :isRow="false" />
                                @endforeach

                                <div class="w-[98%] sm:w-96 flex-grow"></div>
                                <div class="w-[98%] sm:w-96 flex-grow"></div>
                                <div class="w-[98%] sm:w-96 flex-grow"></div>
                                <div class="w-[98%] sm:w-96 flex-grow"></div>
                            </div>
                    @endswitch

                    <div class="mt-4 pl-4 pr-4">
                        {{ $cast->links() }}
                    </div>
                </section>
            @endif
        </div>
    </main>
</x-base-layout>
