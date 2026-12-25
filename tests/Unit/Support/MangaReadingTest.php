<?php

namespace Tests\Unit\Support;

use App\Enums\ViewingSource;
use App\Services\MangaReadingService;
use App\Support\MangaReading;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\ProvidesTestMangaCatalog;
use Tests\Traits\ProvidesTestUser;

class MangaReadingTest extends TestCase
{
    use DatabaseMigrations, ProvidesTestUser, ProvidesTestMangaCatalog;

    /**
     * Create a manga with 3 volumes of 4 chapters, and sign in.
     *
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->createMangaCatalog();
        $this->actingAs($this->user);
    }

    /**
     * Only the chapters and volumes read count as read.
     *
     * @return void
     */
    #[Test]
    public function only_what_was_read_counts(): void
    {
        app(MangaReadingService::class)->markChaptersRead($this->user, $this->chapterIDs(2, 7), ViewingSource::Manual());
        app(MangaReadingService::class)->markVolumesRead($this->user, [$this->volumes[3]->id], ViewingSource::Manual());

        $reading = MangaReading::forViewer($this->catalogManga);

        $this->assertFalse($reading->hasReadChapter($this->chapters[1]));
        $this->assertTrue($reading->hasReadChapter($this->chapters[2]));
        $this->assertTrue($reading->hasReadChapter($this->chapters[7]));
        $this->assertTrue($reading->hasReadChapter($this->chapters[12]));
        $this->assertFalse($reading->hasReadVolume($this->volumes[1]));
        $this->assertTrue($reading->hasReadVolume($this->volumes[3]));
    }

    /**
     * The next chapter is the one after the furthest read, or the one being read.
     *
     * @return void
     */
    #[Test]
    public function the_next_chapter_follows_the_furthest_read(): void
    {
        $service = app(MangaReadingService::class);
        $service->markChaptersRead($this->user, $this->chapterIDs(1, 2, 5), ViewingSource::Manual());

        $this->assertSame($this->chapters[6]->id, MangaReading::forViewer($this->catalogManga)->nextChapter()->id);

        $service->setChapterPage($this->user, $this->chapters[3], 4, ViewingSource::Manual());
        $reading = MangaReading::forViewer($this->catalogManga);

        $this->assertSame($this->chapters[3]->id, $reading->nextChapter()->id);
        $this->assertSame(4, $reading->chapterPage($this->chapters[3]));
    }

    /**
     * Signed out, nothing is read.
     *
     * @return void
     */
    #[Test]
    public function signed_out_nothing_is_read(): void
    {
        app(MangaReadingService::class)->markChaptersRead($this->user, $this->chapterIDs(1), ViewingSource::Manual());
        auth()->logout();

        $reading = MangaReading::forViewer($this->catalogManga);

        $this->assertFalse($reading->hasReadChapter($this->chapters[1]));
        $this->assertFalse($reading->hasReadAnything());
    }
}
