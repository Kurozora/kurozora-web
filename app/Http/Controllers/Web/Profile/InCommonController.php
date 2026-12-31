<?php

namespace App\Http\Controllers\Web\Profile;

use App\Enums\InCommonSection;
use App\Enums\RatingComparison;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetInCommonIndexRequest;
use App\Models\Anime;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\User;
use App\Services\TasteMatchService;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InCommonController extends Controller
{
    /**
     * Show what the visitor has in common with a user.
     *
     * @param Request $request
     * @param User    $user
     *
     * @return Application|Factory|View
     */
    public function index(Request $request, User $user): Application|Factory|View
    {
        $tasteMatch = $this->tasteMatch($request, $user);

        return view('profile.in-common', [
            'user' => $user,
            'summary' => $tasteMatch->summary(),
            'sections' => $tasteMatch->hasMatch() ? $tasteMatch->sections() : collect(),
        ]);
    }

    /**
     * Show every title of a section.
     *
     * @param GetInCommonIndexRequest $request
     * @param User                    $user
     * @param string                  $section
     *
     * @return Application|Factory|View
     */
    public function show(GetInCommonIndexRequest $request, User $user, string $section): Application|Factory|View
    {
        $tasteMatch = $this->tasteMatch($request, $user);

        abort_unless($tasteMatch->hasMatch(), 404);

        $section = InCommonSection::fromSlug($section);
        $criteria = $tasteMatch->criteria($section, $request);

        return view('profile.in-common-section', [
            'user' => $user,
            'section' => $section,
            'sectionCounts' => $tasteMatch->sectionCounts(),
            'criteria' => $criteria,
            'comparison' => RatingComparison::fromSlug($request->validated('compare')),
            'comparisonCounts' => $tasteMatch->comparisonCounts($tasteMatch->search($section, $criteria)),
            'query' => $request->safe()->except('page'),
        ]);
    }

    /**
     * Send the visitor to a random title of a section.
     *
     * @param Request $request
     * @param User    $user
     * @param string  $section
     *
     * @return RedirectResponse
     */
    public function random(Request $request, User $user, string $section): RedirectResponse
    {
        $title = $this->tasteMatch($request, $user)
            ->random(InCommonSection::fromSlug($section));

        return match (true) {
            $title instanceof Anime => to_route('anime.details', $title),
            $title instanceof Manga => to_route('manga.details', $title),
            $title instanceof Game => to_route('games.details', $title),
            $title instanceof LiveAction => to_route('live-action.details', $title),
            default => back(),
        };
    }

    /**
     * Returns the comparison of the visitor with a user.
     *
     * @param Request $request
     * @param User    $user
     *
     * @return TasteMatchService
     */
    protected function tasteMatch(Request $request, User $user): TasteMatchService
    {
        $tasteMatch = TasteMatchService::between($user, $request->user());

        abort_unless($tasteMatch->isAvailable(), 404);

        return $tasteMatch;
    }
}
