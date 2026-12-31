<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Resources\PostResource;
use App\Models\Anime;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Support\TitlePolls;
use Illuminate\Http\JsonResponse;

class TitlePollController extends Controller
{
    /**
     * Returns the posts with a poll about the anime.
     *
     * @param Anime $anime
     *
     * @return JsonResponse
     */
    public function indexForAnime(Anime $anime): JsonResponse
    {
        return $this->index($anime);
    }

    /**
     * Returns the posts with a poll about the manga.
     *
     * @param Manga $manga
     *
     * @return JsonResponse
     */
    public function indexForManga(Manga $manga): JsonResponse
    {
        return $this->index($manga);
    }

    /**
     * Returns the posts with a poll about the game.
     *
     * @param Game $game
     *
     * @return JsonResponse
     */
    public function indexForGame(Game $game): JsonResponse
    {
        return $this->index($game);
    }

    /**
     * Returns the posts with a poll about the live action title.
     *
     * @param LiveAction $liveAction
     *
     * @return JsonResponse
     */
    public function indexForLiveAction(LiveAction $liveAction): JsonResponse
    {
        return $this->index($liveAction);
    }

    /**
     * Returns the posts with a poll about the title.
     *
     * @param Anime|Manga|Game|LiveAction $title
     *
     * @return JsonResponse
     */
    private function index(Anime|Manga|Game|LiveAction $title): JsonResponse
    {
        return JSONResult::success([
            'data' => PostResource::collection(TitlePolls::posts($title, auth()->user())),
            'next' => null,
        ]);
    }
}
