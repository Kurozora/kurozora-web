            {{-- Phrase Suggestions --}}
            @if (!empty($phraseSuggestions))
                <ul class="space-y-3 ml-4 mr-4 mb-4">
                    @foreach ($phraseSuggestions as $phraseSuggestion)
                        <li>
                            <a href="{{ route('search.index', ['q' => $phraseSuggestion]) }}" class="flex items-center gap-2 text-sm text-primary hover:text-tint transition ease-in-out duration-150" wire:navigate>
                                @svg('magnifyingglass', 'fill-current text-secondary shrink-0', ['width' => '14'])
                                <span>{{ $phraseSuggestion }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if (!empty($searchResults))
                @foreach ($searchResults as $searchResult)
                    <x-search-header>
                        <x-slot:title>
                            {{ $searchResult['title'] }}
                        </x-slot:title>

                        <x-slot:action>
                            <x-section-nav-link href="{{ route('search.index', ['q' => $searchQuery, 'type' => $searchResult['search_type']]) }}">{{ __('See All') }}</x-section-nav-link>
                        </x-slot:action>
                    </x-search-header>

                    <div class="mt-4">
                        @switch($searchResult['type'])
                            @case(\App\Models\Anime::TABLE_NAME)
                                <x-rows.small-lockup :safe-area-inset-enabled="false" :animes="$searchResult['results']" />
                            @break
                            @case(\App\Models\Manga::TABLE_NAME)
                                <x-rows.small-lockup :safe-area-inset-enabled="false" :mangas="$searchResult['results']" />
                            @break
                            @case(\App\Models\Game::TABLE_NAME)
                                <x-rows.small-lockup :safe-area-inset-enabled="false" :games="$searchResult['results']" />
                            @break
                            @case(\App\Models\LiveAction::TABLE_NAME)
                                <x-rows.small-lockup :safe-area-inset-enabled="false" :live-actions="$searchResult['results']" />
                            @break
                            @case(\App\Models\Episode::TABLE_NAME)
                                <x-rows.episode-lockup :safe-area-inset-enabled="false" :episodes="$searchResult['results']" />
                            @break
                            @case(\App\Models\Character::TABLE_NAME)
                                <x-rows.character-lockup :safe-area-inset-enabled="false" :characters="$searchResult['results']" />
                            @break
                            @case(\App\Models\Person::TABLE_NAME)
                                <x-rows.person-lockup :safe-area-inset-enabled="false" :people="$searchResult['results']" />
                            @break
                            @case(\App\Models\Studio::TABLE_NAME)
                                <x-rows.studio-lockup :safe-area-inset-enabled="false" :studios="$searchResult['results']" />
                            @break
                            @case(\App\Models\User::TABLE_NAME)
                                <x-rows.user-lockup :safe-area-inset-enabled="false" :users="$searchResult['results']" />
                            @break
                            @case(\App\Models\Song::TABLE_NAME)
                                <x-rows.music-lockup :safe-area-inset-enabled="false" :songs="$searchResult['results']" />
                            @break
                        @endswitch

                        <x-hr class="mt-4 mb-4 ml-4 mr-4" />
                    </div>
                @endforeach
            @endif

            @if (empty($searchResults))
                <p class="text-sm text-secondary text-center font-bold">{{ __('No search results found :(') }}</p>
            @endif
