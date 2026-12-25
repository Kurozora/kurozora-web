<?php

namespace App\Services;

use App\Enums\ChapterKind;
use App\Enums\ReadState;
use App\Enums\Status;
use App\Enums\UserLibraryStatus;
use App\Enums\ViewingDatePrecision;
use App\Enums\ViewingSource;
use App\Enums\VolumeKind;
use App\Models\Chapter;
use App\Models\Manga;
use App\Models\User;
use App\Models\UserLibrary;
use App\Models\UserReadChapter;
use App\Models\UserReadVolume;
use App\Models\Volume;
use App\Observers\UserStateObserver;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Records what a reader read of a manga, chapter by chapter and volume by volume.
 *
 * Every read is a row, like the viewings of an episode: reading again adds
 * another. A chapter being read keeps its last page as its position.
 * Reading every chapter of a volume reads the volume, and reading a volume
 * reads its chapters. The library entry keeps a summary of the reads.
 */
class MangaReadingService
{
    /**
     * The number of seconds unread chapters and volumes can get their reads back.
     *
     * @var int
     */
    const int RESTORE_SECONDS = 30;

    /**
     * The number of rows inserted per query.
     *
     * @var int
     */
    const int INSERT_CHUNK_SIZE = 1000;

    /**
     * The statuses that move to in-progress when the reader reads something.
     *
     * @var int[]
     */
    const array RESUMING_STATUSES = [
        UserLibraryStatus::Planning,
        UserLibraryStatus::Interested,
        UserLibraryStatus::Ignored,
        UserLibraryStatus::OnHold,
        UserLibraryStatus::Dropped,
    ];

    /**
     * Marks the given chapters as read.
     *
     * Chapters read already stay as they are. A chapter being read is
     * finished. A chapter marked unread a moment ago gets its reads back.
     *
     * @param User             $user
     * @param Collection|array $chapterIDs
     * @param ViewingSource    $source
     * @param Carbon|null      $completedAt
     * @param bool             $restores
     *
     * @return Collection The chapters that weren't read before.
     * @throws Throwable
     */
    public function markChaptersRead(User $user, Collection|array $chapterIDs, ViewingSource $source, ?Carbon $completedAt = null, bool $restores = true): Collection
    {
        $chapters = $this->chapters($chapterIDs);

        if ($chapters->isEmpty()) {
            return collect();
        }

        return $this->write($user, function () use ($user, $chapters, $source, $completedAt, $restores) {
            $attributes = $this->completedAttributes($source, $completedAt ?? now(), ViewingDatePrecision::Exact());
            $readIDs = $this->readChapters($user, $chapters, $attributes, $restores);

            $this->afterReading($user, $chapters->whereIn('id', $readIDs), collect(), $attributes);

            return $readIDs;
        });
    }

    /**
     * Marks the given chapters as unread.
     *
     * Their volumes aren't read anymore either. The removed reads stay
     * restorable for a moment.
     *
     * @param User             $user
     * @param Collection|array $chapterIDs
     *
     * @return Collection The chapters that had reads.
     * @throws Throwable
     */
    public function markChaptersUnread(User $user, Collection|array $chapterIDs): Collection
    {
        $chapters = $this->chapters($chapterIDs);

        if ($chapters->isEmpty()) {
            return collect();
        }

        return $this->write($user, function () use ($user, $chapters) {
            $removedIDs = $this->removeReads($user, UserReadChapter::class, 'chapter_id', $chapters->pluck('id'));
            $volumeIDs = $this->volumeIDsCountedBy($chapters->whereIn('id', $removedIDs));
            $this->removeReads($user, UserReadVolume::class, 'volume_id', $volumeIDs, completedOnly: true);

            $chapters->whereIn('id', $removedIDs)
                ->pluck('manga_id')
                ->unique()
                ->each(fn (int $mangaID) => $this->refreshSummary($user, $mangaID));

            return $removedIDs;
        });
    }

    /**
     * Marks the given volumes, and all their chapters, as read.
     *
     * @param User             $user
     * @param Collection|array $volumeIDs
     * @param ViewingSource    $source
     * @param Carbon|null      $completedAt
     * @param bool             $restores
     *
     * @return Collection The volumes that weren't read before.
     * @throws Throwable
     */
    public function markVolumesRead(User $user, Collection|array $volumeIDs, ViewingSource $source, ?Carbon $completedAt = null, bool $restores = true): Collection
    {
        $volumes = $this->volumes($volumeIDs);

        if ($volumes->isEmpty()) {
            return collect();
        }

        return $this->write($user, function () use ($user, $volumes, $source, $completedAt, $restores) {
            $batchID = (string) Str::ulid();
            $attributes = $this->completedAttributes($source, $completedAt ?? now(), ViewingDatePrecision::Exact(), $batchID);
            $readVolumeIDs = $this->readVolumes($user, $volumes, $attributes, $restores);

            $chapters = $this->chapters(Chapter::withoutGlobalScopes()
                ->whereIn('volume_id', $readVolumeIDs)
                ->whereNull('deleted_at')
                ->pluck('id'));
            $readChapterIDs = $this->readChapters($user, $chapters, $attributes, $restores);

            $this->afterReading($user, $chapters->whereIn('id', $readChapterIDs), $volumes->whereIn('id', $readVolumeIDs), $attributes);

            return $readVolumeIDs;
        });
    }

