<?php

namespace App\Http\Controllers\Web\Profile;

use App\Enums\LibraryViewMode;
use App\Enums\UserLibraryKind;
use App\Enums\UserLibraryStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetLibraryTitlesRequest;
use App\Http\Requests\GetSearchIndexRequest;
use App\Models\User;
use App\Models\UserLibrary;
use App\Services\LibraryCopyService;
use App\Services\UserListRandomService;
use App\Support\LibraryDisplay;
use App\Support\LibraryPlace;
use App\Support\OrderOptions;
use App\Support\SearchCriteria;
use App\Traits\Controller\ResolvesKind;
use Carbon\Carbon;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LibraryController extends Controller
{
    use ResolvesKind;

    /**
     * Sends the user to their library of a kind, or shows guests the library their browser keeps.
     *
     * @param GetSearchIndexRequest $request
     * @param int                   $kind
     * @param User|null             $user
     *
     * @return Application|Factory|View|RedirectResponse
     */
    public function index(GetSearchIndexRequest $request, int $kind, ?User $user): Application|Factory|View|RedirectResponse
    {
        $user = $user->id ? $user : auth()->user();

        if (empty($user)) {
            redirect()->setIntendedUrl(url()->current());

            return $this->library($request, null, $kind);
        }

        $data = $request->only('status') + ['user' => $user];

        return match ($kind) {
            UserLibraryKind::Anime => to_route('profile.anime.library', $data),
            UserLibraryKind::Manga => to_route('profile.manga.library', $data),
            UserLibraryKind::Novel => to_route('profile.novels.library', $data),
            UserLibraryKind::Game => to_route('profile.games.library', $data),
            UserLibraryKind::LiveAction => to_route('profile.live-action.library', $data),

        };
    }

    /**
     * Sends the user to the library they looked at last.
     *
     * @param Request $request
     *
     * @return RedirectResponse
     */
    public function latest(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $kind = LibraryPlace::fromRequest($request)->kind;

        if ($user === null) {
            $data = $request->except('user');

            return match ($kind) {
                UserLibraryKind::Manga => to_route('mangalist', $data),
            UserLibraryKind::Novel => to_route('novellist', $data),
                UserLibraryKind::Game => to_route('gamelist', $data),
                UserLibraryKind::LiveAction => to_route('liveactionlist', $data),
                default => to_route('animelist', $data),
            };
        }

        $data = ['user' => $user] + $request->query();

        return match ($kind) {
            UserLibraryKind::Manga => to_route('profile.manga.library', $data),
            UserLibraryKind::Novel => to_route('profile.novels.library', $data),
            UserLibraryKind::Game => to_route('profile.games.library', $data),
            UserLibraryKind::LiveAction => to_route('profile.live-action.library', $data),

            default => to_route('profile.anime.library', $data),
        };
    }

    /**
     * Show a user's library of a kind.
     *
     * @param GetSearchIndexRequest $request
     * @param User                  $user
     * @param int                   $kind
     *
     * @return Application|Factory|View
     */
    public function show(GetSearchIndexRequest $request, User $user, int $kind): Application|Factory|View
    {
        return $this->library($request, $user, $kind);
    }

    /**
     * The library page of a user or a guest.
     *
     * @param GetSearchIndexRequest $request
     * @param User|null             $user
     * @param int                   $kind
     *
     * @return Application|Factory|View
     */
    protected function library(GetSearchIndexRequest $request, ?User $user, int $kind): Application|Factory|View
    {
        $modelClass = $this->modelClass($kind);
        $status = $this->status($request, $kind);
        $statusSlug = strtolower($this->statusDescription($kind, $status->value));
        $viewMode = $this->viewMode($request, $user, $kind);
        $listStatus = $viewMode->is(LibraryViewMode::SingleList) ? null : $status->value;

        $filters = $modelClass::webSearchFilters();
        unset($filters['library_status']);

        $defaultOrder = auth()->id() === $user?->id && !$request->has('order')
            ? $this->defaultOrder($request, $kind, $listStatus)
            : null;

        if ($defaultOrder) {
            $request->merge(['order' => $defaultOrder]);
        }

        $searchTypes = $this->mediaTypes($kind);

        $criteria = SearchCriteria::fromRequest(
            $request,
            filters: $filters,
            orders: $user ? OrderOptions::library($modelClass) : $modelClass::webSearchOrders(),
            searchTypes: $searchTypes,
        );

        $query = $request->safe()->except('page');

        if ($defaultOrder) {
            $query['order'] = $defaultOrder;
        }

        if ($listStatus === null) {
            unset($query['perPage']);
            $query['order'] = $criteria->isOrdering() ? $query['order'] : ['updated_at' => 'desc'];
        }

        $listName = $listStatus === null ? 'library' : $statusSlug . ' library';
        $copy = match ($kind) {
            UserLibraryKind::Anime => [
                'title' => __('Anime Library'),
                'randomUrl' => $user ? route('profile.anime.library.random', $user) : route('anime.details', '__key__', false),
                'randomLabel' => 'random anime from ' . $listName,
                'canonicalUrl' => $user ? route('profile.anime.library', $user) : route('animelist'),
            ],
            UserLibraryKind::Manga => [
                'title' => __('Manga Library'),
                'randomUrl' => $user ? route('profile.manga.library.random', $user) : route('manga.details', '__key__', false),
                'randomLabel' => 'random manga from ' . $listName,
                'canonicalUrl' => $user ? route('profile.manga.library', $user) : route('mangalist'),
            ],
            UserLibraryKind::Novel => [
                'title' => __('Novel Library'),
                'randomUrl' => $user ? route('profile.novels.library.random', $user) : route('novels.details', '__key__', false),
                'randomLabel' => 'random novel from ' . $listName,
                'canonicalUrl' => $user ? route('profile.novels.library', $user) : route('novellist'),
            ],
            UserLibraryKind::Game => [
                'title' => __('Game Library'),
                'randomUrl' => $user ? route('profile.games.library.random', $user) : route('games.details', '__key__', false),
                'randomLabel' => 'random game from ' . $listName,
                'canonicalUrl' => $user ? route('profile.games.library', $user) : route('gamelist'),
            ],
            UserLibraryKind::LiveAction => [
                'title' => __('Live Action Library'),
                'randomUrl' => $user ? route('profile.live-action.library.random', $user) : route('live-action.details', '__key__', false),
                'randomLabel' => 'random live action from ' . $listName,
                'canonicalUrl' => $user ? route('profile.live-action.library', $user) : route('liveactionlist'),
            ],
        };

        if ($user) {
            $copy['title'] = __(':x’s :y', ['x' => $user->username, 'y' => $copy['title']]);
        }

        $isOwner = $user !== null && auth()->id() === $user->id;
        $displayValue = $user !== null
            ? LibraryDisplay::storedValue($request, $kind, $listStatus, $isOwner)
            : '';
        $total = $user ? $this->total($user, $kind, $listStatus, $isOwner) : null;
        $openedPage = $listStatus === null || $criteria->isNarrowing() || $request->filled('page')
            ? 1
            : LibraryPlace::fromRequest($request)->page($listStatus);

        if ($total !== null) {
            $openedPage = min($openedPage, max(1, (int) ceil($total / $criteria->perPage)));
        }

        if ($user !== null && $listStatus !== null) {
            $copy['randomUrl'] .= '?status=' . $statusSlug;
        }

        return view('profile.library.index', $copy + [
            'display' => LibraryDisplay::fromValue($displayValue, $kind, $isOwner),
            'displayValue' => $displayValue,
            'viewMode' => $viewMode,
            'titlesUrl' => $listStatus === null ? $this->titlesURL($user, $kind) : null,
            'kindURLs' => $this->kindURLs($request, $user, $listStatus),
            'kind' => $kind,
            'user' => $user,
            'total' => $total,
            'criteria' => $criteria,
            'results' => [
                'model' => $modelClass,
                'query' => $query,
                'searchTypes' => $searchTypes,
                'emptyState' => ['libraryKind' => $kind, 'libraryStatus' => $statusSlug],
                'listing' => $user ? 'library' : 'guest-library',
                'openedPage' => $openedPage,
            ],
            'statusValue' => $status->value,
            'listStatus' => $listStatus,
            'openedStatus' => $listStatus === null && $request->filled('status') ? $status->value : null,
            'status' => $statusSlug,
            'statuses' => UserLibraryStatus::titles($kind),
        ]);
    }

    /**
     * The titles in a user's library of a kind, in parts.
     *
     * @param GetLibraryTitlesRequest $request
     * @param User                    $user
     * @param int                     $kind
     *
     * @return JsonResponse
     */
    public function titles(GetLibraryTitlesRequest $request, User $user, int $kind): JsonResponse
    {
        $copy = new LibraryCopyService($user, auth()->user(), $kind);
        $since = $request->validated('since');

        return response()->json(
            $copy->part($request->integer('part', 1), $since === null ? null : Carbon::createFromTimestamp($since)),
            headers: ['Cache-Control' => 'no-store, private'],
            options: JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );
    }

    /**
     * The address of the titles in a user's library of a kind.
     *
     * @param User $user
     * @param int  $kind
     *
     * @return string
     */
    protected function titlesURL(User $user, int $kind): string
    {
        return match ($kind) {
            UserLibraryKind::Anime => route('profile.anime.library.titles', $user, false),
            UserLibraryKind::Manga => route('profile.manga.library.titles', $user, false),
            UserLibraryKind::Novel => route('profile.novels.library.titles', $user, false),
            UserLibraryKind::Game => route('profile.games.library.titles', $user, false),
            UserLibraryKind::LiveAction => route('profile.live-action.library.titles', $user, false),
        };
    }

    /**
     * The number of titles a user keeps in a status, or in the whole library.
     *
     * @param User     $user
     * @param int      $kind
     * @param int|null $status
     * @param bool     $isOwner
     *
     * @return int
     */
    protected function total(User $user, int $kind, ?int $status, bool $isOwner): int
    {
        return UserLibraryKind::constrain($user->whereTracked($this->modelClass($kind)), $kind)
            ->withoutIgnoreList()
            ->when($status !== null, function ($query) use ($status) {
                $query->where(UserLibrary::TABLE_NAME . '.status', '=', $status);
            })
            ->when(!$isOwner, function ($query) {
                $query->where(UserLibrary::TABLE_NAME . '.is_hidden', '=', false);
            })
            ->count();
    }

    /**
     * How the browser shows a user's library of a kind.
     *
     * @param Request   $request
     * @param User|null $user
     * @param int       $kind
     *
     * @return LibraryViewMode
     */
    protected function viewMode(Request $request, ?User $user, int $kind): LibraryViewMode
    {
        return $user === null
            ? LibraryViewMode::Pages()
            : LibraryDisplay::viewMode($request, $kind);
    }

    /**
     * The address of each library kind, in the same status when both show one status at a time.
     *
     * @param Request   $request
     * @param User|null $user
     * @param int|null  $status
     *
     * @return array
     */
    protected function kindURLs(Request $request, ?User $user, ?int $status): array
    {
        $parameters = fn (int $kind) => array_filter([
            'user' => $user,
            'status' => $status !== null && $this->viewMode($request, $user, $kind)->is(LibraryViewMode::Pages)
                ? strtolower($this->statusDescription($kind, $status))
                : null,
        ]);

        return [
            UserLibraryKind::Anime => $user
                ? route('profile.anime.library', $parameters(UserLibraryKind::Anime))
                : route('animelist', $parameters(UserLibraryKind::Anime)),
            UserLibraryKind::Manga => $user
                ? route('profile.manga.library', $parameters(UserLibraryKind::Manga))
                : route('mangalist', $parameters(UserLibraryKind::Manga)),
            UserLibraryKind::Novel => $user
                ? route('profile.novels.library', $parameters(UserLibraryKind::Novel))
                : route('novellist', $parameters(UserLibraryKind::Novel)),
            UserLibraryKind::Game => $user
                ? route('profile.games.library', $parameters(UserLibraryKind::Game))
                : route('gamelist', $parameters(UserLibraryKind::Game)),
            UserLibraryKind::LiveAction => $user
                ? route('profile.live-action.library', $parameters(UserLibraryKind::LiveAction))
                : route('liveactionlist', $parameters(UserLibraryKind::LiveAction)),
        ];
    }

    /**
     * Send the visitor to a random title in a user's library list, or in the whole library.
     *
     * @param Request $request
     * @param User    $user
     * @param int     $kind
     *
     * @return RedirectResponse
     */
    public function random(Request $request, User $user, int $kind): RedirectResponse
    {
        $status = $request->filled('status') ? $this->status($request, $kind)->value : null;

        $item = app(UserListRandomService::class)->library($user, $kind, $status);

        if ($item === null) {
            return back();
        }

        return match ($kind) {
            UserLibraryKind::Anime => to_route('anime.details', $item),
            UserLibraryKind::Manga => to_route('manga.details', $item),
            UserLibraryKind::Novel => to_route('novels.details', $item),
            UserLibraryKind::Game => to_route('games.details', $item),
            UserLibraryKind::LiveAction => to_route('live-action.details', $item),
        };
    }

    /**
     * The library status the request names, or the one the browser showed last in that library.
     *
     * @param Request $request
     * @param int     $kind
     *
     * @return UserLibraryStatus
     */
    protected function status(Request $request, int $kind): UserLibraryStatus
    {
        return UserLibraryStatus::fromSlug($request->string('status')->value())
            ?? LibraryPlace::fromRequest($request)->status($kind);
    }

    /**
     * The sort order the browser keeps as the default for a library list.
     *
     * @param Request  $request
     * @param int      $kind
     * @param int|null $status
     *
     * @return array|null
     */
    protected function defaultOrder(Request $request, int $kind, ?int $status): ?array
    {
        $defaultOrders = json_decode($request->cookie('library_sort') ?? '', true);
        $defaultOrder = is_array($defaultOrders)
            ? ($defaultOrders[$kind][$status ?? LibraryDisplay::SINGLE_LIST] ?? null)
            : null;

        if (!is_string($defaultOrder) || !str_contains($defaultOrder, ':')) {
            return null;
        }

        [$field, $direction] = explode(':', $defaultOrder, 2);

        return [$field => $direction];
    }

    /**
     * The description of a library status for a kind.
     *
     * @param int $kind
     * @param int $status
     *
     * @return string
     */
    protected function statusDescription(int $kind, int $status): string
    {
        return match ($kind) {
            UserLibraryKind::Anime, UserLibraryKind::LiveAction => UserLibraryStatus::getAnimeDescription($status),
            UserLibraryKind::Manga, UserLibraryKind::Novel => UserLibraryStatus::getMangaDescription($status),
            UserLibraryKind::Game => UserLibraryStatus::getGameDescription($status),
        };
    }
}
