<?php

namespace Tests\Feature\Livewire;

use App\Actions\Web\DeleteLibrary;
use App\Enums\UserLibraryKind;
use App\Enums\ViewingSource;
use App\Livewire\Components\JournalRows;
use App\Models\UserReadChapter;
use App\Services\MangaReadingService;
use App\Support\Journal\JournalReading;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\ProvidesTestMangaCatalog;
use Tests\Traits\ProvidesTestUser;

class JournalReadingTest extends TestCase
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
        $this->catalogManga->update(['tv_rating_id' => 2]);
        request()->attributes->set('tvRating', 2);
    }

    /**
     * The journal of the test user.
     *
     * @return array
     */
    protected function days(): array
    {
        return (new JournalReading($this->user->fresh(), 'UTC'))->days;
    }

    /**
     * The reading journal groups a day's reads by manga, and leaves imports out.
     *
     * @return void
     */
    #[Test]
    public function the_reading_journal_groups_a_days_reads_by_manga(): void
    {
        $service = app(MangaReadingService::class);
        $service->markChaptersRead($this->user, $this->chapterIDs(1, 2, 3), ViewingSource::Import(), now(), false);
        $service->markVolumesRead($this->user, [$this->volumes[3]->id], ViewingSource::Manual());

        $days = $this->days();

        $this->assertCount(1, $days);
        $this->assertCount(1, $days[0]['entries']);
        $entry = $days[0]['entries'][0];
        $this->assertSame('Ch 9 → 12 · 4 chapters · Finished Vol 3', JournalReading::detail($entry));
        $this->assertTrue($entry['isFinished']);
    }

    /**
     * Reads on different days land on different days.
     *
     * @return void
     */
    #[Test]
    public function reads_on_different_days_land_on_different_days(): void
    {
        $service = app(MangaReadingService::class);
        $service->markChaptersRead($this->user, $this->chapterIDs(1), ViewingSource::Manual(), now()->subDays(2));
        $service->markChaptersRead($this->user, $this->chapterIDs(2, 3), ViewingSource::Manual());

        $days = $this->days();

        $this->assertCount(2, $days);
        $this->assertSame('Ch 2 → 3 · 2 chapters', JournalReading::detail($days[0]['entries'][0]));
        $this->assertSame('Ch 1', JournalReading::detail($days[1]['entries'][0]));
        $this->assertFalse($days[0]['entries'][0]['isFinished']);
    }

    /**
     * A chapter being read isn't in the journal yet.
     *
     * @return void
     */
    #[Test]
    public function a_chapter_being_read_is_not_in_the_journal(): void
    {
        app(MangaReadingService::class)->setChapterPage($this->user, $this->chapters[1], 5, ViewingSource::Manual());

        $this->assertSame([], $this->days());
    }

    /**
     * A reread counts again.
     *
     * @return void
     */
    #[Test]
    public function a_reread_counts_again(): void
    {
        $service = app(MangaReadingService::class);
        $service->markChaptersRead($this->user, $this->chapterIDs(1), ViewingSource::Manual());
        $service->addChapterReadings($this->user, $this->chapters[1], ViewingSource::Manual(), \App\Enums\ViewingDatePrecision::Exact());

        $this->assertSame(2, $this->days()[0]['entries'][0]['chaptersRead']);
    }

    /**
     * The reading view lists the manga the user read.
     *
     * @return void
     */
    #[Test]
    public function the_reading_view_lists_the_manga_the_user_read(): void
    {
        app(MangaReadingService::class)->markChaptersRead($this->user, $this->chapterIDs(8), ViewingSource::Manual());
        $this->actingAs($this->user);

        Livewire::test(JournalRows::class, ['viewMode' => 'reading'])
            ->assertSee($this->catalogManga->title)
            ->assertSee('Ch 8')
            ->assertSee(__('Today'));
    }

    /**
     * Reads without a known date stay out of the journal.
     *
     * @return void
     */
    #[Test]
    public function undated_reads_stay_out(): void
    {
        app(MangaReadingService::class)->markChaptersRead($this->user, $this->chapterIDs(1), ViewingSource::Manual());
        UserReadChapter::query()->update(['completed_at' => null, 'date_precision' => \App\Enums\ViewingDatePrecision::Unknown]);

        $this->assertSame([], $this->days());
    }

    /**
     * Deleted manga and titles above the viewer's TV rating are hidden.
     *
     * @return void
     */
    #[Test]
    public function deleted_and_above_rating_manga_are_hidden(): void
    {
        $service = app(MangaReadingService::class);
        $service->markChaptersRead($this->user, $this->chapterIDs(1), ViewingSource::Manual());
        $keptManga = $this->catalogManga;

        $this->createMangaCatalog(1, 1);
        $this->catalogManga->update(['tv_rating_id' => 4, 'is_nsfw' => true]);
        $service->markChaptersRead($this->user, $this->chapterIDs(1), ViewingSource::Manual());

        $this->createMangaCatalog(1, 1);
        $this->catalogManga->update(['tv_rating_id' => 2]);
        $service->markChaptersRead($this->user, $this->chapterIDs(1), ViewingSource::Manual());
        $this->catalogManga->delete();

        $mangaIDs = array_column($this->days()[0]['entries'], 'mangaID');

        $this->assertSame([$keptManga->id], $mangaIDs);
    }

    /**
     * Clearing the manga library on the web clears the journal.
     *
     * @return void
     */
    #[Test]
    public function clearing_the_library_clears_the_journal(): void
    {
        app(MangaReadingService::class)->markChaptersRead($this->user, $this->chapterIDs(1), ViewingSource::Manual());
        $this->assertCount(1, $this->days());

        app(DeleteLibrary::class)->delete($this->user, ['library' => UserLibraryKind::Manga]);

        $this->assertSame([], $this->days());
    }
}