    /**
     * Marks the given volumes, and all their chapters, as unread.
     *
     * @param User             $user
     * @param Collection|array $volumeIDs
     *
     * @return Collection The volumes that had reads.
     * @throws Throwable
     */
    public function markVolumesUnread(User $user, Collection|array $volumeIDs): Collection
    {
        $volumes = $this->volumes($volumeIDs);

        if ($volumes->isEmpty()) {
            return collect();
        }

        return $this->write($user, function () use ($user, $volumes) {
            $removedIDs = $this->removeReads($user, UserReadVolume::class, 'volume_id', $volumes->pluck('id'));
            $chapterIDs = Chapter::withoutGlobalScopes()
                ->whereIn('volume_id', $volumes->pluck('id'))
                ->pluck('id');
            $removedChapterIDs = $this->removeReads($user, UserReadChapter::class, 'chapter_id', $chapterIDs);

            $mangaIDs = $volumes->whereIn('id', $removedIDs)->pluck('manga_id');

            if ($removedChapterIDs->isNotEmpty()) {
                $mangaIDs = $mangaIDs->merge(Chapter::withoutGlobalScopes()->whereIn('id', $removedChapterIDs)->distinct()->pluck('manga_id'));
            }

            $mangaIDs->unique()->each(fn (int $mangaID) => $this->refreshSummary($user, $mangaID));

            return $removedIDs->merge($volumes->whereIn('id', Chapter::withoutGlobalScopes()->whereIn('id', $removedChapterIDs)->pluck('volume_id'))->pluck('id'))
                ->unique()
                ->values();
        });
    }

    /**
     * Sets the page the reader is on in a chapter.
     *
     * The last page finishes the chapter, and page 0 clears the read that's
     * going on. A chapter read already keeps its reads: the page starts
     * reading it again.
     *
     * @param User          $user
     * @param Chapter       $chapter
     * @param int           $page
     * @param ViewingSource $source
     *
     * @return void
     * @throws Throwable
     */
    public function setChapterPage(User $user, Chapter $chapter, int $page, ViewingSource $source): void
    {
        if ($chapter->page_count && $page >= $chapter->page_count) {
            $this->markChaptersRead($user, [$chapter->id], $source);
            return;
        }

        $this->write($user, function () use ($user, $chapter, $page, $source) {
            $this->writePage($user, UserReadChapter::class, 'chapter_id', $chapter->id, $chapter->page_count, $page, $source);

            if ($page > 0) {
                $this->ensureTracked($user, (int) $chapter->manga_id);
            }

            $this->refreshSummary($user, (int) $chapter->manga_id);

            return null;
        });
    }

    /**
     * Sets the page the reader is on in a volume.
     *
     * The last page finishes the volume and its chapters.
     *
     * @param User          $user
     * @param Volume        $volume
     * @param int           $page
     * @param ViewingSource $source
     *
     * @return void
     * @throws Throwable
     */
    public function setVolumePage(User $user, Volume $volume, int $page, ViewingSource $source): void
    {
        if ($volume->page_count && $page >= $volume->page_count) {
            $this->markVolumesRead($user, [$volume->id], $source);
            return;
        }

        $this->write($user, function () use ($user, $volume, $page, $source) {
            $this->writePage($user, UserReadVolume::class, 'volume_id', $volume->id, $volume->page_count, $page, $source);

            if ($page > 0) {
                $this->ensureTracked($user, (int) $volume->manga_id);
            }

            $this->refreshSummary($user, (int) $volume->manga_id);

            return null;
        });
    }

