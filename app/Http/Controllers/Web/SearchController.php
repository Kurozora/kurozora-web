<?php

namespace App\Http\Controllers\Web;

use App\Enums\SearchScope;
use App\Enums\SearchSource;
use App\Enums\SearchType;
use App\Enums\UserLibraryKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetSearchIndexRequest;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Post;
use App\Models\Song;
use App\Models\Studio;
use App\Models\User;
use App\Support\SearchCriteria;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class SearchController extends Controller
{
    /**
     * Show the search page.
     *
     * @param GetSearchIndexRequest $request
     *
     * @return Application|Factory|View
     */
    public function index(GetSearchIndexRequest $request): Application|Factory|View
    {
        $scope = $request->string('scope')->value() === SearchScope::Library
            ? SearchScope::Library
            : SearchScope::Kurozora;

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
            'entities' => $criteria->search === '' ? SearchSuggestionsController::suggestedEntities() : null,
            'criteria' => $criteria,
            'scope' => $scope,
            'guestLibraryKind' => $scope === SearchScope::Library && $request->user() === null
                ? UserLibraryKind::fromMorphClass($modelClass)
                : null,
            'results' => [
                'model' => $modelClass,
                'query' => $request->safe()->except('page'),
                'searchTypes' => $searchTypes,
                'scope' => $scope,
            ],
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
            SearchType::LiveAction => LiveAction::class,
            SearchType::Episodes => Episode::class,
            SearchType::Characters => Character::class,
            SearchType::People => Person::class,
            SearchType::Songs => Song::class,
            SearchType::Studios => Studio::class,
            SearchType::Users => User::class,
            SearchType::Posts => Post::class,
            default => Anime::class,
        };
    }
}
