<?php

namespace App\Providers;

use Amirami\Localizator\Services\Parser;
use App\Enums\UserRole;
use App\Extensions\KLocalizatorParser;
use App\Models\Achievement;
use App\Models\Anime;
use App\Models\AnimeTranslation;
use App\Models\APIClientToken;
use App\Models\AppStoreEvent;
use App\Models\AppTheme;
use App\Models\Casting;
use App\Models\Chapter;
use App\Models\ChapterTranslation;
use App\Models\Character;
use App\Models\CharacterTranslation;
use App\Models\Comment;
use App\Models\Editorial;
use App\Models\Episode;
use App\Models\EpisodeTranslation;
use App\Models\ExploreCategory;
use App\Models\ExploreCategoryItem;
use App\Models\Post;
use App\Models\Hashtaggable;
use App\Models\Franchise;
use App\Models\Game;
use App\Models\GameTranslation;
use App\Models\Genre;
use App\Models\GenreTranslation;
use App\Models\Hashtag;
use App\Models\LinkPreview;
use App\Models\LiveAction;
use App\Models\LiveActionTranslation;
use App\Models\Manga;
use App\Models\MangaTranslation;
use App\Models\Media;
use App\Models\MediaCast;
use App\Models\MediaFranchise;
use App\Models\MediaGenre;
use App\Models\MediaLanguage;
use App\Models\MediaRating;
use App\Models\MediaRelation;
use App\Models\MediaSong;
use App\Models\MediaStaff;
use App\Models\MediaStat;
use App\Models\MediaStudio;
use App\Models\MediaTag;
use App\Models\MediaTheme;
use App\Models\Mention;
use App\Models\Minigames\Kotodama\DailyPuzzle;
use App\Models\Minigames\Kotodama\Word;
use App\Models\ParentalGuideEntry;
use App\Models\Passkey;
use App\Models\Person;
use App\Models\PersonalAccessToken;
use App\Models\Platform;
use App\Models\PlatformTranslation;
use App\Models\Player;
use App\Models\Provider;
use App\Models\Reaction;
use App\Models\ReconciliationRow;
use App\Models\ReconciliationRun;
use App\Models\ReconciliationUserImpact;
use App\Models\Season;
use App\Models\SeasonTranslation;
use App\Models\Song;
use App\Models\SongLyric;
use App\Models\SongLyricLine;
use App\Models\SongLyricWord;
use App\Models\SongTranslation;
use App\Models\StoreProduct;
use App\Models\Studio;
use App\Models\Tag;
use App\Models\Theme;
use App\Models\ThemeTranslation;
use App\Models\Timeout;
use App\Models\User;
use App\Models\UserAchievement;
use App\Models\UserBlock;
use App\Models\UserFavorite;
use App\Models\UserFollow;
use App\Models\UserLibrary;
use App\Models\UserNote;
use App\Models\UserReceipt;
use App\Models\UserReminder;
use App\Models\UserWatchedEpisode;
use App\Models\Video;
use App\Models\View;
use App\Models\Volume;
use App\Models\VolumeTranslation;
use App\Observers\AnimeObserver;
use App\Observers\CommentObserver;
use App\Observers\ContributionObserver;
use App\Observers\ContributionTranslationObserver;
use App\Observers\PostObserver;
use App\Observers\MediaRatingObserver;
use App\Observers\ModerationObserver;
use App\Observers\ReactionObserver;
use App\Observers\TimeoutObserver;
use App\Observers\UserStateObserver;
use App\Policies\CatalogPolicy;
use App\Policies\ModerationPolicy;
use App\Policies\NotificationPolicy;
use App\Policies\OwnerOnlyPolicy;
use App\Policies\SharedListPolicy;
use App\Policies\SiteSettingPolicy;
use App\Providers\SocialiteProviders\AppleProvider;
use App\Providers\SocialiteProviders\DiscordProvider;
use App\Providers\SocialiteProviders\PatreonProvider;
use App\Services\AccountSwitcherService;
use App\Services\AppleMusicService;
use App\Services\AppStoreConnectService;
use App\Services\AppStoreService;
use App\Services\CommunityReviewService;
use App\Services\ImportRunTracker;
use App\Services\LinkPreviewService;
use App\Services\ReputationService;
use App\Support\Media\ImageTransformingFileAdder;
use App\Support\ProfileDecorations;
use App\Support\SharedTranslations;
use BeyondCode\QueryDetector\QueryDetector;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Fruitcake\LaravelDebugbar\LaravelDebugbar;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Connection;
use Illuminate\Database\Console\Seeds\SeedCommand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Blade;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Laravel\Octane\Events\RequestReceived;
use Laravel\Passkeys\Passkeys;
use Laravel\Sanctum\Sanctum;
use RoachPHP\Roach;
use SocialiteProviders\Manager\SocialiteWasCalled;
use Spatie\Activitylog\Models\Activity;
use Spatie\MediaLibrary\MediaCollections\FileAdder;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * The running total of database queries executed during the current request.
     *
     * @var int
     */
    public static int $queryCount = 0;

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot(): void
    {
        // Returns the receiver shifted into the requesting user's preferred timezone.
        Carbon::macro('inUserTimezone', function (): CarbonInterface {
            /** @var Carbon $this */
            return $this->setTimezone(request()?->attributes->get('formatTimezone', 'UTC'));
        });

        // The API edit, history and lock routes of a catalog lookup.
        Route::macro('lookupEditing', function (string $controller): void {
            $modelClass = $controller::MODEL;
            $editGate = $modelClass::contributionEditGate() ?? 'contribute';

            Route::middleware(['auth.kurozora', 'can:' . $editGate])
                ->group(function () use ($controller) {
                    Route::get('/edit', [$controller, 'edit'])
                        ->name('.edit');

                    Route::get('/edit/search', [$controller, 'search'])
                        ->name('.edit.search');

                    Route::get('/edit/row', [$controller, 'describeRow'])
                        ->name('.edit.row');

                    Route::post('/edit', [$controller, 'update'])
                        ->middleware('user.not-timed-out')
                        ->name('.update');

                    Route::post('/edit/images', [$controller, 'stageImage'])
                        ->middleware('user.not-timed-out')
                        ->name('.edit.images');

                    Route::delete('/edit/images/{upload}', [$controller, 'removeStagedImage'])
                        ->name('.edit.images.destroy');
                });

            Route::middleware(['auth.kurozora', 'can:edit-catalog'])
                ->group(function () use ($controller) {
                    Route::get('/history', [$controller, 'history'])
                        ->name('.history');

                    Route::get('/locks', [$controller, 'locks'])
                        ->name('.locks');

                    Route::get('/locks/fields', [$controller, 'lockableFields'])
                        ->name('.locks.fields');

                    Route::middleware('user.not-timed-out')
                        ->group(function () use ($controller) {
                            Route::post('/history/{contributionChange}/revert', [$controller, 'revert'])
                                ->name('.history.revert');

                            Route::post('/locks', [$controller, 'lock'])
                                ->name('.locks.store');

                            Route::post('/locks/{fieldLock}/release', [$controller, 'releaseLock'])
                                ->name('.locks.release');
                        });
                });
        });

        // Returns the requesting user's preferred TV rating, or 4 by default.
        Request::macro('tvRating', function (): int {
            /** @var Request $this */
            return (int) $this->attributes->get('tvRating', 4);
        });

        // Counts the distinct values of a column across one or more relationships.
        Builder::macro('withDistinctCount', function (array|string $relations, ?string $column = null): Builder {
            /** @var Builder $this */
            $relations = is_array($relations) ? $relations : [$relations => $column];
            $aggregates = [];

            foreach ($relations as $name => $value) {
                // Allows a plain list of relationships sharing the given column.
                if (is_int($name)) {
                    [$name, $value] = [$value, $column];
                }

                [$distinctColumn, $constraints] = is_array($value) ? $value : [$value, null];

                if (!str_contains($name, ' as ')) {
                    $name .= ' as ' . Str::snake(str_replace('.', '_', $name)) . '_count';
                }

                $aggregates[$name] = function (Builder $query) use ($distinctColumn, $constraints) {
                    if ($constraints !== null) {
                        $constraints($query);
                    }

                    $query->select(DB::raw('count(distinct ' . $query->getQuery()->getGrammar()->wrap($distinctColumn) . ')'));
                };
            }

            return $this->withCount($aggregates);
        });

        // Picks a random row without sorting the whole table.
        // A macro because Eloquent replaces a null scope result with the builder.
        Builder::macro('randomFirst', function (): ?Model {
            /** @var Builder $this */
            $column = $this->getModel()->getQualifiedKeyName();
            $maxID = (clone $this)->max($column);

            if ($maxID === null) {
                return null;
            }

            for ($attempt = 0; $attempt < 5; $attempt++) {
                $candidate = (clone $this)
                    ->where($column, '>=', random_int(1, (int) $maxID))
                    ->orderBy($column)
                    ->first();

                if ($candidate !== null) {
                    return $candidate;
                }
            }

            return (clone $this)->first();
        });

        // Prevent dangerous actions
        DB::prohibitDestructiveCommands(app()->isProduction());
        SeedCommand::prohibit(app()->isProduction());

        // Prevent accessing missing attributes on models
//        Model::preventAccessingMissingAttributes();

        // Log a warning if we spend more than a total of 1000 ms querying.
        if (app()->isLocal()) {
            // Debugbar and QueryDetector register global listeners that capture their
            // instance, so Octane's flush list cannot reset them. The listener would keep
            // feeding a detached copy that grows until the memory limit kills the worker.
            // Keep one instance of each and empty its state before every request instead.
            Event::listen(RequestReceived::class, function (): void {
                if (class_exists(QueryDetector::class)) {
                    app(QueryDetector::class)->emptyQueries();
                }

                if (class_exists(LaravelDebugbar::class)) {
                    foreach (app(LaravelDebugbar::class)->getCollectors() as $collector) {
                        if (method_exists($collector, 'reset')) {
                            $collector->reset();
                        }

                        if (method_exists($collector, 'clear')) {
                            $collector->clear();
                        }
                    }
                }
            });

            DB::whenQueryingForLongerThan(1000, function (Connection $connection, QueryExecuted $query) {
                logger()->warning("Database queries exceeded 1 second ($query->time) on {$connection->getName()}", [
                    'sql' => $query->sql
                ]);
            });

            DB::listen(function (QueryExecuted $query) {
                if (! config('database.explain_slow_queries')) {
                    return;
                }

                // Ignore very fast queries
                if ($query->time < 50) {
                    return;
                }

                // Ignore internal/system tables
                if (str($query->sql)->contains([
                    'information_schema',
                    'migrations',
                    'telescope',
                ])) {
                    return;
                }

                // Only analyze SELECTs
                if (! str(strtolower(trim($query->sql)))->startsWith('select')) {
                    return;
                }

                try {
                    $plan = DB::select(
                        'EXPLAIN ANALYZE '.$query->sql,
                        $query->bindings
                    );
                } catch (Throwable $e) {
                    return; // some queries cannot be analyzed
                }

                $planText = json_encode($plan);

                $problems = [];

                // Full table scan detection
                if (str($planText)->contains('"table_scan": true')) {
                    $problems[] = 'Full table scan detected';
                }

                // Filesort
                if (str($planText)->contains('filesort')) {
                    $problems[] = 'Filesort detected (ORDER BY not indexed)';
                }

                // Temporary table
                if (str($planText)->contains('temporary')) {
                    $problems[] = 'Temporary table usage detected';
                }

                // Large row scan heuristic
                if (preg_match('/rows=(\d+)/', $planText, $matches)) {
                    $rows = (int) $matches[1];

                    if ($rows > 10000) {
                        $problems[] = "Large row scan ({$rows} rows)";
                    }
                }

                if (! empty($problems)) {
                    logger()->warning('Potential missing index / poor plan detected', [
                        'time_ms' => $query->time,
                        'issues' => $problems,
                        'sql' => $query->sql,
                        'bindings' => $query->bindings,
                    ]);
                }
            });
        }

        // Icon rendering
        Blade::directive('svg', function (string $expression): string {
            return "<?php echo icon_sprite($expression); ?>";
        });

        // CSRF verification exceptions
        PreventRequestForgery::except([
            '/siwa/callback'
        ]);

        // Rate limits
        RateLimiter::for('api', function (Request $request) {
            $method = $request->method();

            return match ($method) {
                'GET' => Limit::perMinutes(1, 3600)->by($method . ':' . $request->user()?->id ?: $request->ip()),
                default => Limit::perMinute(60)->by($method . ':' . ($request->user()?->id ?: $request->ip())),
            };
        });

        RateLimiter::for('api.feed', function (Request $request) {
            return Limit::perMinute(120)->by('feed:' . ($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('api.comments', function (Request $request) {
            return Limit::perMinute(20)->by('comments:' . ($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('api.rooms', function (Request $request) {
            return Limit::perMinute(60)->by('rooms:' . ($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('api.search', function (Request $request) {
            return Limit::perMinute(60)->by('search:' . ($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('api.gifs', function (Request $request) {
            return Limit::perMinute(30)->by('gifs:' . ($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('gif-proxy', function (Request $request) {
            return Limit::perMinute(120)->by('gif-proxy:' . $request->ip());
        });

        RateLimiter::for('api.library', function (Request $request) {
            return Limit::perMinute(120)->by('library:' . ($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('api.scrobble', function (Request $request) {
            // Trakt parity: one call per second sustained, with a small burst.
            return [
                Limit::perSecond(3)->by('scrobble:burst:' . ($request->user()?->id ?: $request->ip())),
                Limit::perMinute(60)->by('scrobble:' . ($request->user()?->id ?: $request->ip())),
            ];
        });

        RateLimiter::for('passkeys', function (Request $request) {
            return Limit::perMinute(6)->by($request->route()->getName() . ':' . ($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('api.family.invite', function (Request $request) {
            return Limit::perHour(5)->by('family.invite:' . ($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('api.email.verification', function (Request $request) {
            return Limit::perMinute(6)->by('email.verification:' . ($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('api.lyrics.drafts', function (Request $request) {
            return Limit::perMinute(30)->by('lyrics.drafts:' . ($request->user()?->id ?: $request->ip()));
        });

        // Register observers
        Anime::observe(AnimeObserver::class);
        Post::observe(PostObserver::class);
        UserLibrary::observe(UserStateObserver::class);
        MediaRating::observe(MediaRatingObserver::class);
        MediaRating::observe(UserStateObserver::class);
        UserFavorite::observe(UserStateObserver::class);
        UserNote::observe(UserStateObserver::class);
        UserReminder::observe(UserStateObserver::class);
        UserFollow::observe(UserStateObserver::class);
        UserBlock::observe(UserStateObserver::class);
        UserWatchedEpisode::observe(UserStateObserver::class);
        Post::observe(UserStateObserver::class);
        Reaction::observe(UserStateObserver::class);
        Reaction::observe(ReactionObserver::class);
        Comment::observe(CommentObserver::class);
        Comment::observe(ModerationObserver::class);
        Post::observe(ModerationObserver::class);
        MediaRating::observe(ModerationObserver::class);
        ParentalGuideEntry::observe(ModerationObserver::class);
        Timeout::observe(TimeoutObserver::class);
        Anime::observe(ContributionObserver::class);
        AnimeTranslation::observe(ContributionTranslationObserver::class);
        Season::observe(ContributionObserver::class);
        SeasonTranslation::observe(ContributionTranslationObserver::class);
        Episode::observe(ContributionObserver::class);
        EpisodeTranslation::observe(ContributionTranslationObserver::class);
        Manga::observe(ContributionObserver::class);
        MangaTranslation::observe(ContributionTranslationObserver::class);
        Volume::observe(ContributionObserver::class);
        VolumeTranslation::observe(ContributionTranslationObserver::class);
        Chapter::observe(ContributionObserver::class);
        ChapterTranslation::observe(ContributionTranslationObserver::class);
        Game::observe(ContributionObserver::class);
        GameTranslation::observe(ContributionTranslationObserver::class);
        LiveAction::observe(ContributionObserver::class);
        LiveActionTranslation::observe(ContributionTranslationObserver::class);
        Person::observe(ContributionObserver::class);
        Character::observe(ContributionObserver::class);
        CharacterTranslation::observe(ContributionTranslationObserver::class);
        Studio::observe(ContributionObserver::class);
        Genre::observe(ContributionObserver::class);
        GenreTranslation::observe(ContributionTranslationObserver::class);
        Theme::observe(ContributionObserver::class);
        ThemeTranslation::observe(ContributionTranslationObserver::class);
        Tag::observe(ContributionObserver::class);
        Franchise::observe(ContributionObserver::class);
        Player::observe(ContributionObserver::class);
        Provider::observe(ContributionObserver::class);
        Platform::observe(ContributionObserver::class);
        PlatformTranslation::observe(ContributionTranslationObserver::class);
        Song::observe(ContributionObserver::class);
        SongTranslation::observe(ContributionTranslationObserver::class);

        // Register events
        Event::listen(SocialiteWasCalled::class, function (SocialiteWasCalled $event): void {
            $event->extendSocialite('apple', AppleProvider::class);
            $event->extendSocialite('discord', DiscordProvider::class);
            $event->extendSocialite('patreon', PatreonProvider::class);
        });

        /// Register gates
        Gate::define('viewPulse', function (User $user) {
            return $user->isSuperAdmin();
        });

        Gate::define('moderate', function (User $user) {
            return $user->hasUserRole(UserRole::Moderator) || $user->hasUserRole(UserRole::Admin);
        });

        Gate::define('edit-catalog', function (User $user) {
            return $user->hasUserRole(UserRole::Editor) || $user->hasUserRole(UserRole::Admin);
        });

        Gate::define('administer', function (User $user) {
            return $user->hasUserRole(UserRole::Admin);
        });

        Gate::define('contribute', function (User $user) {
            return $user->can('edit-catalog') || $user->canContribute();
        });

        Gate::define('review-contributions', function (User $user) {
            return app(CommunityReviewService::class)->canReview($user);
        });

        Gate::define('use-staff-tools', function (User $user) {
            return $user->can('edit-catalog') || $user->can('moderate');
        });

        // Only the owner passes, through the bypass below.
        Gate::define('manage-roles', function (User $user) {
            return false;
        });

        // Only the owner passes, through the bypass below.
        Gate::define('run-imports', function (User $user) {
            return false;
        });

        // Only the owner passes, through the bypass below.
        Gate::define('manage-providers', function (User $user) {
            return false;
        });

        // Only the owner passes, through the bypass below.
        Gate::define('impersonate', function (User $user) {
            return false;
        });

        // Only the owner passes, through the bypass below.
        Gate::define('manage-store', function (User $user) {
            return false;
        });

        Gate::before(function (User $user, $ability) {
            return $user->isSuperAdmin() ? true : null;
        });

        $this->registerPolicies();

        /// Prevent model relationships from lazy loading...
        Model::preventLazyLoading();

        // ...but in production, log the violation instead of throwing an exception...
        if (app()->isProduction()) {
            Model::handleLazyLoadingViolationUsing(function ($model, $relation) {
                // ...as long debug is enabled.
                if (app()->hasDebugModeEnabled()) {
                    $class = get_class($model);

                    info("Attempted to lazy load [$relation] on model [$class].");
                }
            });
        }

        if ($this->app->hasDebugModeEnabled()) {
            /// This snippet logs the number of executed queries per request.
            DB::listen(function (QueryExecuted $query) {
                // - NOTE: For local debug purposes
//                logger()->warning('==== Start ====');
//                logger()->info($query->sql);
//                logger()->warning('==== End ====');
                self::$queryCount++;
            });
        }

        /*
         * Set the default Sanctum classes.
         */
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);
    }

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register(): void
    {
        $this->app->scoped(AccountSwitcherService::class);
        $this->app->scoped(ImportRunTracker::class);
        $this->app->scoped(ProfileDecorations::class);
        $this->app->scoped(SharedTranslations::class);

        // Register Apple Music service.
        $this->app->singleton(AppleMusicService::class, function () {
            return new AppleMusicService;
        });

        // Register App Store service.
        $this->app->bind(AppStoreService::class, function () {
            return new AppStoreService;
        });

        $this->app->singleton(AppStoreConnectService::class, function () {
            return new AppStoreConnectService;
        });

        // Register roach with the app container.
        Roach::useContainer($this->app);

        // Register link preview service.
        $this->app->singleton(LinkPreviewService::class, function () {
            return new LinkPreviewService;
        });

        // Register reputation service.
        $this->app->singleton(ReputationService::class, function () {
            return new ReputationService;
        });

        // Register image transformer.
        $this->app->bind(FileAdder::class, ImageTransformingFileAdder::class);

        Passkeys::ignoreRoutes();
        Passkeys::usePasskeyModel(Passkey::class);

        // Localizator is a dev dependency.
        if (class_exists(Parser::class)) {
            $this->app->bind(Parser::class, KLocalizatorParser::class);
        }
    }

    /**
     * Register the policy of every model that shares one.
     *
     * @return void
     */
    private function registerPolicies(): void
    {
        $policies = [
            CatalogPolicy::class => [
                Anime::class,
                AnimeTranslation::class,
                Casting::class,
                Chapter::class,
                ChapterTranslation::class,
                Character::class,
                CharacterTranslation::class,
                Editorial::class,
                Episode::class,
                EpisodeTranslation::class,
                Franchise::class,
                Game::class,
                GameTranslation::class,
                LiveAction::class,
                LiveActionTranslation::class,
                Manga::class,
                MangaTranslation::class,
                MediaCast::class,
                MediaFranchise::class,
                MediaGenre::class,
                MediaLanguage::class,
                MediaRelation::class,
                MediaSong::class,
                MediaStaff::class,
                MediaStudio::class,
                MediaTag::class,
                MediaTheme::class,
                Person::class,
                Season::class,
                SeasonTranslation::class,
                Song::class,
                SongLyric::class,
                SongLyricLine::class,
                SongLyricWord::class,
                SongTranslation::class,
                Studio::class,
                Video::class,
                Volume::class,
                VolumeTranslation::class,
            ],
            SharedListPolicy::class => [
                Genre::class,
                Platform::class,
                Tag::class,
                Theme::class,
            ],
            SiteSettingPolicy::class => [
                Achievement::class,
                AppTheme::class,
                DailyPuzzle::class,
                ExploreCategory::class,
                ExploreCategoryItem::class,
                Word::class,
            ],
            ModerationPolicy::class => [
                Hashtaggable::class,
                Hashtag::class,
                LinkPreview::class,
                Mention::class,
            ],
            OwnerOnlyPolicy::class => [
                Activity::class,
                APIClientToken::class,
                AppStoreEvent::class,
                Media::class,
                MediaStat::class,
                Player::class,
                Provider::class,
                ReconciliationRow::class,
                ReconciliationRun::class,
                ReconciliationUserImpact::class,
                StoreProduct::class,
                UserAchievement::class,
                UserBlock::class,
                UserFavorite::class,
                UserFollow::class,
                UserLibrary::class,
                UserNote::class,
                UserReceipt::class,
                View::class,
            ],
        ];

        foreach ($policies as $policy => $models) {
            foreach ($models as $model) {
                Gate::policy($model, $policy);
            }
        }

        Gate::policy(DatabaseNotification::class, NotificationPolicy::class);

        // Every model without a policy of its own is owner only.
        Gate::policy(Model::class, OwnerOnlyPolicy::class);
    }
}