    /**
     * Adds finished reads to a chapter, such as reading it again.
     *
     * @param User                 $user
     * @param Chapter              $chapter
     * @param ViewingSource        $source
     * @param ViewingDatePrecision $precision
     * @param Carbon|null          $completedAt
     * @param int                  $times
     *
     * @return void
     * @throws Throwable
     */
    public function addChapterReadings(User $user, Chapter $chapter, ViewingSource $source, ViewingDatePrecision $precision, ?Carbon $completedAt = null, int $times = 1): void
    {
        $times = max(1, $times);
        $attributes = $this->completedAttributes($source, $completedAt ?? now(), $precision, $times > 1 ? (string) Str::ulid() : null);

        $this->write($user, function () use ($user, $chapter, $attributes, $times) {
            $this->insert($user, UserReadChapter::class, 'chapter_id', collect([$chapter->id]), $attributes, $times);

            $this->afterReading($user, collect([$chapter]), collect(), $attributes);

            return null;
        });
    }

    /**
     * Adds finished reads to a volume, such as reading it again.
     *
     * Its chapters that aren't read yet are read too.
     *
     * @param User                 $user
     * @param Volume               $volume
     * @param ViewingSource        $source
     * @param ViewingDatePrecision $precision
     * @param Carbon|null          $completedAt
     * @param int                  $times
     *
     * @return void
     * @throws Throwable
     */
    public function addVolumeReadings(User $user, Volume $volume, ViewingSource $source, ViewingDatePrecision $precision, ?Carbon $completedAt = null, int $times = 1): void
    {
        $times = max(1, $times);
        $attributes = $this->completedAttributes($source, $completedAt ?? now(), $precision, (string) Str::ulid());

        $this->write($user, function () use ($user, $volume, $attributes, $times) {
            $this->insert($user, UserReadVolume::class, 'volume_id', collect([$volume->id]), $attributes, $times);

            $chapters = $this->chapters($volume->chapters()->whereNull('deleted_at')->pluck('id'));
            $readChapterIDs = $this->readChapters($user, $chapters, $attributes, false);

            $this->afterReading($user, $chapters->whereIn('id', $readChapterIDs), collect([$volume]), $attributes);

            return null;
        });
    }

    /**
     * Changes the date of a single read.
     *
     * @param User                            $user
     * @param UserReadChapter|UserReadVolume  $read
     * @param ViewingDatePrecision            $precision
     * @param Carbon|null                     $completedAt
     *
     * @return void
     * @throws Throwable
     */
    public function updateReading(User $user, UserReadChapter|UserReadVolume $read, ViewingDatePrecision $precision, ?Carbon $completedAt = null): void
    {
        $this->write($user, function () use ($user, $read, $precision, $completedAt) {
            $read->newQuery()
                ->whereKey($read->id)
                ->where('user_id', '=', $user->id)
                ->update([
                    'completed_at' => $completedAt ?? $read->completed_at,
                    'date_precision' => $precision->value,
                    'updated_at' => now(),
                ]);

            $this->refreshSummary($user, $this->mangaIDOf($read));

            return null;
        });
    }

    /**
     * Removes a single read.
     *
     * Removing a chapter's last read takes back its volume's reads too.
     *
     * @param User                           $user
     * @param UserReadChapter|UserReadVolume $read
     *
     * @return void
     * @throws Throwable
     */
    public function removeReading(User $user, UserReadChapter|UserReadVolume $read): void
    {
        $this->write($user, function () use ($user, $read) {
            $read->newQuery()
                ->whereKey($read->id)
                ->where('user_id', '=', $user->id)
                ->delete();

            if ($read instanceof UserReadChapter) {
                $isStillRead = $user->userReadChapters()->completed()->where('chapter_id', '=', $read->chapter_id)->exists();
                $volumeIDs = $this->volumeIDsCountedBy($this->chapters([$read->chapter_id]));

                if (!$isStillRead && $volumeIDs->isNotEmpty()) {
                    $user->userReadVolumes()->completed()->whereIn('volume_id', $volumeIDs)->delete();
                }
            }

            $this->refreshSummary($user, $this->mangaIDOf($read));

            return null;
        });
    }

    /**
     * Returns the IDs of the manga's chapters up to the given one, in reading order.
     *
     * @param Chapter $chapter
     *
     * @return Collection
     */
    public function chapterIDsThrough(Chapter $chapter): Collection
    {
        return Chapter::withoutGlobalScopes()
            ->where('manga_id', '=', $chapter->manga_id)
            ->whereNull('deleted_at')
            ->where('sort_index', '<=', $chapter->sort_index)
            ->orderBy('sort_index')
            ->pluck('id');
    }

