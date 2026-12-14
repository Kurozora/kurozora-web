<?php

namespace App\Providers;

use App\Nova\Achievement;
use App\Nova\Activity;
use App\Nova\Anime;
use App\Nova\AnimeTranslation;
use App\Nova\APIClientToken;
use App\Nova\AppStoreEvent;
use App\Nova\AppTheme;
use App\Nova\CastRole;
use App\Nova\Casting;
use App\Nova\Character;
use App\Nova\CharacterTranslation;
use App\Nova\Comment;
use App\Nova\Country;
use App\Nova\Dashboards\Main;
use App\Nova\Dashboards\UserInsights;
use App\Nova\Editorial;
use App\Nova\Episode;
use App\Nova\EpisodeTranslation;
use App\Nova\ExploreCategory;
use App\Nova\ExploreCategoryItem;
use App\Nova\FeedMessage;
use App\Nova\FeedMessageHashtag;
use App\Nova\Franchise;
use App\Nova\Game;
use App\Nova\GameTranslation;
use App\Nova\Genre;
use App\Nova\Hashtag;
use App\Nova\Language;
use App\Nova\LinkPreview;
use App\Nova\Manga;
use App\Nova\MangaTranslation;
use App\Nova\Media;
use App\Nova\MediaCast;
use App\Nova\MediaFranchise;
use App\Nova\MediaGenre;
use App\Nova\MediaLanguage;
use App\Nova\MediaRating;
use App\Nova\MediaRelation;
use App\Nova\MediaSong;
use App\Nova\MediaStaff;
use App\Nova\MediaStat;
use App\Nova\MediaStudio;
use App\Nova\MediaTag;
use App\Nova\MediaTheme;
use App\Nova\MediaType;
use App\Nova\Mention;
use App\Nova\Minigames\Kotodama\DailyPuzzle;
use App\Nova\Minigames\Kotodama\Game as KotodamaGame;
use App\Nova\Minigames\Kotodama\Word;
use App\Nova\Notification;
use App\Nova\ParentalGuideEntry;
use App\Nova\Permission;
use App\Nova\Person;
use App\Nova\PersonalAccessToken;
use App\Nova\Platform;
use App\Nova\Player;
use App\Nova\Provider;
use App\Nova\ReconciliationRow;
use App\Nova\ReconciliationRun;
use App\Nova\ReconciliationUserImpact;
use App\Nova\Relation;
use App\Nova\Report;
use App\Nova\Role;
use App\Nova\Season;
use App\Nova\SeasonTranslation;
use App\Nova\Session;
use App\Nova\SessionAttribute;
use App\Nova\Song;
use App\Nova\SongLyric;
use App\Nova\SongLyricLine;
use App\Nova\SongLyricWord;
use App\Nova\SongTranslation;
use App\Nova\Source;
use App\Nova\StaffRole;
use App\Nova\Status;
use App\Nova\StoreProduct;
use App\Nova\Studio;
use App\Nova\Tag;
use App\Nova\Theme;
use App\Nova\Timeout;
use App\Nova\TimeoutAppeal;
use App\Nova\TvRating;
use App\Nova\User;
use App\Nova\UserBlock;
use App\Nova\UserFavorite;
use App\Nova\UserLibrary;
use App\Nova\UserNote;
use App\Nova\UserReminder;
use App\Nova\Video;
use App\Nova\View;
use App\Policies\PermissionPolicy;
use App\Policies\RolePolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Laravel\Nova\Actions\ActionEvent;
use Laravel\Nova\Menu\Menu;
use Laravel\Nova\Menu\MenuItem;
use Laravel\Nova\Menu\MenuSection;
use Laravel\Nova\Nova;
use Laravel\Nova\NovaApplicationServiceProvider;
use Stepanenko3\LogsTool\LogsTool;
use Stepanenko3\NovaCommandRunner\CommandRunnerTool;
use Vyuldashev\NovaPermission\NovaPermissionTool;

