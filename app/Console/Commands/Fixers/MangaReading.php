<?php

namespace App\Console\Commands\Fixers;

use App\Enums\ChapterKind;
use App\Enums\ViewingSource;
use App\Enums\VolumeKind;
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
                $mangaID = $userLibrary->trackable_id;

                if ($user === null || $this->hasReads($userLibrary)) {
                    return;
                }

                $chapterIDs = $this->firstIDs(Chapter::class, ChapterKind::Regular, $mangaID, (int) $userLibrary->chapters_read);
                $volumeIDs = $this->firstIDs(Volume::class, VolumeKind::Regular, $mangaID, (int) $userLibrary->volumes_read);

                // A catalog without enough chapters or volumes would lower what the reader imported.
                if ($chapterIDs->count() < (int) $userLibrary->chapters_read || $volumeIDs->count() < (int) $userLibrary->volumes_read) {
                    $skippedCount++;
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
     * Whether the reader has any read of the entry's manga.
     *
     * @param UserLibrary $userLibrary
     *
     * @return bool
     */
    protected function hasReads(UserLibrary $userLibrary): bool
    {
        return UserReadChapter::where('user_id', '=', $userLibrary->user_id)
                ->whereIn('chapter_id', Chapter::withoutGlobalScopes()->select('id')->where('manga_id', '=', $userLibrary->trackable_id))
                ->exists()
            || UserReadVolume::where('user_id', '=', $userLibrary->user_id)
                ->whereIn('volume_id', Volume::withoutGlobalScopes()->select('id')->where('manga_id', '=', $userLibrary->trackable_id))
                ->exists();
    }

    /**
     * The IDs of the first regular chapters or volumes of a manga.
     *
     * @param class-string<Chapter|Volume> $itemClass
     * @param int                          $kind
     * @param int                          $mangaID
     * @param int                          $count
     *
     * @return Collection
     */
    protected function firstIDs(string $itemClass, int $kind, int $mangaID, int $count): Collection
    {
        if ($count <= 0) {
            return collect();
        }

        return $itemClass::withoutGlobalScopes()
            ->where('manga_id', '=', $mangaID)
            ->whereNull('deleted_at')
            ->where('kind', '=', $kind)
            ->orderBy('sort_index')
            ->limit($count)
            ->pluck('id');
    }
}
