<?php

namespace App\Http\Controllers\Web;

use App\Enums\ChangeStatus;
use App\Enums\ContributionKind;
use App\Enums\ContributionStatus;
use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Contribution;
use App\Models\Episode;
use App\Models\Game;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Season;
use App\Models\TitleDuplicate;
use App\Support\ContributionFormatter;
use App\Traits\Controller\ResolvesTitle;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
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
        $title = $this->title($request, $anime, $manga, $game)
            ->loadMissing(['media', 'translation']);

        return $this->history($title, $title->schemaUrl(), $title->title);
    }

    /**
     * Show the history of a season.
     *
     * @param Season $season
     *
     * @return Application|Factory|View
     */
    public function season(Season $season): Application|Factory|View
    {
        $season->loadMissing('translation');

        return $this->history($season, route('seasons.episodes', $season), $season->title);
    }

    /**
     * Show the history of an episode.
     *
     * @param Episode $episode
     *
     * @return Application|Factory|View
     */
    public function episode(Episode $episode): Application|Factory|View
    {
        $episode->loadMissing('translation');

        return $this->history($episode, route('episodes.details', $episode), $episode->title);
    }

    /**
     * Show the history of a person.
     *
     * @param Person $person
     *
     * @return Application|Factory|View
     */
    public function person(Person $person): Application|Factory|View
    {
        return $this->history($person, route('people.details', $person), $person->full_name);
    }

    /**
     * Show the history of a character.
     *
     * @param Character $character
     *
     * @return Application|Factory|View
     */
    public function character(Character $character): Application|Factory|View
    {
        $character->loadMissing('translation');

        return $this->history($character, route('characters.details', $character), $character->name);
    }

    /**
     * Show the applied contributions of an entry, newest first.
     *
     * @param Model  $entry
     * @param string $backURL
     * @param string $backLabel
     *
     * @return Application|Factory|View
     */
    private function history(Model $entry, string $backURL, string $backLabel): Application|Factory|View
    {
        $contributions = Contribution::where('model_type', '=', $entry->getMorphClass())
            ->where('model_id', '=', $entry->getKey())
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

        return view('title.history', [
            'backURL' => $backURL,
            'backLabel' => $backLabel,
            'contributions' => $contributions,
            'formatter' => new ContributionFormatter($contributions->getCollection()),
            'pageTitle' => __(':x History', ['x' => $backLabel]),
        ]);
    }
}
