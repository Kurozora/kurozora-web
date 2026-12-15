<?php

namespace App\Http\Controllers\Web;

use App\Enums\ChangeStatus;
use App\Enums\ContributionKind;
use App\Enums\ContributionStatus;
use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\Contribution;
use App\Models\Game;
use App\Models\Manga;
use App\Models\TitleDuplicate;
use App\Support\ContributionFormatter;
use App\Traits\Controller\ResolvesTitle;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class TitleHistoryController extends Controller
{
    use ResolvesTitle;

    /**
     * Show the history of a title.
     *
     * @param Request    $request
     * @param Anime|null $anime
     * @param Manga|null $manga
     * @param Game|null  $game
     *
     * @return Application|Factory|View
     */
    public function index(Request $request, ?Anime $anime = null, ?Manga $manga = null, ?Game $game = null): Application|Factory|View
    {
        $kind = $this->kind($request);
        $title = $this->title($request, $anime, $manga, $game)
            ->loadMissing(['media', 'translation']);

        $contributions = Contribution::where('model_type', '=', $title->getMorphClass())
            ->where('model_id', '=', $title->id)
            ->whereIn('status', [ContributionStatus::Applied, ContributionStatus::PartlyApplied])
            ->with([
                'user',
                'importRun',
                'fieldChanges' => function ($query) {
                    $query->where('status', '=', ChangeStatus::Applied);
                },
            ])
            ->orderByDesc('id')
            ->paginate(25);
        $contributions->getCollection()
            ->filter(fn (Contribution $contribution) => $contribution->kind->is(ContributionKind::Delete))
            ->load(TitleDuplicate::withKeepers());

        return view('title.history', $this->titleViewData($kind, $title) + [
            'contributions' => $contributions,
            'formatter' => new ContributionFormatter($contributions->getCollection()),
            'pageTitle' => __(':x History', ['x' => $title->title]),
        ]);
    }
}
