<?php

namespace Tests\Unit\Console;

use App\Enums\UserLibraryStatus;
use App\Enums\ViewingSource;
use App\Models\UserLibrary;
use App\Models\UserReadChapter;
use App\Models\UserReadVolume;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\ProvidesTestMangaCatalog;
use Tests\Traits\ProvidesTestUser;

class MaterializeMangaReadingTest extends TestCase
{
    use DatabaseMigrations, ProvidesTestUser, ProvidesTestMangaCatalog;

    /**
     * Track a catalogued manga with imported counts and no reads.
     *
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->createMangaCatalog();
        $this->user->track($this->catalogManga, UserLibraryStatus::Dropped());
    }

    /**
     * Imported counts become reads of the first chapters and volumes.
     *
     * @return void
     */
    #[Test]
    public function imported_counts_become_reads(): void
    {
        UserLibrary::query()->update(['chapters_read' => 6, 'volumes_read' => 1, 'last_read_at' => now()->subYear()]);

        $this->artisan('manga:materialize-reading')->assertSuccessful();

        $this->assertSame(6, UserReadChapter::count());
        $this->assertSame(1, UserReadVolume::count());
        $this->assertSame(0, UserReadChapter::where('source', '!=', ViewingSource::Import)->count());
        $this->assertTrue(UserReadChapter::first()->completed_at->lt(now()->subMonths(11)));

        $userLibrary = UserLibrary::sole();
        $this->assertSame(6, $userLibrary->chapters_read);
        $this->assertSame(UserLibraryStatus::Dropped, (int) $userLibrary->status);
    }

    /**
     * Counts past the catalog wait for a fuller one.
     *
     * @return void
     */
    #[Test]
    public function counts_past_the_catalog_wait(): void
    {
        UserLibrary::query()->update(['chapters_read' => 40]);

        $this->artisan('manga:materialize-reading')->assertSuccessful();

        $this->assertSame(0, UserReadChapter::count());
        $this->assertSame(40, UserLibrary::sole()->chapters_read);
    }

    /**
     * Readers who already marked something are left alone, and running again adds nothing.
     *
     * @return void
     */
    #[Test]
    public function readers_with_reads_are_left_alone(): void
    {
        UserLibrary::query()->update(['chapters_read' => 3]);

        $this->artisan('manga:materialize-reading')->assertSuccessful();
        UserLibrary::query()->update(['chapters_read' => 5]);
        $this->artisan('manga:materialize-reading')->assertSuccessful();

        $this->assertSame(3, UserReadChapter::count());
    }
}
