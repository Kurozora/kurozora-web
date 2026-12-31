<?php

namespace App\Support;

use App\Enums\MediaCollection;
use App\Enums\SongType;
use App\Enums\UserLibraryStatus;
use App\Exceptions\AppleMusicUnavailableException;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Media;
use App\Models\MediaRating;
use App\Models\MediaSong;
use App\Models\Person;
use App\Models\Season;
use App\Models\Song;
use App\Models\SongLyric;
use App\Models\SongLyricLine;
use App\Models\Studio;
use App\Models\User;
use App\Scopes\MorphTvRatingScope;
use App\Services\AppleMusicService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Number;

class ShareCardContent
{
    /**
     * The lowest rank worth showing.
     *
     * @var int
     */
    const int LOWEST_RANK = 1000;

    /**
     * The number of titles a song shows.
     *
     * @var int
     */
    const int MAXIMUM_APPEARANCES = 3;

    /**
     * The name of the page.
     *
     * @var string
     */
    public string $name;

    /**
     * The line below the name.
     *
     * @var string|null
     */
    public ?string $detail = null;

    /**
     * The address of the page.
     *
     * @var string
     */
    public string $url;

    /**
     * The main image.
     *
     * @var array
     */
    public array $artwork;

    /**
     * The wide image that leads the card in Full Art.
     *
     * @var array|null
     */
    public ?array $banner = null;

    /**
     * The colors of the card.
     *
     * @var ShareCardPalette
     */
    public ShareCardPalette $palette;

    /**
     * The images of related pages.
     *
     * @var array
     */
    public array $relatedArtworks = [];

    /**
     * The credit below the name.
     *
     * @var array|null
     */
    public ?array $credit = null;

    /**
     * The numbers of the page.
     *
     * @var array
     */
    public array $stats = [];

    /**
     * Whether every look shows the numbers.
     *
     * @var bool
     */
    public bool $alwaysShowsStats = false;

    /**
     * The titles the song plays in.
     *
     * @var array|null
     */
    public ?array $appearance = null;

    /**
     * The picked lines of lyrics.
     *
     * @var array
     */
    public array $lines = [];

    /**
     * The library state of the person sharing.
     *
     * @var array|null
     */
    public ?array $entry = null;

    /**
     * The library on the card.
     *
     * @var LibraryCard|null
     */
    public readonly ?LibraryCard $library;

    /**
     * The images of the titles in the library.
     *
     * @var array
     */
    public array $titleArtworks = [];

    /**
     * The action in the footer.
     *
     * @var array
     */
    public array $action;

    /**
     * Whether the card belongs to a song.
     *
     * @var bool
     */
    public readonly bool $isSong;

    /**
     * The song on Apple Music.
     *
     * @var string|null
     */
    public readonly ?string $appleMusicID;

    /**
     * The page on the card.
     *
     * @var Model
     */
    private Model $model;

    /**
     * Create a new instance.
     *
     * @param Model            $model
     * @param string[]         $lineKeys
     * @param array|null       $songArtwork The saved artwork of the song.
     * @param LibraryCard|null $library
     */
    public function __construct(Model $model, array $lineKeys = [], ?array $songArtwork = null, ?LibraryCard $library = null)
    {
        $this->model = $model;
        $this->library = $library;
        $this->isSong = $model instanceof Song;
        $this->appleMusicID = $model instanceof Song && !empty($model->am_id) ? (string) $model->am_id : null;

        match (true) {
            $library !== null => $this->fillLibrary($library),
            $model instanceof Anime => $this->fillAnime($model),
            $model instanceof Manga => $this->fillManga($model),
            $model instanceof Game => $this->fillGame($model),
            $model instanceof LiveAction => $this->fillLiveAction($model),
            $model instanceof Season => $this->fillSeason($model),
            $model instanceof Episode => $this->fillEpisode($model),
            $model instanceof Character => $this->fillCharacter($model),
            $model instanceof Person => $this->fillPerson($model),
            $model instanceof Studio => $this->fillStudio($model),
            $model instanceof User => $this->fillUser($model),
            $model instanceof Song => $this->fillSong($model, $lineKeys, $songArtwork ?? self::songArtwork($model)),
        };
    }

