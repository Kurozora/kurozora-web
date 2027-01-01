<?php

namespace App\Http\Controllers\Web;

use App\Enums\SearchScope;
use App\Enums\SearchSource;
use App\Enums\SearchType;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetSearchIndexRequest;
use App\Models\Manga;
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
        $modelClass = SearchType::modelClass($searchType);
        $libraryKind = SearchType::libraryKind($searchType);

        $criteria = SearchCriteria::fromRequest(
            $request,
            filters: $modelClass === Manga::class
                ? Manga::webSearchFilters($libraryKind)
                : $modelClass::webSearchFilters(),
            orders: $modelClass::webSearchOrders(),
            searchTypes: $searchTypes,
            defaultType: 'anime',
        );

        return view('search.index', [
            'entities' => $criteria->search === '' ? SearchSuggestionsController::suggestedEntities() : null,
            'criteria' => $criteria,
            'scope' => $scope,
            'guestLibraryKind' => $scope === SearchScope::Library && $request->user() === null
                ? $libraryKind
                : null,
            'results' => [
                'model' => $modelClass,
                'libraryKind' => $libraryKind,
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
}
