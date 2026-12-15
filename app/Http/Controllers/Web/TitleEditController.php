<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Anime;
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
}
