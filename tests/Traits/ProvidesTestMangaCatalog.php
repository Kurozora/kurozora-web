<?php

namespace Tests\Traits;

use App\Enums\Status;
use App\Enums\TitleType;
use App\Models\Chapter;
use App\Models\Manga;
use App\Models\Volume;
use Illuminate\Support\Collection;

trait ProvidesTestMangaCatalog
{
    /**
     * The catalogued manga.
     *
     * @var Manga $catalogManga
     */
    public Manga $catalogManga;

    /**
     * The manga's volumes by number.
     *
     * @var Collection<int, Volume> $volumes
     */
    public Collection $volumes;

    /**
     * The manga's chapters by number.
     *
     * @var Collection<int, Chapter> $chapters
     */
    public Collection $chapters;

    /**
     * Creates a manga with volumes of chapters.
     *
     * @param int  $volumeCount
     * @param int  $chaptersPerVolume
     * @param bool $isFinished
     *
     * @return Manga
     */
    protected function createMangaCatalog(int $volumeCount = 3, int $chaptersPerVolume = 4, bool $isFinished = true): Manga
    {
        $this->catalogManga = Manga::factory()->create([
            'media_type_id' => TitleType::MangaManga,
            'status_id' => $isFinished ? Status::MangaFinishedPublishing : Status::MangaCurrentlyPublishing,
            'chapter_count' => $volumeCount * $chaptersPerVolume,
            'volume_count' => $volumeCount,
            'tv_rating_id' => 1,
        ]);
        $this->volumes = collect();
        $this->chapters = collect();
        $number = 1;

        for ($volumeNumber = 1; $volumeNumber <= $volumeCount; $volumeNumber++) {
            $volume = Volume::factory()->create([
                'manga_id' => $this->catalogManga->id,
                'number' => $volumeNumber,
                'page_count' => 180,
            ]);
            $this->volumes->put($volumeNumber, $volume);

            for ($i = 0; $i < $chaptersPerVolume; $i++, $number++) {
                $this->chapters->put($number, Chapter::factory()->create([
                    'manga_id' => $this->catalogManga->id,
                    'volume_id' => $volume->id,
                    'number' => $number,
                    'page_start' => 1,
                    'page_end' => 20,
                ]));
            }
        }

        return $this->catalogManga;
    }

    /**
     * The IDs of the chapters with the given numbers.
     *
     * @param int ...$numbers
     *
     * @return Collection
     */
    protected function chapterIDs(int ...$numbers): Collection
    {
        return collect($numbers)->map(fn (int $number) => $this->chapters[$number]->id);
    }
}
