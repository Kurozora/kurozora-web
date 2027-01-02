<?php

namespace App\Livewire;

use App\Enums\ImportBehavior;
use App\Enums\KTheme;
use App\Enums\ParentalGuideReaction;
use App\Enums\ParentalGuideReportReason;
use App\Enums\ReportReason;
use App\Enums\ThemeSlot;
use App\Enums\UserLibraryStatus;
use App\Enums\ViewingDatePrecision;
use App\Enums\ViewingSource;
use App\Events\Notifications\NotificationDeleted;
use App\Events\Notifications\NotificationRead;
use App\Jobs\ProcessLocalLibraryImport;
use App\Models\Achievement;
use App\Models\Anime;
use App\Models\AppIcon;
use App\Models\AppTheme;
use App\Models\Chapter;
use App\Models\ContributionChange;
use App\Models\Episode;
use App\Models\FieldLock;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\LibraryEmbed;
use App\Models\Manga;
use App\Models\MediaRating;
use App\Models\ParentalGuideEntry;
use App\Models\Post;
use App\Models\PostPoll;
use App\Models\Report;
use App\Models\Season;
use App\Models\User;
use App\Models\UserLibrary;
use App\Models\UserMutedWord;
use App\Models\UserSetting;
use App\Models\Volume;
use App\Notifications\NewFollower;
use App\Services\AchievementService;
use App\Services\ContributionService;
use App\Services\EpisodeViewingService;
use App\Services\LibraryService;
use App\Services\MangaReadingService;
use App\Support\GlyphCatalog;
use App\Support\LibraryEdits;
use App\Support\MangaReading;
use App\Traits\InteractsWithSessions;
use App\Traits\Livewire\ActsAsAccount;
use App\Traits\Livewire\PresentsAlert;
use App\Traits\Livewire\PresentsSubscriptionSheet;
use App\Traits\Web\Auth\ConfirmsIdentity;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class UserActions extends Component
{
    use ConfirmsIdentity;
    use InteractsWithSessions;
    use ActsAsAccount,
        PresentsAlert;
    use PresentsSubscriptionSheet;

    /**
     * The highest page a reader can be on when the catalog doesn't know the page count.
     *
     * @var int
     */
    const int MAX_MANGA_PAGE = 10000;

    /**
     * Update the signed-in user's library entry for a title.
     *
     * @param string $type
     * @param int    $id
     * @param int    $status
     *
     * @return void
     */
    #[On('library-update')]
    public function updateLibrary(string $type, int $id, int $status, bool $fromArchive = false): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        if ($fromArchive && $status >= 0) {
            $explorer = Achievement::where('code', '=', 'explorer')->first();

            if ($explorer !== null) {
                app(AchievementService::class)->grant($user, $explorer);
            }
        }

        $model = $this->trackable($type, $id);
        $models = $model->newCollection([$model]);
        $wasReminded = $user->hasReminded($model);
        $libraryService = app(LibraryService::class);

        if ($status < 0) {
            $status = -1;
            $libraryService->remove($user, $models);
        } else {
            abort_unless(UserLibraryStatus::hasValue($status), 422);
            $libraryService->move($user, $models, UserLibraryStatus::fromValue($status));
        }

        $isReminded = $user->hasReminded($model);

        if ($model instanceof Manga) {
            $this->dispatchMangaReading($user, $model, true);
        } else {
            $this->dispatch('library-updated', type: $model->getMorphClass(), id: $model->id, status: $status);
            $this->dispatch(match ($model::class) {
                Anime::class => 'update-anime',
                Game::class => 'update-game',
                LiveAction::class => 'update-live-action',
            }, id: $model->id);
        }

        if ($status >= 0 && $isReminded !== $wasReminded) {
            $this->dispatch('title-reminded', type: $model->getMorphClass(), id: $model->id, reminded: $isReminded);
        }
    }

    /**
     * Mark a chapter as read or unread for the signed-in user.
     *
     * @param int  $id
     * @param bool $read
     *
     * @return void
     * @throws Throwable
     */
    #[On('manga-chapter-read')]
    public function markMangaChapterRead(int $id, bool $read): void
    {
        $this->markMangaChapters($id, $read, through: false);
    }

    /**
     * Mark a chapter and every chapter before it as read or unread for the signed-in user.
     *
     * @param int  $id
     * @param bool $read
     *
     * @return void
     * @throws Throwable
     */
    #[On('manga-chapters-read-through')]
    public function markMangaChaptersReadThrough(int $id, bool $read): void
    {
        $this->markMangaChapters($id, $read, through: true);
    }

    /**
     * Mark chapters as read or unread for the signed-in user.
     *
     * @param int  $id
     * @param bool $read
     * @param bool $through Whether the chapters before it count too.
     *
     * @return void
     * @throws Throwable
     */
    protected function markMangaChapters(int $id, bool $read, bool $through): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $chapter = $this->query(Chapter::class)->findOrFail($id);
        $manga = $this->query(Manga::class)->findOrFail($chapter->manga_id);
        $readingService = app(MangaReadingService::class);
        $chapterIDs = $through ? $readingService->chapterIDsThrough($chapter) : collect([$chapter->id]);
        $wasTracked = $user->hasTracked($manga);

        $read
            ? $readingService->markChaptersRead($user, $chapterIDs, ViewingSource::Manual())
            : $readingService->markChaptersUnread($user, $chapterIDs);

        $this->dispatchMangaReading($user, $manga, $wasTracked);
    }

    /**
     * Record another read of a chapter the signed-in user has read.
     *
     * @param int $id
     *
     * @return void
     * @throws Throwable
     */
    #[On('manga-chapter-read-again')]
    public function readMangaChapterAgain(int $id): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $chapter = $this->query(Chapter::class)->findOrFail($id);
        $manga = $this->query(Manga::class)->findOrFail($chapter->manga_id);
        $wasTracked = $user->hasTracked($manga);

        app(MangaReadingService::class)->addChapterReadings($user, $chapter, ViewingSource::Manual(), ViewingDatePrecision::Exact());

        $this->dispatchMangaReading($user, $manga, $wasTracked);
    }

    /**
     * Set the page the signed-in user is on in a chapter.
     *
     * @param int $id
     * @param int $page
     *
     * @return void
     * @throws Throwable
     */
    #[On('manga-chapter-page')]
    public function setMangaChapterPage(int $id, int $page): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $chapter = $this->query(Chapter::class)->findOrFail($id);
        $manga = $this->query(Manga::class)->findOrFail($chapter->manga_id);
        $wasTracked = $user->hasTracked($manga);

        app(MangaReadingService::class)->setChapterPage($user, $chapter, $this->mangaPage($page, $chapter->page_count), ViewingSource::Manual());

        $this->dispatchMangaReading($user, $manga, $wasTracked);
    }

    /**
     * Mark a volume as read, or unread when it's read, for the signed-in user.
     *
     * Its chapters go with it.
     *
     * @param int $id
     *
     * @return void
     * @throws Throwable
     */
    #[On('manga-volume-read')]
    public function toggleMangaVolumeRead(int $id): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $volume = $this->query(Volume::class)->findOrFail($id);
        $manga = $this->query(Manga::class)->findOrFail($volume->manga_id);
        $readingService = app(MangaReadingService::class);
        $wasTracked = $user->hasTracked($manga);

        MangaReading::forViewer($manga)->hasReadVolume($volume)
            ? $readingService->markVolumesUnread($user, [$volume->id])
            : $readingService->markVolumesRead($user, [$volume->id], ViewingSource::Manual());

        $this->dispatchMangaReading($user, $manga, $wasTracked);
    }

    /**
     * Set the page the signed-in user is on in a volume.
     *
     * @param int $id
     * @param int $page
     *
     * @return void
     * @throws Throwable
     */
    #[On('manga-volume-page')]
    public function setMangaVolumePage(int $id, int $page): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $volume = $this->query(Volume::class)->findOrFail($id);
        $manga = $this->query(Manga::class)->findOrFail($volume->manga_id);
        $wasTracked = $user->hasTracked($manga);

        app(MangaReadingService::class)->setVolumePage($user, $volume, $this->mangaPage($page, $volume->page_count), ViewingSource::Manual());

        $this->dispatchMangaReading($user, $manga, $wasTracked);
    }

    /**
     * Returns the page clamped to the pages there are.
     *
     * @param int      $page
     * @param int|null $pageCount
     *
     * @return int
     */
    protected function mangaPage(int $page, ?int $pageCount): int
    {
        return max(0, min($page, $pageCount ?: self::MAX_MANGA_PAGE));
    }

    /**
     * Tell the page about what the signed-in user has read of a manga now.
     *
     * @param User  $user
     * @param Manga $manga
     * @param bool  $wasTracked
     *
     * @return void
     */
    protected function dispatchMangaReading(User $user, Manga $manga, bool $wasTracked): void
    {
        $userLibrary = UserLibrary::where('user_id', '=', $user->id)
            ->where('trackable_type', '=', $manga->getMorphClass())
            ->where('trackable_id', '=', $manga->id)
            ->first();
        $userLibrary?->setRelation('trackable', $manga);
        $status = $userLibrary?->status ?? -1;

        $this->dispatch('manga-reading-updated',
            id: $manga->id,
            label: $userLibrary?->progressLabel(),
            status: $status,
        );
        $this->dispatch('library-updated', type: $manga->getMorphClass(), id: $manga->id, status: $status);
        $this->dispatch('update-manga', id: $manga->id);

        if (!$wasTracked && $userLibrary !== null) {
            $this->dispatch('present-notice', kind: 'library-added');
        }
    }

    /**
     * Mark an episode as watched or unwatched.
     *
     * @param int  $id
     * @param bool $watched
     * @param int  $knownCount
     *
     * @return void
     */
    #[On('episode-watch')]
    public function updateEpisodeWatched(int $id, bool $watched, int $knownCount = 0): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $episode = $this->query(Episode::class)->findOrFail($id);
        $viewingService = app(EpisodeViewingService::class);
        $count = $viewingService->counts($user, [$episode->id])->get($episode->id, 0);
        $needsConfirmation = !$watched && $count > max(1, $knownCount);

        if ($watched) {
            $this->ensureEpisodeTracked($user, $episode);
            $viewingService->markWatched($user, [$episode->id], ViewingSource::Manual());
            $this->offerEpisodePosts($user, $episode);
        } elseif (!$needsConfirmation) {
            $viewingService->markUnwatched($user, [$episode->id]);
        }

        $this->dispatchEpisodesWatched($user, collect([$episode->id]), $episode->season_id);

        if ($needsConfirmation) {
            $this->dispatch('episode-unwatch-confirm', id: $episode->id);
        }
    }

    /**
     * Offer the posts other people wrote about an episode.
     *
     * @param User    $user
     * @param Episode $episode
     *
     * @return void
     */
    protected function offerEpisodePosts(User $user, Episode $episode): void
    {
        $hasPosts = Post::spoiling($episode, $user)
            ->where('user_id', '!=', $user->id)
            ->exists();

        if (!$hasPosts || !$user->seesEpisodePostsPrompt()) {
            return;
        }

        $episode->loadMissing(['translations', 'season.anime.translations']);

        $this->dispatch('episode-posts-found', html: view('episode.posts-banner', ['episode' => $episode])->render());
    }

    /**
     * Turn the offer to read the posts about a watched episode on or off.
     *
     * @param bool $enabled
     *
     * @return void
     */
    #[On('episode-posts-prompt')]
    public function setEpisodePostsPrompt(bool $enabled): void
    {
        $settings = $this->user()?->settings()->firstOrCreate();

        $settings?->update(['episode_posts_prompt_enabled' => $enabled]);
    }

    /**
     * Turn the comments that cross the video on or off.
     *
     * @param bool $enabled
     *
     * @return void
     */
    #[On('danmaku-update')]
    public function setDanmaku(bool $enabled): void
    {
        $settings = $this->user()?->settings()->firstOrCreate();

        $settings?->update(['danmaku_enabled' => $enabled]);
    }

    /**
     * Record another viewing of an episode the signed-in user has watched.
     *
     * @param int $id
     *
     * @return void
     */
    #[On('episode-watch-again')]
    public function watchEpisodeAgain(int $id): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $episode = $this->query(Episode::class)->findOrFail($id);

        app(EpisodeViewingService::class)->addViewings($user, $episode, ViewingSource::Manual(), ViewingDatePrecision::Exact());

        $this->dispatchEpisodesWatched($user, collect([$episode->id]), $episode->season_id);
    }

    /**
     * Record past viewings of an episode.
     *
     * @param int         $id
     * @param string|null $date
     * @param string|null $time
     * @param int         $times
     *
     * @return void
     * @throws ValidationException
     */
    #[On('episode-viewings-add')]
    public function addEpisodeViewings(int $id, ?string $date = null, ?string $time = null, int $times = 1): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        Validator::make(['times' => $times], [
            'times' => ['required', 'integer', 'min:1', 'max:99'],
        ])->validate();

        [$precision, $completedAt] = $this->viewingMoment($user, $date, $time);
        $episode = $this->query(Episode::class)->findOrFail($id);
        $this->ensureEpisodeTracked($user, $episode);

        app(EpisodeViewingService::class)->addViewings($user, $episode, ViewingSource::Manual(), $precision, $completedAt, $times);

        $this->dispatchEpisodesWatched($user, collect([$episode->id]), $episode->season_id);
        $this->dispatch('episode-viewings-updated', id: $episode->id);
    }

    /**
     * Change the date of a single viewing of an episode.
     *
     * @param int         $id
     * @param string      $viewing
     * @param string|null $date
     * @param string|null $time
     *
     * @return void
     * @throws ValidationException
     */
    #[On('episode-viewing-update')]
    public function updateEpisodeViewing(int $id, string $viewing, ?string $date = null, ?string $time = null): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        try {
            $viewingID = (int) decrypt($viewing);
        } catch (DecryptException) {
            return;
        }

        [$precision, $completedAt] = $this->viewingMoment($user, $date, $time);
        $episode = $this->query(Episode::class)->findOrFail($id);
        $userViewing = $user->userWatchedEpisodes()
            ->completed()
            ->where('episode_id', '=', $episode->id)
            ->findOrFail($viewingID);

        app(EpisodeViewingService::class)->updateViewing($user, $userViewing, $precision, $completedAt);

        $this->dispatch('episode-viewings-updated', id: $episode->id);
    }

    /**
     * Returns the date precision and moment of a viewing entered by the user.
     *
     * @param User        $user
     * @param string|null $date
     * @param string|null $time
     *
     * @return array
     * @throws ValidationException
     */
    protected function viewingMoment(User $user, ?string $date, ?string $time): array
    {
        Validator::make(['date' => $date, 'time' => $time], [
            'date' => ['nullable', 'date_format:Y-m-d', 'required_with:time'],
            'time' => ['nullable', 'date_format:H:i'],
        ])->validate();

        if ($date === null) {
            return [ViewingDatePrecision::Unknown(), null];
        }

        $timezone = $user->timezone ?: 'UTC';
        $isFuture = $time === null
            ? Carbon::createFromFormat('Y-m-d', $date, $timezone)->startOfDay()->isFuture()
            : Carbon::createFromFormat('Y-m-d H:i', $date . ' ' . $time, $timezone)->isFuture();

        if ($isFuture) {
            throw ValidationException::withMessages([
                'date' => __('A viewing can’t be in the future.'),
            ]);
        }

        // A day without a time is stored at noon so it stays the same day in every timezone.
        return $time === null
            ? [ViewingDatePrecision::Day(), Carbon::createFromFormat('Y-m-d', $date, 'UTC')->setTime(12, 0)]
            : [ViewingDatePrecision::Exact(), Carbon::createFromFormat('Y-m-d H:i', $date . ' ' . $time, $timezone)->utc()];
    }

    /**
     * Remove a single viewing of an episode.
     *
     * @param int    $id
     * @param string $viewing
     *
     * @return void
     */
    #[On('episode-viewing-remove')]
    public function removeEpisodeViewing(int $id, string $viewing): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        try {
            $viewingID = (int) decrypt($viewing);
        } catch (DecryptException) {
            return;
        }

        $episode = $this->query(Episode::class)->findOrFail($id);
        $userViewing = $user->userWatchedEpisodes()
            ->where('episode_id', '=', $episode->id)
            ->findOrFail($viewingID);

        app(EpisodeViewingService::class)->removeViewing($user, $userViewing);

        $this->dispatchEpisodesWatched($user, collect([$episode->id]), $episode->season_id);
        $this->dispatch('episode-viewings-updated', id: $episode->id);
    }

    /**
     * Mark every episode of a season up to the given one as watched or unwatched.
     *
     * @param int  $id
     * @param bool $watched
     *
     * @return void
     */
    #[On('episodes-watch-through')]
    public function toggleEpisodesWatchedThrough(int $id, bool $watched): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $episode = $this->query(Episode::class)->findOrFail($id);
        $viewingService = app(EpisodeViewingService::class);
        $episodeIDs = $viewingService->episodeIDsThrough($episode);

        if ($watched) {
            $this->ensureEpisodeTracked($user, $episode);
            $viewingService->markWatched($user, $episodeIDs, ViewingSource::Manual());
        } else {
            $viewingService->markUnwatched($user, $episodeIDs);
        }

        $this->dispatchEpisodesWatched($user, $episodeIDs, $episode->season_id);
    }

    /**
     * Track the episode's anime before recording a viewing of it.
     *
     * @param User    $user
     * @param Episode $episode
     *
     * @return void
     */
    protected function ensureEpisodeTracked(User $user, Episode $episode): void
    {
        $anime = $episode->anime()->withoutGlobalScopes()
            ->select([Anime::TABLE_NAME . '.id'])
            ->first();

        $this->ensureAnimeTracked($user, $anime);
    }

    /**
     * Track an anime before recording a viewing of it.
     *
     * @param User  $user
     * @param Anime $anime
     *
     * @return void
     */
    protected function ensureAnimeTracked(User $user, Anime $anime): void
    {
        $wasTracked = $user->hasTracked($anime);

        app(LibraryService::class)->track($user, $anime);

        if ($wasTracked) {
            return;
        }

        $this->dispatch('library-updated', type: $anime->getMorphClass(), id: $anime->id, status: UserLibraryStatus::InProgress);
        $this->dispatch('present-notice', kind: 'library-added');
    }

    /**
     * Send the watch state of the given episodes to every listener on the page.
     *
     * @param User       $user
     * @param Collection $episodeIDs
     * @param int|null   $seasonID
     *
     * @return void
     */
    protected function dispatchEpisodesWatched(User $user, Collection $episodeIDs, ?int $seasonID): void
    {
        $viewingService = app(EpisodeViewingService::class);
        $counts = $viewingService->counts($user, $episodeIDs);
        $firstWatchedNumber = $viewingService->firstWatchedNumber($user, $seasonID);
        $firstUnwatchedNumber = $viewingService->firstUnwatchedNumber($user, $seasonID);

        foreach ($episodeIDs as $episodeID) {
            $count = $counts->get($episodeID, 0);

            $this->dispatch('episode-watched', id: (int) $episodeID, watched: $count > 0, count: $count, firstWatchedNumber: $firstWatchedNumber, firstUnwatchedNumber: $firstUnwatchedNumber);
        }

        $season = $seasonID === null ? null : Season::withoutGlobalScopes()->find($seasonID);

        if ($season !== null) {
            $this->dispatch('season-watched', id: $season->id, watched: $user->hasWatchedSeason($season));
        }

        $this->dispatch('refresh-recently-watched-episodes');
        $this->dispatch('refresh-up-next-section');
    }

    /**
     * Mark every episode of a season as watched or unwatched.
     *
     * @param int  $id
     * @param bool $watched
     *
     * @return void
     */
    #[On('season-watch')]
    public function updateSeasonWatched(int $id, bool $watched): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $season = $this->query(Season::class)->findOrFail($id);
        $episodeIDs = $season->episodes()->pluck('id');
        $viewingService = app(EpisodeViewingService::class);

        if ($watched) {
            $anime = $season->anime()->withoutGlobalScopes()
                ->select([Anime::TABLE_NAME . '.id'])
                ->first();

            $this->ensureAnimeTracked($user, $anime);

            $viewingService->markWatched($user, $episodeIDs, ViewingSource::Manual());
        } else {
            $viewingService->markUnwatched($user, $episodeIDs);
        }

        $this->dispatchEpisodesWatched($user, $episodeIDs, $season->id);
    }

    /**
     * Toggle whether the signed-in user is reminded of a title's releases.
     *
     * @param string $type
     * @param int    $id
     *
     * @return void
     */
    #[On('title-remind')]
    public function remindTitle(string $type, int $id): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $model = $this->trackable($type, $id);
        $models = $model->newCollection([$model]);
        $isTracking = $this->isTracking($user, $model);
        $wasReminded = $user->hasReminded($model);
        $libraryService = app(LibraryService::class);

        if (!$wasReminded && !$isTracking) {
            $libraryService->move($user, $models, UserLibraryStatus::Planning());
        }

        $libraryService->setReminded($user, $models, !$wasReminded);

        $this->dispatch('title-reminded', type: $model->getMorphClass(), id: $model->id, reminded: !$wasReminded);

        if (!$wasReminded && !$isTracking) {
            $this->dispatch('library-updated', type: $model->getMorphClass(), id: $model->id, status: UserLibraryStatus::Planning);
        }
    }

    /**
     * Toggle whether the signed-in user has favorited a tracked title.
     *
     * @param string $type
     * @param int    $id
     *
     * @return void
     */
    #[On('title-favorite')]
    public function toggleFavorite(string $type, int $id): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $model = $this->trackable($type, $id);

        if (!$this->isTracking($user, $model)) {
            $this->presentAlert(
                title: __('Are you tracking?'),
                message: match ($model::class) {
                    Anime::class => __('Make sure to add the anime to your library first.'),
                    Manga::class => __('Make sure to add the manga to your library first.'),
                    Game::class => __('Make sure to add the game to your library first.'),
                    LiveAction::class => __('Make sure to add the title to your library first.'),
                }
            );
            return;
        }

        $wasFavorited = $model->favoriters()
            ->where('user_id', '=', $user->id)
            ->exists();

        app(LibraryService::class)->setFavorited($user, $model->newCollection([$model]), !$wasFavorited);

        $this->dispatch('title-favorited', type: $model->getMorphClass(), id: $model->id, favorited: !$wasFavorited);
    }

    /**
     * Toggle whether the signed-in user blocks another user.
     *
     * @param int $id
     *
     * @return void
     */
    #[On('user-block')]
    public function toggleBlock(int $id): void
    {
        $authUser = $this->user();

        if ($authUser === null) {
            return;
        }

        $user = User::findOrFail($id);

        if ($user->is($authUser)) {
            return;
        }

        $wasBlocked = $authUser->hasBlocked($user);

        DB::transaction(function () use ($user, $authUser, $wasBlocked) {
            if ($wasBlocked) {
                $authUser->unblock($user);
            } else {
                $authUser->block($user);
            }

            $authUser->bumpStateVersion();
        });

        $this->dispatch('user-blocked', id: $user->id, blocked: !$wasBlocked);
    }

    /**
     * Toggle whether the signed-in user mutes another user.
     *
     * @param int $id
     *
     * @return void
     */
    #[On('user-mute')]
    public function toggleMute(int $id): void
    {
        $authUser = $this->user();

        if ($authUser === null) {
            return;
        }

        $user = User::findOrFail($id);

        if ($user->is($authUser)) {
            return;
        }

        $muted = $authUser->toggleMute($user);

        $this->dispatch('user-muted', id: $user->id, muted: $muted);
        $this->dispatch('present-notice', kind: $muted ? 'muted' : 'unmuted');
    }

    /**
     * Mute or unmute the conversation of a post for the signed-in user.
     *
     * @param int  $id
     * @param bool $muted
     *
     * @return void
     */
    #[On('post-mute')]
    public function setPostMuted(int $id, bool $muted): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $user->setConversationMuted(Post::withinAudienceOf($user)->findOrFail($id), $muted);

        $this->dispatch('post-muted', id: $id, muted: $muted);
        $this->dispatch('present-notice', kind: $muted ? 'muted' : 'unmuted');
    }

    /**
     * Mute or unmute a word for the signed-in user.
     *
     * @param string $word
     * @param bool   $muted
     *
     * @return void
     */
    #[On('word-mute')]
    public function setWordMuted(string $word, bool $muted): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $word = UserMutedWord::normalize($word);

        abort_if($word === '' || mb_strlen($word) > UserMutedWord::MAX_LENGTH, 422);

        if (!$muted) {
            $user->mutedWords()->where('word', '=', $word)->delete();
        } else if ($user->muteWord($word) === null) {
            $this->presentAlert(title: __('Muted Words'), message: __('You can mute up to :x words.', ['x' => UserMutedWord::MAX_COUNT]));
            $muted = false;
        }

        $this->dispatch('word-muted', word: $word, muted: $muted);
    }

    /**
     * Toggle whether the signed-in user bookmarks a post.
     *
     * @param int $id
     *
     * @return void
     */
    #[On('post-bookmark')]
    public function togglePostBookmark(int $id): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $post = Post::withinAudienceOf($user)->findOrFail($id);
        $bookmarked = $user->toggleBookmark($post);

        $this->dispatch('post-bookmarked', id: $post->id, bookmarked: $bookmarked);
    }

    /**
     * Vote in the poll of a post.
     *
     * @param int $id
     * @param int $optionID
     *
     * @return void
     */
    #[On('post-poll-vote')]
    public function voteInPostPoll(int $id, int $optionID): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $post = Post::withinAudienceOf($user)->with(['user', 'poll'])->findOrFail($id);

        if ($post->poll === null) {
            return;
        }

        if (!$user->canInteractWith($post->user)) {
            $this->presentAlert(title: __('Poll'), message: __('You are not allowed to engage with this user.'));
        } else {
            $post->poll->vote($user, $optionID);
        }

        $post->poll->load(PostPoll::resultEagerLoads($user));

        $this->dispatch('post-poll-voted', id: $post->id, poll: $post->poll->resultsFor($user));
    }

    /**
     * Toggle whether the signed-in user follows another user.
     *
     * @param int $id
     *
     * @return void
     */
    #[On('user-follow')]
    public function toggleFollow(int $id): void
    {
        $authUser = $this->user();

        if ($authUser === null) {
            return;
        }

        $user = User::findOrFail($id);

        if ($user->is($authUser)) {
            return;
        }

        $wasFollowed = $user->isFollowedBy($authUser);

        DB::transaction(function () use ($user, $authUser, $wasFollowed) {
            if ($wasFollowed) {
                $user->followers()->detach($authUser);
            } else {
                $user->followers()->attach($authUser);
            }

            $authUser->bumpStateVersion();
        });

        if (!$wasFollowed) {
            $user->notify(new NewFollower($authUser));
        }

        $this->dispatch('user-followed', id: $user->id, followed: !$wasFollowed);
        $this->dispatch('followers-badge-refresh', followersCount: $wasFollowed ? -1 : 1, userID: $user->id);
    }

    /**
     * Toggle whether the signed-in user hearts a post.
     *
     * @param int $id
     *
     * @return void
     */
    #[On('post-heart')]
    public function togglePostHeart(int $id): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $post = Post::withinAudienceOf($user)->findOrFail($id);
        $hearted = $user->toggleHeart($post) === 1;
        $count = (int) $post->refresh()->hearts_count;

        $this->dispatch('post-hearted', id: $post->id, hearted: $hearted, count: $count);
    }

    /**
     * Toggle the signed-in user's plain repost of a post.
     *
     * @param int $id
     *
     * @return void
     */
    #[On('post-repost')]
    public function togglePostRepost(int $id): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $post = Post::withinAudienceOf($user)->findOrFail($id);
        $reposts = $post->simpleReposts()
            ->where('user_id', '=', $user->id)
            ->get();

        if ($reposts->isNotEmpty()) {
            $reposts->each(function (Post $repost) {
                $repost->delete();
            });
            $reposted = false;
        } else {
            try {
                Post::createFor($user, [
                    'parent_id' => $post->id,
                    'content' => '',
                    'is_repost' => true,
                    'is_reply' => false,
                    'is_nsfw' => false,
                    'is_spoiler' => false,
                ]);
            } catch (AuthorizationException $exception) {
                $this->presentAlert(title: __('Repost'), message: $exception->getMessage());
                return;
            }

            $reposted = true;
        }

        $this->dispatch('post-reposted', id: $post->id, reposted: $reposted, count: $post->reposts()->count());
    }

    /**
     * Quote a post with the user's own words.
     *
     * @param int         $id
     * @param string      $content
     * @param string|null $author
     *
     * @return void
     */
    #[On('post-quote')]
    public function quotePost(int $id, string $content, ?string $author = null): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $post = $this->actingAs($author, __('Quote'), fn () => $this->createQuote($id, $content));

        if ($post === null) {
            $this->dispatch('user-actions-failed');
            return;
        }

        $reposted = $post->simpleReposts()
            ->where('user_id', '=', $user->id)
            ->exists();

        $this->dispatch('post-reposted', id: $post->id, reposted: $reposted, count: $post->reposts()->count());
    }

    /**
     * Creates the signed-in user's quote and returns the quoted post.
     *
     * @param int    $id
     * @param string $content
     *
     * @return Post|null
     */
    private function createQuote(int $id, string $content): ?Post
    {
        abort_if(Post::contentLength($content) > Post::maxContentLength(), 422);

        $user = auth()->user();
        $post = Post::withinAudienceOf($user)->findOrFail($id);
        $refusal = GlyphCatalog::refusal($content, $user);

        if ($refusal !== null) {
            $this->presentAlert(title: __('Quote'), message: $refusal);
            return null;
        }

        try {
            Post::createFor($user, [
                'parent_id' => $post->id,
                'content' => $content,
                'is_repost' => true,
                'is_reply' => false,
                'is_nsfw' => false,
                'is_spoiler' => false,
            ]);
        } catch (AuthorizationException $exception) {
            $this->presentAlert(title: __('Quote'), message: $exception->getMessage());
            return null;
        }

        return $post;
    }

    /**
     * Replace the content of a post the signed-in user wrote.
     *
     * @param int    $id
     * @param string $content
     *
     * @return void
     */
    #[On('post-edit')]
    public function editPost(int $id, string $content): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        abort_if(Post::contentLength($content) > Post::maxContentLength(), 422);

        $post = Post::find($id);

        if ($post === null || !$user->can('update', $post)) {
            return;
        }

        $refusal = GlyphCatalog::refusal($content, $user, $post->content);

        if ($refusal !== null) {
            $this->presentAlert(title: __('Edit Post'), message: $refusal);
            return;
        }

        $post->update(['content' => $content]);

        $this->dispatch('post-edited', id: $id, content: $content);
    }

    /**
     * File the signed-in user's report of a post.
     *
     * @param int    $id
     * @param string $reason
     * @param string $details
     *
     * @return void
     */
    #[On('post-report')]
    public function reportPost(int $id, string $reason, string $details): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $post = Post::withinAudienceOf($user)->findOrFail($id);
        $validator = Validator::make(['reason' => $reason, 'details' => $details], [
            'reason' => ['bail', 'required', 'string', Rule::in(ReportReason::offeredForPost())],
            'details' => ['bail', 'nullable', 'string', 'max:1000', 'required_if:reason,' . ReportReason::Other],
        ]);

        if ($validator->fails()) {
            $this->dispatch('post-report-failed', id: $id, message: $validator->errors()->first());
            return;
        }

        $this->report($user, $post, $reason, $details);

        $this->dispatch('post-reported', id: $id);
    }

    /**
     * Report a post as spam and hide it from the signed-in user.
     *
     * @param int $id
     *
     * @return void
     */
    #[On('post-mark-as-spam')]
    public function markPostAsSpam(int $id): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $this->report($user, Post::withinAudienceOf($user)->findOrFail($id), ReportReason::Spam, '');

        $this->dispatch('post-marked-as-spam', id: $id);
        $this->presentAlert(title: __('Marked as Spam'), message: __('You won’t see this post again. A moderator takes a look at it.'));
    }

    /**
     * Toggle whether a post the signed-in user wrote is pinned to their profile.
     *
     * @param int $id
     *
     * @return void
     * @throws Throwable
     */
    #[On('post-pin')]
    public function togglePostPin(int $id): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $post = Post::withinAudienceOf($user)->findOrFail($id);

        abort_unless($user->can('update', $post), 403);

        $pinned = $user->togglePin($post);

        $this->dispatch('post-pinned', id: $id, pinned: $pinned);
    }

    /**
     * Toggle whether a post the signed-in user wrote is in their highlights.
     *
     * @param int $id
     *
     * @return void
     */
    #[On('post-highlight')]
    public function togglePostHighlight(int $id): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $post = Post::withinAudienceOf($user)->findOrFail($id);

        abort_unless($user->can('update', $post), 403);

        $highlighted = $user->toggleHighlight($post);

        $this->dispatch('post-highlighted', id: $id, highlighted: $highlighted);
    }

    /**
     * Delete a post the signed-in user wrote or moderates.
     *
     * @param int $id
     *
     * @return void
     */
    #[On('post-delete')]
    public function deletePost(int $id): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $post = Post::find($id);

        if ($post === null || !$user->can('delete', $post)) {
            return;
        }

        $post->delete();

        $this->dispatch('post-deleted', id: $id);
    }

    /**
     * Apply a theme for the visitor.
     *
     * @param string      $id
     * @param string|null $slot
     * @param string|null $embed
     *
     * @return void
     */
    #[On('theme-get')]
    public function getTheme(string $id, ?string $slot = null, ?string $embed = null): void
    {
        if ($embed === UserSetting::PROFILE_THEME_TARGET) {
            $this->useProfileTheme($id);
            return;
        }

        if ($embed !== null) {
            $this->useLibraryEmbedTheme($id, $slot, $embed);
            return;
        }

        $slot = ThemeSlot::hasValue($slot) ? $slot : null;

        if (!is_numeric($id)) {
            $theme = KTheme::fromValue(strtolower($id));

            $this->dispatch('theme-download', theme: $theme->payload(), slot: $slot);
            $this->dispatch('theme-changed', id: $theme->value, slot: $slot);
            return;
        }

        $user = $this->user();

        if ($user === null) {
            return;
        }

        if (!($user->is_subscribed || $user->is_pro)) {
            $this->presentThemeSubscriptionSheet();
            return;
        }

        $appTheme = AppTheme::findOrFail($id);

        $appTheme->update([
            'download_count' => $appTheme->download_count + 1
        ]);

        $this->dispatch('theme-download', theme: [
            'id' => (string) $appTheme->id,
            'name' => $appTheme->name,
            'css' => $appTheme->toCSS(),
        ], slot: $slot);
        $this->dispatch('theme-changed', id: (string) $appTheme->id, slot: $slot);
    }

    /**
     * Use a theme for an appearance slot of one of the user's library embeds.
     *
     * @param string      $id
     * @param string|null $slot
     * @param string      $embed
     *
     * @return void
     */
    protected function useLibraryEmbedTheme(string $id, ?string $slot, string $embed): void
    {
        $user = $this->user();

        if ($user === null || !in_array($slot, [ThemeSlot::LIGHT, ThemeSlot::DARK], true)) {
            return;
        }

        if (LibraryEmbed::isPremiumTheme($id) && !($user->is_subscribed || $user->is_pro)) {
            $this->presentThemeSubscriptionSheet();
            return;
        }

        $themeID = LibraryEmbed::themeIdentifierFrom($id);

        if ($themeID === null) {
            return;
        }

        $user->libraryEmbeds()
            ->where('public_id', '=', $embed)
            ->firstOrFail()
            ->update([$slot === ThemeSlot::DARK ? 'dark_theme' : 'light_theme' => $themeID]);

        $this->dispatch('theme-changed', id: $themeID, slot: $slot, embed: $embed);
    }

    /**
     * Use a theme for the user's profile.
     *
     * @param string $id
     *
     * @return void
     */
    protected function useProfileTheme(string $id): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        if (UserSetting::isPremiumProfileTheme($id) && !($user->is_subscribed || $user->is_pro)) {
            $this->presentThemeSubscriptionSheet();
            return;
        }

        $theme = UserSetting::profileThemeIdentifierFrom($id, $user);

        if ($theme === null) {
            return;
        }

        $user->settings()->firstOrCreate()->update(['profile_theme' => $theme]);

        $this->dispatch('theme-changed', id: $theme, slot: null, embed: UserSetting::PROFILE_THEME_TARGET);
    }

    /**
     * Presents the subscription sheet for premium themes.
     *
     * @return void
     */
    protected function presentThemeSubscriptionSheet(): void
    {
        $this->presentSubscriptionSheet(
            title: __('Dynamic Themes'),
            message: __('Choose from a range of themes to create a look that reflects your personality and style.'),
            tipJarEnabled: true
        );
    }

    /**
     * Scrape the episodes of a season's anime on a local machine.
     *
     * @param int $id
     *
     * @return void
     */
    #[On('episodes-update')]
    public function updateEpisodes(int $id): void
    {
        if (!app()->isLocal()) {
            return;
        }

        $season = $this->query(Season::class)->findOrFail($id);
        $anime = $season->anime()->withoutGlobalScopes()->first();

        if ($anime?->tvdb_id === null) {
            return;
        }

        $arguments = ['tvdbID' => $anime->tvdb_id];
        if ($season->tvdb_season !== null) {
            $arguments['--kurozora-season'] = (string) $season->id;
        }

        Artisan::call('scrape:tvdb_episode', $arguments);
        $this->dispatch('update-season');
    }

    /**
     * Toggle the signed-in user's helpfulness vote on a review.
     *
     * @param int    $id
     * @param string $direction
     *
     * @return void
     */
    #[On('review-vote')]
    public function voteOnReview(int $id, string $direction): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $mediaRating = MediaRating::withoutGlobalScopes()->findOrFail($id);

        if ((int) $mediaRating->user_id === $user->id) {
            return;
        }

        $vote = $this->vote($user, $mediaRating, $direction);

        $this->dispatch('review-voted', id: $mediaRating->id, helpful: $vote['helpful'], helpfulCount: $vote['helpfulCount'], unhelpfulCount: $vote['unhelpfulCount']);
    }

    /**
     * Toggle whether a review holds the community pick slot of its title.
     *
     * @param int $id
     *
     * @return void
     */
    #[On('review-elevate')]
    public function elevateReview(int $id): void
    {
        $user = $this->user();

        if ($user === null || !$user->can('moderate')) {
            return;
        }

        $mediaRating = MediaRating::withoutGlobalScopes()->findOrFail($id);

        if (trim((string) $mediaRating->description) === '') {
            return;
        }

        $elevated = !$mediaRating->is_elevated;
        $mediaRating->setElevated($elevated, $user);

        $this->dispatch('review-elevated', id: $mediaRating->id, elevated: $elevated);
    }

    /**
     * Delete a review the signed-in user wrote or moderates.
     *
     * @param int $id
     *
     * @return void
     */
    #[On('review-delete')]
    public function deleteReview(int $id): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $mediaRating = MediaRating::withoutGlobalScopes()->findOrFail($id);

        if ((int) $mediaRating->user_id !== $user->id && !$user->can('moderate')) {
            return;
        }

        $mediaRating->delete();

        LibraryEdits::record($mediaRating->user_id, $mediaRating->model_type, [$mediaRating->model_id], MediaRating::TABLE_NAME);

        $this->dispatch('review-deleted', id: $mediaRating->id);
    }

    /**
     * File the signed-in user's report of a review.
     *
     * @param int    $id
     * @param string $reason
     * @param string $details
     *
     * @return void
     */
    #[On('review-report')]
    public function reportReview(int $id, string $reason, string $details): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $mediaRating = MediaRating::withoutGlobalScopes()->findOrFail($id);
        $validator = Validator::make(['reason' => $reason, 'details' => $details], [
            'reason' => ['bail', 'required', 'string', Rule::in(ReportReason::offeredForReview())],
            'details' => ['bail', 'nullable', 'string', 'max:1000', 'required_if:reason,' . ReportReason::Other],
        ]);

        if ($validator->fails()) {
            $this->dispatch('review-report-failed', id: $mediaRating->id, message: $validator->errors()->first());
            return;
        }

        $this->report($user, $mediaRating, $reason, $details);

        $this->dispatch('review-reported', id: $mediaRating->id);
    }

    /**
     * Toggle the signed-in user's helpfulness vote on a parental guide entry.
     *
     * @param int    $id
     * @param string $direction
     *
     * @return void
     */
    #[On('parental-guide-vote')]
    public function voteOnParentalGuideEntry(int $id, string $direction): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $entry = ParentalGuideEntry::findOrFail($id);
        $vote = $this->vote($user, $entry, $direction);

        $this->dispatch('parental-guide-voted', id: $entry->id, helpful: $vote['helpful'], helpfulCount: $vote['helpfulCount'], unhelpfulCount: $vote['unhelpfulCount']);
    }

    /**
     * Delete a parental guide entry the signed-in user wrote or moderates.
     *
     * @param int $id
     *
     * @return void
     */
    #[On('parental-guide-delete')]
    public function deleteParentalGuideEntry(int $id): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $entry = ParentalGuideEntry::findOrFail($id);

        if (!$user->can('delete', $entry)) {
            return;
        }

        $entry->delete();

        $this->dispatch('parental-guide-deleted', id: $entry->id);
        $this->dispatch('parental-guide-updated');
    }

    /**
     * File the signed-in user's report of a parental guide entry.
     *
     * @param int    $id
     * @param string $reason
     * @param string $details
     *
     * @return void
     */
    #[On('parental-guide-report')]
    public function reportParentalGuideEntry(int $id, string $reason, string $details): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $entry = ParentalGuideEntry::findOrFail($id);
        $validator = Validator::make(['reason' => $reason, 'details' => $details], [
            'reason' => ['bail', 'required', 'string', new EnumValue(ParentalGuideReportReason::class, false)],
            'details' => ['bail', 'nullable', 'string', 'max:1000', 'required_if:reason,' . ParentalGuideReportReason::Other],
        ]);

        if ($validator->fails()) {
            $this->dispatch('parental-guide-report-failed', id: $entry->id, message: $validator->errors()->first());
            return;
        }

        $entry->reports()->create([
            'user_id' => $user->id,
            'reason_key' => $reason,
            'details' => $details !== '' ? $details : null,
        ]);

        $this->dispatch('parental-guide-reported', id: $entry->id);
    }

    /**
     * Revert a change for the signed-in staff member.
     *
     * @param int    $id
     * @param string $note
     *
     * @return void
     */
    #[On('change-revert')]
    public function revertChange(int $id, string $note): void
    {
        $user = $this->user();

        if ($user === null || !$user->can('edit-catalog')) {
            return;
        }

        $validator = Validator::make(['note' => trim($note)], [
            'note' => ['required', 'string', 'max:1000'],
        ]);

        if ($validator->fails()) {
            $this->dispatch('change-revert-failed', id: $id, message: $validator->errors()->first());
            return;
        }

        try {
            app(ContributionService::class)->revertChange(ContributionChange::findOrFail($id), $user, trim($note));
        } catch (HttpException $exception) {
            $this->dispatch('change-revert-failed', id: $id, message: $exception->getMessage());
            return;
        }

        $this->dispatch('change-reverted', id: $id);
        $this->dispatch('history-updated');
    }

    /**
     * Release a lock for the signed-in staff member.
     *
     * @param int $id
     *
     * @return void
     */
    #[On('lock-release')]
    public function releaseLock(int $id): void
    {
        $user = $this->user();

        if ($user === null || !$user->can('edit-catalog')) {
            return;
        }

        try {
            app(ContributionService::class)->releaseLock(FieldLock::findOrFail($id), $user);
        } catch (HttpException $exception) {
            $this->presentAlert(title: __('Locks'), message: $exception->getMessage());
        }

        $this->dispatch('locks-updated');
    }

    /**
     * Apply an importer's suggestion as the signed-in staff member's change.
     *
     * @param int $id
     *
     * @return void
     */
    #[On('suggestion-accept')]
    public function acceptSuggestion(int $id): void
    {
        $this->reviewSuggestion($id, true);
    }

    /**
     * Close an importer's suggestion for the signed-in staff member.
     *
     * @param int $id
     *
     * @return void
     */
    #[On('suggestion-dismiss')]
    public function dismissSuggestion(int $id): void
    {
        $this->reviewSuggestion($id, false);
    }

    /**
     * Accept or dismiss an importer's suggestion.
     *
     * @param int  $id
     * @param bool $isAccepted
     *
     * @return void
     */
    private function reviewSuggestion(int $id, bool $isAccepted): void
    {
        $user = $this->user();

        if ($user === null || !$user->can('edit-catalog')) {
            return;
        }

        $suggestion = ContributionChange::find($id);

        try {
            if ($suggestion === null) {
                throw new ConflictHttpException(__('This suggestion was already accepted or dismissed.'));
            }

            if ($isAccepted) {
                app(ContributionService::class)->acceptSuggestion($suggestion, $user);
            } else {
                app(ContributionService::class)->dismissSuggestion($suggestion, $user);
            }
        } catch (HttpException $exception) {
            $this->presentAlert(title: __('Suggestions'), message: $exception->getMessage());
        }

        $this->dispatch('suggestions-updated');
    }

    /**
     * Apply an app icon the signed-in user is allowed to use.
     *
     * @param string $name
     *
     * @return void
     */
    #[On('app-icon-set')]
    public function setAppIcon(string $name): void
    {
        $appIcon = AppIcon::find($name);

        if ($appIcon === null) {
            return;
        }

        if ($appIcon->isPremium()) {
            $user = $this->user();

            if ($user === null) {
                return;
            }

            if (!($user->is_subscribed || $user->is_pro)) {
                $this->presentSubscriptionSheet(
                    title: __('Stylish App Icons'),
                    message: __('Make your home screen stand out with premium and limited time app icons.'),
                    tipJarEnabled: true,
                );
                return;
            }
        }

        $this->dispatch('app-icon-changed', appIcon: [
            'name' => $appIcon->name,
            'url' => $appIcon->getImage(),
        ]);
    }

    /**
     * Mark the signed-in user's notifications as read or unread.
     *
     * @param array $ids
     * @param bool  $read
     *
     * @return void
     */
    #[On('notifications-read')]
    public function setNotificationsRead(array $ids, bool $read): void
    {
        $user = $this->user();

        if ($user === null || empty($ids)) {
            return;
        }

        DB::transaction(function () use ($user, $ids, $read) {
            $query = $user->notifications()->whereIn('id', $ids);

            if ($read) {
                $query->whereNull('read_at')->update(['read_at' => now()]);
            } else {
                $query->whereNotNull('read_at')->update(['read_at' => null]);
            }
        });

        broadcast(new NotificationRead($user->id, array_values($ids), $read))->toOthers();

        $this->dispatch('notifications-updated');
    }

    /**
     * Delete the signed-in user's notifications.
     *
     * @param array $ids
     *
     * @return void
     */
    #[On('notifications-delete')]
    public function deleteNotifications(array $ids): void
    {
        $user = $this->user();

        if ($user === null || empty($ids)) {
            return;
        }

        DB::transaction(function () use ($user, $ids) {
            $user->notifications()->whereIn('id', $ids)->delete();
        });

        broadcast(new NotificationDeleted($user->id, array_values($ids)))->toOthers();

        $this->dispatch('notifications-updated');
    }

    /**
     * Sign the signed-in user out of other sessions after confirming it's them.
     *
     * @param array  $keys
     * @param bool   $all
     * @param string $password
     *
     * @return void
     */
    #[On('sessions-sign-out')]
    public function signOutOtherSessions(array $keys, bool $all, string $password): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        try {
            $this->ensureIdentityIsConfirmed($password);
        } catch (ValidationException $exception) {
            $this->dispatch('sessions-sign-out-failed', message: collect($exception->errors())->flatten()->first());
            return;
        }

        if ($all) {
            $this->signOutAllOtherSessions();
        } else {
            $this->signOutSessions($keys);
        }

        $this->dispatch('sessions-signed-out');
    }

    /**
     * Merge the local library into the signed-in user's library.
     *
     * @param string $library
     *
     * @return void
     */
    #[On('local-library-merge')]
    public function mergeLocalLibrary(string $library): void
    {
        $this->importLocalLibrary($library, ImportBehavior::Merge());
    }

    /**
     * Replace the signed-in user's library with the local library.
     *
     * @param string $library
     *
     * @return void
     */
    #[On('local-library-overwrite')]
    public function overwriteLocalLibrary(string $library): void
    {
        $this->importLocalLibrary($library, ImportBehavior::Overwrite());
    }

    /**
     * Leave the merge page once the local library has been cleared.
     *
     * @param bool $merging
     *
     * @return void
     */
    #[On('local-library-cleared')]
    public function finishLocalLibraryMerge(bool $merging): void
    {
        if ($merging) {
            session()->flash('success', __('Local Library import is in progress.'));
        }

        $this->leaveMergeLibrary();
    }

    /**
     * Go to the page the user intended to visit before merging.
     *
     * @return void
     */
    #[On('local-library-empty')]
    public function leaveMergeLibrary(): void
    {
        $this->redirect(session()->pull('url.intended', route('home')), navigate: true);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.user-actions');
    }

    /**
     * Queue the local library import and ask the page to clear the local library.
     *
     * @param string         $library
     * @param ImportBehavior $behavior
     *
     * @return void
     */
    protected function importLocalLibrary(string $library, ImportBehavior $behavior): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        if (empty(json_decode($library))) {
            $this->leaveMergeLibrary();
            return;
        }

        dispatch(new ProcessLocalLibraryImport($user, $library, $behavior));

        $this->dispatch('clear-local-library');
    }

    /**
     * The signed-in user.
     *
     * @return User|null
     */
    protected function user(): ?User
    {
        $user = auth()->user();

        if ($user === null) {
            $this->redirectRoute('sign-in', navigate: true);
        }

        return $user;
    }

    /**
     * The title with the given morph type and id.
     *
     * @param string $type
     * @param int    $id
     *
     * @return Anime|Manga|Game|LiveAction
     */
    protected function trackable(string $type, int $id): Anime|Manga|Game|LiveAction
    {
        $class = Relation::getMorphedModel($type) ?? $type;

        abort_unless(in_array($class, [Anime::class, Manga::class, Game::class, LiveAction::class], true), 422);

        return $this->query($class)->findOrFail($id);
    }

    /**
     * Whether the user tracks the given title.
     *
     * @param User                        $user
     * @param Anime|Manga|Game|LiveAction $model
     *
     * @return bool
     */
    protected function isTracking(User $user, Anime|Manga|Game|LiveAction $model): bool
    {
        return $user->library()
            ->where('trackable_type', '=', $model->getMorphClass())
            ->where('trackable_id', '=', $model->id)
            ->exists();
    }

    /**
     * A query for the model class that keeps only its soft delete scope.
     *
     * @param string $class
     *
     * @return Builder
     */
    protected function query(string $class): Builder
    {
        $model = new $class;

        return $model->withoutGlobalScopesExceptSoftDeletes($model->newQuery());
    }

    /**
     * Toggle a helpfulness vote and predict the counts the lockup shows next.
     *
     * @param User                           $user
     * @param MediaRating|ParentalGuideEntry $reactable
     * @param string                         $direction
     *
     * @return array
     */
    protected function vote(User $user, MediaRating|ParentalGuideEntry $reactable, string $direction): array
    {
        $reactable->load($reactable::lockupEagerLoads($user));

        $current = $user->getHelpfulnessFor($reactable);
        $oldHelpful = $current === null ? null : $current->is(ParentalGuideReaction::Helpful());
        $tappedHelpful = match ($direction) {
            'helpful' => true,
            'unhelpful' => false,
            default => null,
        };
        $predicted = $oldHelpful === $tappedHelpful ? null : $tappedHelpful;
        $helpfulCount = (int) $reactable->helpful_count;
        $unhelpfulCount = (int) $reactable->unhelpful_count;

        if ($oldHelpful !== $predicted) {
            if ($oldHelpful === true) {
                $helpfulCount = max(0, $helpfulCount - 1);
            } elseif ($oldHelpful === false) {
                $unhelpfulCount = max(0, $unhelpfulCount - 1);
            }

            if ($predicted === true) {
                $helpfulCount++;
            } elseif ($predicted === false) {
                $unhelpfulCount++;
            }
        }

        $user->setHelpfulness($reactable, match ($predicted) {
            true => ParentalGuideReaction::Helpful(),
            false => ParentalGuideReaction::Unhelpful(),
            default => null,
        });

        return [
            'helpful' => $predicted,
            'helpfulCount' => $helpfulCount,
            'unhelpfulCount' => $unhelpfulCount,
        ];
    }

    /**
     * File one report per user on a review or post that isn't their own.
     *
     * @param User             $user
     * @param MediaRating|Post $reportable
     * @param string           $reason
     * @param string           $details
     *
     * @return void
     */
    protected function report(User $user, MediaRating|Post $reportable, string $reason, string $details): void
    {
        if ((int) $reportable->user_id === $user->id) {
            return;
        }

        Report::file($user, $reportable, $reason, $details);
    }
}
