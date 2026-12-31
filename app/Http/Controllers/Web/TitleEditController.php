<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Services\ContributionService;
use App\Services\TitleMergeService;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class TitleEditController extends Controller
{
    /**
     * Show the form for editing an anime.
     *
     * @param Anime               $anime
     * @param ContributionService $contributionService
     * @param TitleMergeService   $titleMergeService
     *
     * @return Application|Factory|View
     */
    public function edit(Anime $anime, ContributionService $contributionService, TitleMergeService $titleMergeService): Application|Factory|View
    {
        return view('anime.edit', [
            'anime' => $anime,
            'isRemovalPending' => auth()->user()->can('administer')
                && ($contributionService->pendingDelete($anime) !== null || $titleMergeService->pendingMerge($anime) !== null),
        ]);
    }

    /**
     * Show the form for editing a manga.
     *
     * @param Manga               $manga
     * @param ContributionService $contributionService
     * @param TitleMergeService   $titleMergeService
     *
     * @return Application|Factory|View
     */
    public function manga(Manga $manga, ContributionService $contributionService, TitleMergeService $titleMergeService): Application|Factory|View
    {
        return view('manga.edit', [
            'manga' => $manga,
            'isRemovalPending' => auth()->user()->can('administer')
                && ($contributionService->pendingDelete($manga) !== null || $titleMergeService->pendingMerge($manga) !== null),
        ]);
    }

    /**
     * Show the form for editing a game.
     *
     * @param Game                $game
     * @param ContributionService $contributionService
     * @param TitleMergeService   $titleMergeService
     *
     * @return Application|Factory|View
     */
    public function game(Game $game, ContributionService $contributionService, TitleMergeService $titleMergeService): Application|Factory|View
    {
        return view('game.edit', [
            'game' => $game,
            'isRemovalPending' => auth()->user()->can('administer')
                && ($contributionService->pendingDelete($game) !== null || $titleMergeService->pendingMerge($game) !== null),
        ]);
    }

    /**
     * Show the form for editing a live action.
     *
     * @param LiveAction          $liveAction
     * @param ContributionService $contributionService
     * @param TitleMergeService   $titleMergeService
     *
     * @return Application|Factory|View
     */
    public function liveAction(LiveAction $liveAction, ContributionService $contributionService, TitleMergeService $titleMergeService): Application|Factory|View
    {
        return view('live-action.edit', [
            'liveAction' => $liveAction,
            'isRemovalPending' => auth()->user()->can('administer')
                && ($contributionService->pendingDelete($liveAction) !== null || $titleMergeService->pendingMerge($liveAction) !== null),
        ]);
    }
}
