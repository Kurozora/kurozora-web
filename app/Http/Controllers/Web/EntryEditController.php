<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\Chapter;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Franchise;
use App\Models\Genre;
use App\Models\Platform;
use App\Models\Player;
use App\Models\Provider;
use App\Models\Season;
use App\Models\Song;
use App\Models\Studio;
use App\Models\Tag;
use App\Models\Theme;
use App\Models\Volume;
use App\Services\ContributionService;
use App\Services\TitleMergeService;
use App\Support\MangaReading;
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
     * Show the page that suggests a new live action.
     *
     * @return Application|Factory|View
     */
    public function createLiveAction(): Application|Factory|View
    {
        return $this->newEntryPage(new LiveAction, __('New Live Action'), route('live-action.index'), __('Live Action'));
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
     * Show the page that suggests a new studio.
     *
     * @return Application|Factory|View
     */
    public function createStudio(): Application|Factory|View
    {
        return $this->newEntryPage(new Studio, __('New Studio'), route('studios.index'), __('Studios'));
    }

    /**
     * Show the page that adds a new genre.
     *
     * @return Application|Factory|View
     */
    public function createGenre(): Application|Factory|View
    {
        return $this->newEntryPage(new Genre, __('New Genre'), route('genres.index'), __('Genres'));
    }

    /**
     * Show the page that adds a new theme.
     *
     * @return Application|Factory|View
     */
    public function createTheme(): Application|Factory|View
    {
        return $this->newEntryPage(new Theme, __('New Theme'), route('themes.index'), __('Themes'));
    }

    /**
     * Show the page that suggests a new song.
     *
     * @return Application|Factory|View
     */
    public function createSong(): Application|Factory|View
    {
        return $this->newEntryPage(new Song, __('New Song'), route('songs.index'), __('Songs'));
    }

    /**
     * Show the page that suggests a new tag.
     *
     * @return Application|Factory|View
     */
    public function createTag(): Application|Factory|View
    {
        return $this->newEntryPage(new Tag, __('New Tag'), route('staff.lookups', 'tags'), __('Tags'));
    }

    /**
     * Show the page that suggests a new franchise.
     *
     * @return Application|Factory|View
     */
    public function createFranchise(): Application|Factory|View
    {
        return $this->newEntryPage(new Franchise, __('New Franchise'), route('staff.lookups', 'franchises'), __('Franchises'));
    }

    /**
     * Show the page that adds a new platform.
     *
     * @return Application|Factory|View
     */
    public function createPlatform(): Application|Factory|View
    {
        return $this->newEntryPage(new Platform, __('New Platform'), route('platforms.index'), __('Platforms'));
    }

    /**
     * Show the page that adds a new player.
     *
     * @return Application|Factory|View
     */
    public function createPlayer(): Application|Factory|View
    {
        return $this->newEntryPage(new Player, __('New Player'), route('staff.lookups', 'players'), __('Players'));
    }

    /**
     * Show the page that adds a new provider.
     *
     * @return Application|Factory|View
     */
    public function createProvider(): Application|Factory|View
    {
        return $this->newEntryPage(new Provider, __('New Provider'), route('staff.lookups', 'providers'), __('Providers'));
    }

    /**
     * The edit page of a lookup.
     *
     * @param Model  $entry
     * @param string $name
     * @param string $backURL
     * @param string $historyURL
     * @param string $locksURL
     *
     * @return Application|Factory|View
     */
    private function lookupPage(Model $entry, string $name, string $backURL, string $historyURL, string $locksURL): Application|Factory|View
    {
        return view('edit.entry', [
            'entry' => $entry,
            'pageTitle' => __('Edit :x', ['x' => $name]),
            'backURL' => $backURL,
            'backLabel' => $name,
            'historyURL' => $historyURL,
            'locksURL' => $locksURL,
            'isRemovalPending' => false,
        ]);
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
     * Show the edit page of a volume.
     *
     * @param Volume              $volume
     * @param ContributionService $contributionService
     *
     * @return Application|Factory|View
     */
    public function volume(Volume $volume, ContributionService $contributionService): Application|Factory|View
    {
        $volume->loadMissing(['translation', 'manga.translation']);

        return view('edit.entry', [
            'entry' => $volume,
            'pageTitle' => __('Edit :x', ['x' => $volume->display_title]),
            'backURL' => route('volumes.details', $volume),
            'backLabel' => __(':x · :y', ['x' => $volume->manga?->title, 'y' => $volume->label]),
            'historyURL' => route('volumes.history', $volume),
            'locksURL' => route('volumes.locks', $volume),
            'isRemovalPending' => auth()->user()->can('administer') && ($contributionService->pendingDelete($volume) !== null || app(TitleMergeService::class)->pendingMerge($volume) !== null),
        ]);
    }

    /**
     * Show the page that adds a volume to the manga.
     *
     * @param Manga $manga
     *
     * @return Application|Factory|View
     */
    public function createVolume(Manga $manga): Application|Factory|View
    {
        return view('edit.entry', [
            'entry' => new Volume,
            'parent' => $manga,
            'pageTitle' => __('New Volume of :x', ['x' => $manga->title]),
            'backURL' => route('manga.edit', [$manga, 'section' => 'volumes']),
            'backLabel' => $manga->title,
            'historyURL' => null,
            'locksURL' => null,
            'isRemovalPending' => false,
        ]);
    }

    /**
     * Show the edit page of a chapter.
     *
     * @param Chapter             $chapter
     * @param ContributionService $contributionService
     *
     * @return Application|Factory|View
     */
    public function chapter(Chapter $chapter, ContributionService $contributionService): Application|Factory|View
    {
        $chapter->loadMissing(['translation', 'manga.translation']);

        return view('edit.entry', [
            'entry' => $chapter,
            'pageTitle' => __('Edit :x', ['x' => $chapter->display_title]),
            'backURL' => MangaReading::chapterURL($chapter),
            'backLabel' => __(':x · :y', ['x' => $chapter->manga?->title, 'y' => $chapter->label]),
            'historyURL' => route('chapters.history', $chapter),
            'locksURL' => route('chapters.locks', $chapter),
            'isRemovalPending' => auth()->user()->can('administer') && ($contributionService->pendingDelete($chapter) !== null || app(TitleMergeService::class)->pendingMerge($chapter) !== null),
        ]);
    }

    /**
     * Show the page that adds a chapter to the manga, or to one of its volumes.
     *
     * @param Manga|null  $manga
     * @param Volume|null $volume
     *
     * @return Application|Factory|View
     */
    public function createChapter(?Manga $manga = null, ?Volume $volume = null): Application|Factory|View
    {
        $manga ??= $volume->manga()->with('translation')->firstOrFail();

        return view('edit.entry', [
            'entry' => new Chapter,
            'parent' => $manga,
            'parentVolume' => $volume,
            'pageTitle' => __('New Chapter of :x', ['x' => $manga->title]),
            'backURL' => $volume === null ? route('manga.chapters', $manga) : route('volumes.edit', [$volume, 'section' => 'children']),
            'backLabel' => $volume === null ? $manga->title : __(':x · :y', ['x' => $manga->title, 'y' => $volume->label]),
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
     * Show the edit page of a studio.
     *
     * @param Studio              $studio
     * @param ContributionService $contributionService
     *
     * @return Application|Factory|View
     */
    public function studio(Studio $studio, ContributionService $contributionService): Application|Factory|View
    {
        return view('edit.entry', [
            'entry' => $studio,
            'pageTitle' => __('Edit :x', ['x' => $studio->name]),
            'backURL' => route('studios.details', $studio),
            'backLabel' => $studio->name,
            'historyURL' => route('studios.history', $studio),
            'locksURL' => route('studios.locks', $studio),
            'isRemovalPending' => false,
        ]);
    }

    /**
     * Show the edit page of a genre.
     *
     * @param Genre $genre
     *
     * @return Application|Factory|View
     */
    public function genre(Genre $genre): Application|Factory|View
    {
        return $this->lookupPage($genre, $genre->name, route('genres.details', $genre), route('genres.history', $genre), route('genres.locks', $genre));
    }

    /**
     * Show the edit page of a theme.
     *
     * @param Theme $theme
     *
     * @return Application|Factory|View
     */
    public function theme(Theme $theme): Application|Factory|View
    {
        return $this->lookupPage($theme, $theme->name, route('themes.details', $theme), route('themes.history', $theme), route('themes.locks', $theme));
    }

    /**
     * Show the edit page of a tag.
     *
     * @param Tag $tag
     *
     * @return Application|Factory|View
     */
    public function tag(Tag $tag): Application|Factory|View
    {
        return $this->lookupPage($tag, $tag->name, route('staff.lookups', 'tags'), route('tags.history', $tag), route('tags.locks', $tag));
    }

    /**
     * Show the edit page of a franchise.
     *
     * @param Franchise $franchise
     *
     * @return Application|Factory|View
     */
    public function franchise(Franchise $franchise): Application|Factory|View
    {
        return $this->lookupPage($franchise, $franchise->name, route('staff.lookups', 'franchises'), route('franchises.history', $franchise), route('franchises.locks', $franchise));
    }

    /**
     * Show the edit page of a player.
     *
     * @param Player $player
     *
     * @return Application|Factory|View
     */
    public function player(Player $player): Application|Factory|View
    {
        return $this->lookupPage($player, $player->original_name, route('staff.lookups', 'players'), route('players.history', $player), route('players.locks', $player));
    }

    /**
     * Show the edit page of a provider, public or not.
     *
     * @param string $providerSlug
     *
     * @return Application|Factory|View
     */
    public function provider(string $providerSlug): Application|Factory|View
    {
        $provider = Provider::withoutGlobalScopes()->where('slug', '=', $providerSlug)->firstOrFail();

        return $this->lookupPage($provider, $provider->original_name, route('staff.lookups', 'providers'), route('providers.history', $provider), route('providers.locks', $provider));
    }

    /**
     * Show the edit page of a song.
     *
     * @param Song                $song
     * @param ContributionService $contributionService
     *
     * @return Application|Factory|View
     */
    public function song(Song $song, ContributionService $contributionService): Application|Factory|View
    {
        $song->loadMissing('translation');
        $title = $song->title ?? $song->original_title;

        return view('edit.entry', [
            'entry' => $song,
            'pageTitle' => __('Edit :x', ['x' => $title]),
            'backURL' => route('songs.details', $song),
            'backLabel' => $title,
            'historyURL' => route('songs.history', $song),
            'locksURL' => route('songs.locks', $song),
            'isRemovalPending' => auth()->user()->can('administer') && ($contributionService->pendingDelete($song) !== null || app(TitleMergeService::class)->pendingMerge($song) !== null),
        ]);
    }

    /**
     * Show the synced lyrics editor of a song.
     *
     * @param Song $song
     *
     * @return Application|Factory|View
     */
    public function songLyrics(Song $song): Application|Factory|View
    {
        $song->loadMissing('translation');
        $title = $song->title ?? $song->original_title;

        return view('edit.song-lyrics', [
            'song' => $song,
            'pageTitle' => __('Synced Lyrics of :x', ['x' => $title]),
            'backURL' => route('songs.edit', $song),
            'backLabel' => $title,
        ]);
    }

    /**
     * Show the edit page of a platform.
     *
     * @param Platform $platform
     *
     * @return Application|Factory|View
     */
    public function platform(Platform $platform): Application|Factory|View
    {
        $platform->loadMissing('translation');

        return $this->lookupPage($platform, $platform->name, route('platforms.details', $platform), route('platforms.history', $platform), route('platforms.locks', $platform));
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
