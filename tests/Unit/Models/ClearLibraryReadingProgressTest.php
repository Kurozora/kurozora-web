<?php

namespace Tests\Unit\Models;

use App\Enums\UserLibraryStatus;
use App\Enums\ViewingSource;
use App\Models\Anime;
use App\Models\Manga;
use App\Models\User;
use App\Models\UserLibrary;
use App\Models\UserReadChapter;
use App\Models\UserReadVolume;
use App\Services\MangaReadingService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\ProvidesTestMangaCatalog;
use Tests\Traits\ProvidesTestUser;

class ClearLibraryReadingProgressTest extends TestCase
{
    use DatabaseMigrations, ProvidesTestUser, ProvidesTestMangaCatalog;

    /**
     * Read the first volume and a chapter of the second.
     *
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->createMangaCatalog();
        app(MangaReadingService::class)->markVolumesRead($this->user, [$this->volumes[1]->id], ViewingSource::Manual());
        app(MangaReadingService::class)->markChaptersRead($this->user, $this->chapterIDs(5), ViewingSource::Manual());
    }

    /**
     * Asserts the reads and the summary are gone.
     *
     * @return void
     */
    protected function assertReadingCleared(): void
    {
        $userLibrary = UserLibrary::withTrashed()->sole();
        $this->assertNull($userLibrary->chapters_read);
        $this->assertNull($userLibrary->volumes_read);
        $this->assertNull($userLibrary->last_read_at);
        $this->assertSame(0, UserReadChapter::count());
        $this->assertSame(0, UserReadVolume::count());
    }

    /**
     * Clearing the manga library clears the reads.
     *
     * @return void
     */
    #[Test]
    public function clearing_the_manga_library_clears_the_reads(): void
    {
        $this->user->clearLibrary(Manga::class);

        $this->assertTrue(UserLibrary::withTrashed()->sole()->trashed());
        $this->assertReadingCleared();
    }

    /**
     * A manga removed before the library was cleared loses its reads too.
     *
     * @return void
     */
    #[Test]
    public function a_manga_removed_earlier_loses_its_reads_too(): void
    {
        UserLibrary::sole()->delete();

        $this->user->clearLibrary(Manga::class);

        $this->assertReadingCleared();
    }

    /**
     * Clearing the whole library clears the reads.
     *
     * @return void
     */
    #[Test]
    public function clearing_the_whole_library_clears_the_reads(): void
    {
        $this->user->clearLibrary();

        $this->assertReadingCleared();
    }

    /**
     * Clearing the anime library leaves the reads alone.
     *
     * @return void
     */
    #[Test]
    public function clearing_the_anime_library_leaves_the_reads_alone(): void
    {
        $this->user->clearLibrary(Anime::class);

        $this->assertSame(5, UserLibrary::sole()->chapters_read);
        $this->assertSame(5, UserReadChapter::count());
    }

    /**
     * Clearing another user's manga library leaves the reads alone.
     *
     * @return void
     */
    #[Test]
    public function clearing_another_users_library_leaves_the_reads_alone(): void
    {
        User::factory()->create()->clearLibrary(Manga::class);

        $this->assertSame(5, UserLibrary::sole()->chapters_read);
        $this->assertSame(5, UserReadChapter::count());
    }

    /**
     * Removing a single manga clears its reads, so adding it again starts fresh.
     *
     * @return void
     */
    #[Test]
    public function untracking_a_manga_clears_its_reads(): void
    {
        $this->user->untrack($this->catalogManga);

        $this->assertTrue(UserLibrary::withTrashed()->sole()->trashed());
        $this->assertReadingCleared();

        $this->user->track($this->catalogManga, UserLibraryStatus::InProgress());
        $this->assertNull(UserLibrary::sole()->chapters_read);
    }
}
