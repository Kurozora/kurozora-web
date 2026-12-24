<?php

namespace App\Http\Controllers\Web;

use App\Enums\ThemeSlot;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetSearchIndexRequest;
use App\Http\Requests\UpdateUserAppThemeRequest;
use App\Http\Resources\UserAppThemeResource;
use App\Models\AppTheme;
use App\Models\UserAppTheme;
use App\Services\AchievementService;
use App\Support\SearchCriteria;
use App\Support\SearchIndex;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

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

        return view('profile.settings.theme-store', [
            ...$this->viewData($request),
            'slot' => $slot,
            'embed' => $libraryEmbed?->public_id,
            'embedThemeId' => $libraryEmbed?->themeIdentifier($slot),
        ]);
    }

    /**
     * The search criteria and the themes matching them.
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
            ->get();

        return [
            'criteria' => $criteria,
            'themes' => $themes,
        ];
    }

    /**
     * Saves a new personal custom theme for the signed-in user.
     *
     * @param UpdateUserAppThemeRequest $request
     *
     * @return JsonResponse
     */
    public function storeMine(UpdateUserAppThemeRequest $request): JsonResponse
    {
        $user = auth()->user();
        $userAppTheme = $user->customAppThemes()->create($request->validated());

        app(AchievementService::class)->evaluate($user);

        return response()->json([
            'data' => new UserAppThemeResource($userAppTheme),
        ]);
    }

    /**
     * Updates one of the signed-in user's personal custom themes.
     *
     * @param UpdateUserAppThemeRequest $request
     * @param UserAppTheme $userAppTheme
     *
     * @return JsonResponse
     * @throws ModelNotFoundException
     */
    public function updateMine(UpdateUserAppThemeRequest $request, UserAppTheme $userAppTheme): JsonResponse
    {
        $this->ensureOwnedByCurrentUser($userAppTheme);

        $userAppTheme->update($request->validated());

        return response()->json([
            'data' => new UserAppThemeResource($userAppTheme),
        ]);
    }

    /**
     * Deletes one of the signed-in user's personal custom themes.
     *
     * @param UserAppTheme $userAppTheme
     *
     * @return Response
     * @throws ModelNotFoundException
     */
    public function destroyMine(UserAppTheme $userAppTheme): Response
    {
        $this->ensureOwnedByCurrentUser($userAppTheme);

        $userAppTheme->delete();

        return response()->noContent();
    }

    /**
     * Guards a custom theme that belongs to someone else from being changed.
     *
     * @param UserAppTheme $userAppTheme
     *
     * @return void
     * @throws ModelNotFoundException
     */
    private function ensureOwnedByCurrentUser(UserAppTheme $userAppTheme): void
    {
        if ((int) $userAppTheme->user_id !== auth()->id()) {
            throw (new ModelNotFoundException)->setModel(UserAppTheme::class, [$userAppTheme->id]);
        }
    }
}
