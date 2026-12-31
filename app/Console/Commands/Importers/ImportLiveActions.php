<?php

namespace App\Console\Commands\Importers;

use App\Enums\CastRole;
use App\Enums\DayOfWeek;
use App\Enums\Language;
use App\Enums\LanguageSupportType;
use App\Enums\MediaCollection;
use App\Enums\MediaRelationType;
use App\Enums\Source;
use App\Enums\StaffRole;
use App\Enums\Status;
use App\Enums\StudioType;
use App\Enums\TitleType;
use App\Enums\VideoSource;
use App\Enums\VideoType;
use App\Models\Anime;
use App\Models\Casting;
use App\Models\Character;
use App\Models\CharacterTranslation;
use App\Models\GenreTranslation;
use App\Models\LiveAction;
use App\Models\LiveActionTranslation;
use App\Models\Manga;
use App\Models\MediaCast;
use App\Models\MediaFranchise;
use App\Models\MediaGenre;
use App\Models\MediaLanguage;
use App\Models\MediaProvider;
use App\Models\MediaRelation;
use App\Models\MediaStaff;
use App\Models\MediaStat;
use App\Models\MediaStudio;
use App\Models\MediaTheme;
use App\Models\ParentalGuideStat;
use App\Models\Person;
use App\Models\Provider;
use App\Models\Studio;
use App\Models\ThemeTranslation;
use App\Models\Video;
use App\Observers\ContributionObserver;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Laravel\Pulse\Facades\Pulse;
use Laravel\Telescope\Telescope;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileCannotBeAdded;
use Spatie\MediaLibrary\MediaCollections\Exceptions\UnreachableUrl;

