<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\Episode;
use App\Models\FieldLock;
use App\Models\Season;
use App\Support\ContributionFormatter;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;

class TitleLockController extends Controller
{
    /**
     * Show the locks on an anime.
     *
     * @param Anime $anime
     *
     * @return Application|Factory|View
     */
    public function index(Anime $anime): Application|Factory|View
    {
        return $this->locks($anime, route('anime.details', $anime), $anime->title);
    }

    /**
     * Show the locks on a season.
     *
     * @param Season $season
     *
     * @return Application|Factory|View
     */
    public function season(Season $season): Application|Factory|View
    {
        return $this->locks($season, route('seasons.episodes', $season), $season->title);
    }

    /**
     * Show the locks on an episode.
     *
     * @param Episode $episode
     *
     * @return Application|Factory|View
     */
    public function episode(Episode $episode): Application|Factory|View
    {
        return $this->locks($episode, route('episodes.details', $episode), $episode->title);
    }

    /**
     * Show the locks on an entry.
     *
     * @param Model  $entry
     * @param string $backURL
     * @param string $backLabel
     *
     * @return Application|Factory|View
     */
    private function locks(Model $entry, string $backURL, string $backLabel): Application|Factory|View
    {
        $locks = FieldLock::onEntity($entry)->get();

        return view('edit.locks', [
            'entry' => $entry,
            'backURL' => $backURL,
            'backLabel' => $backLabel,
            'locks' => $locks,
            'formatter' => ContributionFormatter::forLocks($entry, $locks),
        ]);
    }
}