    /**
     * Brings the library entry's summary of the reads up to date.
     *
     * A manga without chapters or volumes in the catalog keeps the counts
     * it has, such as the ones an import brought.
     *
     * @param User      $user
     * @param Manga|int $manga
     *
     * @return void
     */
    public function refreshSummary(User $user, Manga|int $manga): void
    {
        $mangaID = $manga instanceof Manga ? $manga->id : $manga;
        $userLibrary = $this->entry($user, $mangaID);

        if ($userLibrary === null || $userLibrary->trashed()) {
            return;
        }

        $chapterReads = $user->userReadChapters()
            ->join(Chapter::TABLE_NAME, Chapter::TABLE_NAME . '.id', '=', UserReadChapter::TABLE_NAME . '.chapter_id')
            ->where(Chapter::TABLE_NAME . '.manga_id', '=', $mangaID)
            ->whereNull(Chapter::TABLE_NAME . '.deleted_at');
        $volumeReads = $user->userReadVolumes()
            ->join(Volume::TABLE_NAME, Volume::TABLE_NAME . '.id', '=', UserReadVolume::TABLE_NAME . '.volume_id')
            ->where(Volume::TABLE_NAME . '.manga_id', '=', $mangaID)
            ->whereNull(Volume::TABLE_NAME . '.deleted_at');

        $hasCatalog = Chapter::withoutGlobalScopes()->where('manga_id', '=', $mangaID)->whereNull('deleted_at')->exists()
            || Volume::withoutGlobalScopes()->where('manga_id', '=', $mangaID)->whereNull('deleted_at')->exists();

        if ($hasCatalog) {
            $userLibrary->chapters_read = (clone $chapterReads)->whereNotNull(UserReadChapter::TABLE_NAME . '.completed_at')
                ->distinct()
                ->count(UserReadChapter::TABLE_NAME . '.chapter_id') ?: null;
            $userLibrary->volumes_read = (clone $volumeReads)->whereNotNull(UserReadVolume::TABLE_NAME . '.completed_at')
                ->distinct()
                ->count(UserReadVolume::TABLE_NAME . '.volume_id') ?: null;
        }

        $lastReadAt = collect([
            (clone $chapterReads)->max(UserReadChapter::TABLE_NAME . '.completed_at'),
            (clone $chapterReads)->whereNull(UserReadChapter::TABLE_NAME . '.completed_at')->max(UserReadChapter::TABLE_NAME . '.updated_at'),
            (clone $volumeReads)->max(UserReadVolume::TABLE_NAME . '.completed_at'),
            (clone $volumeReads)->whereNull(UserReadVolume::TABLE_NAME . '.completed_at')->max(UserReadVolume::TABLE_NAME . '.updated_at'),
        ])->filter()->map(fn ($value) => Carbon::parse($value))->max();

        if ($lastReadAt !== null || $hasCatalog) {
            $userLibrary->last_read_at = $lastReadAt;
        }

        if ($userLibrary->isDirty()) {
            UserLibrary::withoutSyncingToSearch(fn () => $userLibrary->save());
        }
    }

    /**
     * Records the reads of the given chapters that aren't read yet.
     *
     * @param User       $user
     * @param Collection $chapters
     * @param array      $attributes
     * @param bool       $restores
     *
     * @return Collection The chapters that weren't read before.
     */
    protected function readChapters(User $user, Collection $chapters, array $attributes, bool $restores): Collection
    {
        return $this->recordReads($user, UserReadChapter::class, 'chapter_id', $chapters->pluck('id'), $attributes, $restores);
    }

    /**
     * Records the reads of the given volumes that aren't read yet.
     *
     * @param User       $user
     * @param Collection $volumes
     * @param array      $attributes
     * @param bool       $restores
     *
     * @return Collection The volumes that weren't read before.
     */
    protected function readVolumes(User $user, Collection $volumes, array $attributes, bool $restores): Collection
    {
        return $this->recordReads($user, UserReadVolume::class, 'volume_id', $volumes->pluck('id'), $attributes, $restores);
    }

    /**
     * Records finished reads of the given items that aren't read yet.
     *
     * @param User                                                  $user
     * @param class-string<UserReadChapter|UserReadVolume>          $model
     * @param string                                                $column
     * @param Collection                                            $ids
     * @param array                                                 $attributes
     * @param bool                                                  $restores
     *
     * @return Collection
     */
    protected function recordReads(User $user, string $model, string $column, Collection $ids, array $attributes, bool $restores): Collection
    {
        if ($ids->isEmpty()) {
            return collect();
        }

        $readIDs = $model::query()
            ->where('user_id', '=', $user->id)
            ->whereIn($column, $ids)
            ->whereNotNull('completed_at')
            ->distinct()
            ->pluck($column);
        $unreadIDs = $ids->diff($readIDs)->values();

        if ($unreadIDs->isEmpty()) {
            return collect();
        }

        $restoredIDs = $restores ? $this->restore($user, $model, $column, $unreadIDs) : collect();
        $remainingIDs = $unreadIDs->diff($restoredIDs)->values();

        if ($remainingIDs->count() > 1 && $attributes['batch_id'] === null) {
            $attributes['batch_id'] = (string) Str::ulid();
        }

        // A read that's going on becomes the finished read.
        $inProgressIDs = $model::query()
            ->where('user_id', '=', $user->id)
            ->whereIn($column, $remainingIDs)
            ->whereNull('completed_at')
            ->distinct()
            ->pluck($column);

        if ($inProgressIDs->isNotEmpty()) {
            $model::query()
                ->where('user_id', '=', $user->id)
                ->whereIn($column, $inProgressIDs)
                ->whereNull('completed_at')
                ->update(array_merge($attributes, ['updated_at' => now()]));
        }

        $this->insert($user, $model, $column, $remainingIDs->diff($inProgressIDs), $attributes, 1);

        return $unreadIDs;
    }

