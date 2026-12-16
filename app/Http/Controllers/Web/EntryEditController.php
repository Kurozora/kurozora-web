<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Game;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Season;
use App\Services\ContributionService;
use App\Services\TitleMergeService;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;

class EntryEditController extends Controller
{
    /**
     * Show the edit page of a season.
     *
     * @param Season              $season
     * @param ContributionService $contributionService
     *
     * @return Application|Factory|View
     */
    public function season(Season $season, ContributionService $contributionService): Application|Factory|View
    {
        $season->loadMissing(['translation', 'anime.translation']);

        return view('edit.entry', [
            'entry' => $season,
            'pageTitle' => __('Edit :x', ['x' => $season->title]),
            'backURL' => route('seasons.episodes', $season),
            'backLabel' => __(':x · :y', ['x' => $season->anime?->title, 'y' => $season->title]),
            'historyURL' => route('seasons.history', $season),
            'locksURL' => route('seasons.locks', $season),
            'isRemovalPending' => auth()->user()->can('administer') && ($contributionService->pendingDelete($season) !== null || app(TitleMergeService::class)->pendingMerge($season) !== null),
        ]);
    }

    /**
     * Show the page that adds a season to the anime.
     *
     * @param Anime $anime
     *
     * @return Application|Factory|View
     */
    public function createSeason(Anime $anime): Application|Factory|View
    {
        return view('edit.entry', [
            'entry' => new Season,
            'parent' => $anime,
            'pageTitle' => __('New Season of :x', ['x' => $anime->title]),
            'backURL' => route('anime.edit', [$anime, 'section' => 'seasons']),
            'backLabel' => $anime->title,
            'historyURL' => null,
            'locksURL' => null,
            'isRemovalPending' => false,
        ]);
    }

    /**
     * Show the page that suggests a new anime.
     *
     * @return Application|Factory|View
     */
    public function createAnime(): Application|Factory|View
    {
        return $this->newEntryPage(new Anime, __('New Anime'), route('anime.index'), __('Anime'));
    }

    /**
     * Show the page that suggests a new manga.
     *
     * @return Application|Factory|View
     */
    public function createManga(): Application|Factory|View
    {
        return $this->newEntryPage(new Manga, __('New Manga'), route('manga.index'), __('Manga'));
    }

    /**
     * Show the page that suggests a new game.
     *
     * @return Application|Factory|View
     */
    public function createGame(): Application|Factory|View
    {
        return $this->newEntryPage(new Game, __('New Game'), route('games.index'), __('Games'));
    }

    /**
     * Show the page that suggests a new person.
     *
     * @return Application|Factory|View
     */
    public function createPerson(): Application|Factory|View
    {
        return $this->newEntryPage(new Person, __('New Person'), route('people.index'), __('People'));
    }

    /**
     * Show the page that suggests a new character.
     *
     * @return Application|Factory|View
     */
    public function createCharacter(): Application|Factory|View
    {
        return $this->newEntryPage(new Character, __('New Character'), route('characters.index'), __('Characters'));
    }

    /**
     * The page that suggests a new entry with nothing above it.
     *
     * @param Model  $entry
     * @param string $pageTitle
     * @param string $backURL
     * @param string $backLabel
     *
     * @return Application|Factory|View
     */
    private function newEntryPage(Model $entry, string $pageTitle, string $backURL, string $backLabel): Application|Factory|View
    {
        return view('edit.entry', [
            'entry' => $entry,
            'parent' => null,
            'pageTitle' => $pageTitle,
            'backURL' => $backURL,
            'backLabel' => $backLabel,
            'historyURL' => null,
            'locksURL' => null,
            'isRemovalPending' => false,
        ]);
    }

    /**
     * Show the page that adds an episode to the season.
     *
     * @param Season $season
     *
     * @return Application|Factory|View
     */
    public function createEpisode(Season $season): Application|Factory|View
    {
        $season->loadMissing(['translation', 'anime.translation']);

        return view('edit.entry', [
            'entry' => new Episode,
            'parent' => $season,
            'pageTitle' => __('New Episode of :x', ['x' => $season->title]),
            'backURL' => route('seasons.edit', [$season, 'section' => 'children']),
            'backLabel' => __(':x · :y', ['x' => $season->anime?->title, 'y' => $season->title]),
            'historyURL' => null,
            'locksURL' => null,
            'isRemovalPending' => false,
        ]);
    }

    /**
     * Show the edit page of a person.
     *
     * @param Person              $person
     * @param ContributionService $contributionService
     *
     * @return Application|Factory|View
     */
    public function person(Person $person, ContributionService $contributionService): Application|Factory|View
    {
        return view('edit.entry', [
            'entry' => $person,
            'pageTitle' => __('Edit :x', ['x' => $person->full_name]),
            'backURL' => route('people.details', $person),
            'backLabel' => $person->full_name,
            'historyURL' => route('people.history', $person),
            'locksURL' => route('people.locks', $person),
            'isRemovalPending' => auth()->user()->can('administer') && ($contributionService->pendingDelete($person) !== null || app(TitleMergeService::class)->pendingMerge($person) !== null),
        ]);
    }

    /**
     * Show the edit page of a character.
     *
     * @param Character           $character
     * @param ContributionService $contributionService
     *
     * @return Application|Factory|View
     */
    public function character(Character $character, ContributionService $contributionService): Application|Factory|View
    {
        $character->loadMissing('translation');

        return view('edit.entry', [
            'entry' => $character,
            'pageTitle' => __('Edit :x', ['x' => $character->name]),
            'backURL' => route('characters.details', $character),
            'backLabel' => $character->name,
            'historyURL' => route('characters.history', $character),
            'locksURL' => route('characters.locks', $character),
            'isRemovalPending' => auth()->user()->can('administer') && ($contributionService->pendingDelete($character) !== null || app(TitleMergeService::class)->pendingMerge($character) !== null),
        ]);
    }

    /**
     * Show the edit page of an episode.
     *
     * @param Episode             $episode
     * @param ContributionService $contributionService
     *
     * @return Application|Factory|View
     */
    public function episode(Episode $episode, ContributionService $contributionService): Application|Factory|View
    {
        $episode->loadMissing(['translation', 'season.anime.translation']);

        return view('edit.entry', [
            'entry' => $episode,
            'pageTitle' => __('Edit :x', ['x' => $episode->title]),
            'backURL' => route('episodes.details', $episode),
            'backLabel' => __(':x · Episode :y', ['x' => $episode->season?->anime?->title, 'y' => $episode->number_total]),
            'historyURL' => route('episodes.history', $episode),
            'locksURL' => route('episodes.locks', $episode),
            'isRemovalPending' => auth()->user()->can('administer') && ($contributionService->pendingDelete($episode) !== null || app(TitleMergeService::class)->pendingMerge($episode) !== null),
        ]);
    }
}