    // MARK: - Titles

    /**
     * Fills the card of an anime.
     *
     * @param Anime $anime
     *
     * @return void
     */
    private function fillAnime(Anime $anime): void
    {
        $year = $anime->started_at?->year;

        $this->url = route('anime.details', $anime);
        $this->fillTitle($anime, 'poster', self::detail([
            $anime->mediaType?->name,
            $anime->episode_count > 1 ? __(':x episodes', ['x' => $anime->episode_count]) : null,
            $year !== null && $anime->air_season ? __(':x :y', ['x' => $anime->air_season->description, 'y' => $year]) : $year,
        ]), self::count($anime->episode_count, __('Episodes')));
    }

    /**
     * Fills the card of a manga.
     *
     * @param Manga $manga
     *
     * @return void
     */
    private function fillManga(Manga $manga): void
    {
        $this->url = route('manga.details', $manga);
        $this->fillTitle($manga, 'book', self::detail([
            $manga->mediaType?->name,
            $manga->started_at?->year,
        ]), self::count($manga->chapter_count, __('Chapters')));
    }

    /**
     * Fills the card of a game.
     *
     * @param Game $game
     *
     * @return void
     */
    private function fillGame(Game $game): void
    {
        $this->url = route('games.details', $game);
        $this->fillTitle($game, 'square', self::detail([
            $game->genres()->first()?->name ?? $game->mediaType?->name,
            $game->published_at?->year,
        ]));
    }

    /**
     * Fills the card of a live action.
     *
     * @param LiveAction $liveAction
     *
     * @return void
     */
    private function fillLiveAction(LiveAction $liveAction): void
    {
        $this->url = route('live-action.details', $liveAction);
        $this->fillTitle($liveAction, 'film', self::detail([
            $liveAction->mediaType?->name,
            $liveAction->episode_count > 1 ? __(':x episodes', ['x' => $liveAction->episode_count]) : null,
            $liveAction->started_at?->year,
        ]), self::count($liveAction->episode_count, __('Episodes')));
    }

    /**
     * Fills the parts every title shares.
     *
     * @param Anime|Manga|Game|LiveAction $model
     * @param string                      $shape
     * @param string|null                 $detail
     * @param array|null                  $length
     *
     * @return void
     */
    private function fillTitle(Anime|Manga|Game|LiveAction $model, string $shape, ?string $detail, ?array $length = null): void
    {
        $this->name = $model->title;
        $this->detail = $detail;
        $this->fillImages(
            $model->getFirstMedia(MediaCollection::Poster),
            $model->getFirstMedia(MediaCollection::Banner),
            $shape,
            'anime_poster'
        );
        $this->stats = self::leadingStats([
            self::rating($model->mediaStat?->rating_average),
            self::rank($model->mediaStat?->rank_total),
            $length,
            self::count($model->mediaStat?->rating_count, __('Ratings')),
        ]);
        $this->action = ['title' => __('Library'), 'icon' => 'plus'];
    }

    /**
     * Fills the card of a season.
     *
     * @param Season $season
     *
     * @return void
     */
    private function fillSeason(Season $season): void
    {
        $anime = $season->anime;
        $episodeCount = $season->episodes()->count();
        $rating = $season->episodesMediaStats()->where('rating_count', '>', 0)->avg('rating_average');

        $this->name = $anime->seasons()->count() > 1 ? $anime->title . ' · ' . $season->title : $anime->title;
        $this->detail = self::detail([
            $episodeCount > 1 ? __(':x episodes', ['x' => $episodeCount]) : null,
            $season->started_at === null ? null : __(':x :y', ['x' => season_of_year($season->started_at)->description, 'y' => $season->started_at->year]),
        ]);
        $this->url = route('seasons.episodes', $season);
        $this->fillImages(
            $season->getFirstMedia(MediaCollection::Poster) ?? $anime->getFirstMedia(MediaCollection::Poster),
            $anime->getFirstMedia(MediaCollection::Banner),
            'poster',
            'anime_poster'
        );
        $this->stats = self::leadingStats([
            self::rating($rating === null ? null : (float) $rating),
            self::count($episodeCount, __('Episodes')),
            $season->started_at === null ? null : ['value' => (string) $season->started_at->year, 'label' => __('Aired')],
        ]);
        $this->action = ['title' => __('Mark as Watched'), 'icon' => 'checkmark'];
    }