    /**
     * Brings the volumes, the library entry and its summary in step after chapters or volumes were read.
     *
     * @param User       $user
     * @param Collection $chapters The chapters that were read.
     * @param Collection $volumes  The volumes that were read.
     * @param array      $attributes
     *
     * @return void
     */
    protected function afterReading(User $user, Collection $chapters, Collection $volumes, array $attributes): void
    {
        $completedVolumeIDs = $this->completeVolumes($user, $chapters->pluck('volume_id')->filter()->unique()->diff($volumes->pluck('id')), $attributes);
        $mangaIDs = $chapters->pluck('manga_id')->merge($volumes->pluck('manga_id'))->unique();

        // An import sets the library status itself.
        $isImport = (int) $attributes['source'] === ViewingSource::Import;

        foreach ($mangaIDs as $mangaID) {
            if ($isImport) {
                $this->refreshSummary($user, (int) $mangaID);
                continue;
            }

            $this->ensureTracked($user, (int) $mangaID);
            $this->refreshSummary($user, (int) $mangaID);
            $this->completeIfFinished(
                $user,
                (int) $mangaID,
                $chapters->where('manga_id', $mangaID)->pluck('id'),
                $volumes->where('manga_id', $mangaID)->pluck('id')->merge($completedVolumeIDs)
            );
        }
    }

    /**
     * Reads the given volumes whose chapters are all read now.
     *
     * @param User       $user
     * @param Collection $volumeIDs
     * @param array      $attributes
     *
     * @return Collection The volumes that were read.
     */
    protected function completeVolumes(User $user, Collection $volumeIDs, array $attributes): Collection
    {
        if ($volumeIDs->isEmpty()) {
            return collect();
        }

        // A volume is read once its regular chapters are; extras only count in a volume of extras.
        $regular = (int) ChapterKind::Regular;
        $chapterCounts = Chapter::withoutGlobalScopes()
            ->whereIn('volume_id', $volumeIDs)
            ->whereNull('deleted_at')
            ->groupBy('volume_id')
            ->selectRaw('volume_id, COUNT(*) AS chapter_count, SUM(CASE WHEN kind = ? THEN 1 ELSE 0 END) AS regular_count', [$regular])
            ->get()
            ->keyBy('volume_id');
        $readCounts = $user->userReadChapters()
            ->completed()
            ->join(Chapter::TABLE_NAME, Chapter::TABLE_NAME . '.id', '=', UserReadChapter::TABLE_NAME . '.chapter_id')
            ->whereIn(Chapter::TABLE_NAME . '.volume_id', $volumeIDs)
            ->whereNull(Chapter::TABLE_NAME . '.deleted_at')
            ->groupBy(Chapter::TABLE_NAME . '.volume_id')
            ->selectRaw(Chapter::TABLE_NAME . '.volume_id, COUNT(DISTINCT ' . UserReadChapter::TABLE_NAME . '.chapter_id) AS read_count, COUNT(DISTINCT CASE WHEN ' . Chapter::TABLE_NAME . '.kind = ? THEN ' . UserReadChapter::TABLE_NAME . '.chapter_id END) AS regular_read_count', [$regular])
            ->get()
            ->keyBy('volume_id');

        $finishedIDs = $chapterCounts->filter(function ($counts, $volumeID) use ($readCounts) {
            $reads = $readCounts->get($volumeID);

            return (int) $counts->regular_count > 0
                ? (int) ($reads?->regular_read_count ?? 0) >= (int) $counts->regular_count
                : (int) ($reads?->read_count ?? 0) >= (int) $counts->chapter_count;
        })
            ->keys()
            ->map(fn ($volumeID) => (int) $volumeID);

        return $this->recordReads($user, UserReadVolume::class, 'volume_id', $finishedIDs, $attributes, true);
    }

