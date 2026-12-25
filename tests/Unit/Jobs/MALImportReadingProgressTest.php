<?php

namespace Tests\Unit\Jobs;

use App\Enums\ImportBehavior;
use App\Enums\ImportService;
use App\Enums\UserLibraryKind;
use App\Enums\UserLibraryStatus;
use App\Enums\ViewingSource;
use App\Jobs\ProcessMALImport;
use App\Models\UserLibrary;
use App\Models\UserReadChapter;
use App\Models\UserReadVolume;
use App\Services\LibraryImportParser;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\ProvidesTestManga;
use Tests\Traits\ProvidesTestMangaCatalog;
use Tests\Traits\ProvidesTestUser;

class MALImportReadingProgressTest extends TestCase
{
    use DatabaseMigrations, ProvidesTestUser, ProvidesTestManga, ProvidesTestMangaCatalog;

    /**
     * Give the manga a MAL ID.
     *
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->manga->update(['mal_id' => 2]);
    }

    /**
     * MAL lists carry the chapters and volumes read.
     *
     * @return void
     */
    #[Test]
    public function mal_lists_carry_the_chapters_and_volumes_read(): void
    {
        $entries = LibraryImportParser::parseList([[
            'manga_id' => 2,
            'status' => 1,
            'num_read_chapters' => 120,
            'num_read_volumes' => 12,
        ]], UserLibraryKind::Manga());

        $this->assertSame(120, $entries[0]['progress']);
        $this->assertSame(12, $entries[0]['volume_progress']);
    }

    /**
     * MAL exports carry the chapters and volumes read.
     *
     * @return void
     */
    #[Test]
    public function mal_exports_carry_the_chapters_and_volumes_read(): void
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?><myanimelist><myinfo><user_export_type>2</user_export_type></myinfo>'
            . '<manga><manga_mangadb_id>2</manga_mangadb_id><my_read_volumes>12</my_read_volumes><my_read_chapters>120</my_read_chapters><my_status>Reading</my_status></manga></myanimelist>';
        $file = UploadedFile::fake()->createWithContent('mangalist.xml', $xml);

        $entries = LibraryImportParser::parseFile($file)[UserLibraryKind::Manga];

        $this->assertSame(120, $entries[0]['progress']);
        $this->assertSame(12, $entries[0]['volume_progress']);
    }

    /**
     * A manga without a catalog keeps the imported counts on the entry.
     *
     * @return void
     */
    #[Test]
    public function without_a_catalog_the_entry_keeps_the_counts(): void
    {
        $this->user->track($this->manga, UserLibraryStatus::InProgress());
        UserLibrary::query()->update(['chapters_read' => 150, 'volumes_read' => 5]);

        $this->import(['progress' => 120, 'volume_progress' => 12], ImportBehavior::Merge());

        $userLibrary = UserLibrary::sole();
        $this->assertSame(150, $userLibrary->chapters_read);
        $this->assertSame(12, $userLibrary->volumes_read);
        $this->assertSame(0, UserReadChapter::count());
    }

    /**
     * Overwriting takes the imported counts.
     *
     * @return void
     */
    #[Test]
    public function overwriting_takes_the_imported_counts(): void
    {
        $this->user->track($this->manga, UserLibraryStatus::InProgress());
        UserLibrary::query()->update(['chapters_read' => 150, 'volumes_read' => 5]);

        $this->import(['progress' => 120, 'volume_progress' => 0], ImportBehavior::Overwrite());

        $userLibrary = UserLibrary::withTrashed()->sole();
        $this->assertSame(120, $userLibrary->chapters_read);
        $this->assertNull($userLibrary->volumes_read);
    }

    /**
     * A catalogued manga gets the first chapters and volumes read, as imported reads.
     *
     * @return void
     */
    #[Test]
    public function a_catalogued_manga_gets_reads(): void
    {
        $this->createMangaCatalog();
        $this->manga->update(['mal_id' => null]);
        $this->catalogManga->update(['mal_id' => 2]);

        $this->import(['progress' => 6, 'volume_progress' => 1], ImportBehavior::Merge());

        $this->assertSame(6, UserReadChapter::count());
        $this->assertSame(1, UserReadVolume::count());
        $this->assertSame(0, UserReadChapter::where('source', '!=', ViewingSource::Import)->count());
        $this->assertSame(6, UserLibrary::sole()->chapters_read);
        $this->assertSame(UserLibraryStatus::InProgress, (int) UserLibrary::sole()->status);
    }

    /**
     * Importing again doesn't read the chapters twice.
     *
     * @return void
     */
    #[Test]
    public function importing_again_reads_nothing_twice(): void
    {
        $this->createMangaCatalog();
        $this->manga->update(['mal_id' => null]);
        $this->catalogManga->update(['mal_id' => 2]);

        $this->import(['progress' => 4, 'volume_progress' => 0], ImportBehavior::Merge());
        $this->import(['progress' => 5, 'volume_progress' => 0], ImportBehavior::Merge());

        $this->assertSame(5, UserReadChapter::count());
    }

    /**
     * Imports without progress read nothing.
     *
     * @return void
     */
    #[Test]
    public function imports_without_progress_read_nothing(): void
    {
        $this->import(['progress' => 0, 'volume_progress' => 0], ImportBehavior::Merge());

        $this->assertTrue($this->user->hasTracked($this->manga));
        $this->assertSame(0, UserReadChapter::count());
        $this->assertNull(UserLibrary::sole()->chapters_read);
    }

    /**
     * Run a MAL import of the test manga.
     *
     * @param array          $entry
     * @param ImportBehavior $behavior
     *
     * @return void
     */
    protected function import(array $entry, ImportBehavior $behavior): void
    {
        $entries = [[
            'mal_id' => 2,
            'status' => UserLibraryStatus::InProgress,
            'score' => 0,
            'started_at' => null,
            'ended_at' => null,
            'rewatch_count' => null,
            'is_rewatching' => null,
            'rewatch_value' => null,
            'priority' => null,
            'storage' => null,
            'storage_amount' => null,
            'tags' => null,
            'note' => null,
            ...$entry,
        ]];

        (new ProcessMALImport($this->user, $entries, UserLibraryKind::Manga(), ImportService::MAL(), $behavior))->handle();
    }
}
