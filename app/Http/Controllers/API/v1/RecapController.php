<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\RecapStatType;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Resources\RecapCardResource;
use App\Http\Resources\RecapItemResource;
use App\Http\Resources\RecapResource;
use App\Http\Resources\RecapStatResource;
use App\Models\Anime;
use App\Models\Game;
use App\Models\Genre;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Post;
use App\Models\PostBoard;
use App\Models\Provider;
use App\Models\Recap;
use App\Models\RecapStat;
use App\Models\Theme;
use App\Models\User;
use App\Support\ClientKinds;
use App\Support\RecapDeck;
use App\Support\RecapPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RecapController extends Controller
{
    /**
     * The last iOS app build that can't decode the taste age stat.
     *
     * @var int
     */
    const int LAST_BUILD_WITHOUT_TASTE_AGE = 1277;

    /**
     * Return an overview of recaps.
     *
     * @return JsonResponse
     */
    function index(): JsonResponse
    {
        $recaps = auth()->user()->recaps()
            ->selectRaw('MAX(id) as id, year, month')
            ->distinct()
            ->orderBy('year', 'desc')
            ->orderBy('month')
            ->groupBy(['year', 'month'])
            ->get();

        $hasCurrentMonth = $recaps->contains(function (Recap $recap) {
            return $recap->year === now()->year && $recap->month === now()->month;
        });

        if (!$hasCurrentMonth) {
            $recaps->push(Recap::make([
                'id' => 0,
                'year' => now()->year,
                'month' => now()->month,
            ]));
        }

        $recaps = $recaps->sortBy([
            ['year', 'desc'],
            ['month', 'asc'],
        ])->values();

        return JSONResult::success([
            'data' => RecapResource::collection($recaps)
        ]);
    }

    /**
     * Returns detailed Recap information.
     *
     * @param int|string $year
     *
     * @return JsonResponse
     */
    // MARK: - Remove after 1.11.0
    public function oldView(int|string $year): JsonResponse
    {
        if ($year == now()->year) {
            $month = now()->subMonth()->month;
        } else {
            $month = 0;
        }

        $recaps = auth()->user()->recaps()
            ->whereDisplayableType()
            ->with(['recapItems.model'])
            ->where('year', '=', $year)
            ->where('month', '=', $month)
            ->get();

        return JSONResult::success([
            'data' => RecapItemResource::collection($recaps)
        ]);
    }

    /**
     * Returns detailed Re:CAP information.
     *
     * @param int|string $year
     * @param int|string $month
     *
     * @return JsonResponse
     */
    public function view(int|string $year, int|string $month): JsonResponse
    {
        return $this->recapItemsOf(auth()->user(), (int) $year, (int) $month);
    }

    /**
     * Returns the Re:CAP a post links to.
     *
     * @param Post $post
     *
     * @return JsonResponse
     */
    public function postView(Post $post): JsonResponse
    {
        $postRecap = $post->recap()->firstOrFail();

        return $this->recapItemsOf($post->user, $postRecap->year, $postRecap->month);
    }

    /**
     * Returns the top titles of each month and of the year before a post's Re:CAP.
     *
     * @param Post $post
     *
     * @return JsonResponse
     */
    public function postHighlights(Post $post): JsonResponse
    {
        $postRecap = $post->recap()->firstOrFail();

        if ($postRecap->month !== 0) {
            return JSONResult::success(['data' => []]);
        }

        return $this->recapResponse($post->user, $post->user->recaps()
            ->whereIn('type', [Anime::class, Manga::class, Game::class, LiveAction::class])
            ->where(function (Builder $query) use ($postRecap) {
                $query->where(fn (Builder $query) => $query->where('year', '=', $postRecap->year)->whereBetween('month', [1, 12]))
                    ->orWhere(fn (Builder $query) => $query->where('year', '=', $postRecap->year - 1)->where('month', '=', 0));
            })
            ->orderBy('year')
            ->orderBy('month'), true);
    }

    /**
     * Returns the recaps of the user's period.
     *
     * @param User $user
     * @param int  $year
     * @param int  $month
     *
     * @return JsonResponse
     */
    private function recapItemsOf(User $user, int $year, int $month): JsonResponse
    {
        return $this->recapResponse($user, $user->recaps()
            ->where('year', '=', $year)
            ->where('month', '=', $month));
    }

    /**
     * Returns the user's recaps the way the signed in user may see them.
     *
     * @param User    $user
     * @param HasMany $recaps
     * @param bool    $onlyTopTitles
     *
     * @return JsonResponse
     */
    private function recapResponse(User $user, HasMany $recaps, bool $onlyTopTitles = false): JsonResponse
    {
        $isShared = !$user->is(auth()->user());
        $recaps = $recaps
            ->when(!ClientKinds::includesLiveAction(), fn ($query) => $query->where('type', '!=', LiveAction::class))
            ->with([
                'recapItems' => fn (HasMany $query) => $query->when($onlyTopTitles, fn ($query) => $query->where('position', '=', 1)),
                'recapItems.model' => function (MorphTo $morphTo) use ($isShared) {
                    $morphTo->when(!$isShared, fn ($query) => $query->withoutGlobalScopes())
                        ->constrain([
                            Anime::class => function (Builder $query) {
                                $query->with(['genres', 'mediaStat', 'media', 'translation', 'themes']);
                            },
                            Game::class => function (Builder $query) {
                                $query->with(['genres', 'mediaStat', 'media', 'translation', 'themes']);
                            },
                            Genre::class => function (Builder $query) {
                                $query->with(['media']);
                            },
                            LiveAction::class => function (Builder $query) {
                                $query->with(['genres', 'mediaStat', 'media', 'translation', 'themes']);
                            },
                            Manga::class => function (Builder $query) {
                                $query->with(['genres', 'mediaStat', 'media', 'translation', 'themes']);
                            },
                            Theme::class => function (Builder $query) {
                                $query->with(['media']);
                            },
                        ]);
                }
            ])
            ->get();

        if ($isShared) {
            RecapPeriod::withoutHiddenTitles($user, $recaps);
        }

        return JSONResult::success([
            'data' => RecapItemResource::collection($recaps)
        ]);
    }

    /**
     * Returns the Re:CAP stats of the given period.
     *
     * @param int|string $year
     * @param int|string $month
     *
     * @return JsonResponse
     */
    public function stats(int|string $year, int|string $month): JsonResponse
    {
        return $this->recapStatsOf(auth()->user(), (int) $year, (int) $month);
    }

    /**
     * Returns the stats of the Re:CAP a post links to.
     *
     * @param Post $post
     *
     * @return JsonResponse
     */
    public function postStats(Post $post): JsonResponse
    {
        $postRecap = $post->recap()->firstOrFail();

        return $this->recapStatsOf($post->user, $postRecap->year, $postRecap->month);
    }

    /**
     * Returns the stats of the user's period.
     *
     * @param User $user
     * @param int  $year
     * @param int  $month
     *
     * @return JsonResponse
     */
    private function recapStatsOf(User $user, int $year, int $month): JsonResponse
    {
        $userAgent = parse_user_agent(request()->userAgent());
        $hidesTasteAge = $userAgent['bundle'] === config('app.ios.bundle_id')
            && (int) $userAgent['build'] <= self::LAST_BUILD_WITHOUT_TASTE_AGE;

        $recapStats = RecapStat::where([
            ['user_id', '=', $user->id],
            ['year', '=', $year],
            ['month', '=', $month],
        ])
            ->when($hidesTasteAge, function (Builder $query) {
                $query->where('stat', '!=', RecapStatType::TasteAge);
            })
            ->with([
                'model' => function (MorphTo $morphTo) {
                    $morphTo->constrain([
                        Provider::class => function (Builder $query) {
                            $query->with(['media']);
                        },
                    ]);
                },
            ])
            ->orderBy('stat')
            ->get();

        if (!$user->is(auth()->user())) {
            $hiddenTitles = RecapPeriod::hiddenTitles($user);
            $recapStats = $recapStats->reject(fn (RecapStat $recapStat) => $hiddenTitles->has($recapStat->model_type . '-' . $recapStat->model_id));
        }

        return JSONResult::success([
            'data' => RecapStatResource::collection($recapStats)
        ]);
    }

    /**
     * Returns the Re:CAP cards of the given period.
     *
     * @param Request    $request
     * @param int|string $year
     * @param int|string $month
     *
     * @return JsonResponse
     */
    public function cards(Request $request, int|string $year, int|string $month): JsonResponse
    {
        $deck = new RecapDeck($request->user(), (int) $year, (int) $month);

        return JSONResult::success([
            'title' => $deck->title(),
            'summary' => $deck->summary(),
            'data' => RecapCardResource::collection($deck->cards(array_keys($deck->titles()))),
        ]);
    }

    /**
     * Returns the Re:CAP cards a post shows.
     *
     * @param Post $post
     *
     * @return JsonResponse
     */
    public function postCards(Post $post): JsonResponse
    {
        $postRecap = $post->recap()->firstOrFail();
        $deck = $postRecap->deck($post->user);

        return JSONResult::success([
            'title' => $deck->title(),
            'summary' => $deck->summary(),
            'data' => RecapCardResource::collection($deck->cards($postRecap->cards)),
        ]);
    }

    /**
     * Returns the tier list and grids made from the given period.
     *
     * @param Request    $request
     * @param int|string $year
     * @param int|string $month
     *
     * @return JsonResponse
     */
    public function boards(Request $request, int|string $year, int|string $month): JsonResponse
    {
        $boards = (new RecapDeck($request->user(), (int) $year, (int) $month))->boards();

        return JSONResult::success([
            'data' => array_map(fn (PostBoard $board) => $board->forResource(), array_values($boards)),
        ]);
    }
}
