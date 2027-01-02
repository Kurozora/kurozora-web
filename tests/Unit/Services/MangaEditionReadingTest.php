<?php

namespace Tests\Unit\Services;

use App\Enums\UserLibraryStatus;
use App\Enums\ViewingSource;
use App\Models\Manga;
use App\Models\MangaEdition;
use App\Models\UserLibrary;
use App\Models\UserReadVolume;
use App\Models\Volume;
use App\Services\MangaReadingService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\ProvidesTestMangaCatalog;
use Tests\Traits\ProvidesTestUser;

class MangaEditionReadingTest extends TestCase
{
    use DatabaseMigrations, ProvidesTestUser, ProvidesTestMangaCatalog;

    /**
     * The service under test.
     *
     * @var MangaReadingService
     */
    protected MangaReadingService $service;

    /**
     * The only volume of a shorter edition.
     *
     * @var Volume
     */
    protected Volume $otherVolume;

    /**
     * Create a manga with a shorter second edition.
     *
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->createMangaCatalog();
        $this->service = app(MangaReadingService::class);
        $this->otherVolume = Volume::factory()->create([
            'manga_id' => $this->catalogManga->id,
            'manga_edition_id' => MangaEdition::create(['manga_id' => $this->catalogManga->id])->id,
            'number' => 1,
        ]);
    }

    /**
     * The reader's library entry for the manga.
     *
     * @return UserLibrary
     */
    protected function entry(): UserLibrary
    {
        return UserLibrary::where('user_id', '=', $this->user->id)
            ->where('trackable_type', '=', Manga::class)
            ->where('trackable_id', '=', $this->catalogManga->id)
            ->sole();
    }

    /**
     * A read in another edition is kept without counting toward the longest one.
     *
     * @return void
     */
    #[Test]
    public function a_read_in_another_edition_is_kept_but_not_counted(): void
    {
        $this->service->markVolumesRead($this->user, [$this->otherVolume->id], ViewingSource::Manual());

        $this->assertSame($this->otherVolume->id, UserReadVolume::sole()->volume_id);
        $this->assertNull($this->entry()->volumes_read);
        $this->assertNotNull($this->entry()->last_read_at);
        $this->assertSame(UserLibraryStatus::InProgress, (int) $this->entry()->status);
    }

    /**
     * Reading the longest edition completes the manga.
     *
     * @return void
     */
    #[Test]
    public function reading_the_longest_edition_completes_the_manga(): void
    {
        $this->service->markVolumesRead($this->user, $this->volumes->pluck('id'), ViewingSource::Manual());

        $this->assertSame(3, $this->entry()->volumes_read);
        $this->assertSame(UserLibraryStatus::Completed, (int) $this->entry()->status);
    }

    /**
     * Reading every chapter of an incomplete catalog doesn't complete the manga.
     *
     * @return void
     */
    #[Test]
    public function reading_an_incomplete_catalog_does_not_complete_the_manga(): void
    {
        $this->catalogManga->update(['chapter_count' => 100, 'volume_count' => 30]);

        $this->service->markChaptersRead($this->user, $this->chapters->pluck('id'), ViewingSource::Manual());

        $this->assertSame(UserLibraryStatus::InProgress, (int) $this->entry()->status);
    }

    /**
     * A count larger than the catalog stays until the catalog reaches it.
     *
     * @return void
     */
    #[Test]
    public function a_count_larger_than_the_catalog_is_kept(): void
    {
        $this->service->markChaptersRead($this->user, $this->chapterIDs(1), ViewingSource::Manual());
        $this->entry()->update(['chapters_read' => 40]);

        $this->service->markChaptersRead($this->user, $this->chapterIDs(2), ViewingSource::Manual());

        $this->assertSame(40, $this->entry()->chapters_read);
    }
}
