<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\Chapter;
use App\Models\Character;
use App\Models\Episode;
use App\Models\FieldLock;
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
use App\Support\ContributionFormatter;
use App\Support\MangaReading;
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
     * Show the locks on a manga.
     *
     * @param Manga $manga
     *
     * @return Application|Factory|View
     */
    public function manga(Manga $manga): Application|Factory|View
    {
        return $this->locks($manga, $manga->schemaUrl(), $manga->title);
    }

    /**
     * Show the locks on a game.
     *
     * @param Game $game
     *
     * @return Application|Factory|View
     */
    public function game(Game $game): Application|Factory|View
    {
        return $this->locks($game, route('games.details', $game), $game->title);
    }

    /**
     * Show the locks on a live action.
     *
     * @param LiveAction $liveAction
     *
     * @return Application|Factory|View
     */
    public function liveAction(LiveAction $liveAction): Application|Factory|View
    {
        return $this->locks($liveAction, $liveAction->schemaUrl(), $liveAction->title);
    }

    /**
     * Show the locks on a person.
     *
     * @param Person $person
     *
     * @return Application|Factory|View
     */
    public function person(Person $person): Application|Factory|View
    {
        return $this->locks($person, route('people.details', $person), $person->full_name);
    }

    /**
     * Show the locks on a character.
     *
     * @param Character $character
     *
     * @return Application|Factory|View
     */
    public function character(Character $character): Application|Factory|View
    {
        return $this->locks($character, route('characters.details', $character), $character->name);
    }

    /**
     * Show the locks on a studio.
     *
     * @param Studio $studio
     *
     * @return Application|Factory|View
     */
    public function studio(Studio $studio): Application|Factory|View
    {
        return $this->locks($studio, route('studios.details', $studio), $studio->name);
    }

    /**
     * Show the locks on a genre.
     *
     * @param Genre $genre
     *
     * @return Application|Factory|View
     */
    public function genre(Genre $genre): Application|Factory|View
    {
        return $this->locks($genre, route('genres.details', $genre), $genre->name);
    }

    /**
     * Show the locks on a theme.
     *
     * @param Theme $theme
     *
     * @return Application|Factory|View
     */
    public function theme(Theme $theme): Application|Factory|View
    {
        return $this->locks($theme, route('themes.details', $theme), $theme->name);
    }

    /**
     * Show the locks on a tag.
     *
     * @param Tag $tag
     *
     * @return Application|Factory|View
     */
    public function tag(Tag $tag): Application|Factory|View
    {
        return $this->locks($tag, route('tags.edit', $tag), $tag->name);
    }

    /**
     * Show the locks on a franchise.
     *
     * @param Franchise $franchise
     *
     * @return Application|Factory|View
     */
    public function franchise(Franchise $franchise): Application|Factory|View
    {
        return $this->locks($franchise, route('franchises.edit', $franchise), $franchise->name);
    }

    /**
     * Show the locks on a player.
     *
     * @param Player $player
     *
     * @return Application|Factory|View
     */
    public function player(Player $player): Application|Factory|View
    {
        return $this->locks($player, route('players.edit', $player), $player->original_name);
    }

    /**
     * Show the locks on a provider, public or not.
     *
     * @param string $providerSlug
     *
     * @return Application|Factory|View
     */
    public function provider(string $providerSlug): Application|Factory|View
    {
        $provider = Provider::withoutGlobalScopes()->where('slug', '=', $providerSlug)->firstOrFail();

        return $this->locks($provider, route('providers.edit', $provider), $provider->original_name);
    }

    /**
     * Show the locks on a song.
     *
     * @param Song $song
     *
     * @return Application|Factory|View
     */
    public function song(Song $song): Application|Factory|View
    {
        $song->loadMissing('translation');

        return $this->locks($song, route('songs.details', $song), $song->title ?? $song->original_title);
    }

    /**
     * Show the locks on a platform.
     *
     * @param Platform $platform
     *
     * @return Application|Factory|View
     */
    public function platform(Platform $platform): Application|Factory|View
    {
        $platform->loadMissing('translation');

        return $this->locks($platform, route('platforms.details', $platform), $platform->name);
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
     * Show the locks on a volume.
     *
     * @param Volume $volume
     *
     * @return Application|Factory|View
     */
    public function volume(Volume $volume): Application|Factory|View
    {
        $volume->loadMissing('translation');

        return $this->locks($volume, route('volumes.details', $volume), $volume->display_title);
    }

    /**
     * Show the locks on a chapter.
     *
     * @param Chapter $chapter
     *
     * @return Application|Factory|View
     */
    public function chapter(Chapter $chapter): Application|Factory|View
    {
        $chapter->loadMissing('translation');

        return $this->locks($chapter, MangaReading::chapterURL($chapter), $chapter->display_title);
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
