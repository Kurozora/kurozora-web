<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetPaginatedRequest;
use App\Http\Resources\MediaRelatedResource;
use App\Models\Anime;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\MediaRelation;
use Illuminate\Http\JsonResponse;

class RelatedLiveActionController extends Controller
{
    /**
     * Returns the live action related to an anime.
     *
     * @param GetPaginatedRequest $request
     * @param Anime               $anime
     *
     * @return JsonResponse
     */
    public function indexForAnime(GetPaginatedRequest $request, Anime $anime): JsonResponse
    {
        return $this->index($request, $anime);
    }

    /**
     * Returns the live action related to a manga.
     *
     * @param GetPaginatedRequest $request
     * @param Manga               $manga
     *
     * @return JsonResponse
     */
    public function indexForManga(GetPaginatedRequest $request, Manga $manga): JsonResponse
    {
        return $this->index($request, $manga);
    }

    /**
     * Returns the live action related to a game.
     *
     * @param GetPaginatedRequest $request
     * @param Game                $game
     *
     * @return JsonResponse
     */
    public function indexForGame(GetPaginatedRequest $request, Game $game): JsonResponse
    {
        return $this->index($request, $game);
    }

    /**
     * Returns the live action related to a live action.
     *
     * @param GetPaginatedRequest $request
     * @param LiveAction          $liveAction
     *
     * @return JsonResponse
     */
    public function indexForLiveAction(GetPaginatedRequest $request, LiveAction $liveAction): JsonResponse
    {
        return $this->index($request, $liveAction);
    }

    /**
     * Returns the live action related to a title.
     *
     * @param GetPaginatedRequest         $request
     * @param Anime|Manga|Game|LiveAction $title
     *
     * @return JsonResponse
     */
    private function index(GetPaginatedRequest $request, Anime|Manga|Game|LiveAction $title): JsonResponse
    {
        $data = $request->validated();
        $relatedLiveActions = $title->liveActionRelations()
            ->with(['related' => function ($query) use ($title) {
                $title->viewableViaParent($query)
                    ->withResourceRelations(auth()->user());
            }])
            ->orderBy(MediaRelation::TABLE_NAME . '.id')
            ->cursorPaginate($data['limit'] ?? 25);
        $nextPageURL = str_replace($request->root(), '', $relatedLiveActions->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => MediaRelatedResource::collection($relatedLiveActions),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }
}