class ImportLiveActions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:live_actions
                            {path? : The collected titles}
                            {--people= : What is known about the people in the collected titles}
                            {--limit=0 : Only handle the first titles}
                            {--images : Add the missing images of imported titles and people}
                            {--revert= : Remove everything added by the run that started at this time}
                            {--remove=* : Remove the titles with these IDs and everything only they use}
                            {--dry-run : Report what would change without writing it}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Imports the live action titles related to anime and manga.';

    /**
     * The number of billed people kept without a known character.
     *
     * @var int
     */
    protected const int BILLED_PEOPLE = 40;

    /**
     * The roles without a character name.
     *
     * @var string
     */
    protected const string GENERIC_ROLE = '/^(?-i:[a-z]|\d)|\b(?:self|himself|herself|themselves|narrator|nurse|doctor|teacher|student|police|officer|detective|reporter|announcer|customer|employee|staff|boy|girl|man|woman|men|women|guy|lady|mother|father|mom|dad|wife|husband|son|daughter|brother|sister|grandmother|grandfather|boss|manager|owner|clerk|waiter|waitress|driver|guard|soldier|villager|passerby|extra|guest|host|voice|singer|dancer|president|chairman|principal|secretary|receptionist|thug|gangster|yakuza|member|leader|role|director|producer|kid|child|cameo|uncredited|various|additional)\b/iu';

    /**
     * The words found in roles without a character name.
     *
     * @var string[]
     */
    protected const array ROLE_WORDS = [
        'alien', 'anchor', 'assassin', 'assistant', 'astronaut', 'attendant', 'audience', 'aide', 'aunt',
        'baby', 'bandit', 'bartender', 'bellhop', 'biologist', 'bodyguard', 'boyfriend', 'burglar', 'butler',
        'cameraman', 'cell', 'chef', 'children', 'classmate', 'cleaner', 'client', 'colleague', 'controller', 'convict', 'correspondent', 'cosplayer', 'couple', 'coworker', 'creature', 'crew', 'criminal',
        'dealer', 'employer', 'engineer', 'entertainer', 'farmer', 'firefighter', 'fireman', 'fisherman', 'friend',
        'geisha', 'gentleman', 'gentlemen', 'geologist', 'ghost', 'girlfriend', 'goer', 'goon', 'grandma', 'grandpa',
        'henchman', 'henchmen', 'hostage', 'hostess', 'infant', 'interviewee', 'interviewer', 'islander',
        'journalist', 'judge', 'landlady', 'landlord', 'lawyer', 'lover', 'maid', 'mannequin', 'monster', 'mutant',
        'narration', 'newscaster', 'official', 'operator', 'passenger', 'patron', 'people', 'person', 'photographer', 'pilot', 'platelet', 'policeman', 'policemen', 'policewoman', 'postman', 'prisoner', 'proprietor', 'psychologist', 'punk',
        'referee', 'representative', 'resident', 'retainer', 'robber', 'schoolmate', 'scientist', 'seller', 'servant', 'sniper', 'speaking', 'staffer', 'stalker', 'subordinate', 'survivor',
        'tourist', 'trainee', 'trainer', 'tramp', 'uncle', 'vampire', 'vendor', 'victim', 'visitor', 'worker', 'zombie',
    ];

    /**
     * The titles that need a name to be a character.
     *
     * @var string[]
     */
    protected const array ROLE_TITLES = [
        'abbot', 'admiral', 'agent', 'ambassador', 'baron', 'boxer', 'captain', 'chief', 'colonel', 'commander', 'counselor',
        'duchess', 'duke', 'editor', 'elder', 'emperor', 'empress', 'envoy', 'executive', 'general', 'guide', 'hunter',
        'inspector', 'investigator', 'king', 'lieutenant', 'lord', 'madam', 'major', 'marquess', 'master', 'mayor', 'minister', 'miss', 'mistress', 'monk',
        'ninja', 'player', 'priest', 'priestess', 'prince', 'princess', 'prof', 'professor', 'queen', 'samurai', 'sergeant', 'shogun', 'supervisor', 'viscount', 'warrior',
    ];

    /**
     * The website of each watch service.
     *
     * @var string[]
     */
    protected const array PROVIDER_HOSTS = [
        'netflix.com' => 'netflix',
        'disneyplus.com' => 'disney-plus',
        'primevideo.com' => 'prime-video',
        'crunchyroll.com' => 'crunchyroll',
        'tv.apple.com' => 'apple-tv',
        'hidive.com' => 'hidive',
        'abema.tv' => 'abema',
        'bilibili.tv' => 'bilibili',
        'iq.com' => 'iqiyi',
    ];

    /**
     * The networks that only stream.
     *
     * @var string[]
     */
    protected const array STREAMING_NETWORKS = ['Netflix', 'Prime Video', 'Amazon Prime Video', 'Disney+', 'Hulu', 'Hulu Japan', 'dTV', 'Lemino', 'U-NEXT', 'ABEMA', 'FOD', 'Paravi', 'YouTube', 'iQiyi', 'Tencent Video', 'Youku', 'Viki', 'TVING', 'WATCHA', 'Apple TV', 'Crunchyroll', 'Telasa', 'GYAO!', 'LINE TV'];

    /**
     * The searchable kinds a run adds, with the relations their search entries read.
     *
     * @var array
     */
    protected const array SEARCHED_RELATIONS = [
        LiveAction::class => ['genres', 'mediaLanguages', 'mediaStat', 'themes', 'translations'],
        Character::class => ['mediaStat', 'translations'],
        Studio::class => ['mediaStat'],
        Person::class => [],
    ];

    /**
     * The time the run started.
     *
     * @var Carbon
     */
    protected Carbon $startedAt;

    /**
     * What happened during the run.
     *
     * @var int[]
     */
    protected array $counts = [];

    /**
     * What is known about each collected person.
     *
     * @var array
     */
    protected array $knownPeople = [];

    /**
     * The catalog people sharing a name with a collected person.
     *
     * @var array
     */
    protected array $peopleByName = [];

    /**
     * The catalog people keyed by an outside number.
     *
     * @var array
     */
    protected array $peopleByNumber = ['mal' => [], 'wikidata' => []];

    /**
     * The catalog person of each collected person.
     *
     * @var int[]
     */
    protected array $resolvedPeople = [];

    /**
     * The characters added for each source.
     *
     * @var array
     */
    protected array $addedCharacters = [];

    /**
     * The studios keyed by simplified name.
     *
     * @var int[]
     */
    protected array $studioIDs = [];

    /**
     * The networks without a studio in the catalog.
     *
     * @var int[]
     */
    protected array $unknownNetworks = [];

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $path = (string) $this->argument('path');

        if ($this->option('revert') === null && $this->option('remove') === [] && !is_file($path)) {
            $this->error('No file at ' . $path . '.');

            return Command::FAILURE;
        }

        Pulse::stopRecording();
        Telescope::stopRecording();
        $this->startedAt = now()->startOfSecond();

        try {
            if ($this->option('dry-run')) {
                $this->warn('Dry run. Nothing will be written.');
            }

            ContributionObserver::withoutRecording(fn () => match (true) {
                $this->option('revert') !== null => $this->revert(Carbon::parse($this->option('revert'))),
                $this->option('remove') !== [] => $this->remove($this->option('remove')),
                $this->option('images') => $this->importImages($path),
                default => $this->import($path),
            });
        } catch (RequestException $exception) {
            $this->report();
            $this->reportThrottling($exception);

            return Command::FAILURE;
        } finally {
            Pulse::startRecording();
            Telescope::startRecording();
        }

        return Command::SUCCESS;
    }

    /**
     * The collected entries of a file.
     *
     * @param string $path
     *
     * @return LazyCollection
     */
    protected function entries(string $path): LazyCollection
    {
        $limit = (int) $this->option('limit');
        $entries = $this->lines($path);

        return $limit > 0 ? $entries->take($limit) : $entries;
    }

    /**
     * The decoded lines of a file.
     *
     * @param string $path
     *
     * @return LazyCollection
     */
    protected function lines(string $path): LazyCollection
    {
        return LazyCollection::make(function () use ($path) {
            $handle = fopen($path, 'rb');

            try {
                while (($line = fgets($handle)) !== false) {
                    yield json_decode($line, true, flags: JSON_THROW_ON_ERROR);
                }
            } finally {
                fclose($handle);
            }
        });
    }

    /**
     * Import the collected titles.
     *
     * @param string $path
     *
     * @return void
     */
    protected function import(string $path): void
    {
        $this->loadKnownPeople();
        $this->loadCatalogPeople($path);
        $this->loadStudios();

        $genreIDs = GenreTranslation::where('locale', '=', 'en')->pluck('genre_id', 'name')->all();
        $themeIDs = ThemeTranslation::where('locale', '=', 'en')->pluck('theme_id', 'name')->all();
        $providerIDs = Provider::withoutGlobalScopes()->whereNull('deleted_at')->pluck('id', 'slug')->all();
        $hasTable = DB::getSchemaBuilder()->hasTable(LiveAction::TABLE_NAME);
        $order = [];

        foreach (array_keys(self::SEARCHED_RELATIONS) as $class) {
            $class::disableSearchSyncing();
        }

        foreach ($this->entries($path) as $entry) {
            if ($entry['adult']) {
                $this->count('adult titles left out');
                continue;
            }

            if ($hasTable && $this->isKnown($entry)) {
                $this->count('titles already there');
                continue;
            }

            if ($this->option('dry-run')) {
                $this->describe($entry);
                continue;
            }

            $liveAction = DB::transaction(function () use ($entry, $genreIDs, $themeIDs, $providerIDs) {
                $liveAction = new LiveAction();
                $liveAction->timestamps = false;
                $liveAction->forceFill($this->attributes($entry) + $this->timestamps());
                $liveAction->save();

                $this->addTranslations($liveAction, $entry);
                $this->addRows($liveAction, MediaGenre::TABLE_NAME, 'genre_id', array_intersect_key($genreIDs, array_flip($this->genreNames($entry))));
                $this->addRows($liveAction, MediaTheme::TABLE_NAME, 'theme_id', array_intersect_key($themeIDs, array_flip($entry['themes'])));
                $this->addFranchises($liveAction, $entry);
                $this->addStudios($liveAction, $entry);
                $this->addLanguage($liveAction, $entry);
                $this->addWatchLinks($liveAction, $entry, $providerIDs);
                $this->addTrailer($liveAction, $entry);
                $this->addSourceRelations($liveAction, $entry);
                $this->addCast($liveAction, $entry);
                $this->addStaff($liveAction, $entry);

                return $liveAction;
            });

            $this->count('titles added');
            $order[] = ['id' => $liveAction->id, 'wikidata' => $entry['wikidata'], 'before' => $entry['before'], 'after' => $entry['after']];
        }

        $this->addOrderRelations($order);
        $this->report();

        if (!$this->option('dry-run')) {
            $this->addToSearch();
        }
    }

    /**
     * Add everything from the run to the search index.
     *
     * @return void
     */
    protected function addToSearch(): void
    {
        foreach (self::SEARCHED_RELATIONS as $class => $relations) {
            $class::withoutGlobalScopes()
                ->where($class::TABLE_NAME . '.created_at', '=', $this->startedAt)
                ->with($relations)
                ->chunkById(200, fn ($entries) => $entries->searchable());
            $class::enableSearchSyncing();
        }
    }

    /**
     * The English names of the genres of a title.
     *
     * @param array $entry
     *
     * @return string[]
     */
    protected function genreNames(array $entry): array
    {
        // Hollywood takes on Japanese monsters don't count.
        return $entry['tokusatsu'] && $entry['country'] === 'jp'
            ? [...$entry['genres'], 'Tokusatsu']
            : $entry['genres'];
    }

    /**
     * The timestamps of every row in the run.
     *
     * @return Carbon[]
     */
    protected function timestamps(): array
    {
        return ['created_at' => $this->startedAt, 'updated_at' => $this->startedAt];
    }

    /**
     * Whether the title was imported before.
     *
     * @param array $entry
     *
     * @return bool
     */
    protected function isKnown(array $entry): bool
    {
        return DB::table(LiveAction::TABLE_NAME)
            ->where('wikidata_id', '=', $entry['wikidata'])
            ->when($entry['movie'], fn ($query, $number) => $query->orWhere('tmdb_movie_id', '=', $number))
            ->when($entry['tv'], fn ($query, $number) => $query->orWhere('tmdb_tv_id', '=', $number))
            ->when($entry['imdb'], fn ($query, $number) => $query->orWhere('imdb_id', '=', $number))
            ->exists();
    }

    /**
     * The columns of a title.
     *
     * @param array $entry
     *
     * @return array
     */
    protected function attributes(array $entry): array
    {
        $startedAt = Carbon::parse($entry['started']);
        $isMovie = $entry['movie'] !== null;
        $isStreamed = !empty($entry['networks']) && array_diff($entry['networks'], self::STREAMING_NETWORKS) === [];
        $isSingle = $entry['episodes'] === 1 && $entry['state'] === 'finished';

        return [
            'imdb_id' => $entry['imdb'],
            'tmdb_movie_id' => $entry['movie'],
            'tmdb_tv_id' => $entry['tv'],
            'wikidata_id' => $entry['wikidata'],
            'original_title' => Str::limit($entry['original_title'], 277),
            'synonym_titles' => $entry['synonyms'],
            'website_urls' => $entry['links'],
            'country_id' => $entry['country'],
            'tv_rating_id' => $entry['rating'],
            'media_type_id' => match (true) {
                $isMovie => TitleType::LiveActionMovie,
                $isSingle => TitleType::LiveActionTVSpecial,
                $isStreamed => TitleType::LiveActionWebSeries,
                default => TitleType::LiveActionTV,
            },
            'source_id' => $this->sourceID($entry),
            'status_id' => match (true) {
                $startedAt->isFuture() => Status::LiveActionNotAiringYet,
                $isMovie, $entry['state'] === 'finished' => Status::LiveActionFinishedAiring,
                $entry['state'] === 'airing' => Status::LiveActionCurrentlyAiring,
                default => Status::LiveActionToBeAnnounced,
            },
            'is_nsfw' => $entry['adult'],
            'video_url' => $entry['video'] === null ? null : 'https://www.youtube.com/watch?v=' . $entry['video'],
            'duration' => $entry['duration'],
            'air_day' => $isMovie || $isStreamed || $isSingle ? null : DayOfWeek::fromValue($startedAt->dayOfWeek)->value,
            'episode_count' => $isMovie ? 1 : $entry['episodes'],
            'season_count' => $entry['seasons'],
            'started_at' => $startedAt,
            'ended_at' => match (true) {
                $isMovie => $startedAt,
                $entry['state'] === 'finished' => $entry['ended'],
                default => null,
            },
        ];
    }

    /**
     * The kind of work the title is adapted from.
     *
     * @param array $entry
     *
     * @return int
     */
    protected function sourceID(array $entry): int
    {
        if (!empty($entry['manga'])) {
            $types = DB::table(Manga::TABLE_NAME)->whereIn('id', $entry['manga'])->pluck('media_type_id')->map(intval(...))->all();

            return match (true) {
                array_intersect([TitleType::MangaManga, TitleType::MangaOneShot], $types) !== [] => Source::Manga,
                in_array(TitleType::MangaLightNovel, $types, true) => Source::LightNovel,
                in_array(TitleType::MangaNovel, $types, true) => Source::Novel,
                default => Source::Manga,
            };
        }

        if (!empty($entry['anime'])) {
            $sourceID = (int) DB::table(Anime::TABLE_NAME)->whereIn('id', $entry['anime'])->orderBy('started_at')->value('source_id');

            return in_array($sourceID, [0, Source::Unknown, Source::Original], true) ? Source::Other : $sourceID;
        }

        return $entry['tokusatsu'] ? Source::Original : Source::Unknown;
    }

    /**
     * Add the names and synopses of a title.
     *
     * @param LiveAction $liveAction
     * @param array      $entry
     *
     * @return void
     */
    protected function addTranslations(LiveAction $liveAction, array $entry): void
    {
        $rows = [];

        foreach ($entry['translations'] as $locale => $translation) {
            if (Language::fromCode($locale) === null) {
                continue;
            }

            $rows[] = [
                'live_action_id' => $liveAction->id,
                'locale' => $locale,
                'title' => Str::limit($translation['title'], 277),
                'synopsis' => $translation['synopsis'] ?: null,
                'tagline' => $translation['tagline'] ? Str::limit($translation['tagline'], 250) : null,
            ] + $this->timestamps();
        }

        DB::table(LiveActionTranslation::TABLE_NAME)->insert($rows);
        $this->count('translations', count($rows));
    }

    /**
     * Link a title to other entries.
     *
     * @param LiveAction $liveAction
     * @param string     $table
     * @param string     $column
     * @param int[]      $ids
     *
     * @return void
     */
    protected function addRows(LiveAction $liveAction, string $table, string $column, array $ids): void
    {
        $rows = array_map(fn (int $id) => [
            'model_type' => LiveAction::class,
            'model_id' => $liveAction->id,
            $column => $id,
        ] + $this->timestamps(), array_values(array_unique($ids)));

        DB::table($table)->insert($rows);
        $this->count($table, count($rows));
    }

    /**
     * Add the franchises of the works a title is adapted from.
     *
     * @param LiveAction $liveAction
     * @param array      $entry
     *
     * @return void
     */
    protected function addFranchises(LiveAction $liveAction, array $entry): void
    {
        $franchiseIDs = DB::table(MediaFranchise::TABLE_NAME)
            ->whereNull('deleted_at')
            ->where(fn ($query) => $query
                ->where(fn ($query) => $query->where('model_type', '=', Manga::class)->whereIn('model_id', $entry['manga']))
                ->orWhere(fn ($query) => $query->where('model_type', '=', Anime::class)->whereIn('model_id', $entry['anime'])))
            ->pluck('franchise_id')
            ->all();

        $this->addRows($liveAction, MediaFranchise::TABLE_NAME, 'franchise_id', $franchiseIDs);
    }

    /**
     * Add the companies behind a title.
     *
     * @param LiveAction $liveAction
     * @param array      $entry
     *
     * @return void
     */
    protected function addStudios(LiveAction $liveAction, array $entry): void
    {
        $rows = [];

        foreach ($this->studioRoles($entry) as $studioID => $roles) {
            $rows[] = [
                'model_type' => LiveAction::class,
                'model_id' => $liveAction->id,
                'studio_id' => $studioID,
                'is_licensor' => false,
                'is_producer' => in_array('is_producer', $roles, true),
                'is_studio' => in_array('is_studio', $roles, true),
                'is_publisher' => false,
                'is_developer' => false,
            ] + $this->timestamps();
        }

        DB::table(MediaStudio::TABLE_NAME)->insert($rows);
        $this->count('studios', count($rows));
    }

    /**
     * The roles of each catalog studio in a title.
     *
     * @param array $entry
     *
     * @return array
     */
    protected function studioRoles(array $entry): array
    {
        $roles = [];

        foreach (['studios' => 'is_studio', 'distributors' => 'is_producer'] as $kind => $role) {
            foreach ($entry[$kind] as [$name, $japaneseName]) {
                $studioID = $this->studioID($name, $japaneseName) ?? $this->addStudio($name, $japaneseName);
                $roles[$studioID][] = $role;
            }
        }

        foreach ($entry['networks'] as $network) {
            $studioID = $this->studioID($network);

            if ($studioID === null) {
                $this->unknownNetworks[$network] = ($this->unknownNetworks[$network] ?? 0) + 1;
                continue;
            }

            $roles[$studioID][] = 'is_producer';
        }

        return $roles;
    }

    /**
     * The catalog studio with one of the given names.
     *
     * @param string $name
     * @param string $japaneseName
     *
     * @return int|null
     */
    protected function studioID(string $name, string $japaneseName = ''): ?int
    {
        return $this->studioIDs[self::studioKey($name)] ?? $this->studioIDs[self::studioKey($japaneseName)] ?? null;
    }

    /**
     * Add a film company to the catalog.
     *
     * @param string $name
     * @param string $japaneseName
     *
     * @return int
     */
    protected function addStudio(string $name, string $japaneseName): int
    {
        $this->count('studios added');

        if ($this->option('dry-run')) {
            $studioID = -count($this->studioIDs);
        } else {
            $studio = new Studio();
            $studio->timestamps = false;
            $studio->forceFill([
                'type' => StudioType::Act,
                'name' => $name ?: $japaneseName,
                'japanese_name' => $japaneseName ?: null,
            ] + $this->timestamps());
            $studio->save();
            $studioID = $studio->id;
        }

        foreach (array_filter([self::studioKey($name), self::studioKey($japaneseName)]) as $key) {
            $this->studioIDs[$key] = $studioID;
        }

        return $studioID;
    }

    /**
     * Add the language a title was filmed in.
     *
     * @param LiveAction $liveAction
     * @param array      $entry
     *
     * @return void
     */
    protected function addLanguage(LiveAction $liveAction, array $entry): void
    {
        $languageID = $this->languageID($entry);

        if ($languageID === null) {
            return;
        }

        DB::table(MediaLanguage::TABLE_NAME)->insert([
            'model_type' => LiveAction::class,
            'model_id' => $liveAction->id,
            'language_id' => $languageID,
            'type' => LanguageSupportType::Audio,
        ] + $this->timestamps());
        $this->count('languages');
    }

    /**
     * The language a title was filmed in.
     *
     * @param array $entry
     *
     * @return int|null
     */
    protected function languageID(array $entry): ?int
    {
        return $entry['language'] === null ? null : Language::fromCode($entry['language'])?->value;
    }

    /**
     * Add the pages a title can be watched on.
     *
     * @param LiveAction $liveAction
     * @param array      $entry
     * @param int[]      $providerIDs
     *
     * @return void
     */
    protected function addWatchLinks(LiveAction $liveAction, array $entry, array $providerIDs): void
    {
        foreach ($entry['links'] as $link) {
            $host = Str::chopStart((string) parse_url($link, PHP_URL_HOST), 'www.');
            $providerID = $providerIDs[self::PROVIDER_HOSTS[$host] ?? ''] ?? null;

            if ($providerID === null || !str_starts_with($link, 'https://') || strlen($link) > 255 || strlen((string) parse_url($link, PHP_URL_PATH)) < 4) {
                continue;
            }

            $this->count('watch links', DB::table(MediaProvider::TABLE_NAME)->insertOrIgnore([
                'model_type' => LiveAction::class,
                'model_id' => $liveAction->id,
                'provider_id' => $providerID,
                'url' => $link,
            ] + $this->timestamps()));
        }
    }

    /**
     * Add the trailer of a title.
     *
     * @param LiveAction $liveAction
     * @param array      $entry
     *
     * @return void
     */
    protected function addTrailer(LiveAction $liveAction, array $entry): void
    {
        if ($entry['video'] === null) {
            return;
        }

        DB::table(Video::TABLE_NAME)->insert([
            'videoable_type' => LiveAction::class,
            'videoable_id' => $liveAction->id,
            'language_id' => $this->languageID($entry) ?? Language::Japanese,
            'source' => VideoSource::YouTube,
            'code' => $entry['video'],
            'type' => VideoType::Trailer,
            'is_sub' => false,
            'is_dub' => false,
            'order' => 1,
        ] + $this->timestamps());
        $this->count('trailers');
    }

    /**
     * Connect a title with the works it's adapted from.
     *
     * @param LiveAction $liveAction
     * @param array      $entry
     *
     * @return void
     */
    protected function addSourceRelations(LiveAction $liveAction, array $entry): void
    {
        foreach ([Manga::class => $entry['manga'], Anime::class => $entry['anime']] as $class => $ids) {
            foreach ($class::withoutGlobalScopes()->whereNull('deleted_at')->whereKey($ids)->pluck('id') as $id) {
                $this->addRelation(LiveAction::class, $liveAction->id, MediaRelationType::Adaptation, $class, $id);
                $this->addRelation($class, $id, MediaRelationType::Adaptation, LiveAction::class, $liveAction->id);
            }
        }
    }

    /**
     * Connect the titles that follow each other.
     *
     * @param array $order
     *
     * @return void
     */
    protected function addOrderRelations(array $order): void
    {
        $ids = array_column($order, 'id', 'wikidata');

        foreach ($order as $entry) {
            foreach (['before', 'after'] as $side) {
                foreach ($entry[$side] as $wikidataID) {
                    $relatedID = $ids[$wikidataID] ?? null;

                    if ($relatedID === null || $relatedID === $entry['id']) {
                        continue;
                    }

                    [$earlierID, $laterID] = $side === 'before' ? [$relatedID, $entry['id']] : [$entry['id'], $relatedID];
                    $this->addRelation(LiveAction::class, $earlierID, MediaRelationType::Sequel, LiveAction::class, $laterID);
                    $this->addRelation(LiveAction::class, $laterID, MediaRelationType::Prequel, LiveAction::class, $earlierID);
                }
            }
        }
    }

    /**
     * Add one relation.
     *
     * @param string $modelType
     * @param int    $modelID
     * @param int    $relation
     * @param string $relatedType
     * @param int    $relatedID
     *
     * @return void
     */
    protected function addRelation(string $modelType, int $modelID, int $relation, string $relatedType, int $relatedID): void
    {
        $this->count('relations', DB::table(MediaRelation::TABLE_NAME)->insertOrIgnore([
            'model_type' => $modelType,
            'model_id' => $modelID,
            'relation_id' => $relation,
            'related_type' => $relatedType,
            'related_id' => $relatedID,
        ] + $this->timestamps()));
    }

    /**
     * Add the cast of a title.
     *
     * @param LiveAction $liveAction
     * @param array      $entry
     *
     * @return void
     */
    protected function addCast(LiveAction $liveAction, array $entry): void
    {
        $rows = [];

        foreach ($this->cast($entry) as $member) {
            $casting = [
                'character_id' => $member['characterID'] ?? ($member['isNewCharacter'] ? $this->addCharacter($member['name'], $entry) : null),
                'person_id' => $this->personID($member['person']),
                'language_id' => $this->languageID($entry),
            ];
            $castingID = DB::table(Casting::TABLE_NAME)->where($casting)->value('id')
                ?? DB::table(Casting::TABLE_NAME)->insertGetId($casting + $this->timestamps());

            $rows[$castingID] ??= [
                'model_type' => LiveAction::class,
                'model_id' => $liveAction->id,
                'casting_id' => $castingID,
                'cast_role_id' => $member['roleID'],
            ] + $this->timestamps();
        }

        DB::table(MediaCast::TABLE_NAME)->insert(array_values($rows));
        $this->count('cast', count($rows));
    }

    /**
     * The cast of a title and the characters they play.
     *
     * @param array $entry
     *
     * @return array
     */
    protected function cast(array $entry): array
    {
        $characters = $this->relatedCharacters($entry);
        $cast = [];

        foreach ($entry['cast'] as $position => $member) {
            $name = self::characterName($member['character']);
            $match = $this->matchCharacter($name, $characters);

            if ($match === null && $position >= self::BILLED_PEOPLE) {
                continue;
            }

            $cast[] = [
                'person' => $member,
                'name' => $name,
                'characterID' => $match['id'] ?? null,
                'isNewCharacter' => $match === null && self::isCharacterName($name),
                'roleID' => $match['role'] ?? ($position === 0 ? CastRole::Protagonist : CastRole::SupportingCharacter),
            ];
            $this->count($match === null ? 'roles without a known character' : 'roles matched to a character');
        }

        return $cast;
    }

    /**
     * The characters of the works a title is adapted from.
     *
     * @param array $entry
     *
     * @return array
     */
    protected function relatedCharacters(array $entry): array
    {
        if (empty($entry['cast'])) {
            return [];
        }

        $rows = DB::table(MediaCast::TABLE_NAME)
            ->join(Casting::TABLE_NAME, Casting::TABLE_NAME . '.id', '=', MediaCast::TABLE_NAME . '.casting_id')
            ->join(Character::TABLE_NAME, Character::TABLE_NAME . '.id', '=', Casting::TABLE_NAME . '.character_id')
            ->join(CharacterTranslation::TABLE_NAME, CharacterTranslation::TABLE_NAME . '.character_id', '=', Character::TABLE_NAME . '.id')
            ->whereNull(MediaCast::TABLE_NAME . '.deleted_at')
            ->whereNull(Character::TABLE_NAME . '.deleted_at')
            ->where(CharacterTranslation::TABLE_NAME . '.locale', '=', 'en')
            ->where(fn ($query) => $query
                ->where(fn ($query) => $query->where('model_type', '=', Manga::class)->whereIn('model_id', $entry['manga']))
                ->orWhere(fn ($query) => $query->where('model_type', '=', Anime::class)->whereIn('model_id', $entry['anime'])))
            ->distinct()
            ->get([Character::TABLE_NAME . '.id', CharacterTranslation::TABLE_NAME . '.name', 'nicknames', 'cast_role_id']);
        $characters = [];

        foreach ($rows as $row) {
            $characters[$row->id] ??= ['id' => $row->id, 'role' => $row->cast_role_id, 'keys' => []];

            foreach ([$row->name, ...(json_decode($row->nicknames ?? '[]', true) ?: [])] as $name) {
                $characters[$row->id]['keys'][self::nameKey((string) $name)] = true;
            }
        }

        return $characters;
    }

    /**
     * The character with the given name.
     *
     * @param string $name
     * @param array  $characters
     *
     * @return array|null
     */
    protected function matchCharacter(string $name, array $characters): ?array
    {
        $key = self::nameKey($name);

        $matches = $key === '' ? [] : array_filter($characters, fn (array $character) => isset($character['keys'][$key]));

        if ($matches === [] && strlen($key) > 2) {
            $isSimilar = str_contains($key, ' ')
                ? fn (string $characterKey) => strlen($key) > 7 && str_contains($characterKey, ' ') && levenshtein($key, $characterKey) <= 1
                : fn (string $characterKey) => in_array($key, explode(' ', $characterKey), true);

            $matches = array_filter($characters, fn (array $character) => array_any(
                array_keys($character['keys']),
                fn (int|string $characterKey) => $isSimilar((string) $characterKey)
            ));
        }

        return count($matches) === 1 ? reset($matches) : null;
    }

    /**
     * Add a character to the catalog.
     *
     * @param string $name
     * @param array  $entry
     *
     * @return int
     */
    protected function addCharacter(string $name, array $entry): int
    {
        $key = self::nameKey($name);
        $sourceKeys = $this->sourceKeys($entry);
        $characterID = null;

        foreach ($sourceKeys as $sourceKey) {
            $characterID ??= $this->addedCharacters[$sourceKey][$key] ?? null;
        }

        if ($characterID === null) {
            $this->count('characters added');
            $characterID = $this->option('dry-run') ? 0 : $this->createCharacter($name);
        }

        foreach ($sourceKeys as $sourceKey) {
            $this->addedCharacters[$sourceKey][$key] = $characterID;
        }

        return $characterID;
    }

    /**
     * Create a character.
     *
     * @param string $name
     *
     * @return int
     */
    protected function createCharacter(string $name): int
    {
        $character = new Character();
        $character->timestamps = false;
        $character->fill(['name:en' => Str::limit($name, 277)]);
        $character->forceFill($this->timestamps());
        $character->save();

        return $character->id;
    }

    /**
     * The works and series that share characters with a title.
     *
     * @param array $entry
     *
     * @return string[]
     */
    protected function sourceKeys(array $entry): array
    {
        return array_unique([
            ...array_map(fn (int $id) => 'manga-' . $id, $entry['manga']),
            ...array_map(fn (int $id) => 'anime-' . $id, $entry['anime']),
            ...$entry['sources'],
            $entry['wikidata'],
            ...$entry['before'],
            ...$entry['after'],
        ]);
    }

    /**
     * Add the people who made a title.
     *
     * @param LiveAction $liveAction
     * @param array      $entry
     *
     * @return void
     */
    protected function addStaff(LiveAction $liveAction, array $entry): void
    {
        $rows = [];

        foreach ($entry['crew'] as $member) {
            $personID = $this->personID($member);
            $roleID = StaffRole::fromKey($member['role'])->value;
            $rows[$personID . '-' . $roleID] = [
                'model_type' => LiveAction::class,
                'model_id' => $liveAction->id,
                'person_id' => $personID,
                'staff_role_id' => $roleID,
            ] + $this->timestamps();
        }

        DB::table(MediaStaff::TABLE_NAME)->insert(array_values($rows));
        $this->count('staff', count($rows));
    }

    /**
     * The catalog person of a collected person.
     *
     * @param array $member
     *
     * @return int
     */
    protected function personID(array $member): int
    {
        return $this->resolvedPeople[$member['person']] ??= $this->matchPerson($member) ?? $this->addPerson($member);
    }

    /**
     * The existing catalog person of a collected person.
     *
     * @param array $member
     *
     * @return int|null
     */
    protected function matchPerson(array $member): ?int
    {
        $known = $this->knownPeople[$member['person']] ?? [];

        foreach (['mal', 'wikidata'] as $number) {
            if (isset($known[$number], $this->peopleByNumber[$number][$known[$number]])) {
                $this->count('people matched by number');

                return $this->peopleByNumber[$number][$known[$number]];
            }
        }

        $native = self::nativeKey($known['ja'] ?? '');
        $candidates = array_filter(
            $this->peopleByName[self::nameKey($member['name'])] ?? [],
            fn (array $candidate) => !$this->conflicts($candidate, $native, $known['born'] ?? null)
        );

        if ($native !== '' && count($candidates) > 1) {
            $candidates = array_filter($candidates, fn (array $candidate) => $candidate['native'] === $native);
        }

        if (count($candidates) !== 1) {
            return null;
        }

        $this->count('people matched by name');

        return reset($candidates)['id'];
    }

    /**
     * Whether the candidate is someone else.
     *
     * @param array       $candidate
     * @param string      $native
     * @param string|null $born
     *
     * @return bool
     */
    protected function conflicts(array $candidate, string $native, ?string $born): bool
    {
        if ($native !== '' && $candidate['native'] !== '' && $candidate['native'] !== $native) {
            return true;
        }

        if ($born === null) {
            return false;
        }

        foreach (array_combine(['year', 'month', 'day'], array_map(intval(...), explode('-', $born))) as $part => $value) {
            if ($value > 0 && $candidate[$part] !== null && (int) $candidate[$part] !== $value) {
                return true;
            }
        }

        return false;
    }

    /**
     * Add a person to the catalog.
     *
     * @param array $member
     *
     * @return int
     */
    protected function addPerson(array $member): int
    {
        $this->count('people added');

        if ($this->option('dry-run')) {
            return 0;
        }

        $known = $this->knownPeople[$member['person']] ?? [];
        [$firstName, $lastName] = self::splitName($member['name']);
        $nativeName = preg_split('/[\s・]+/u', trim($known['ja'] ?? ''), 2);
        [$birthYear, $birthMonth, $birthDay] = isset($known['born']) ? array_map(intval(...), explode('-', $known['born'])) : [0, 0, 0];

        $person = new Person();
        $person->timestamps = false;
        $person->forceFill([
            'mal_id' => $known['mal'] ?? null,
            'imdb_id' => $known['imdb'] ?? null,
            'wikidata_id' => $known['wikidata'] ?? null,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'family_name' => count($nativeName) === 2 ? $nativeName[0] : null,
            'given_name' => count($nativeName) === 2 ? $nativeName[1] : ($nativeName[0] ?: null),
            'birth_year' => $birthYear ?: null,
            'birth_month' => $birthMonth ?: null,
            'birth_day' => $birthDay ?: null,
        ] + $this->timestamps());
        $person->save();

        return $person->id;
    }

    /**
     * Load what is known about the collected people.
     *
     * @return void
     */
    protected function loadKnownPeople(): void
    {
        $path = (string) $this->option('people');

        if ($path === '') {
            return;
        }

        foreach ($this->lines($path) as $known) {
            $this->knownPeople[$known['person']] = array_diff_key($known, ['person' => true]);
        }
    }

    /**
     * Load the catalog people who could be one of the collected people.
     *
     * @param string $path
     *
     * @return void
     */
    protected function loadCatalogPeople(string $path): void
    {
        $wanted = [];
        $numbers = [
            'mal' => array_flip(array_column($this->knownPeople, 'mal')),
            'wikidata' => array_flip(array_column($this->knownPeople, 'wikidata')),
        ];

        foreach ($this->entries($path) as $entry) {
            foreach ([...$entry['cast'], ...$entry['crew']] as $member) {
                $wanted[self::nameKey($member['name'])] = true;
            }
        }

        DB::table(Person::TABLE_NAME)
            ->whereNull('deleted_at')
            ->select(['id', 'mal_id', 'wikidata_id', 'first_name', 'last_name', 'family_name', 'given_name', 'birth_year', 'birth_month', 'birth_day'])
            ->lazyById(5000)
            ->each(function (object $person) use ($wanted, $numbers) {
                foreach (['mal' => $person->mal_id, 'wikidata' => $person->wikidata_id] as $kind => $number) {
                    if ($number !== null && isset($numbers[$kind][$number])) {
                        $this->peopleByNumber[$kind][$number] = $person->id;
                    }
                }

                $key = self::nameKey($person->first_name . ' ' . $person->last_name);

                if (isset($wanted[$key])) {
                    $this->peopleByName[$key][] = [
                        'id' => $person->id,
                        'native' => self::nativeKey($person->family_name . $person->given_name),
                        'year' => $person->birth_year,
                        'month' => $person->birth_month,
                        'day' => $person->birth_day,
                    ];
                }
            });
    }

    /**
     * Load the studios keyed by name.
     *
     * @return void
     */
    protected function loadStudios(): void
    {
        $studios = DB::table(Studio::TABLE_NAME)
            ->whereNull('deleted_at')
            ->whereIn('type', [StudioType::Anime, StudioType::Act])
            ->orderBy('id')
            ->get(['id', 'name', 'japanese_name', 'alternative_names']);

        foreach ($studios as $studio) {
            foreach ([$studio->name, $studio->japanese_name, ...(json_decode($studio->alternative_names ?? '[]', true) ?: [])] as $name) {
                $key = self::studioKey((string) $name);

                if ($key !== '') {
                    $this->studioIDs[$key] ??= $studio->id;
                }
            }
        }
    }

    /**
     * Add the missing images of imported titles and people.
     *
     * @param string $path
     *
     * @return void
     * @throws RequestException
     */
    protected function importImages(string $path): void
    {
        $withImages = fn ($query) => $query->withoutGlobalScopes()->with('media');

        foreach ($this->entries($path) as $entry) {
            $liveAction = LiveAction::withoutGlobalScopes()
                ->whereNull('deleted_at')
                ->where('wikidata_id', '=', $entry['wikidata'])
                ->with(['media', 'mediaCasts.casting.person' => $withImages, 'mediaStaff.person' => $withImages])
                ->first();

            if ($liveAction === null) {
                continue;
            }

            $this->addImage($liveAction, MediaCollection::Poster(), $entry['poster'], $liveAction->original_title);
            $this->addImage($liveAction, MediaCollection::Banner(), $entry['banner'], $liveAction->original_title);

            $photos = [];

            foreach ([...$entry['cast'], ...$entry['crew']] as $member) {
                $photos[self::nameKey($member['name'])] ??= $member['photo'];
            }

            $people = $liveAction->mediaCasts
                ->map(fn (MediaCast $mediaCast) => $mediaCast->casting?->person)
                ->merge($liveAction->mediaStaff->map(fn (MediaStaff $mediaStaff) => $mediaStaff->person))
                ->filter()
                ->unique('id');

            foreach ($people as $person) {
                $this->addImage($person, MediaCollection::Profile(), $photos[self::nameKey($person->first_name . ' ' . $person->last_name)] ?? null, $person->full_name);
            }
        }

        $this->report();
    }

    /**
     * Add an image to an entry without one.
     *
     * @param Model           $model
     * @param MediaCollection $collection
     * @param string|null     $url
     * @param string          $name
     *
     * @return void
     * @throws RequestException
     */
    protected function addImage(Model $model, MediaCollection $collection, ?string $url, string $name): void
    {
        if ($url === null || $model->media->contains('collection_name', '=', $collection->value)) {
            return;
        }

        $label = strtolower($collection->key) . ' images';

        if (!$this->option('dry-run')) {
            $temporaryPath = tempnam(sys_get_temp_dir(), 'live-action-image');

            try {
                $this->downloadImage($url, $temporaryPath);
                $model->updateImageMedia($collection, $temporaryPath, $name, ['source_url' => $url], pathinfo($url, PATHINFO_EXTENSION));
            } catch (ConnectionException|FileCannotBeAdded $exception) {
                $this->warn('  ' . $name . ': ' . $exception->getMessage());
                $label .= ' failed';
            } finally {
                File::delete($temporaryPath);
            }

            Sleep::for(500)->milliseconds();
        }

        $this->count($label);
    }

    /**
     * Download an image, and stop the run when the site asks to wait.
     *
     * @param string $url
     * @param string $temporaryPath
     *
     * @return void
     * @throws ConnectionException
     * @throws RequestException
     * @throws UnreachableUrl
     */
    protected function downloadImage(string $url, string $temporaryPath): void
    {
        $response = Http::timeout(60)
            ->sink($temporaryPath)
            ->get($url);

        if ($response->successful()) {
            return;
        }

        if (in_array($response->status(), [429, 503], true) || $response->header('Retry-After') !== '') {
            throw new RequestException($response);
        }

        throw UnreachableUrl::create($url);
    }

    /**
     * Explain when the run can continue after a site asked to wait.
     *
     * @param RequestException $exception
     *
     * @return void
     */
    protected function reportThrottling(RequestException $exception): void
    {
        $response = $exception->response;
        $retryAfter = $response->header('Retry-After');
        $retryTimestamp = is_numeric($retryAfter) ? now()->timestamp + (int) $retryAfter : strtotime($retryAfter);

        $this->error('Stopped. ' . $response->effectiveUri()?->getHost() . ' asked to wait with status ' . $response->status() . '.');
        $this->line($retryTimestamp === false
            ? 'It gave no time to wait. Leave it alone for half a day, then run the same command again.'
            : 'Run the same command again after ' . Carbon::createFromTimestamp($retryTimestamp, config('app.timezone'))->format('Y-m-d H:i T') . ' (' . Carbon::createFromTimestamp($retryTimestamp)->diffForHumans() . ').');
    }

    /**
     * Count what importing a title would add.
     *
     * @param array $entry
     *
     * @return void
     */
    protected function describe(array $entry): void
    {
        $this->count('titles added');
        $this->count('studios', count($this->studioRoles($entry)));

        foreach ($this->cast($entry) as $member) {
            $this->personID($member['person']);

            if ($member['isNewCharacter']) {
                $this->addCharacter($member['name'], $entry);
            }
        }

        foreach ($entry['crew'] as $member) {
            $this->personID($member);
        }
    }

    /**
     * Remove everything added by one run.
     *
     * @param Carbon $startedAt
     *
     * @return void
     */
    protected function revert(Carbon $startedAt): void
    {
        $ids = DB::table(LiveAction::TABLE_NAME)->where('created_at', '=', $startedAt)->pluck('id');

        if ($this->option('dry-run')) {
            $this->line('  ' . $ids->count() . ' title(s) would be removed.');

            return;
        }

        $this->deleteTitles($ids);

        DB::table(Casting::TABLE_NAME)
            ->where('created_at', '=', $startedAt)
            ->whereNotExists(fn ($query) => $query->from(MediaCast::TABLE_NAME)->whereColumn('casting_id', '=', Casting::TABLE_NAME . '.id'))
            ->delete();

        $characters = $this->removeUnused(Character::class, $startedAt, [Casting::TABLE_NAME => 'character_id']);
        $people = $this->removeUnused(Person::class, $startedAt, [Casting::TABLE_NAME => 'person_id', MediaStaff::TABLE_NAME => 'person_id']);
        $studios = $this->removeUnused(Studio::class, $startedAt, [MediaStudio::TABLE_NAME => 'studio_id']);

        $this->line('  ' . $ids->count() . ' title(s), ' . $characters . ' character(s), ' . $people . ' people and ' . $studios . ' studio(s) removed.');
    }

    /**
     * Remove single titles and what only they use.
     *
     * @param string[] $ids
     *
     * @return void
     */
    protected function remove(array $ids): void
    {
        foreach (LiveAction::withoutGlobalScopes()->whereKey($ids)->get() as $liveAction) {
            $titleRows = fn (string $table) => DB::table($table)->where('model_type', '=', LiveAction::class)->where('model_id', '=', $liveAction->id);
            $castings = DB::table(Casting::TABLE_NAME)->whereIn('id', $titleRows(MediaCast::TABLE_NAME)->pluck('casting_id'))->get(['id', 'character_id', 'person_id']);
            $personIDs = $titleRows(MediaStaff::TABLE_NAME)->pluck('person_id')->merge($castings->pluck('person_id'))->unique()->values();
            $studioIDs = $titleRows(MediaStudio::TABLE_NAME)->pluck('studio_id');
            $title = $liveAction->original_title . ' (' . $liveAction->id . ')';

            if ($this->option('dry-run')) {
                $this->line('  ' . $title . ' would be removed, with up to ' . $personIDs->count() . ' people and ' . $studioIDs->count() . ' studio(s) if nothing else uses them.');
                continue;
            }

            DB::transaction(function () use ($liveAction, $castings, $personIDs, $studioIDs, $title) {
                $addedAt = $liveAction->created_at;
                $this->deleteTitles(collect([$liveAction->id]));

                DB::table(Casting::TABLE_NAME)
                    ->whereIn('id', $castings->pluck('id'))
                    ->whereNotExists(fn ($query) => $query->from(MediaCast::TABLE_NAME)->whereColumn('casting_id', '=', Casting::TABLE_NAME . '.id'))
                    ->delete();

                $characters = $this->removeUnused(Character::class, $addedAt, [Casting::TABLE_NAME => 'character_id'], $castings->pluck('character_id')->unique()->values());
                $people = $this->removeUnused(Person::class, $addedAt, [Casting::TABLE_NAME => 'person_id', MediaStaff::TABLE_NAME => 'person_id'], $personIDs);
                $studios = $this->removeUnused(Studio::class, $addedAt, [MediaStudio::TABLE_NAME => 'studio_id'], $studioIDs);

                $this->line('  ' . $title . ' removed, with ' . $characters . ' character(s), ' . $people . ' people and ' . $studios . ' studio(s).');
            });
        }
    }

    /**
     * Delete titles and the rows attached to them.
     *
     * @param Collection $ids
     *
     * @return void
     */
    protected function deleteTitles(Collection $ids): void
    {
        $tables = [MediaGenre::TABLE_NAME, MediaTheme::TABLE_NAME, MediaFranchise::TABLE_NAME, MediaStudio::TABLE_NAME, MediaLanguage::TABLE_NAME, MediaProvider::TABLE_NAME, MediaCast::TABLE_NAME, MediaStaff::TABLE_NAME, MediaStat::TABLE_NAME, MediaRelation::TABLE_NAME, ParentalGuideStat::TABLE_NAME];

        foreach ($ids->chunk(100) as $chunk) {
            foreach ($tables as $table) {
                DB::table($table)->where('model_type', '=', LiveAction::class)->whereIn('model_id', $chunk)->delete();
            }

            DB::table(MediaRelation::TABLE_NAME)->where('related_type', '=', LiveAction::class)->whereIn('related_id', $chunk)->delete();
            DB::table(LiveActionTranslation::TABLE_NAME)->whereIn('live_action_id', $chunk)->delete();
            DB::table(Video::TABLE_NAME)->where('videoable_type', '=', LiveAction::class)->whereIn('videoable_id', $chunk)->delete();
            LiveAction::withoutGlobalScopes()->whereKey($chunk)->get()->each(fn (LiveAction $liveAction) => $liveAction->forceDelete());
        }
    }

    /**
     * Remove the unused entries of one run.
     *
     * @param string          $class
     * @param Carbon          $startedAt
     * @param string[]        $uses
     * @param null|Collection $ids
     *
     * @return int
     */
    protected function removeUnused(string $class, Carbon $startedAt, array $uses, ?Collection $ids = null): int
    {
        $removed = 0;
        $query = $class::withoutGlobalScopes()
            ->where($class::TABLE_NAME . '.created_at', '=', $startedAt)
            ->when($ids !== null, fn ($query) => $query->whereKey($ids));

        foreach ($uses as $table => $column) {
            $query->whereNotExists(fn ($query) => $query->from($table)->whereColumn($table . '.' . $column, '=', $class::TABLE_NAME . '.id'));
        }

        $query->chunkById(200, function ($entries) use (&$removed) {
            foreach ($entries as $entry) {
                DB::table(MediaStat::TABLE_NAME)->where('model_type', '=', $entry->getMorphClass())->where('model_id', '=', $entry->id)->delete();
                $entry->forceDelete();
                $removed++;
            }
        });

        return $removed;
    }

    /**
     * Count something that happened.
     *
     * @param string $label
     * @param int    $amount
     *
     * @return void
     */
    protected function count(string $label, int $amount = 1): void
    {
        $this->counts[$label] = ($this->counts[$label] ?? 0) + $amount;
    }

    /**
     * Show what happened during the run.
     *
     * @return void
     */
    protected function report(): void
    {
        foreach ($this->counts as $label => $amount) {
            $this->line('  ' . number_format($amount) . ' ' . str_replace('_', ' ', $label));
        }

        if (!empty($this->unknownNetworks)) {
            arsort($this->unknownNetworks);
            $this->line('  Networks not in the catalog: ' . collect($this->unknownNetworks)->take(25)->map(fn (int $amount, string $name) => $name . ' (' . $amount . ')')->implode(', '));
        }

        if (!$this->option('dry-run') && ($this->counts['titles added'] ?? 0) > 0) {
            $this->info('Undo with: php artisan import:live_actions --revert="' . $this->startedAt->toDateTimeString() . '"');
        }
    }

    /**
     * The sorted words of a name in plain letters.
     *
     * @param string $name
     *
     * @return string
     */
    protected static function nameKey(string $name): string
    {
        $plain = strtolower(Str::ascii($name));
        $plain = preg_replace(['/ou|oo|oh(?=[^aeiou]|$)/', '/uu/', '/[\'’.]/', '/[^a-z0-9]+/'], ['o', 'u', '', ' '], $plain);
        $words = explode(' ', trim($plain));
        sort($words);

        return implode(' ', $words);
    }

    /**
     * A name in its own script without spaces.
     *
     * @param string $name
     *
     * @return string
     */
    protected static function nativeKey(string $name): string
    {
        return preg_replace('/[\s・]+/u', '', $name);
    }

    /**
     * A company name without its legal form.
     *
     * @param string $name
     *
     * @return string
     */
    protected static function studioKey(string $name): string
    {
        return preg_replace(['/\b(?:co|ltd|inc|corp|corporation|company|limited|k\.k)\b\.?|株式会社/iu', '/[^\p{L}\p{N}]+/u'], '', mb_strtolower($name));
    }

    /**
     * The character name in a role.
     *
     * @param string $role
     *
     * @return string
     */
    protected static function characterName(string $role): string
    {
        $name = preg_replace('/\s*[(\[（].*?[)\]）]/u', '', explode(' / ', $role)[0]);
        $name = trim(preg_replace('/\s+/u', ' ', $name), " \t\"'-,");

        return preg_replace('/^(?:young|adolescent|teenage|elderly|adult)\s+(?=\S)/i', '', $name);
    }

    /**
     * Whether a role names a character.
     *
     * @param string $name
     *
     * @return bool
     */
    protected static function isCharacterName(string $name): bool
    {
        $words = '/\b(?:' . implode('|', self::ROLE_WORDS) . ')s?\b|\sgang\b|(?<=\pL)[\'’]s\s|#\d/iu';
        $titles = '/^(?:(?:the|a|an|old|head|vice|deputy|senior|chief|prime|grand|high|evil|great)\s+)*(?:' . implode('|', self::ROLE_TITLES) . ')s?(?:\s+(?:of|from|in|at|with)\s.*)?$/iu';

        return self::nameKey($name) !== ''
            && !preg_match(self::GENERIC_ROLE, $name)
            && !preg_match($words, $name)
            && !preg_match($titles, $name);
    }

    /**
     * The given and family names of a full name.
     *
     * @param string $name
     *
     * @return array
     */
    protected static function splitName(string $name): array
    {
        $words = preg_split('/\s+/u', trim($name));

        if (count($words) === 1) {
            return [$words[0], null];
        }

        $familyName = array_pop($words);

        return [implode(' ', $words), $familyName];
    }
}
