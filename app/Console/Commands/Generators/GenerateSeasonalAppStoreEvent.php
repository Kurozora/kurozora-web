<?php

namespace App\Console\Commands\Generators;

use App\Enums\MediaCollection;
use App\Enums\SeasonOfYear;
use App\Models\Anime;
use App\Models\AppStoreEvent;
use App\Scopes\TvRatingScope;
use App\Services\AnimePremiereRanking;
use App\Services\AppStoreConnectService;
use App\Services\AppStoreSeasonalEventArtService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class GenerateSeasonalAppStoreEvent extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'generate:seasonal_app_store_event
                            {season? : The season to promote. Winter|Spring|Summer|Fall. Empty for the upcoming season}
                            {year? : The year of the season. Empty for the season\'s next start}
                            {--submit : Submit the event to App Review once it is created}
                            {--nominate : Nominate the season for App Store featuring instead of creating its event}
                            {--dry-run : Render the artwork and print the picks without calling App Store Connect}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create the App Store in-app event that promotes an anime season';

    /**
     * The locale of the event's copy.
     *
     * @var string
     */
    const string PRIMARY_LOCALE = 'en-US';

    /**
     * The event's name and descriptions per locale, with `:season` and `:year` placeholders.
     *
     * @var array
     */
    const array EVENT_COPY = [
        'en-US' => [
            'name' => ':season :year Anime Premiere',
            'short' => 'Track the biggest :season premieres in one place.',
            'long' => 'Discover and track the :season :year season. Get countdowns, airing reminders, and join the global fan community.',
        ],
        'ja' => [
            'name' => ':year年:seasonアニメ',
            'short' => ':seasonアニメの注目作を、まとめてチェック。',
            'long' => ':year年:seasonアニメの新作をチェック。放送までのカウントダウンとリマインダーで、見たい作品を見逃さない。',
        ],
        'pt-BR' => [
            'name' => 'Animes de :season de :year',
            'short' => 'As maiores estreias da temporada em um só lugar.',
            'long' => 'Descubra e acompanhe os animes que estreiam em :season de :year, com contagem regressiva e lembretes de cada episódio.',
        ],
        'es-MX' => [
            'name' => 'Anime de :season :year',
            'short' => 'Los estrenos más esperados de la temporada.',
            'long' => 'Descubre y sigue la temporada de :season :year, con cuentas regresivas y recordatorios de cada episodio.',
        ],
        'es-ES' => [
            'name' => 'Anime de :season :year',
            'short' => 'Los estrenos más esperados de la temporada.',
            'long' => 'Descubre y sigue la temporada de :season :year, con cuentas atrás y avisos de cada episodio.',
        ],
        'ar-SA' => [
            'name' => 'أنمي :season :year',
            'short' => 'أبرز العروض الأولى لهذا الموسم في مكان واحد.',
            'long' => 'اكتشف أنميات موسم :season :year وتابعها مع عد تنازلي وتذكير بكل حلقة.',
        ],
    ];

    /**
     * The days the event runs.
     *
     * @var int
     */
    const int EVENT_DAYS = 31;

    /**
     * The days before the start the event appears on the App Store.
     *
     * @var int
     */
    const int PUBLISH_LEAD_DAYS = 14;

    /**
     * The days before the season's start from which a premiere counts toward the season.
     *
     * @var int
     */
    const int EARLY_PREMIERE_DAYS = 7;

    /**
     * The Japanese name of each season.
     *
     * @var array
     */
    const array JAPANESE_SEASONS = ['Winter' => '冬', 'Spring' => '春', 'Summer' => '夏', 'Fall' => '秋'];

    /**
     * The nomination name format.
     *
     * @var string
     */
    const string NOMINATION_NAME = '%s %d Anime Season';

    /**
     * The nomination description format.
     *
     * @var string
     */
    const string NOMINATION_DESCRIPTION = "Kurozora's %1\$s %2\$d in-app event follows the new anime season from %3\$s.\n\nThe season's biggest premieres, with a countdown to every episode:\n%4\$s\n\nThe event opens the %1\$s %2\$d season page in the app, where fans see every new show, add it to their library and get reminded when each new episode airs. Kurozora tracks more than %5\$s anime, plus manga and games, and is made only for Apple platforms.";

    /**
     * The helpful details sent with every nomination.
     *
     * @var string
     */
    const string NOMINATION_NOTES = 'I am a one-person team, and Kurozora has been my one passion project since April 16, 2018. It taught me Swift, iOS development, and platform building. Starting as a student working on a 13” MacBook Pro, I’ve handled everything, from designing the API backend to crafting the iOS/macOS app. This journey shaped me into a versatile developer. To give back, I made Kurozora open source, sharing my knowledge to inspire new developers and to teach how to manage a long-term project solo.';

    /**
     * The longest nomination description Apple accepts.
     *
     * @var int
     */
    const int MAXIMUM_NOMINATION_DESCRIPTION_LENGTH = 1000;

    /**
     * The fewest days of notice Apple accepts for a nomination.
     *
     * @var int
     */
    const int MINIMUM_NOMINATION_LEAD_DAYS = 14;

    /**
     * The days of notice Apple asks for.
     *
     * @var int
     */
    const int RECOMMENDED_NOMINATION_LEAD_DAYS = 21;

    /**
     * The devices that show in-app events.
     *
     * @var array
     */
    const array NOMINATION_DEVICE_FAMILIES = ['IPHONE', 'IPAD'];

    /**
     * The nomination states that can still be featured.
     *
     * @var array
     */
    const array NOMINATION_STATES = ['DRAFT', 'SUBMITTED'];

    /**
     * The supplemental links that don't change between seasons.
     *
     * @var array
     */
    const array NOMINATION_LINKS = ['https://kurozora.app', 'https://github.com/kurozora'];

    /**
     * The platforms whose promotional text follows the season.
     *
     * @var array
     */
    const array PROMOTIONAL_PLATFORMS = ['IOS', 'MAC_OS'];

    /**
     * The states of a version that is on the App Store.
     *
     * @var array
     */
    const array LIVE_VERSION_STATES = ['READY_FOR_SALE', 'READY_FOR_DISTRIBUTION'];

    /**
     * The states of an upcoming version whose metadata can still change.
     *
     * @var array
     */
    const array EDITABLE_VERSION_STATES = ['PREPARE_FOR_SUBMISSION', 'DEVELOPER_REJECTED', 'REJECTED', 'METADATA_REJECTED'];

    /**
     * The most premieres named in the promotional text.
     *
     * @var int
     */
    const int PROMOTIONAL_TITLE_COUNT = 3;

    /**
     * The longest promotional text Apple accepts.
     *
     * @var int
     */
    const int MAXIMUM_PROMOTIONAL_TEXT_LENGTH = 170;

    /**
     * The promotional text of each locale, with and without the season's premieres.
     *
     * @var array
     */
    const array PROMOTIONAL_TEXTS = [
        'ar-SA' => ['plain' => 'تابع أنمي :season :year مع عد تنازلي لكل حلقة. الأنمي والمانجا والألعاب في تطبيق واحد.'],
        'de-DE' => [
            'titles' => 'Verfolge die Anime der :season :year: :titles. Mit Countdown zu jeder Folge, und Anime, Manga und Spiele in einer App.',
            'plain' => 'Verfolge die Anime der :season :year mit Countdown zu jeder Folge. Anime, Manga und Spiele in einer App.',
        ],
        'en-US' => [
            'titles' => 'Track :season :year anime: :titles. Get a countdown to every episode, and keep anime, manga and games in one app.',
            'plain' => 'Track :season :year anime with a countdown to every episode. Anime, manga and games, all in one app.',
        ],
        'es-ES' => [
            'titles' => 'Sigue el anime de :season :year: :titles. Con cuenta atrás para cada episodio, y anime, manga y juegos en una sola app.',
            'plain' => 'Sigue el anime de :season :year con cuenta atrás para cada episodio. Anime, manga y juegos en una sola app.',
        ],
        'es-MX' => [
            'titles' => 'Sigue el anime de :season :year: :titles. Con cuenta regresiva para cada episodio, y anime, manga y juegos en una app.',
            'plain' => 'Sigue el anime de :season :year con cuenta regresiva para cada episodio. Anime, manga y juegos en una app.',
        ],
        'fr-FR' => [
            'titles' => 'Suivez les animes :season :year : :titles. Un compte à rebours par épisode, et animes, mangas et jeux en une app.',
            'plain' => 'Suivez les animes :season :year avec un compte à rebours par épisode. Animes, mangas et jeux en une app.',
        ],
        'id' => [
            'titles' => 'Ikuti anime :season :year: :titles. Hitung mundur tiap episode, plus anime, manga, dan game di satu aplikasi.',
            'plain' => 'Ikuti anime :season :year dengan hitung mundur tiap episode. Anime, manga, dan game di satu aplikasi.',
        ],
        'it' => [
            'titles' => "Segui gli anime :season :year: :titles. Il conto alla rovescia per ogni episodio, e anime, manga e giochi in un'app.",
            'plain' => "Segui gli anime :season :year con il conto alla rovescia per ogni episodio. Anime, manga e giochi in un'app.",
        ],
        'ja' => ['plain' => ':year年:seasonアニメをチェック！全エピソードの放送までカウントダウン。アニメもマンガもゲームも、これひとつで記録。'],
        'ko' => ['plain' => ':year년 :season 애니메이션을 챙겨 보세요! 모든 에피소드의 방영 카운트다운을 확인하세요. 애니메이션, 만화, 게임을 한 앱에서.'],
        'nl-NL' => [
            'titles' => 'Volg de :season van :year: :titles. Met een aftelling naar elke aflevering, en anime, manga en games in één app.',
            'plain' => 'Volg de :season van :year met een aftelling naar elke aflevering. Anime, manga en games in één app.',
        ],
        'pt-BR' => [
            'titles' => 'Acompanhe os animes de :season de :year: :titles. Contagem regressiva para cada episódio, e animes, mangás e jogos num só app.',
            'plain' => 'Acompanhe os animes de :season de :year com contagem regressiva para cada episódio. Animes, mangás e jogos num só app.',
        ],
        'pt-PT' => [
            'titles' => 'Acompanhe os animes :season de :year: :titles. Contagem decrescente para cada episódio, e anime, manga e jogos numa só app.',
            'plain' => 'Acompanhe os animes :season de :year com contagem decrescente para cada episódio. Anime, manga e jogos numa só app.',
        ],
        'ru' => ['plain' => 'Следите за аниме :season :year с отсчётом до каждой серии. Аниме, манга и игры в одном приложении.'],
        'th' => [
            'titles' => 'ติดตามอนิเมะซีซั่น:season :year: :titles พร้อมนับถอยหลังทุกตอน อนิเมะ มังงะ และเกม ครบในแอปเดียว',
            'plain' => 'ติดตามอนิเมะซีซั่น:season :year พร้อมนับถอยหลังทุกตอน อนิเมะ มังงะ และเกม ครบในแอปเดียว',
        ],
        'tr' => [
            'titles' => ':year :season animelerini takip et: :titles. Her bölüme geri sayım, anime, manga ve oyunlar tek bir uygulamada.',
            'plain' => ':year :season animelerini her bölüme geri sayımla takip et. Anime, manga ve oyunlar tek bir uygulamada.',
        ],
        'vi' => [
            'titles' => 'Theo dõi anime :season :year: :titles. Đếm ngược đến từng tập, cùng anime, manga và game trong một ứng dụng.',
            'plain' => 'Theo dõi anime :season :year với đếm ngược đến từng tập. Anime, manga và game trong một ứng dụng.',
        ],
        'zh-Hans' => ['plain' => '追踪 :year 年:season新番，每一集都有倒计时。动画、漫画和游戏，一个 App 全搞定。'],
    ];

    /**
     * The name of each season in each locale's promotional text.
     *
     * @var array
     */
    const array PROMOTIONAL_SEASONS = [
        'ar-SA' => ['Winter' => 'شتاء', 'Spring' => 'ربيع', 'Summer' => 'صيف', 'Fall' => 'خريف'],
        'de-DE' => ['Winter' => 'Wintersaison', 'Spring' => 'Frühlingssaison', 'Summer' => 'Sommersaison', 'Fall' => 'Herbstsaison'],
        'en-US' => ['Winter' => 'Winter', 'Spring' => 'Spring', 'Summer' => 'Summer', 'Fall' => 'Fall'],
        'es-ES' => ['Winter' => 'invierno', 'Spring' => 'primavera', 'Summer' => 'verano', 'Fall' => 'otoño'],
        'es-MX' => ['Winter' => 'invierno', 'Spring' => 'primavera', 'Summer' => 'verano', 'Fall' => 'otoño'],
        'fr-FR' => ['Winter' => "de l'hiver", 'Spring' => 'du printemps', 'Summer' => "de l'été", 'Fall' => "de l'automne"],
        'id' => ['Winter' => 'musim dingin', 'Spring' => 'musim semi', 'Summer' => 'musim panas', 'Fall' => 'musim gugur'],
        'it' => ['Winter' => "dell'inverno", 'Spring' => 'della primavera', 'Summer' => "dell'estate", 'Fall' => "dell'autunno"],
        'ja' => self::JAPANESE_SEASONS,
        'ko' => ['Winter' => '겨울', 'Spring' => '봄', 'Summer' => '여름', 'Fall' => '가을'],
        'nl-NL' => ['Winter' => 'winteranime', 'Spring' => 'lenteanime', 'Summer' => 'zomeranime', 'Fall' => 'herfstanime'],
        'pt-BR' => ['Winter' => 'janeiro', 'Spring' => 'abril', 'Summer' => 'julho', 'Fall' => 'outubro'],
        'pt-PT' => ['Winter' => 'do inverno', 'Spring' => 'da primavera', 'Summer' => 'do verão', 'Fall' => 'do outono'],
        'ru' => ['Winter' => 'зимы', 'Spring' => 'весны', 'Summer' => 'лета', 'Fall' => 'осени'],
        'th' => ['Winter' => 'ฤดูหนาว', 'Spring' => 'ฤดูใบไม้ผลิ', 'Summer' => 'ฤดูร้อน', 'Fall' => 'ฤดูใบไม้ร่วง'],
        'tr' => ['Winter' => 'kış', 'Spring' => 'ilkbahar', 'Summer' => 'yaz', 'Fall' => 'sonbahar'],
        'vi' => ['Winter' => 'mùa đông', 'Spring' => 'mùa xuân', 'Summer' => 'mùa hè', 'Fall' => 'mùa thu'],
        'zh-Hans' => ['Winter' => '冬季', 'Spring' => '春季', 'Summer' => '夏季', 'Fall' => '秋季'],
    ];

    /**
     * The ranking that picks the season's premieres.
     *
     * @var AnimePremiereRanking
     */
    protected AnimePremiereRanking $ranking;

    /**
     * Execute the console command.
     *
     * @param AnimePremiereRanking $ranking
     *
     * @return int
     */
    public function handle(AnimePremiereRanking $ranking): int
    {
        $this->ranking = $ranking;

        try {
            [$season, $year] = $this->resolveSeason();
            [$startsAt, $endsAt, $publishesAt] = $this->schedule($season, $year);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());
            return Command::INVALID;
        }

        if ($this->option('nominate')) {
            return $this->nominate($season, $year, $startsAt, $endsAt);
        }

        $referenceName = sprintf('app.kurozora.tracker.event.%s%d', strtolower($season->key), $year);
        $deepLink = sprintf('kurozora://season/anime/%d/%s', $year, strtolower($season->key));

        if (AppStoreEvent::where('reference_name', $referenceName)->exists()) {
            $this->info(sprintf('%s %d already has an event.', $season->key, $year));
            return Command::SUCCESS;
        }

        $animes = $this->featuredAnime($startsAt);

        if ($animes->count() < AppStoreSeasonalEventArtService::CARD_POSTER_COUNT) {
            $this->error(sprintf('%s %d has %d premieres with a poster, the event card needs %d.', $season->key, $year, $animes->count(), AppStoreSeasonalEventArtService::CARD_POSTER_COUNT));
            return Command::FAILURE;
        }

        try {
            [$cardPath, $detailsPath] = $this->renderArt($animes, $season, $year);
        } catch (Throwable $e) {
            $this->error('The artwork could not be rendered. ' . $e->getMessage());
            logger()->error('The seasonal App Store event artwork could not be rendered.', ['error' => $e->getMessage()]);
            return Command::FAILURE;
        }

        $this->table(['ID', 'Title', 'Premiere', 'Library'], $animes->map(fn (Anime $anime): array => [
            $anime->id,
            $this->ranking->title($anime),
            $this->ranking->premiereDate($anime)->toFormattedDayDateString(),
            $anime->library_count,
        ])->all());
        $this->line('Card: ' . $cardPath);
        $this->line('Details page: ' . $detailsPath);

        if ($this->option('dry-run')) {
            return Command::SUCCESS;
        }

        $eventId = null;
        $submitted = (bool) $this->option('submit');
        $queued = false;

        try {
            $connect = app(AppStoreConnectService::class);

            $existing = collect($connect->listAppEvents())
                ->firstWhere('attributes.referenceName', $referenceName);

            if ($existing !== null) {
                $this->info(sprintf('App Store Connect already has %s as event %s.', $referenceName, $existing['id']));
                return Command::SUCCESS;
            }

            $event = $connect->createAppEvent([
                'referenceName' => $referenceName,
                'badge' => 'NEW_SEASON',
                'deepLink' => $deepLink,
                'purchaseRequirement' => 'NO_COST_ASSOCIATED',
                'primaryLocale' => self::PRIMARY_LOCALE,
                'priority' => 'HIGH',
                'purpose' => 'APPROPRIATE_FOR_ALL_USERS',
                'territorySchedules' => [
                    [
                        'territories' => $connect->listTerritoryIds(),
                        'publishStart' => $publishesAt->toIso8601ZuluString(),
                        'eventStart' => $startsAt->toIso8601ZuluString(),
                        'eventEnd' => $endsAt->toIso8601ZuluString(),
                    ],
                ],
            ]);

            $eventId = $event['id'] ?? null;

            if (empty($eventId)) {
                throw new RuntimeException('App Store Connect returned no event id.');
            }

            foreach ($this->eventCopy($season, $year) as $locale => $copy) {
                $localization = $connect->createAppEventLocalization($eventId, $locale, $copy['name'], $copy['short'], $copy['long']);
                $localizationId = $localization['id'] ?? null;

                if (empty($localizationId)) {
                    throw new RuntimeException(sprintf('App Store Connect returned no %s localization id.', $locale));
                }

                $connect->uploadAppEventScreenshot($localizationId, 'EVENT_CARD', $cardPath);
                $connect->uploadAppEventScreenshot($localizationId, 'EVENT_DETAILS_PAGE', $detailsPath);
            }

            $queued = $submitted && !$connect->submitAppEvent($eventId);
        } catch (Throwable $e) {
            $message = $eventId === null
                ? sprintf('The %s %d App Store event could not be created. %s', $season->key, $year, $e->getMessage())
                : sprintf('The %s %d App Store event %s was created but is incomplete. %s', $season->key, $year, $eventId, $e->getMessage());

            $this->error($message);
            logger()->error($message);
            return Command::FAILURE;
        }

        AppStoreEvent::create([
            'asc_event_id' => $eventId,
            'reference_name' => $referenceName,
            'badge' => 'NEW_SEASON',
            'deep_link' => $deepLink,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'publishes_at' => $publishesAt,
            'locales' => array_keys(self::EVENT_COPY),
            'state' => match (true) {
                $queued => 'QUEUED',
                $submitted => 'WAITING_FOR_REVIEW',
                default => 'DRAFT',
            },
            'submitted_at' => $submitted && !$queued ? now() : null,
        ]);

        $this->linkNomination($connect, $eventId, $season, $year);
        $this->rotatePromotionalText($connect, $animes, $season, $year);

        $message = match (true) {
            $queued => sprintf('The %s %d App Store event waits for a free App Review slot. The daily premiere run submits it.', $season->key, $year),
            $submitted => sprintf('The %s %d App Store event was submitted for review. It publishes on %s.', $season->key, $year, $publishesAt->toFormattedDayDateString()),
            default => sprintf('The %s %d App Store event is drafted in App Store Connect. Submit it for review before %s.', $season->key, $year, $publishesAt->toFormattedDayDateString()),
        };

        $this->info($message);
        logger()->notice($message);

        return Command::SUCCESS;
    }

    /**
     * The event's name and descriptions per locale for a season.
     *
     * @param SeasonOfYear $season
     * @param int $year
     *
     * @return array
     */
    protected function eventCopy(SeasonOfYear $season, int $year): array
    {
        $copies = [];

        foreach (self::EVENT_COPY as $locale => $copy) {
            $replacements = [':season' => self::PROMOTIONAL_SEASONS[$locale][$season->key], ':year' => (string) $year];
            $copies[$locale] = array_map(fn (string $text): string => strtr($text, $replacements), $copy);
        }

        return $copies;
    }

    /**
     * Nominate the season for App Store featuring.
     *
     * @param SeasonOfYear $season
     * @param int $year
     * @param Carbon $startsAt
     * @param Carbon $endsAt
     *
     * @return int
     */
    protected function nominate(SeasonOfYear $season, int $year, Carbon $startsAt, Carbon $endsAt): int
    {
        $name = sprintf(self::NOMINATION_NAME, $season->key, $year);
        $leadDays = (int) now()->diffInDays($startsAt);

        if ($leadDays < self::MINIMUM_NOMINATION_LEAD_DAYS) {
            $this->error(sprintf('%s starts in %d days. Apple needs at least %d days of notice.', $name, $leadDays, self::MINIMUM_NOMINATION_LEAD_DAYS));
            return Command::FAILURE;
        }

        if ($leadDays < self::RECOMMENDED_NOMINATION_LEAD_DAYS) {
            $this->warn(sprintf('%s starts in %d days, under the %d days of notice Apple asks for.', $name, $leadDays, self::RECOMMENDED_NOMINATION_LEAD_DAYS));
        }

        $animes = $this->featuredAnime($startsAt);

        if ($animes->isEmpty()) {
            $this->error(sprintf('%s has no premieres to nominate.', $name));
            return Command::FAILURE;
        }

        $description = $this->nominationDescription($animes, $season, $year, $startsAt);
        $this->line($name);
        $this->line($description);

        if ($this->option('dry-run')) {
            return Command::SUCCESS;
        }

        try {
            $connect = app(AppStoreConnectService::class);

            if ($this->findNomination($connect, $name) !== null) {
                $this->info(sprintf('App Store Connect already has the %s nomination.', $name));
                return Command::SUCCESS;
            }

            $referenceName = sprintf('app.kurozora.tracker.event.%s%d', strtolower($season->key), $year);
            $eventIds = collect($connect->listAppEvents())
                ->where('attributes.referenceName', $referenceName)
                ->pluck('id')
                ->map(fn (mixed $eventId): string => (string) $eventId)
                ->all();

            $nomination = $connect->createNomination([
                'name' => $name,
                'type' => 'NEW_CONTENT',
                'description' => $description,
                'submitted' => true,
                'publishStartDate' => $startsAt->copy()->setTime(11, 0)->toIso8601ZuluString(),
                'publishEndDate' => $endsAt->copy()->setTime(11, 0)->toIso8601ZuluString(),
                'deviceFamilies' => self::NOMINATION_DEVICE_FAMILIES,
                'locales' => $this->storeLocales($connect),
                'supplementalMaterialsUris' => [route('anime.seasons.year.season', [$year, strtolower($season->key)]), ...self::NOMINATION_LINKS],
                'hasInAppEvents' => true,
                'launchInSelectMarketsFirst' => false,
                'notes' => self::NOMINATION_NOTES,
                'preOrderEnabled' => false,
            ], $eventIds, $connect->listTerritoryIds());
        } catch (Throwable $e) {
            $message = sprintf('The %s nomination could not be submitted. %s', $name, $e->getMessage());
            $this->error($message);
            logger()->error($message);
            return Command::FAILURE;
        }

        $message = sprintf('The %s nomination %s was submitted to App Store editors.', $name, $nomination['id'] ?? '');
        $this->info($message);
        logger()->notice($message);

        return Command::SUCCESS;
    }

    /**
     * Describe the season's premieres for App Store editors.
     *
     * @param Collection $animes
     * @param SeasonOfYear $season
     * @param int $year
     * @param Carbon $startsAt
     *
     * @return string
     */
    protected function nominationDescription(Collection $animes, SeasonOfYear $season, int $year, Carbon $startsAt): string
    {
        $premieres = $animes->take(AppStoreSeasonalEventArtService::DETAILS_PREMIERE_COUNT)
            ->sortBy(fn (Anime $anime): int => $this->ranking->premiereDate($anime)->timestamp)
            ->map(fn (Anime $anime): string => sprintf('%s on %s', $this->ranking->title($anime), $this->ranking->premiereDate($anime)->format('F j')))
            ->values()
            ->all();

        $catalogSize = Anime::withoutGlobalScope(TvRatingScope::class)
            ->where('is_nsfw', false)
            ->count();
        $catalogSize = number_format(intdiv($catalogSize, 1000) * 1000);

        do {
            $description = sprintf(self::NOMINATION_DESCRIPTION, $season->key, $year, $startsAt->format('F j'), implode("\n", $premieres), $catalogSize);
        } while (mb_strlen($description) > self::MAXIMUM_NOMINATION_DESCRIPTION_LENGTH && array_pop($premieres) !== null);

        return $description;
    }

    /**
     * Find the app's nomination with the given name.
     *
     * @param AppStoreConnectService $connect
     * @param string $name
     *
     * @return array|null
     */
    protected function findNomination(AppStoreConnectService $connect, string $name): ?array
    {
        foreach (self::NOMINATION_STATES as $state) {
            $nomination = collect($connect->listNominations($state))->firstWhere('attributes.name', $name);

            if ($nomination !== null) {
                return $nomination;
            }
        }

        return null;
    }

    /**
     * Link the season's event to its nomination.
     *
     * @param AppStoreConnectService $connect
     * @param string $eventId
     * @param SeasonOfYear $season
     * @param int $year
     *
     * @return void
     */
    protected function linkNomination(AppStoreConnectService $connect, string $eventId, SeasonOfYear $season, int $year): void
    {
        $name = sprintf(self::NOMINATION_NAME, $season->key, $year);

        try {
            if (!$connect->addEventToNomination($name, $eventId)) {
                $this->warn(sprintf('There is no %s nomination to link the event to. Run this command with --nominate at least 3 weeks before the season.', $name));
                return;
            }

            $this->info(sprintf('The event is linked to the %s nomination.', $name));
        } catch (Throwable $e) {
            $message = sprintf('The event could not be linked to the %s nomination. %s', $name, $e->getMessage());
            $this->warn($message);
            logger()->warning($message);
        }
    }

    /**
     * Point the promotional text of every locale at the season.
     *
     * @param AppStoreConnectService $connect
     * @param Collection $animes
     * @param SeasonOfYear $season
     * @param int $year
     *
     * @return void
     */
    protected function rotatePromotionalText(AppStoreConnectService $connect, Collection $animes, SeasonOfYear $season, int $year): void
    {
        $names = $animes->take(self::PROMOTIONAL_TITLE_COUNT)
            ->map(fn (Anime $anime): string => $this->ranking->seriesName($anime))
            ->values()
            ->all();
        $updated = 0;

        try {
            foreach ($this->promotableVersions($connect) as $version) {
                foreach ($connect->listAppStoreVersionLocalizations($version['id']) as $localization) {
                    $promotionalText = $this->promotionalText($localization['attributes']['locale'] ?? '', $names, $season, $year);

                    if ($promotionalText === null || ($localization['attributes']['promotionalText'] ?? null) === $promotionalText) {
                        continue;
                    }

                    $connect->updatePromotionalText($localization['id'], $promotionalText);
                    $updated++;
                }
            }
        } catch (Throwable $e) {
            $message = sprintf('The promotional text could not be pointed at %s %d. %s', $season->key, $year, $e->getMessage());
            $this->warn($message);
            logger()->warning($message);
            return;
        }

        $this->info(sprintf('The promotional text of %d localizations now promotes %s %d.', $updated, $season->key, $year));
    }

    /**
     * The promotional text of a locale.
     *
     * @param string $locale
     * @param array $names
     * @param SeasonOfYear $season
     * @param int $year
     *
     * @return string|null
     */
    protected function promotionalText(string $locale, array $names, SeasonOfYear $season, int $year): ?string
    {
        $templates = self::PROMOTIONAL_TEXTS[$locale] ?? null;

        if ($templates === null) {
            return null;
        }

        $replacements = [
            ':season' => self::PROMOTIONAL_SEASONS[$locale][$season->key],
            ':year' => (string) $year,
        ];

        for ($count = count($names); $count > 0 && isset($templates['titles']); $count--) {
            $promotionalText = strtr($templates['titles'], [...$replacements, ':titles' => implode(', ', array_slice($names, 0, $count))]);

            if (mb_strlen($promotionalText) <= self::MAXIMUM_PROMOTIONAL_TEXT_LENGTH) {
                return $promotionalText;
            }
        }

        return strtr($templates['plain'], $replacements);
    }

    /**
     * The live and upcoming versions of each promoted platform.
     *
     * @param AppStoreConnectService $connect
     *
     * @return array
     */
    protected function promotableVersions(AppStoreConnectService $connect): array
    {
        return collect($connect->listAppStoreVersions(self::PROMOTIONAL_PLATFORMS))
            ->groupBy('attributes.platform')
            ->flatMap(function ($versions): array {
                $live = $versions->filter(fn (array $version): bool => in_array($this->versionState($version), self::LIVE_VERSION_STATES, true))
                    ->sortByDesc('attributes.createdDate')
                    ->first();
                $upcoming = $versions->filter(fn (array $version): bool => in_array($this->versionState($version), self::EDITABLE_VERSION_STATES, true))
                    ->values()
                    ->all();

                return $live === null ? $upcoming : [$live, ...$upcoming];
            })
            ->values()
            ->all();
    }

    /**
     * The state of an App Store version.
     *
     * @param array $version
     *
     * @return string|null
     */
    protected function versionState(array $version): ?string
    {
        return $version['attributes']['appVersionState'] ?? $version['attributes']['appStoreState'] ?? null;
    }

    /**
     * The locales of the live iOS version.
     *
     * @param AppStoreConnectService $connect
     *
     * @return array
     */
    protected function storeLocales(AppStoreConnectService $connect): array
    {
        $live = collect($this->promotableVersions($connect))
            ->first(fn (array $version): bool => ($version['attributes']['platform'] ?? null) === 'IOS' && in_array($this->versionState($version), self::LIVE_VERSION_STATES, true));

        if ($live === null) {
            return [strtoupper(self::PRIMARY_LOCALE)];
        }

        return collect($connect->listAppStoreVersionLocalizations($live['id']))
            ->map(fn (array $localization): string => strtoupper((string) $localization['attributes']['locale']))
            ->values()
            ->all();
    }

    /**
     * Resolve the season and year to promote.
     *
     * @return array
     */
    protected function resolveSeason(): array
    {
        $seasonArgument = $this->argument('season');

        if ($seasonArgument === null) {
            $season = season_of_year(now())->next();
        } else {
            $key = ucfirst(strtolower($seasonArgument));

            if (!SeasonOfYear::hasKey($key)) {
                throw new RuntimeException(sprintf('"%s" is not a season. Use Winter, Spring, Summer or Fall.', $seasonArgument));
            }

            $season = SeasonOfYear::fromKey($key);
        }

        $year = $this->argument('year');

        if ($year === null) {
            $year = now()->year;

            if ($this->seasonStart($season, $year)->isPast()) {
                $year++;
            }
        }

        return [$season, (int) $year];
    }

    /**
     * Build the event's start, end and publish dates.
     *
     * @param SeasonOfYear $season
     * @param int $year
     *
     * @return array
     */
    protected function schedule(SeasonOfYear $season, int $year): array
    {
        $startsAt = $this->seasonStart($season, $year);
        $endsAt = $startsAt->copy()->addDays(self::EVENT_DAYS);
        $publishesAt = $startsAt->copy()->subDays(self::PUBLISH_LEAD_DAYS);

        if ($publishesAt->isBefore(now()->addDay())) {
            $publishesAt = now()->addDay()->startOfHour();
        }

        if ($publishesAt->greaterThanOrEqualTo($startsAt)) {
            throw new RuntimeException(sprintf('%s %d starts too soon for App Review to approve an event.', $season->key, $year));
        }

        return [$startsAt, $endsAt, $publishesAt];
    }

    /**
     * The first moment of a season in UTC.
     *
     * @param SeasonOfYear $season
     * @param int $year
     *
     * @return Carbon
     */
    protected function seasonStart(SeasonOfYear $season, int $year): Carbon
    {
        return Carbon::create($year, $season->startDate()->month, 1, 0, 0, 0, 'UTC');
    }

    /**
     * The season's premieres from the best known franchises, one per franchise.
     *
     * @param Carbon $startsAt
     *
     * @return Collection
     */
    protected function featuredAnime(Carbon $startsAt): Collection
    {
        return $this->ranking->top(
            $startsAt->copy()->subDays(self::EARLY_PREMIERE_DAYS),
            $startsAt->copy()->addDays(self::EVENT_DAYS),
            AppStoreSeasonalEventArtService::CARD_POSTER_COUNT
        );
    }

    /**
     * Render the event card and details page.
     *
     * @param Collection $animes
     * @param SeasonOfYear $season
     * @param int $year
     *
     * @return array The absolute paths of the card and the details page.
     */
    protected function renderArt(Collection $animes, SeasonOfYear $season, int $year): array
    {
        $art = app(AppStoreSeasonalEventArtService::class);
        $directory = sprintf('app-store-events/seasons/%d-%s', $year, strtolower($season->key));
        $disk = Storage::disk('local');

        $posters = $animes->mapWithKeys(fn (Anime $anime): array => [$anime->id => $this->poster($anime)]);

        $premieres = $animes->take(AppStoreSeasonalEventArtService::DETAILS_PREMIERE_COUNT)
            ->sortBy(fn (Anime $anime): int => $this->ranking->premiereDate($anime)->timestamp)
            ->map(function (Anime $anime) use ($posters): array {
                [$title, $label] = $this->ranking->splitTitle($this->ranking->title($anime));

                return [
                    'title' => $title,
                    'shortTitles' => $this->ranking->shortTitles($title, $anime->synonym_titles ?? []),
                    'label' => $label,
                    'date' => $this->ranking->premiereDate($anime),
                    'poster' => $posters[$anime->id],
                ];
            })
            ->values()
            ->all();

        return [
            $art->renderCard($posters->values()->all(), $disk->path($directory . '/card.png')),
            $art->renderDetails($premieres, $disk->path($directory . '/details.png')),
        ];
    }

    /**
     * Read an anime's poster.
     *
     * @param Anime $anime
     *
     * @return string
     */
    protected function poster(Anime $anime): string
    {
        $media = $anime->getFirstMedia(MediaCollection::Poster);
        $stream = $media?->stream();
        $contents = $stream === null ? false : stream_get_contents($stream);

        if ($contents === false || $contents === '') {
            throw new RuntimeException(sprintf('The poster of anime %d could not be read.', $anime->id));
        }

        return $contents;
    }

}
