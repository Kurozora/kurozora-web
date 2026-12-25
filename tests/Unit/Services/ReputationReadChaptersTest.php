<?php

namespace Tests\Unit\Services;

use App\Enums\ViewingSource;
use App\Services\MangaReadingService;
use App\Services\ReputationService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\ProvidesTestMangaCatalog;
use Tests\Traits\ProvidesTestUser;

class ReputationReadChaptersTest extends TestCase
{
    use DatabaseMigrations, ProvidesTestUser, ProvidesTestMangaCatalog;

    /**
     * Chapters count toward reputation up to the daily cap, without imports.
     *
     * @return void
     */
    #[Test]
    public function chapters_count_up_to_the_daily_cap(): void
    {
        $this->createMangaCatalog(10, 10);
        $service = app(MangaReadingService::class);
        $service->markChaptersRead($this->user, $this->chapterIDs(...range(1, 70)), ViewingSource::Manual());
        $service->markChaptersRead($this->user, $this->chapterIDs(...range(71, 80)), ViewingSource::Manual(), now()->subDays(3));
        $service->markChaptersRead($this->user, $this->chapterIDs(...range(81, 100)), ViewingSource::Import(), now()->subDays(5), false);

        $readChapterCounts = app(ReputationService::class)->readChapterCounts([$this->user->id]);

        $this->assertSame(ReputationService::READ_CHAPTERS_DAILY_CAP + 10, $readChapterCounts[$this->user->id]);
    }

    /**
     * Reading raises reputation.
     *
     * @return void
     */
    #[Test]
    public function reading_raises_reputation(): void
    {
        $user = $this->user;
        $user->setAttribute('library_count', 1);
        $user->setAttribute('library_completed_count', 1);
        $before = app(ReputationService::class)->calculate($user);

        $user->setAttribute('user_read_chapters_count', 1000);

        $this->assertGreaterThan($before, app(ReputationService::class)->calculate($user));
    }
}