    /**
     * Fills the card of an episode.
     *
     * @param Episode $episode
     *
     * @return void
     */
    private function fillEpisode(Episode $episode): void
    {
        $anime = $episode->anime;
        $still = $episode->getFirstMedia(MediaCollection::Banner) ?? $anime?->getFirstMedia(MediaCollection::Banner);

        $this->name = (string) $episode->title;
        $this->detail = self::detail([
            $anime?->title,
            $anime !== null && $anime->seasons()->count() > 1
                ? __('Season :x, Episode :y', ['x' => $episode->season->number, 'y' => $episode->number])
                : __('Episode :x', ['x' => $episode->number]),
        ]);
        $this->url = route('episodes.details', $episode);
        $this->fillImages($still, null, 'still', 'episode_banner');
        $this->banner = $this->artwork;
        $this->stats = self::leadingStats([
            self::rating($episode->mediaStat?->rating_average),
            $episode->duration > 0 ? ['value' => __(':xm', ['x' => max((int) round($episode->duration / 60), 1)]), 'label' => __('Length')] : null,
            $episode->started_at === null ? null : [
                'value' => localized_date($episode->started_at, 'MMMd'),
                'label' => __('Aired'),
            ],
        ]);
        $this->action = ['title' => __('Mark as Watched'), 'icon' => 'checkmark'];
    }

    // MARK: - Profiles

    /**
     * Fills the card of a character.
     *
     * @param Character $character
     *
     * @return void
     */
    private function fillCharacter(Character $character): void
    {
        $person = $character->people()->first();
        $title = $character->anime()->first() ?? $character->manga()->first() ?? $character->games()->first();

        $this->name = $character->name;
        $this->detail = $title?->title;
        $this->url = route('characters.details', $character);
        $this->fillImages($character->getFirstMedia(MediaCollection::Profile), null, 'circle', 'person_poster');
        $this->credit = $person === null ? null : [
            'image' => self::image($person->getFirstMedia(MediaCollection::Profile), 'circle', 'person_poster', true),
            'text' => __('Voiced by :x', ['x' => $person->natural_name]),
        ];
        $this->action = ['title' => __('Favorite'), 'icon' => 'heart_fill'];
    }

    /**
     * Fills the card of a person.
     *
     * @param Person $person
     *
     * @return void
     */
    private function fillPerson(Person $person): void
    {
        $characters = $person->characters()->with(['media'])->limit(3)->get();

        $this->name = $person->natural_name;
        $this->detail = self::detail([
            str_replace(', ', ' ', $person->full_given_name),
            $characters->isEmpty() ? null : __('Voice of'),
        ]);
        $this->url = route('people.details', $person);
        $this->fillImages($person->getFirstMedia(MediaCollection::Profile), null, 'circle', 'person_poster');
        $this->relatedArtworks = $characters
            ->map(fn (Character $character) => self::image($character->getFirstMedia(MediaCollection::Profile), 'circle', 'person_poster', true))
            ->all();
        $this->stats = self::leadingStats([
            self::count($person->anime()->count(), __('Anime')),
            self::count($person->characters()->count(), __('Characters')),
            self::rating($person->mediaStat?->rating_average),
            self::count($person->mediaStat?->favorite_count, __('Favorites')),
            self::rank($person->mediaStat?->rank_total),
        ]);
        $this->action = ['title' => __('Favorite'), 'icon' => 'heart_fill'];
    }

