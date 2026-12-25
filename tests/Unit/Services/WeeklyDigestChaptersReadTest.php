<?php

namespace Tests\Unit\Services;

use App\Enums\ViewingSource;
use App\Services\MangaReadingService;
use App\Services\WeeklyDigestService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use Tests\TestCase;
use Tests\Traits\ProvidesTestMangaCatalog;
use Tests\Traits\ProvidesTestUser;

class WeeklyDigestChaptersReadTest extends TestCase
{
    use DatabaseMigrations, ProvidesTestUser, ProvidesTestMangaCatalog;

    /**
     * Create a manga with 3 volumes of 4 chapters.
     *
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->createMangaCatalog();
    }

    /**
     * The weekly digest counts the chapters read that week, not imported or older ones.
     *
     * @return void
     */
    #[Test]
    public function the_weekly_digest_counts_the_chapters_read(): void
    {
        $service = app(MangaReadingService::class);
        $service->markChaptersRead($this->user, $this->chapterIDs(1, 2), ViewingSource::Import(), now(), false);
        $service->markChaptersRead($this->user, $this->chapterIDs(3), ViewingSource::Manual(), now()->subMonth());
        $service->markVolumesRead($this->user, [$this->volumes[2]->id], ViewingSource::Manual());

        $this->assertSame(4, $this->chaptersRead());
    }

    /**
     * A week without reading has no chapters.
     *
     * @return void
     */
    #[Test]
    public function a_week_without_reading_has_no_chapters(): void
    {
        $this->assertSame(0, $this->chaptersRead());
    }

    /**
     * Untracked manga don't count, since their reads are gone.
     *
     * @return void
     */
    #[Test]
    public function untracked_manga_do_not_count(): void
    {
        app(MangaReadingService::class)->markChaptersRead($this->user, $this->chapterIDs(1), ViewingSource::Manual());
        $this->user->untrack($this->catalogManga);

        $this->assertSame(0, $this->chaptersRead());
    }

    /**
     * The chapters the digest counts for the test user this week.
     *
     * @return int
     */
    protected function chaptersRead(): int
    {
        return (new ReflectionMethod(WeeklyDigestService::class, 'chaptersRead'))
            ->invoke(app(WeeklyDigestService::class), $this->user, now()->subWeek(), now()->addMinute());
    }
}
