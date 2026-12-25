<?php

namespace App\Jobs;

use App\Enums\ChapterKind;
use App\Enums\ImportBehavior;
use App\Enums\ImportService;
use App\Enums\UserLibraryKind;
use App\Enums\UserLibraryStatus;
use App\Enums\ViewingSource;
use App\Enums\VolumeKind;
use App\Jobs\Concerns\ReportsLibraryImportProgress;
use App\Models\Anime;
use App\Models\Chapter;
use App\Models\Episode;
use App\Models\Manga;
use App\Models\MediaRating;
use App\Models\Season;
use App\Models\User;
use App\Models\UserLibrary;
use App\Models\Volume;
use App\Services\EpisodeViewingService;
use App\Services\LibraryService;
use App\Services\MangaReadingService;
use App\Notifications\LibraryImportFinished;
use App\Scopes\MorphTvRatingScope;
use App\Support\LibraryEdits;
use Artisan;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

class ProcessMALImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, ReportsLibraryImportProgress, SerializesModels;

    /**
     * The number of tries.
     *
     * @var int $tries
     */
    public int $tries = 2;

    /**
     * The number of exceptions the job may throw before it fails.
     *
     * @var int $maxExceptions
     */
    public int $maxExceptions = 1;

    /**
     * The number of seconds the job can run before timing out.
     *
     * @var int $timeout
     */
    public int $timeout = 0;

    /**
     * The largest rewatch count a user can set.
     *
     * @var int
     */
    protected const int MAX_REWATCH_COUNT = 100;

    /**
     * The most chapters or volumes an imported manga can count as read.
     *
     * @var int
     */
    protected const int MAX_READ_COUNT = 10000;

    /**
     * The user to whose library data should be imported.
     *
     * @var User $user
     */
    protected User $user;

    /**
     * The entries to be imported.
     *
     * @var array $entries
     */
    protected array $entries;

    /**
     * The library of the import action.
     *
     * @var UserLibraryKind $libraryKind
     */
    protected UserLibraryKind $libraryKind;

    /**
     * The service of the import action.
     *
     * @var ImportService $service
     */
    protected ImportService $service;

    /**
     * The behavior of the import action.
     *
     * @var ImportBehavior $behavior
     */
    protected ImportBehavior $behavior;

    /**
     * The results of the import action.
     *
     * @var array[] $results
     */
    protected array $results = [
        'successful'    => [],
        'failure'       => []
    ];

    /**
     * Create a new job instance.
     *
     * @param User $user
     * @param array $entries
     * @param UserLibraryKind $libraryKind
     * @param ImportService $service
     * @param ImportBehavior $behavior
     */
    public function __construct(User $user, array $entries, UserLibraryKind $libraryKind, ImportService $service, ImportBehavior $behavior)
    {
        $this->user = $user;
        $this->entries = $entries;
        $this->libraryKind = $libraryKind;
        $this->service = $service;
        $this->behavior = $behavior;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $this->user->withSingleStateBump(function (): void {
            $modelClass = match ($this->libraryKind->value) {
                UserLibraryKind::Manga => Manga::class,
                default => Anime::class,
            };

            // Wipe current library if behavior is set to overwrite
            if ($this->behavior->value === ImportBehavior::Overwrite) {
                // Manga exports list novels too.
                $kinds = $modelClass === Manga::class
                    ? [UserLibraryKind::Manga, UserLibraryKind::Novel]
                    : [UserLibraryKind::Anime];

                foreach ($kinds as $kind) {
                    app(LibraryService::class)->clear($this->user, $kind);
                }

                $this->user->clearNotes($modelClass);
            }

            $existingStartDates = UserLibrary::where('user_id', '=', $this->user->id)
                ->where('trackable_type', '=', $modelClass)
                ->whereNotNull('started_at')
                ->pluck('started_at', 'trackable_id')
                ->all();

            $this->startImportProgress(count($this->entries));

            foreach ($this->entries as $entry) {
                $this->importEntry($entry, $existingStartDates);
                $this->advanceImportProgress();
            }
        });

        $this->user->notify(new LibraryImportFinished($this->results, $this->libraryKind, $this->service, $this->behavior));
    }

    /**
     * Handles the importing of a single entry.
     *
     * @param array $entry
     * @param array $existingStartDates
     */
    protected function importEntry(array $entry, array $existingStartDates): void
    {
        $malID = $entry['mal_id'];

        // Skip records without a valid ID
        if ($malID === null || $malID < 1) {
            $this->registerFailure($malID, 'MAL ID is not a valid number.');
            return;
        }

        // Try to find the model in our DB
        $model = match ($this->libraryKind->value) {
            UserLibraryKind::Manga => Manga::withoutGlobalScopes()
                ->firstWhere('mal_id', '=', $malID),
            default => Anime::withoutGlobalScopes()
                ->firstWhere('mal_id', '=', $malID)
        };

        // If a match was not found
        if (empty($model)) {
            switch ($this->libraryKind->value) {
                case UserLibraryKind::Anime:
                    Artisan::call('scrape:mal_anime', ['malID' => $malID]);
                    break;
                case UserLibraryKind::Manga:
                    Artisan::call('scrape:mal_manga', ['malID' => $malID]);
                    break;
                default: break;
            }

            // Retry to find the model in our DB
            $model = match ($this->libraryKind->value) {
                UserLibraryKind::Manga => Manga::withoutGlobalScopes()
                    ->firstWhere('mal_id', $malID),
                default => Anime::withoutGlobalScopes()
                    ->firstWhere('mal_id', $malID)
            };

            if (empty($model)) {
                logger($this->libraryKind->description . ' mal_id: ' . $malID . ' does not exist');
                $this->registerFailure($malID, 'MAL ID could not be found.');
                return;
            }
        }

        // Convert the MAL data to our own
        $status = $entry['status'] ?? $this->inferStatus($entry);
        $rating = $this->convertMALRating($entry['score']);
        $startedAt = null;
        $endedAt = null;

        // Check if the anime needs an end date
        switch ($status) {
            case UserLibraryStatus::OnHold:
            case UserLibraryStatus::InProgress:
                $startedAt = $this->convertMALDate($entry['started_at']);
                break;
            case UserLibraryStatus::Dropped:
            case UserLibraryStatus::Completed:
                $endedAt = $this->convertMALDate($entry['ended_at']);
                $startedAt = $this->convertMALDate($entry['started_at']);
                break;
            case UserLibraryStatus::Planning:
            default:
                break;
        }

        if ($startedAt !== null && isset($existingStartDates[$model->id])) {
            $startedAt = $startedAt->min($existingStartDates[$model->id]);
        }

        // Add the anime to their library
        app(LibraryService::class)->import($this->user, $model, [
            'status' => $status,
            'started_at' => $startedAt,
            'ended_at' => $endedAt,
            ...$this->trackingAttributes($entry),
        ]);

        // Updated their anime score
        if (!empty($rating)) {
            MediaRating::withoutGlobalScope(MorphTvRatingScope::class)->updateOrCreate([
                'user_id' => $this->user->id,
                'model_type' => $model->getMorphClass(),
                'model_id' => $model->id,
            ], [
                'rating' => $rating,
            ]);
            LibraryEdits::record($this->user->id, $model->getMorphClass(), [$model->id], MediaRating::TABLE_NAME);
        }

        if ($entry['note'] !== null) {
            $this->importNote($model, $entry['note']);
        }

        if ($model instanceof Anime && $entry['progress'] > 0) {
            $this->markEpisodesWatched($model, $entry['progress'], $endedAt ?? $startedAt ?? now());
        }

        if ($model instanceof Manga) {
            $userLibrary = UserLibrary::where('user_id', '=', $this->user->id)
                ->where('trackable_type', '=', $model->getMorphClass())
                ->where('trackable_id', '=', $model->id)
                ->firstOrFail();
            $this->importReadingProgress($model, $userLibrary, $entry, $endedAt ?? $startedAt ?? now());
        }

        $this->registerSuccess($model->id, $malID, $status, $rating);
    }

    /**
     * Imports how far the user has read a manga.
     *
     * The manga's first chapters and volumes in the catalog are marked
     * read, like an anime's first episodes. Reads the user has stay. A
     * manga without chapters or volumes in the catalog keeps the counts in
     * its library entry: the larger ones, or the imported ones when
     * overwriting.
     *
     * @param Manga       $manga
     * @param UserLibrary $userLibrary
     * @param array       $entry
     * @param Carbon      $completedAt
     *
     * @return void
     */
    protected function importReadingProgress(Manga $manga, UserLibrary $userLibrary, array $entry, Carbon $completedAt): void
    {
        $chapterCount = min(max(0, (int) $entry['progress']), self::MAX_READ_COUNT);
        $volumeCount = min(max(0, (int) ($entry['volume_progress'] ?? 0)), self::MAX_READ_COUNT);

        if ($chapterCount === 0 && $volumeCount === 0) {
            return;
        }

        $chapterIDs = Chapter::withoutGlobalScopes()
            ->where('manga_id', '=', $manga->id)
            ->whereNull('deleted_at')
            ->where('kind', '=', ChapterKind::Regular)
            ->orderBy('sort_index')
            ->limit($chapterCount)
            ->pluck('id');
        $volumeIDs = Volume::withoutGlobalScopes()
            ->where('manga_id', '=', $manga->id)
            ->whereNull('deleted_at')
            ->where('kind', '=', VolumeKind::Regular)
            ->orderBy('sort_index')
            ->limit($volumeCount)
            ->pluck('id');
        $readingService = app(MangaReadingService::class);

        if ($chapterIDs->isNotEmpty() || $volumeIDs->isNotEmpty()) {
            $readingService->markVolumesRead($this->user, $volumeIDs, ViewingSource::Import(), $completedAt, false);
            $readingService->markChaptersRead($this->user, $chapterIDs, ViewingSource::Import(), $completedAt, false);
            return;
        }

        $isOverwriting = $this->behavior->value === ImportBehavior::Overwrite;
        $chaptersRead = $isOverwriting ? $chapterCount : max($chapterCount, (int) $userLibrary->chapters_read);
        $volumesRead = $isOverwriting ? $volumeCount : max($volumeCount, (int) $userLibrary->volumes_read);

        $userLibrary->chapters_read = $chaptersRead ?: null;
        $userLibrary->volumes_read = $volumesRead ?: null;
        $userLibrary->last_read_at ??= $completedAt;

        if ($userLibrary->isDirty()) {
            // The entry was just indexed, and reading isn't something people search for.
            UserLibrary::withoutSyncingToSearch(fn () => $userLibrary->save());
        }
    }

    /**
     * Returns the library attributes the given entry provides.
     *
     * @param array $entry
     * @return array
     */
    protected function trackingAttributes(array $entry): array
    {
        $isOverwrite = $this->behavior->value === ImportBehavior::Overwrite;
        $trackingAttributes = [
            'rewatch_count' => $entry['rewatch_count'] === null
                ? ($isOverwrite ? 0 : null)
                : min($entry['rewatch_count'], self::MAX_REWATCH_COUNT),
            'is_rewatching' => $entry['is_rewatching'] ?? ($isOverwrite ? false : null),
            'rewatch_value' => $entry['rewatch_value'],
            'priority' => $entry['priority'],
            'storage' => $entry['storage'],
            'storage_amount' => $entry['storage_amount'],
            'tags' => $entry['tags'],
        ];

        if ($isOverwrite) {
            return $trackingAttributes;
        }

        return array_filter($trackingAttributes, fn (mixed $value): bool => $value !== null);
    }

    /**
     * Adds the given imported note to the user's note on the given model.
     *
     * @param Model  $model
     * @param string $note
     */
    protected function importNote(Model $model, string $note): void
    {
        $note = trim(strip_tags($note));
        $existingNote = (string) $this->user->noteFor($model)?->body;

        if ($note === '' || str_contains($existingNote, $note)) {
            return;
        }

        if ($existingNote === '') {
            $this->user->setNote($model, $note);
            return;
        }

        $importHeader = __('Imported from :service on :date:', [
            'service' => $this->service->description,
            'date' => now()->toDateString(),
        ]);

        $this->user->setNote($model, $existingNote . "\n\n" . $importHeader . "\n" . $note);
    }

    /**
     * Returns the library status inferred from the given entry.
     *
     * @param array $entry
     * @return int
     */
    protected function inferStatus(array $entry): int
    {
        if (!empty($entry['ended_at'])) {
            return UserLibraryStatus::Completed;
        }

        if (!empty($entry['started_at']) || $entry['progress'] > 0) {
            return UserLibraryStatus::InProgress;
        }

        return UserLibraryStatus::Planning;
    }

    /**
     * Marks the given number of the anime's first episodes as watched.
     *
     * @param Anime  $anime
     * @param int    $episodeCount
     * @param Carbon $completedAt
     */
    protected function markEpisodesWatched(Anime $anime, int $episodeCount, Carbon $completedAt): void
    {
        $episodeIDs = $anime->episodes()
            ->whereNull(Episode::TABLE_NAME . '.deleted_at')
            ->whereNull(Season::TABLE_NAME . '.deleted_at')
            ->where(Season::TABLE_NAME . '.number', '>', 0)
            ->where(Episode::TABLE_NAME . '.is_special', '=', false)
            ->orderBy(Season::TABLE_NAME . '.number')
            ->orderBy(Episode::TABLE_NAME . '.number')
            ->limit($episodeCount)
            ->pluck(Episode::TABLE_NAME . '.id');

        if ($episodeIDs->isEmpty()) {
            return;
        }

        app(EpisodeViewingService::class)->markWatched($this->user, $episodeIDs, ViewingSource::Import(), $completedAt, false);
    }

    /**
     * Converts and returns Kurozora specific rating.
     *
     * @param int $malRating
     * @return float
     */
    protected function convertMALRating(int $malRating): float
    {
        return $malRating * 0.5;
    }

    /**
     * Converts and returns Carbon dates from given string.
     *
     * @param null|string $malDate
     * @return Carbon
     */
    protected function convertMALDate(?string $malDate): Carbon
    {
        if (empty($malDate)) {
            return now();
        }

        [$year, $month, $day] = array_map('intval', explode('-', $malDate));

        return Carbon::createFromDate($year ?: now()->year, max($month, 1), max($day, 1));
    }

    /**
     * Registers a success in the import process.
     *
     * @param mixed $modelID
     * @param int   $malID
     * @param mixed $status
     * @param float $rating
     */
    protected function registerSuccess(mixed $modelID, int $malID, mixed $status, float $rating): void
    {
        $this->results['successful'][] = [
            'library'   => $this->libraryKind->description,
            'model_id'  => $modelID,
            'mal_id'    => $malID,
            'status'    => $status,
            'rating'    => $rating,
        ];
    }

    /**
     * Registers a failure in the import process.
     *
     * @param ?int   $malID
     * @param string $reason
     */
    protected function registerFailure(?int $malID, string $reason): void
    {
        $this->results['failure'][] = [
            'library'   => $this->libraryKind->description,
            'mal_id'    => $malID,
            'reason'    => $reason
        ];
    }
}
