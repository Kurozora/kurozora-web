<?php

namespace App\Console\Commands\Fixers;

use App\Enums\ViewingSource;
use App\Models\Chapter;
use App\Models\Manga;
use App\Models\UserLibrary;
use App\Models\UserReadChapter;
use App\Models\UserReadVolume;
use App\Models\Volume;
use App\Services\MangaReadingService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

class MangaReading extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'manga:materialize-reading {manga?* : The IDs of the manga to look at; all of them when left out}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Turns the chapter and volume counts imported before a manga had a catalog into reads of its first chapters and volumes.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $readingService = app(MangaReadingService::class);
        $mangaIDs = $this->argument('manga');
        $materializedCount = 0;
        $skippedCount = 0;

        UserLibrary::query()
            ->with('user')
            ->where('trackable_type', '=', Manga::class)
            ->when(!empty($mangaIDs), fn ($query) => $query->whereIn('trackable_id', $mangaIDs))
            ->where(fn ($query) => $query->where('chapters_read', '>', 0)->orWhere('volumes_read', '>', 0))
            ->lazyById()
            ->each(function (UserLibrary $userLibrary) use ($readingService, &$materializedCount, &$skippedCount) {
                $user = $userLibrary->user;

                if ($user === null) {
                    return;
                }

                $chapterCount = $this->hasChapterReads($userLibrary) ? 0 : (int) $userLibrary->chapters_read;
                $volumeCount = $this->hasVolumeReads($userLibrary) ? 0 : (int) $userLibrary->volumes_read;
                $chapterIDs = $this->firstChapterIDs($userLibrary->trackable_id, $chapterCount);
                $volumeIDs = $this->firstVolumeIDs($userLibrary->trackable_id, $volumeCount);

                // A catalog without enough chapters or volumes would lower what the reader imported.
                $chapterIDs = $chapterIDs->count() < $chapterCount ? collect() : $chapterIDs;
                $volumeIDs = $volumeIDs->count() < $volumeCount ? collect() : $volumeIDs;

                if ($chapterIDs->count() < $chapterCount || $volumeIDs->count() < $volumeCount) {
                    $skippedCount++;
                }

                if ($chapterIDs->isEmpty() && $volumeIDs->isEmpty()) {
                    return;
                }

                $completedAt = $userLibrary->last_read_at ?? now();
                $readingService->markVolumesRead($user, $volumeIDs, ViewingSource::Import(), $completedAt, false);
                $readingService->markChaptersRead($user, $chapterIDs, ViewingSource::Import(), $completedAt, false);
                $materializedCount++;
            });

        $this->info($materializedCount . ' library entries now have reads; ' . $skippedCount . ' wait for a fuller catalog.');

        return Command::SUCCESS;
    }

    /**
     * Whether the reader has any chapter read of the entry's manga.
     *
     * @param UserLibrary $userLibrary
     *
     * @return bool
     */
    protected function hasChapterReads(UserLibrary $userLibrary): bool
    {
        return UserReadChapter::where('user_id', '=', $userLibrary->user_id)
            ->whereIn('chapter_id', Chapter::withoutGlobalScopes()->select('id')->where('manga_id', '=', $userLibrary->trackable_id))
            ->exists();
    }

    /**
     * Whether the reader has any volume read of the entry's manga.
     *
     * @param UserLibrary $userLibrary
     *
     * @return bool
     */
    protected function hasVolumeReads(UserLibrary $userLibrary): bool
    {
        return UserReadVolume::where('user_id', '=', $userLibrary->user_id)
            ->whereIn('volume_id', Volume::withoutGlobalScopes()->select('id')->where('manga_id', '=', $userLibrary->trackable_id))
            ->exists();
    }

    /**
     * The IDs of the first chapters of a manga, with the regular ones first.
     *
     * @param int $mangaID
     * @param int $count
     *
     * @return Collection
     */
    protected function firstChapterIDs(int $mangaID, int $count): Collection
    {
        return $count <= 0 ? collect() : Chapter::withoutGlobalScopes()
            ->where('manga_id', '=', $mangaID)
            ->whereNull('deleted_at')
            ->orderBy('kind')
            ->orderBy('number_total')
            ->limit($count)
            ->pluck('id');
    }

    /**
     * The IDs of the first volumes of a manga's longest edition, with the regular ones first.
     *
     * @param int $mangaID
     * @param int $count
     *
     * @return Collection
     */
    protected function firstVolumeIDs(int $mangaID, int $count): Collection
    {
        return $count <= 0 ? collect() : Volume::ofLongestEdition($mangaID)
            ->orderBy('kind')
            ->orderBy('number_total')
            ->limit($count)
            ->pluck('id');
    }
}