    /**
     * Adds the manga to the library, or resumes it, when the reader reads something.
     *
     * @param User $user
     * @param int  $mangaID
     *
     * @return UserLibrary
     */
    protected function ensureTracked(User $user, int $mangaID): UserLibrary
    {
        $userLibrary = $this->entry($user, $mangaID, lock: true);

        if ($userLibrary === null || $userLibrary->trashed()) {
            $userLibrary ??= new UserLibrary([
                'user_id' => $user->id,
                'trackable_type' => (new Manga)->getMorphClass(),
                'trackable_id' => $mangaID,
            ]);
            $userLibrary->deleted_at = null;
            $userLibrary->is_rewatching = false;
            $userLibrary->rewatch_count = 0;
            $userLibrary->started_at = null;
            $userLibrary->ended_at = null;
            $userLibrary->status = UserLibraryStatus::InProgress;
            $userLibrary->save();

            return $userLibrary;
        }

        if (in_array((int) $userLibrary->status, self::RESUMING_STATUSES, true)) {
            $userLibrary->status = UserLibraryStatus::InProgress;
            $userLibrary->save();
        }

        return $userLibrary;
    }

    /**
     * Completes a finished manga the reader has read all of.
     *
     * Reading it again completes it again when the last chapter or volume is read.
     *
     * @param User       $user
     * @param int        $mangaID
     * @param Collection $chapterIDs The chapters that were just read.
     * @param Collection $volumeIDs  The volumes that were just read.
     *
     * @return void
     */
    protected function completeIfFinished(User $user, int $mangaID, Collection $chapterIDs, Collection $volumeIDs): void
    {
        $manga = Manga::withoutGlobalScopes()->find($mangaID, ['id', 'status_id', 'chapter_count', 'volume_count']);
        $userLibrary = $this->entry($user, $mangaID);

        if ($manga === null || $userLibrary === null || (int) $manga->status_id !== Status::MangaFinishedPublishing) {
            return;
        }

        $isRereading = (bool) $userLibrary->is_rewatching;

        if (!$isRereading && (int) $userLibrary->status === UserLibraryStatus::Completed) {
            return;
        }

        [$readsAll, $readsTheLast] = $this->readsAll($user, $manga, $userLibrary, $chapterIDs, $volumeIDs);

        if (!$readsAll || ($isRereading && !$readsTheLast)) {
            return;
        }

        if ($isRereading) {
            $userLibrary->rewatch_count = min(255, (int) $userLibrary->rewatch_count + 1);
            $userLibrary->is_rewatching = false;
        }

        $userLibrary->status = UserLibraryStatus::Completed;
        $userLibrary->save();
    }

    /**
     * Whether the reader read all of the manga, and whether the given reads include its last chapter or volume.
     *
     * The catalog's regular chapters count first, then its regular volumes,
     * then the manga's chapter and volume counts.
     *
     * @param User        $user
     * @param Manga       $manga
     * @param UserLibrary $userLibrary
     * @param Collection  $chapterIDs
     * @param Collection  $volumeIDs
     *
     * @return bool[]
     */
    protected function readsAll(User $user, Manga $manga, UserLibrary $userLibrary, Collection $chapterIDs, Collection $volumeIDs): array
    {
        $chapters = Chapter::withoutGlobalScopes()
            ->where('manga_id', '=', $manga->id)
            ->whereNull('deleted_at')
            ->where('kind', '=', ChapterKind::Regular);

        if ((clone $chapters)->exists()) {
            $unread = (clone $chapters)->whereNotIn('id', $user->userReadChapters()->completed()->select('chapter_id'))->exists();
            $lastID = (clone $chapters)->orderByDesc('sort_index')->value('id');

            return [!$unread, $chapterIDs->contains($lastID)];
        }

        $volumes = Volume::withoutGlobalScopes()
            ->where('manga_id', '=', $manga->id)
            ->whereNull('deleted_at')
            ->where('kind', '=', VolumeKind::Regular);

        if ((clone $volumes)->exists()) {
            $unread = (clone $volumes)->whereNotIn('id', $user->userReadVolumes()->completed()->select('volume_id'))->exists();
            $lastID = (clone $volumes)->orderByDesc('sort_index')->value('id');

            return [!$unread, $volumeIDs->contains($lastID)];
        }

        $readsAll = ($manga->chapter_count > 0 && (int) $userLibrary->chapters_read >= $manga->chapter_count)
            || ($manga->volume_count > 0 && (int) $userLibrary->volumes_read >= $manga->volume_count);

        return [$readsAll, $readsAll];
    }

