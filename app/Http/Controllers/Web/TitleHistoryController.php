<?php

namespace App\Http\Controllers\Web;

use App\Enums\ChangeStatus;
use App\Enums\ContributionKind;
use App\Enums\ContributionStatus;
use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\Chapter;
use App\Models\Character;
use App\Models\Contribution;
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
use App\Models\TitleDuplicate;
use App\Models\Volume;
use App\Support\ContributionFormatter;
use App\Support\MangaReading;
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
     * @param Request         $request
     * @param Anime|null      $anime
     * @param Manga|null      $manga
     * @param Game|null       $game
     * @param LiveAction|null $liveAction
     *
     * @return Application|Factory|View
     */
    public function index(Request $request, ?Anime $anime = null, ?Manga $manga = null, ?Game $game = null, ?LiveAction $liveAction = null): Application|Factory|View
    {
        $title = $this->title($request, $anime, $manga, $game, $liveAction)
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
     * Show the history of a volume.
     *
     * @param Volume $volume
     *
     * @return Application|Factory|View
     */
    public function volume(Volume $volume): Application|Factory|View
    {
        $volume->loadMissing('translation');

        return $this->history($volume, route('volumes.details', $volume), $volume->display_title);
    }

    /**
     * Show the history of a chapter.
     *
     * @param Chapter $chapter
     *
     * @return Application|Factory|View
     */
    public function chapter(Chapter $chapter): Application|Factory|View
    {
        $chapter->loadMissing('translation');

        return $this->history($chapter, MangaReading::chapterURL($chapter), $chapter->display_title);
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
     * Show the history of a studio.
     *
     * @param Studio $studio
     *
     * @return Application|Factory|View
     */
    public function studio(Studio $studio): Application|Factory|View
    {
        return $this->history($studio, route('studios.details', $studio), $studio->name);
    }

    /**
     * Show the history of a genre.
     *
     * @param Genre $genre
     *
     * @return Application|Factory|View
     */
    public function genre(Genre $genre): Application|Factory|View
    {
        return $this->history($genre, route('genres.details', $genre), $genre->name);
    }

    /**
     * Show the history of a theme.
     *
     * @param Theme $theme
     *
     * @return Application|Factory|View
     */
    public function theme(Theme $theme): Application|Factory|View
    {
        return $this->history($theme, route('themes.details', $theme), $theme->name);
    }

    /**
     * Show the history of a tag.
     *
     * @param Tag $tag
     *
     * @return Application|Factory|View
     */
    public function tag(Tag $tag): Application|Factory|View
    {
        return $this->history($tag, route('tags.edit', $tag), $tag->name);
    }

    /**
     * Show the history of a franchise.
     *
     * @param Franchise $franchise
     *
     * @return Application|Factory|View
     */
    public function franchise(Franchise $franchise): Application|Factory|View
    {
        return $this->history($franchise, route('franchises.edit', $franchise), $franchise->name);
    }

    /**
     * Show the history of a player.
     *
     * @param Player $player
     *
     * @return Application|Factory|View
     */
    public function player(Player $player): Application|Factory|View
    {
        return $this->history($player, route('players.edit', $player), $player->original_name);
    }

    /**
     * Show the history of a provider, public or not.
     *
     * @param string $providerSlug
     *
     * @return Application|Factory|View
     */
    public function provider(string $providerSlug): Application|Factory|View
    {
        $provider = Provider::withoutGlobalScopes()->where('slug', '=', $providerSlug)->firstOrFail();

        return $this->history($provider, route('providers.edit', $provider), $provider->original_name);
    }

    /**
     * Show the history of a song.
     *
     * @param Song $song
     *
     * @return Application|Factory|View
     */
    public function song(Song $song): Application|Factory|View
    {
        $song->loadMissing('translation');

        return $this->history($song, route('songs.details', $song), $song->title ?? $song->original_title);
    }

    /**
     * Show the history of a platform.
     *
     * @param Platform $platform
     *
     * @return Application|Factory|View
     */
    public function platform(Platform $platform): Application|Factory|View
    {
        $platform->loadMissing('translation');

        return $this->history($platform, route('platforms.details', $platform), $platform->name);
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
