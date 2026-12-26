<?php

namespace App\Http\Controllers\Web;

use App\Enums\SearchScope;
use App\Enums\SearchSource;
use App\Enums\SearchType;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetSearchIndexRequest;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Episode;
use App\Models\FeedMessage;
use App\Models\Game;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Song;
use App\Models\Studio;
use App\Models\User;
use App\Support\SearchCriteria;
use App\Support\TrendingHashtags;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class SearchController extends Controller
{
    /**
     * Show the search page.
     *
     * @param GetSearchIndexRequest $request
     *
     * @return Application|Factory|View|RedirectResponse
     */
    public function index(GetSearchIndexRequest $request): Application|Factory|View|RedirectResponse
    {
        $user = $request->user();
        $scope = $request->string('scope')->value() === SearchScope::Library
            ? SearchScope::Library
            : SearchScope::Kurozora;

        if ($scope === SearchScope::Library && $user === null) {
            return to_route('sign-in');
        }

        $searchTypes = SearchType::asWebSelectArray($scope);
        $searchType = SearchCriteria::fromRequest($request, searchTypes: $searchTypes, defaultType: 'anime')->typeValue
            ?? SearchType::Shows;
        $modelClass = $this->modelClass($searchType);

        $criteria = SearchCriteria::fromRequest(
            $request,
            filters: $modelClass::webSearchFilters(),
            orders: $modelClass::webSearchOrders(),
            searchTypes: $searchTypes,
            defaultType: 'anime',
        );

        return view('search.index', [
            'criteria' => $criteria,
            'scope' => $scope,
            'model' => $modelClass,
            'query' => $request->safe()->except('page'),
            'searchTypes' => $searchTypes,
            'suggestions' => $this->suggestions($searchType),
            'schema' => [
                '@type' => 'WebSite',
                'url' => config('app.url'),
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => [
                        '@type' => 'EntryPoint',
                        'urlTemplate' => route('search.index') . '?q={search_term_string}&src=' . SearchSource::Google,
                    ],
                    'query-input' => 'required name=search_term_string',
                ],
            ],
        ]);
    }

    /**
     * The searchable model of a search type.
     *
     * @param string $searchType
     *
     * @return string
     */
    protected function modelClass(string $searchType): string
    {
        return match ($searchType) {
            SearchType::Literatures => Manga::class,
            SearchType::Games => Game::class,
            SearchType::Episodes => Episode::class,
            SearchType::Characters => Character::class,
            SearchType::People => Person::class,
            SearchType::Songs => Song::class,
            SearchType::Studios => Studio::class,
            SearchType::Users => User::class,
            SearchType::Posts => FeedMessage::class,
            default => Anime::class,
        };
    }

    /**
     * The search suggestions of a search type.
     *
     * @param string $searchType
     *
     * @return array
     */
    protected function suggestions(string $searchType): array
    {
        return match ($searchType) {
            SearchType::Shows => [
                'One Piece',
                'Pokemon',
                'Re:Zero',
                'Death Note',
                'アキラ',
            ],
            SearchType::Literatures => [
                'Blame',
                'Summertime Render',
                'アキラ',
                'Arachnid',
                'Bartender',
            ],
            SearchType::Games => [
                'ワンピース オデッセイ',
                'Steins;Gate',
                'Danganronpa',
                'Pokémon Shining Pearl',
                'Lost in Memories',
            ],
            SearchType::Episodes => [
                'Zombie',
                'Red Hat',
                'Witch',
                'Subaru',
                'Cream Puff',
            ],
            SearchType::Characters => [
                'Kirito',
                'Subaru',
                'Issei',
                'Koro-sensei',
                'Izuku Midoriya',
            ],
            SearchType::People => [
                'Reki Kwahara',
                'Gosho Aoyama',
                'Mayumi Tanaka',
                '長月',
                'Hayao Miyazaki',
            ],
            SearchType::Songs => [
                'We are',
                'Strike It Out',
                'The Rumbling',
                'Wo Ai Ni',
                '爆走夢歌',
            ],
            SearchType::Studios => [
                'White Fox',
                'Rooster Teeth',
                'NTT Plala',
                'OLM',
                'Fuji TV',
            ],
            SearchType::Users => [
                'Kirito',
                'Usopp',
                'Kuro-chan',
                'Fejrix',
            ],
            SearchType::Posts => array_map(
                fn (array $hashtag) => '#' . $hashtag['name'],
                TrendingHashtags::get()
            ) ?: [
                'One Piece',
                'Anime',
                'Manga',
                'Kurozora',
            ],
            default => [],
        };
    }
}