    /**
     * Fills the card of a studio.
     *
     * @param Studio $studio
     *
     * @return void
     */
    private function fillStudio(Studio $studio): void
    {
        $titleCount = $studio->anime()->count() + $studio->manga()->count() + $studio->games()->count();

        $this->name = $studio->name;
        $this->detail = self::detail([
            __('Studio'),
            $titleCount > 1 ? __(':x titles', ['x' => Number::format($titleCount, locale: icu_locale())]) : null,
        ]);
        $this->url = route('studios.details', $studio);
        $this->fillImages(
            $studio->getFirstMedia(MediaCollection::Profile) ?? $studio->getFirstMedia(MediaCollection::Logo),
            $studio->getFirstMedia(MediaCollection::Banner),
            'circle',
            'studio_profile'
        );
        $this->relatedArtworks = self::posters($studio->anime()->with(['media'])->limit(4)->get());
        $this->stats = self::leadingStats([
            self::count($titleCount, __('Titles')),
            $studio->founded_at === null ? null : ['value' => (string) $studio->founded_at->year, 'label' => __('Founded')],
            self::rating($studio->mediaStat?->rating_average),
            self::count($studio->mediaStat?->favorite_count, __('Favorites')),
        ]);
        $this->action = ['title' => __('Favorite'), 'icon' => 'heart_fill'];
    }

    /**
     * Fills the card of a user.
     *
     * @param User $user
     *
     * @return void
     */
    private function fillUser(User $user): void
    {
        $this->name = $user->username;
        $this->detail = __('Joined :x', ['x' => $user->created_at->isoFormat('MMMM YYYY')]);
        $this->url = route('profile.details', $user);
        $this->fillImages($user->getFirstMedia(MediaCollection::Profile), $user->getFirstMedia(MediaCollection::Banner), 'circle', 'user_profile');
        $this->stats = [
            ['value' => number_shorten($user->reputation_count ?? 0, 0, true), 'label' => __('Reputation')],
            ['value' => number_shorten($user->achievements()->count(), 0, true), 'label' => __('Achievements')],
            ['value' => number_shorten($user->mediaRatings()->count(), 0, true), 'label' => __('Reviews')],
        ];
        $this->alwaysShowsStats = true;
        $this->action = ['title' => __('Follow'), 'icon' => 'plus'];
    }

    /**
     * Fills the card of a user's library.
     *
     * @param LibraryCard $library
     *
     * @return void
     */
    private function fillLibrary(LibraryCard $library): void
    {
        $leadingTitle = $library->titles->first();

        $this->name = $library->name();
        $this->detail = $library->detail();
        $this->url = $library->url();
        $this->fillImages($library->user->getFirstMedia(MediaCollection::Profile), $library->user->getFirstMedia(MediaCollection::Banner), 'circle', 'user_profile');
        $this->palette = ShareCardPalette::media($leadingTitle?->getFirstMedia(MediaCollection::Poster))
            ?? ShareCardPalette::media($leadingTitle?->getFirstMedia(MediaCollection::Banner))
            ?? $this->palette;
        $this->titleArtworks = $library->titles
            ->map(fn (Anime|Manga|Game|LiveAction $title) => self::titleArtwork($title))
            ->all();
        $this->stats = $library->stats();
        $this->alwaysShowsStats = true;
        $this->action = ['title' => __('View'), 'icon' => null];
    }

    /**
     * Describes the poster of a title.
     *
     * @param Anime|Manga|Game|LiveAction $title
     * @param bool                        $isSmall
     *
     * @return array
     */
    public static function titleArtwork(Anime|Manga|Game|LiveAction $title, bool $isSmall = false): array
    {
        $shape = match ($title::class) {
            Manga::class => 'book',
            Game::class => 'square',
            LiveAction::class => 'film',
            default => 'poster',
        };

        return self::image($title->getFirstMedia(MediaCollection::Poster), $shape, 'anime_poster', $isSmall);
    }

    // MARK: - Songs

    /**
     * Fills the card of a song.
     *
     * @param Song     $song
     * @param string[] $lineKeys
     * @param array    $artwork
     *
     * @return void
     */
    private function fillSong(Song $song, array $lineKeys, array $artwork): void
    {
        $this->name = $song->original_title;
        $this->detail = $song->artist;
        $this->url = route('songs.details', $song);
        $this->fillImages($song->getFirstMedia(MediaCollection::Artwork), null, 'album', 'music_album');
        $this->action = ['title' => __('Play'), 'icon' => 'play_fill'];

        if ($artwork !== []) {
            $this->artwork = [...$this->artwork, 'url' => $artwork['url'], 'placeholder' => null];
            $this->palette = ShareCardPalette::artwork($artwork['colors']) ?? $this->palette;
        }

        if ($lineKeys !== []) {
            $this->lines = $this->lines($song, $lineKeys);
        }

        if ($this->lines === []) {
            $this->appearance = $this->appearance($song);
        } else {
            $this->url = route('songs.details', ['song' => $song, 'lines' => implode('.', $lineKeys)]);
        }
    }