if (class_exists('Laravel\Nova\NovaApplicationServiceProvider')) {
    class NovaServiceProvider extends NovaApplicationServiceProvider
    {
        /**
         * Bootstrap any application services.
         *
         * @return void
         */
        public function boot(): void
        {
            parent::boot();

            // Breadcrumbs
            Nova::withBreadcrumbs();

//            // Right-to-Left
//            Nova::enableRTL(function (Request $request) {
//                return $request->user()->wantsRTL();
//            });
            Nova::withoutNotificationCenter();
            // Set timezone to JST
            Nova::userTimezone(function (Request $request) {
                return 'Asia/Tokyo';
            });

            // Main Menu
            Nova::mainMenu(function (Request $request, Menu $menu) {
                return [
                    MenuSection::make(
                        Nova::__('Dashboards'),
                        collect($this->dashboards())
                            ->map(fn($dashboard) => $dashboard->menu($request))
                    )
                        ->collapsable()
                        ->icon('squares-2-x-2'),

                    MenuSection::make(
                        __('Curation'),
                        collect([
                            ExploreCategory::class,
                            ExploreCategoryItem::class,
                            Editorial::class,
                        ])->map(fn($resource) => MenuItem::resource($resource))
                    )
                        ->collapsable()
                        ->icon('magnifying-glass'),

                    MenuSection::make(
                        __('Anime'),
                        collect([
                            Anime::class,
                            AnimeTranslation::class,
                        ])->map(fn($resource) => MenuItem::resource($resource))
                    )
                        ->collapsable()
                        ->icon('tv'),

                    MenuSection::make(
                        __('Manga'),
                        collect([
                            Manga::class,
                            MangaTranslation::class,
                        ])->map(fn($resource) => MenuItem::resource($resource))
                    )
                        ->collapsable()
                        ->icon('book-open'),

                    MenuSection::make(
                        __('Games'),
                        collect([
                            Game::class,
                            GameTranslation::class,
                        ])->map(fn($resource) => MenuItem::resource($resource))
                    )
                        ->collapsable()
                        ->icon('puzzle-piece'),

                    MenuSection::make(
                        __('Songs'),
                        collect([
                            Song::class,
                            SongTranslation::class,
                            SongLyric::class,
                            SongLyricLine::class,
                            SongLyricWord::class
                        ])->map(fn($resource) => MenuItem::resource($resource))
                    )
                        ->collapsable()
                        ->icon('musical-note'),

                    MenuSection::make(
                        __('Seasons & Episodes'),
                        collect([
                            Season::class,
                            SeasonTranslation::class,
                            Episode::class,
                            EpisodeTranslation::class,
                        ])->map(fn($resource) => MenuItem::resource($resource))
                    )
                        ->collapsable()
                        ->icon('film'),

                    MenuSection::make(
                        __('Characters & People'),
                        collect([
                            Character::class,
                            CharacterTranslation::class,
                            Person::class,
                            Casting::class,
                        ])->map(fn($resource) => MenuItem::resource($resource))
                    )
                        ->collapsable()
                        ->icon('face-smile'),

                    MenuSection::make(
                        __('Studios'),
                        collect([
                            Studio::class,
                        ])->map(fn($resource) => MenuItem::resource($resource))
                    )
                        ->collapsable()
                        ->icon('building-office-2'),

                    MenuSection::make(
                        __('Classification'),
                        collect([
                            Genre::class,
                            Theme::class,
                            Tag::class,
                            Franchise::class,
                        ])->map(fn($resource) => MenuItem::resource($resource))
                    )
                        ->collapsable()
                        ->icon('tag'),

                    MenuSection::make(
                        __('Media'),
                        collect([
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
                            MediaStat::class,
                            Video::class,
                        ])->map(fn($resource) => MenuItem::resource($resource))
                    )
                        ->collapsable()
                        ->icon('squares-2x2'),

                    MenuSection::make(
                        __('Lookups'),
                        collect([
                            CastRole::class,
                            StaffRole::class,
                            Relation::class,
                            Source::class,
                            Status::class,
                            MediaType::class,
                            TvRating::class,
                            Country::class,
                            Language::class,
                        ])->map(fn($resource) => MenuItem::resource($resource))
                    )
                        ->collapsable()
                        ->icon('squares-plus'),

                    MenuSection::make(
                        __('Platforms & Streaming'),
                        collect([
                            Platform::class,
                            Provider::class,
                            Player::class,
                        ])->map(fn($resource) => MenuItem::resource($resource))
                    )
                        ->collapsable()
                        ->icon('device-phone-mobile'),

                    MenuSection::make(
                        __('Community'),
                        collect([
                            Comment::class,
                            MediaRating::class,
                            ParentalGuideEntry::class,
                        ])->map(fn($resource) => MenuItem::resource($resource))
                    )
                        ->collapsable()
                        ->icon('chat-bubble-left-right'),

                    MenuSection::make(
                        __('Feed'),
                        collect([
                            FeedMessage::class,
                            Hashtag::class,
                            FeedMessageHashtag::class,
                            LinkPreview::class,
                            Mention::class,
                        ])->map(fn($resource) => MenuItem::resource($resource))
                    )
                        ->collapsable()
                        ->icon('pencil-square'),

                    MenuSection::make(
                        __('Moderation'),
                        collect([
                            Report::class,
                            Timeout::class,
                            TimeoutAppeal::class,
                        ])->map(fn($resource) => MenuItem::resource($resource))
                    )
                        ->collapsable()
                        ->icon('flag'),

                    MenuSection::make(
                        __('Users'),
                        collect([
                            User::class,
                            UserLibrary::class,
                            UserFavorite::class,
                            UserReminder::class,
                            UserNote::class,
                            UserBlock::class,
                            Notification::class,
                        ])->map(fn($resource) => MenuItem::resource($resource))
                    )
                        ->collapsable()
                        ->icon('user'),

                    MenuSection::make(
                        __('Access'),
                        collect([
                            Role::class,
                            Permission::class,
                            APIClientToken::class,
                            PersonalAccessToken::class,
                            Session::class,
                            SessionAttribute::class,
                        ])->map(fn($resource) => MenuItem::resource($resource))
                    )
                        ->collapsable()
                        ->icon('key'),

                    MenuSection::make(
                        __('Cosmetics'),
                        collect([
                            Achievement::class,
                            AppTheme::class,
                        ])->map(fn($resource) => MenuItem::resource($resource))
                    )
                        ->collapsable()
                        ->icon('sparkles'),

                    MenuSection::make(
                        __('Store'),
                        collect([
                            StoreProduct::class,
                            AppStoreEvent::class,
                            ReconciliationRun::class,
                            ReconciliationRow::class,
                            ReconciliationUserImpact::class,
                        ])->map(fn($resource) => MenuItem::resource($resource))
                    )
                        ->collapsable()
                        ->icon('currency-dollar')
                        ->canSee(function ($request) {
                            return $request->user()->hasRole('superAdmin');
                        }),

                    MenuSection::make(
                        __('Minigames'),
                        collect([
                            Word::class,
                            DailyPuzzle::class,
                            KotodamaGame::class,
                        ])->map(fn($resource) => MenuItem::resource($resource))
                    )
                        ->collapsable()
                        ->icon('rectangle-group'),

                    MenuSection::make(
                        __('System'),
                        collect([
                            Media::class,
                            Activity::class,
                            View::class,
                        ])->map(fn($resource) => MenuItem::resource($resource))
                    )
                        ->collapsable()
                        ->icon('server-stack'),

                    collect($this->tools())
                        ->map(fn($tool) => $tool->menu($request)),
                ];
            });

            // User Menu
            Nova::userMenu(function (Request $request, Menu $menu) {
                $menu->append([
                    MenuItem::link('Profile', '/resources/' . User::uriKey() . '/' . $request->user()->getKey())
                ]);

                $menu->append([
                    MenuItem::make(__('Settings'))
                        ->path(route('settings'))
                        ->external(),
                ]);

                return $menu;
            });
        }

        /**
         * Register the Nova gate.
         *
         * This gate determines who can access Nova in non-local environments.
         *
         * @return void
         */
        protected function gate(): void
        {
            Gate::define('viewNova', function (\App\Models\User $user) {
                if (!$user->hasRole(['superAdmin', 'admin', 'mod', 'editor'])) {
                    abort(redirect('https://discord.com/channels/449250093623934977/1021013118408724480/1021150221054521344'));
                }
                return true;
            });
        }

        /**
         * Register the Nova routes.
         *
         * @return void
         */
        protected function routes(): void
        {
            Nova::routes()
                ->register();

            // Override routes with our own, since Nova 5 doesn't support
            // the 'nova.routes' config anymore.
            Nova::routes()->loginPath = config('nova.routes.login');
            Nova::routes()->logoutPath = config('nova.routes.logout');
            Nova::routes()->forgotPasswordPath = config('nova.routes.forgot_password');
            Nova::routes()->resetPasswordPath = config('nova.routes.reset_password');
        }

        /**
         * Configure the Nova authorization services.
         *
         * @return void
         */
        protected function authorization(): void
        {
            $this->gate();

            Nova::auth(function ($request) {
                return Gate::check('viewNova', [$request->user()]);
            });
        }

        /**
         * Get the dashboards that should be listed in the Nova sidebar.
         *
         * @return array
         */
        protected function dashboards(): array
        {
            return [
                Main::make(),
                UserInsights::make()
                    ->showRefreshButton()
                    ->canSee(function ($request) {
                        return $request->user()->hasRole('superAdmin');
                    }),
            ];
        }

        /**
         * Get the tools that should be listed in the Nova sidebar.
         *
         * @return array
         */
        public function tools(): array
        {
            return [
                (new CommandRunnerTool)
                    ->canSee(function ($request) {
                        return $request->user()?->hasRole('superAdmin') ?? false;
                    }),
                (new NovaPermissionTool)
                    ->rolePolicy(RolePolicy::class)
                    ->permissionPolicy(PermissionPolicy::class)
                    ->roleResource(Role::class)
                    ->permissionResource(Permission::class),
                (new LogsTool)
                    ->canSee(function ($request) {
                        return $request->user()?->hasRole('superAdmin') ?? false;
                    })
                    ->canDownload(function ($request) {
                        return $request->user()?->hasRole('superAdmin') ?? false;
                    })
                    ->canDelete(function ($request) {
                        return $request->user()?->hasRole('superAdmin') ?? false;
                    }),
            ];
        }

        /**
         * Register any application services.
         *
         * @return void
         */
        public function register(): void
        {
            parent::register();

            // Disable action events
            ActionEvent::saving(function ($actionEvent) {
                return false;
            });
        }
    }
}
