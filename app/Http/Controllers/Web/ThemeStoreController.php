<?php

namespace App\Http\Controllers\Web;

use App\Enums\ThemeSlot;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetSearchIndexRequest;
use App\Models\AppTheme;
use App\Support\SearchCriteria;
use App\Support\SearchIndex;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class ThemeStoreController extends Controller
{
    /**
     * Show the theme store.
     *
     * @param GetSearchIndexRequest $request
     *
     * @return Application|Factory|View
     */
    public function index(GetSearchIndexRequest $request): Application|Factory|View
    {
        return view('theme-store.index', $this->viewData($request));
    }

    /**
     * Show the theme store in settings.
     *
     * @param GetSearchIndexRequest $request
     *
     * @return Application|Factory|View
     */
    public function settings(GetSearchIndexRequest $request): Application|Factory|View
    {
        $slot = $request->query('slot');
        $slot = ThemeSlot::hasValue($slot) ? $slot : null;

        $libraryEmbed = $request->filled('embed') && in_array($slot, [ThemeSlot::LIGHT, ThemeSlot::DARK], true)
            ? auth()->user()?->libraryEmbeds()->where('public_id', '=', $request->string('embed')->value())->first()
            : null;

        return view('profile.settings.theme', [
            ...$this->viewData($request),
            'slot' => $slot,
            'embed' => $libraryEmbed?->public_id,
            'embedThemeId' => $libraryEmbed?->themeIdentifier($slot),
        ]);
    }

    /**
     * The search criteria and the page of themes matching them.
     *
     * @param GetSearchIndexRequest $request
     *
     * @return array
     */
    private function viewData(GetSearchIndexRequest $request): array
    {
        $criteria = SearchCriteria::fromRequest(
            $request,
            filters: AppTheme::webSearchFilters(),
            orders: AppTheme::webSearchOrders(),
        );

        $themes = (new SearchIndex(AppTheme::class, $criteria))
            ->hydrate(function (Builder $query) {
                $query->with(['media' => function ($query) {
                    $query->orderBy('order_column');
                }]);
            })
            ->letter('name')
            ->paginate()
            ->withQueryString();

        return [
            'criteria' => $criteria,
            'themes' => $themes,
        ];
    }

    /**
     * Show the theme designer.
     *
     * @return Application|Factory|View
     */
    public function create(): Application|Factory|View
    {
        return view('theme-store.create');
    }
}