    /**
     * Writes the page the reader is on into the read that's going on.
     *
     * @param User                                         $user
     * @param class-string<UserReadChapter|UserReadVolume> $model
     * @param string                                       $column
     * @param int                                          $id
     * @param int|null                                     $pageCount
     * @param int                                          $page
     * @param ViewingSource                                $source
     *
     * @return void
     */
    protected function writePage(User $user, string $model, string $column, int $id, ?int $pageCount, int $page, ViewingSource $source): void
    {
        $query = $model::query()
            ->where('user_id', '=', $user->id)
            ->where($column, '=', $id)
            ->whereNull('completed_at');

        if ($page <= 0) {
            $query->delete();
            return;
        }

        $attributes = [
            'state' => ReadState::Reading,
            'position' => $page,
            'progress' => $pageCount ? min(99, (int) floor($page * 100 / $pageCount)) : 0,
            'updated_at' => now(),
        ];

        if ((clone $query)->exists()) {
            $query->update($attributes);
            return;
        }

        $model::insert(array_merge($attributes, [
            'user_id' => $user->id,
            $column => $id,
            'started_at' => now(),
            'date_precision' => ViewingDatePrecision::Exact,
            'source' => $source->value,
            'created_at' => now(),
        ]));
    }

    /**
     * Removes the reads of the given items and keeps them restorable for a moment.
     *
     * @param User                                         $user
     * @param class-string<UserReadChapter|UserReadVolume> $model
     * @param string                                       $column
     * @param Collection                                   $ids
     * @param bool                                         $completedOnly
     *
     * @return Collection The items that had reads.
     */
    protected function removeReads(User $user, string $model, string $column, Collection $ids, bool $completedOnly = false): Collection
    {
        if ($ids->isEmpty()) {
            return collect();
        }

        $query = $model::query()
            ->where('user_id', '=', $user->id)
            ->whereIn($column, $ids)
            ->when($completedOnly, fn ($query) => $query->whereNotNull('completed_at'));
        $rows = (clone $query)->get();

        if ($rows->isEmpty()) {
            return collect();
        }

        $snapshots = $rows->groupBy($column)
            ->mapWithKeys(fn (Collection $itemRows, int $id) => [
                $this->restoreKey($user, $model, $id) => $itemRows->map(fn ($row) => Arr::except($row->getRawOriginal(), ['id']))->values()->all(),
            ]);

        $query->delete();

        DB::afterCommit(function () use ($snapshots) {
            Cache::putMany($snapshots->all(), self::RESTORE_SECONDS);
        });

        return $rows->pluck($column)->unique()->values();
    }

    /**
     * Restores the recently removed reads of the given items.
     *
     * @param User                                         $user
     * @param class-string<UserReadChapter|UserReadVolume> $model
     * @param string                                       $column
     * @param Collection                                   $ids
     *
     * @return Collection The items that got their reads back.
     */
    protected function restore(User $user, string $model, string $column, Collection $ids): Collection
    {
        $keys = $ids->mapWithKeys(fn (int $id) => [$this->restoreKey($user, $model, $id) => $id]);
        $snapshots = collect(Cache::many($keys->keys()->all()))->filter();

        if ($snapshots->isEmpty()) {
            return collect();
        }

        Cache::deleteMultiple($snapshots->keys()->all());

        $rows = $snapshots->flatten(1);

        // Only finished reads count; a restored read that's going on leaves the item unread.
        foreach ($rows->chunk(self::INSERT_CHUNK_SIZE) as $chunk) {
            $model::insert($chunk->values()->all());
        }

        return $rows->filter(fn (array $row) => $row['completed_at'] !== null)
            ->pluck($column)
            ->unique()
            ->map(fn ($id) => (int) $id)
            ->values();
    }

    /**
     * Inserts finished reads of the given items.
     *
     * @param User                                         $user
     * @param class-string<UserReadChapter|UserReadVolume> $model
     * @param string                                       $column
     * @param Collection                                   $ids
     * @param array                                        $attributes
     * @param int                                          $times
     *
     * @return void
     */
    protected function insert(User $user, string $model, string $column, Collection $ids, array $attributes, int $times): void
    {
        $timestamp = now();
        $rows = $ids->flatMap(fn (int $id) => array_fill(0, $times, array_merge($attributes, [
            'user_id' => $user->id,
            $column => $id,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ])));

        foreach ($rows->chunk(self::INSERT_CHUNK_SIZE) as $chunk) {
            $model::insert($chunk->values()->all());
        }
    }

    /**
     * Returns the raw attributes of a finished read.
     *
     * @param ViewingSource        $source
     * @param Carbon               $completedAt
     * @param ViewingDatePrecision $precision
     * @param string|null          $batchID
     *
     * @return array
     */
    protected function completedAttributes(ViewingSource $source, Carbon $completedAt, ViewingDatePrecision $precision, ?string $batchID = null): array
    {
        return [
            'state' => ReadState::Completed,
            'progress' => 100,
            'position' => null,
            'completed_at' => $completedAt,
            'date_precision' => $precision->value,
            'source' => $source->value,
            'batch_id' => $batchID,
        ];
    }