    /**
     * The address and colors of a song's artwork on Apple Music.
     *
     * @param Song $song
     *
     * @return array
     */
    public static function songArtwork(Song $song): array
    {
        if (empty($song->am_id)) {
            return [];
        }

        try {
            $artwork = app(AppleMusicService::class)->catalogSong((int) $song->am_id)['artwork'] ?? null;
        } catch (AppleMusicUnavailableException) {
            return [];
        }

        if ($artwork === null) {
            return [];
        }

        $colors = Cache::remember('share-card.colors.' . $song->am_id, now()->addDay(), function () use ($artwork) {
            $response = rescue(fn () => Http::timeout(5)->get(str_replace(['{w}', '{h}'], '100', $artwork['url'])), report: false);

            return $response?->successful() ? ShareCardPalette::colorfulColors($response->body()) : [];
        });

        return [
            'url' => str_replace(['{w}', '{h}'], '600', $artwork['url']),
            'colors' => $colors === [] ? $artwork['colors'] : [$colors[0], ...$colors],
        ];
    }

    /**
     * The picked lines with their pronunciation.
     *
     * @param Song     $song
     * @param string[] $lineKeys
     *
     * @return array
     */
    private function lines(Song $song, array $lineKeys): array
    {
        $lines = SongLyric::where('song_id', '=', $song->id)
            ->where('status', '=', 'approved')
            ->orderByDesc('id')
            ->first()
            ?->lines()
            ->whereIn('line_key', $lineKeys)
            ->get()
            ->groupBy('kind');
        $transliterations = $lines?->get('transliteration')?->keyBy('line_key');

        return collect($lines?->get('original'))
            ->map(function (SongLyricLine $line) use ($transliterations) {
                $pronunciation = $transliterations?->get($line->line_key)?->text;

                return [
                    'text' => $line->text,
                    'pronunciation' => $pronunciation === null || trim($pronunciation) === trim($line->text) ? null : $pronunciation,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * The anime a song plays in.
     *
     * @param Song $song
     *
     * @return array|null
     */
    private function appearance(Song $song): ?array
    {
        $anime = $song->anime()->with(['media', 'translation'])->limit(self::MAXIMUM_APPEARANCES)->get();

        if ($anime->isEmpty()) {
            return null;
        }

        $count = $song->anime()->count();
        $usages = $song->mediaSongs()
            ->where('model_type', '=', Anime::class)
            ->whereIn('model_id', $anime->modelKeys())
            ->get();
        $types = $usages->map(fn (MediaSong $usage) => $usage->type?->value)->unique();

        return [
            'title' => $count === 1 ? $anime->first()->title : __(':x Anime', ['x' => $count]),
            'detail' => match (true) {
                $count === 1 => $this->usage($usages->first()),
                $types->count() === 1 => $this->songType($types->first()),
                default => null,
            },
            'artworks' => self::posters($anime),
        ];
    }

    /**
     * The type of a song with the episodes it plays in.
     *
     * @param MediaSong|null $usage
     *
     * @return string|null
     */
    private function usage(?MediaSong $usage): ?string
    {
        $type = $this->songType($usage?->type?->value);
        $episodes = (string) $usage?->episodes;

        return match (true) {
            $type === null => null,
            ctype_digit($episodes) => __(':x · Episode :y', ['x' => $type, 'y' => $episodes]),
            preg_match('/^\d+-\d+$/', $episodes) === 1 => __(':x · Episodes :y', ['x' => $type, 'y' => $episodes]),
            default => $type,
        };
    }

    /**
     * The name of a song type.
     *
     * @param int|null $type
     *
     * @return string|null
     */
    private function songType(?int $type): ?string
    {
        return match ($type) {
            SongType::Opening => __('Opening'),
            SongType::Ending => __('Ending'),
            SongType::Background => __('Insert Song'),
            default => null,
        };
    }

    // MARK: - Library

    /**
     * Shows what a person tracked of the page.
     *
     * @param User $user
     *
     * @return void
     */
    public function showEntry(User $user): void
    {
        $model = $this->model;

        if (!self::isTrackable($model)) {
            return;
        }

        $status = match (true) {
            $model instanceof Season => $this->watchedCount($model, $user) ?: null,
            $model instanceof Episode => $user->hasWatched($model) ? 1 : null,
            default => $model->library()->where('user_id', '=', $user->id)->first()?->status,
        };
        $rating = (float) MediaRating::withoutGlobalScope(MorphTvRatingScope::class)
            ->where('user_id', '=', $user->id)
            ->where('model_type', '=', $model->getMorphClass())
            ->where('model_id', '=', $model->getKey())
            ->value('rating');

        $this->showState($status === null ? null : (int) $status, $rating > 0 ? $rating : null, $user);
    }

    /**
     * Shows a library state with the person it belongs to when known.
     *
     * @param int|null   $status
     * @param float|null $rating
     * @param User|null  $user
     *
     * @return void
     */
    public function showState(?int $status, ?float $rating, ?User $user = null): void
    {
        if (!self::isTrackable($this->model)) {
            return;
        }

        $statusName = $status === null ? null : $this->statusName($status);

        if ($statusName === null && $rating === null) {
            return;
        }

        $this->entry = [
            'status' => $statusName,
            'statusValue' => $status,
            'rating' => $rating,
            'image' => $user === null ? null : self::image($user->getFirstMedia(MediaCollection::Profile), 'circle', 'user_profile', true),
        ];
    }

    /**
     * Whether people can track the given page.
     *
     * @param Model $model
     *
     * @return bool
     */
    public static function isTrackable(Model $model): bool
    {
        return in_array($model::class, [Anime::class, Manga::class, Game::class, LiveAction::class, Season::class, Episode::class], true);
    }

    /**
     * Returns the title people can add to their library.
     *
     * @return Anime|Manga|Game|LiveAction|null
     */
    public function libraryTitle(): Anime|Manga|Game|LiveAction|null
    {
        return $this->model instanceof Anime || $this->model instanceof Manga || $this->model instanceof Game || $this->model instanceof LiveAction ? $this->model : null;
    }

    /**
     * Returns the content for clients that draw the card themselves.
     *
     * @return array
     */
    public function forClient(): array
    {
        $image = fn (?array $image) => $image === null ? null : [
            'url' => $image['url'],
            'shape' => $image['shape'],
            'position' => $image['position'],
        ];

        return [
            'name' => $this->name,
            'detail' => $this->detail,
            'url' => $this->url,
            'artwork' => $image($this->artwork),
            'banner' => $image($this->banner),
            'baseColor' => $this->palette->base,
            'accentColors' => $this->palette->accents,
            'relatedArtworks' => array_map($image, $this->relatedArtworks),
            'credit' => $this->credit === null ? null : [
                'image' => $image($this->credit['image']),
                'text' => $this->credit['text'],
            ],
            'stats' => $this->stats,
            'showsStats' => $this->alwaysShowsStats,
            'appearance' => $this->appearance === null ? null : [
                'title' => $this->appearance['title'],
                'detail' => $this->appearance['detail'],
                'artworks' => array_map($image, $this->appearance['artworks']),
            ],
            'lines' => $this->lines,
            'library' => $this->library === null ? null : [
                'kind' => $this->library->kind,
                'status' => $this->library->status,
                'numbers' => array_keys($this->library->values),
                'titles' => $this->library->titles
                    ->map(fn (Anime|Manga|Game|LiveAction $title, int $index) => [
                        'id' => (string) $title->id,
                        'title' => $title->title,
                        'artwork' => $image($this->titleArtworks[$index]),
                    ])
                    ->all(),
            ],
            'appleMusicID' => $this->appleMusicID === null ? null : (int) $this->appleMusicID,
            'entry' => $this->entry === null ? null : [
                'status' => $this->entry['status'],
                'rating' => $this->entry['rating'],
                'image' => $image($this->entry['image']),
            ],
        ];
    }

    /**
     * The name of a library status, or the progress of a season.
     *
     * @param int $status
     *
     * @return string|null
     */
    private function statusName(int $status): ?string
    {
        if ($this->model instanceof Episode) {
            return $status === 1 ? __('Watched') : null;
        }

        if ($this->model instanceof Season) {
            $episodeCount = $this->model->episodes()->count();

            return $status > 0 && $status <= $episodeCount ? __(':x of :y', ['x' => $status, 'y' => $episodeCount]) : null;
        }

        if (!UserLibraryStatus::hasValue($status)) {
            return null;
        }

        return __(match (true) {
            $this->model instanceof Manga => UserLibraryStatus::getMangaDescription($status),
            $this->model instanceof Game => UserLibraryStatus::getGameDescription($status),
            default => UserLibraryStatus::getAnimeDescription($status),
        });
    }

    /**
     * The number of episodes a person watched of a season.
     *
     * @param Season $season
     * @param User   $user
     *
     * @return int
     */
    private function watchedCount(Season $season, User $user): int
    {
        return $user->userWatchedEpisodes()
            ->completed()
            ->whereIn('episode_id', $season->episodes()->select('id'))
            ->distinct()
            ->count('episode_id');
    }

    // MARK: - Images

    /**
     * Fills the images and the colors of the card.
     *
     * @param Media|null $artwork
     * @param Media|null $banner
     * @param string     $shape
     * @param string     $placeholder
     *
     * @return void
     */
    private function fillImages(?Media $artwork, ?Media $banner, string $shape, string $placeholder): void
    {
        $this->artwork = self::image($artwork, $shape, $placeholder);
        $this->banner = $banner === null ? null : self::image($banner, 'wide', $placeholder);
        $this->palette = ShareCardPalette::media($artwork) ?? ShareCardPalette::media($banner) ?? ShareCardPalette::standard();
    }

    /**
     * Describes an image and its shape.
     *
     * @param Media|null $media
     * @param string     $shape
     * @param string     $placeholder
     * @param bool       $isSmall
     *
     * @return array
     */
    private static function image(?Media $media, string $shape, string $placeholder, bool $isSmall = false): array
    {
        $path = 'images/placeholders/' . $placeholder . '.webp';
        $position = $media?->objectPositionStyle() ?? 'center';

        return [
            'url' => $media === null ? asset($path) : ($isSmall ? $media->smallestCopyUrl() : $media->getFullUrl()),
            'placeholder' => $media === null ? $path : null,
            'shape' => $shape,
            // Faces sit near the top of tall pictures without a focal point.
            'position' => $shape === 'circle' && $position === 'center' ? '50% 12%' : $position,
        ];
    }

    /**
     * Describes the posters of the given anime.
     *
     * @param Collection $anime
     *
     * @return array
     */
    private static function posters(Collection $anime): array
    {
        return $anime
            ->map(fn (Anime $title) => self::image($title->getFirstMedia(MediaCollection::Poster), 'poster', 'anime_poster', true))
            ->all();
    }

    // MARK: - Text

    /**
     * Joins the known details on one line.
     *
     * @param array $details
     *
     * @return string|null
     */
    private static function detail(array $details): ?string
    {
        return implode(' · ', array_filter($details)) ?: null;
    }

    /**
     * The first three numbers worth showing.
     *
     * @param array $stats
     *
     * @return array
     */
    private static function leadingStats(array $stats): array
    {
        return array_slice(array_values(array_filter($stats)), 0, 3);
    }

    /**
     * The average rating of rated pages.
     *
     * @param float|null $average
     *
     * @return array|null
     */
    private static function rating(?float $average): ?array
    {
        // Some games carry an average on a scale of ten.
        return $average > 0 && $average <= 5 ? ['value' => Number::format($average, 1, locale: icu_locale()), 'label' => __('Rating')] : null;
    }

    /**
     * The rank of pages near the top.
     *
     * @param int|null $rank
     *
     * @return array|null
     */
    private static function rank(?int $rank): ?array
    {
        return $rank > 0 && $rank <= self::LOWEST_RANK ? ['value' => '#' . $rank, 'label' => __('Rank')] : null;
    }

    /**
     * A count of at least two.
     *
     * @param int|null $count
     * @param string   $label
     *
     * @return array|null
     */
    private static function count(?int $count, string $label): ?array
    {
        return $count > 1 ? ['value' => number_shorten($count, 0, true), 'label' => $label] : null;
    }
}