    /**
     * Returns the cache key holding an item's removed reads.
     *
     * @param User   $user
     * @param string $model
     * @param int    $id
     *
     * @return string
     */
    protected function restoreKey(User $user, string $model, int $id): string
    {
        return ($model === UserReadVolume::class ? 'volume' : 'chapter') . '-reads-restore:' . $user->id . ':' . $id;
    }

    /**
     * Runs a write in a transaction and bumps the user's state version once.
     *
     * @param User     $user
     * @param callable $callback
     *
     * @return mixed
     * @throws Throwable
     */
    protected function write(User $user, callable $callback): mixed
    {
        return DB::transaction(function () use ($user, $callback) {
            UserStateObserver::suppress($user->getKey());

            try {
                $result = $callback();
            } finally {
                UserStateObserver::release($user->getKey());
            }

            if (!UserStateObserver::isSuppressed($user->getKey())) {
                $user->bumpStateVersion();
            }

            return $result;
        });
    }

    /**
     * The user's library entry for the manga, removed ones included.
     *
     * @param User $user
     * @param int  $mangaID
     * @param bool $lock
     *
     * @return UserLibrary|null
     */
    protected function entry(User $user, int $mangaID, bool $lock = false): ?UserLibrary
    {
        return UserLibrary::withTrashed()
            ->where('user_id', '=', $user->id)
            ->where('trackable_type', '=', (new Manga)->getMorphClass())
            ->where('trackable_id', '=', $mangaID)
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first();
    }

    /**
     * Returns the manga of a read.
     *
     * @param UserReadChapter|UserReadVolume $read
     *
     * @return int
     */
    protected function mangaIDOf(UserReadChapter|UserReadVolume $read): int
    {
        return $read instanceof UserReadChapter
            ? (int) Chapter::withoutGlobalScopes()->whereKey($read->chapter_id)->value('manga_id')
            : (int) Volume::withoutGlobalScopes()->whereKey($read->volume_id)->value('manga_id');
    }

    /**
     * Returns the chapters with the given IDs that aren't deleted.
     *
     * @param Collection|array $chapterIDs
     *
     * @return Collection
     */
    protected function chapters(Collection|array $chapterIDs): Collection
    {
        $chapterIDs = collect($chapterIDs)->map(fn ($id) => (int) $id)->unique()->values();

        return $chapterIDs->isEmpty() ? collect() : Chapter::withoutGlobalScopes()
            ->whereIn('id', $chapterIDs)
            ->whereNull('deleted_at')
            ->get(['id', 'manga_id', 'volume_id', 'kind', 'sort_index', 'page_count']);
    }

    /**
     * Returns the volumes whose read state depends on the given chapters: a regular chapter's, or an extra's in a volume of extras.
     *
     * @param Collection $chapters
     *
     * @return Collection
     */
    protected function volumeIDsCountedBy(Collection $chapters): Collection
    {
        $volumeIDs = $chapters->pluck('volume_id')->filter()->unique();

        if ($volumeIDs->isEmpty()) {
            return collect();
        }

        $volumeIDsWithRegular = Chapter::withoutGlobalScopes()
            ->whereIn('volume_id', $volumeIDs)
            ->whereNull('deleted_at')
            ->where('kind', '=', ChapterKind::Regular)
            ->distinct()
            ->pluck('volume_id')
            ->map(fn ($volumeID) => (int) $volumeID);

        return $chapters->filter(fn (Chapter $chapter) => $chapter->volume_id !== null
                && ((int) $chapter->kind === ChapterKind::Regular || !$volumeIDsWithRegular->contains((int) $chapter->volume_id)))
            ->pluck('volume_id')
            ->map(fn ($volumeID) => (int) $volumeID)
            ->unique()
            ->values();
    }

    /**
     * Returns the volumes with the given IDs that aren't deleted.
     *
     * @param Collection|array $volumeIDs
     *
     * @return Collection
     */
    protected function volumes(Collection|array $volumeIDs): Collection
    {
        $volumeIDs = collect($volumeIDs)->map(fn ($id) => (int) $id)->unique()->values();

        return $volumeIDs->isEmpty() ? collect() : Volume::withoutGlobalScopes()
            ->whereIn('id', $volumeIDs)
            ->whereNull('deleted_at')
            ->get(['id', 'manga_id', 'sort_index', 'page_count']);
    }
}
