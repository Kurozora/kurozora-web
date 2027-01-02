<?php

namespace Tests\Unit\Services;

use App\Enums\ChapterKind;
use App\Enums\ReadState;
use App\Enums\UserLibraryStatus;
use App\Enums\ViewingDatePrecision;
use App\Enums\ViewingSource;
use App\Models\Chapter;
use App\Models\Manga;
use App\Models\UserLibrary;
use App\Models\UserReadChapter;
use App\Models\UserReadVolume;
use App\Services\MangaReadingService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\ProvidesTestMangaCatalog;
use Tests\Traits\ProvidesTestUser;

class MangaReadingServiceTest extends TestCase
{
    use DatabaseMigrations, ProvidesTestUser, ProvidesTestMangaCatalog;

    /**
     * The service under test.
     *
     * @var MangaReadingService
     */
    protected MangaReadingService $service;

    /**
     * Create a manga with 3 volumes of 4 chapters.
     *
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->createMangaCatalog();
        $this->service = app(MangaReadingService::class);
    }

    /**
     * The reader's library entry for the manga.
     *
     * @return UserLibrary|null
     */
    protected function entry(): ?UserLibrary
    {
        return UserLibrary::withTrashed()
            ->where('user_id', '=', $this->user->id)
            ->where('trackable_type', '=', Manga::class)
            ->where('trackable_id', '=', $this->catalogManga->id)
            ->first();
    }

    /**
     * The numbers of the chapters the reader finished.
     *
     * @return array
     */
    protected function readChapterNumbers(): array
    {
        return UserReadChapter::completed()
            ->where('user_id', '=', $this->user->id)
            ->pluck('chapter_id')
            ->map(fn (int $id) => (int) $this->chapters->first(fn (Chapter $chapter) => $chapter->id === $id)->number)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * Reading a chapter reads only that chapter, and adds the manga to the library.
     *
     * @return void
     */
    #[Test]
    public function reading_a_chapter_reads_only_that_chapter(): void
    {
        $readIDs = $this->service->markChaptersRead($this->user, $this->chapterIDs(5), ViewingSource::Manual());

        $this->assertEquals($this->chapterIDs(5)->all(), $readIDs->all());
        $this->assertSame([5], $this->readChapterNumbers());
        $this->assertSame(UserLibraryStatus::InProgress, (int) $this->entry()->status);
        $this->assertSame(1, $this->entry()->chapters_read);
        $this->assertNull($this->entry()->volumes_read);
        $this->assertNotNull($this->entry()->last_read_at);
    }

    /**
     * Reading a chapter that's read already adds nothing.
     *
     * @return void
     */
    #[Test]
    public function reading_a_read_chapter_again_by_marking_adds_nothing(): void
    {
        $this->service->markChaptersRead($this->user, $this->chapterIDs(1), ViewingSource::Manual());
        $readIDs = $this->service->markChaptersRead($this->user, $this->chapterIDs(1), ViewingSource::Manual());

        $this->assertTrue($readIDs->isEmpty());
        $this->assertSame(1, UserReadChapter::count());
    }

    /**
     * Reading every chapter of a volume reads the volume.
     *
     * @return void
     */
    #[Test]
    public function reading_every_chapter_of_a_volume_reads_the_volume(): void
    {
        $this->service->markChaptersRead($this->user, $this->chapterIDs(5, 6, 7), ViewingSource::Manual());
        $this->assertSame(0, UserReadVolume::count());

        $this->service->markChaptersRead($this->user, $this->chapterIDs(8), ViewingSource::Manual());

        $volumeRead = UserReadVolume::sole();
        $this->assertSame($this->volumes[2]->id, $volumeRead->volume_id);
        $this->assertTrue($volumeRead->state->is(ReadState::Completed));
        $this->assertSame(1, $this->entry()->volumes_read);
    }

    /**
     * An extra in a volume doesn't keep the volume from being read, and unreading it leaves the volume read.
     *
     * @return void
     */
    #[Test]
    public function extras_do_not_hold_a_volume_back(): void
    {
        $extra = Chapter::factory()->create(['manga_id' => $this->catalogManga->id, 'volume_id' => $this->volumes[1]->id, 'number' => null, 'kind' => ChapterKind::Extra]);

        $this->service->markChaptersRead($this->user, $this->chapterIDs(1, 2, 3, 4), ViewingSource::Manual());
        $this->assertSame([$this->volumes[1]->id], UserReadVolume::pluck('volume_id')->all());

        $this->service->markChaptersRead($this->user, [$extra->id], ViewingSource::Manual());
        $this->service->markChaptersUnread($this->user, [$extra->id]);

        $this->assertSame([$this->volumes[1]->id], UserReadVolume::pluck('volume_id')->all());
    }

    /**
     * A volume of extras is read once its extras are.
     *
     * @return void
     */
    #[Test]
    public function a_volume_of_extras_is_read_by_its_extras(): void
    {
        $volume = \App\Models\Volume::factory()->create(['manga_id' => $this->catalogManga->id, 'number' => null, 'kind' => \App\Enums\VolumeKind::Special]);
        $extras = Chapter::factory(2)->create(['manga_id' => $this->catalogManga->id, 'volume_id' => $volume->id, 'number' => null, 'kind' => ChapterKind::Extra]);

        $this->service->markChaptersRead($this->user, [$extras[0]->id], ViewingSource::Manual());
        $this->assertSame(0, UserReadVolume::count());

        $this->service->markChaptersRead($this->user, [$extras[1]->id], ViewingSource::Manual());
        $this->assertSame([$volume->id], UserReadVolume::pluck('volume_id')->all());

        $this->service->markChaptersUnread($this->user, [$extras[0]->id]);
        $this->assertSame(0, UserReadVolume::count());
    }

    /**
     * Reading a volume reads all of its chapters, in one batch.
     *
     * @return void
     */
    #[Test]
    public function reading_a_volume_reads_its_chapters(): void
    {
        $this->service->markVolumesRead($this->user, [$this->volumes[1]->id], ViewingSource::Manual());

        $this->assertSame([1, 2, 3, 4], $this->readChapterNumbers());
        $this->assertSame(1, UserReadVolume::count());
        $this->assertSame(1, UserReadChapter::distinct()->count('batch_id'));
        $this->assertSame(UserReadVolume::sole()->batch_id, UserReadChapter::first()->batch_id);
        $this->assertSame(4, $this->entry()->chapters_read);
        $this->assertSame(1, $this->entry()->volumes_read);
    }

    /**
     * Unreading a chapter leaves the others read, and its volume isn't read anymore.
     *
     * @return void
     */
    #[Test]
    public function unreading_a_chapter_leaves_the_others_and_unreads_its_volume(): void
    {
        $this->service->markVolumesRead($this->user, [$this->volumes[1]->id], ViewingSource::Manual());

        $this->service->markChaptersUnread($this->user, $this->chapterIDs(2));

        $this->assertSame([1, 3, 4], $this->readChapterNumbers());
        $this->assertSame(0, UserReadVolume::count());
        $this->assertSame(3, $this->entry()->chapters_read);
        $this->assertNull($this->entry()->volumes_read);
        $this->assertSame(UserLibraryStatus::InProgress, (int) $this->entry()->status);
    }

    /**
     * Unreading a volume unreads its chapters and no others.
     *
     * @return void
     */
    #[Test]
    public function unreading_a_volume_unreads_its_chapters(): void
    {
        $this->service->markVolumesRead($this->user, [$this->volumes[1]->id, $this->volumes[2]->id], ViewingSource::Manual());

        $this->service->markVolumesUnread($this->user, [$this->volumes[1]->id]);

        $this->assertSame([5, 6, 7, 8], $this->readChapterNumbers());
        $this->assertSame([$this->volumes[2]->id], UserReadVolume::pluck('volume_id')->all());
    }

    /**
     * A chapter read again a moment after it was unread gets its old read back.
     *
     * @return void
     */
    #[Test]
    public function reading_again_right_after_unreading_restores_the_read(): void
    {
        $this->service->markChaptersRead($this->user, $this->chapterIDs(3), ViewingSource::Manual(), now()->subDays(10));
        $this->service->markChaptersUnread($this->user, $this->chapterIDs(3));

        $this->service->markChaptersRead($this->user, $this->chapterIDs(3), ViewingSource::Manual());

        $this->assertTrue(UserReadChapter::sole()->completed_at->lt(now()->subDays(9)));
    }

    /**
     * Reading every chapter of a finished manga completes it.
     *
     * @return void
     */
    #[Test]
    public function reading_everything_of_a_finished_manga_completes_it(): void
    {
        $this->service->markChaptersRead($this->user, $this->chapterIDs(...range(1, 11)), ViewingSource::Manual());
        $this->assertSame(UserLibraryStatus::InProgress, (int) $this->entry()->status);

        $this->service->markChaptersRead($this->user, $this->chapterIDs(12), ViewingSource::Manual());

        $this->assertSame(UserLibraryStatus::Completed, (int) $this->entry()->status);
        $this->assertSame(3, $this->entry()->volumes_read);
    }

    /**
     * Reading the last chapter alone doesn't complete a manga with chapters left unread.
     *
     * @return void
     */
    #[Test]
    public function reading_the_last_chapter_alone_does_not_complete(): void
    {
        $this->service->markChaptersRead($this->user, $this->chapterIDs(12), ViewingSource::Manual());

        $this->assertSame(UserLibraryStatus::InProgress, (int) $this->entry()->status);
    }

    /**
     * A manga still publishing never completes on its own.
     *
     * @return void
     */
    #[Test]
    public function a_manga_still_publishing_does_not_complete(): void
    {
        $this->catalogManga->update(['status_id' => \App\Enums\Status::MangaCurrentlyPublishing]);

        $this->service->markVolumesRead($this->user, $this->volumes->pluck('id'), ViewingSource::Manual());

        $this->assertSame(UserLibraryStatus::InProgress, (int) $this->entry()->status);
    }

    /**
     * Finishing a reread counts it and completes the manga again.
     *
     * @return void
     */
    #[Test]
    public function finishing_a_reread_counts_it(): void
    {
        $this->service->markVolumesRead($this->user, $this->volumes->pluck('id'), ViewingSource::Manual());
        UserLibrary::withoutSyncingToSearch(fn () => $this->entry()->forceFill(['is_rewatching' => true, 'status' => UserLibraryStatus::InProgress])->save());

        $this->service->addChapterReadings($this->user, $this->chapters[1], ViewingSource::Manual(), ViewingDatePrecision::Exact());
        $this->assertSame(0, (int) $this->entry()->rewatch_count);

        $this->service->addChapterReadings($this->user, $this->chapters[12], ViewingSource::Manual(), ViewingDatePrecision::Exact());

        $this->assertSame(1, (int) $this->entry()->rewatch_count);
        $this->assertFalse((bool) $this->entry()->is_rewatching);
        $this->assertSame(UserLibraryStatus::Completed, (int) $this->entry()->status);
        $this->assertSame(2, UserReadChapter::where('chapter_id', '=', $this->chapters[12]->id)->count());
        $this->assertSame(12, $this->entry()->chapters_read);
    }

    /**
     * Reading a manga planned or dropped resumes it.
     *
     * @return void
     */
    #[Test]
    public function reading_resumes_a_planned_manga(): void
    {
        UserLibrary::withoutSyncingToSearch(fn () => UserLibrary::create([
            'user_id' => $this->user->id,
            'trackable_type' => Manga::class,
            'trackable_id' => $this->catalogManga->id,
            'status' => UserLibraryStatus::Planning,
        ]));

        $this->service->markChaptersRead($this->user, $this->chapterIDs(1), ViewingSource::Manual());

        $this->assertSame(UserLibraryStatus::InProgress, (int) $this->entry()->status);
    }

    /**
     * A removed manga comes back to the library when a chapter is read.
     *
     * @return void
     */
    #[Test]
    public function reading_brings_a_removed_manga_back(): void
    {
        $this->service->markChaptersRead($this->user, $this->chapterIDs(1), ViewingSource::Manual());
        $this->entry()->delete();

        $this->service->markChaptersRead($this->user, $this->chapterIDs(2), ViewingSource::Manual());

        $this->assertFalse($this->entry()->trashed());
        $this->assertSame(UserLibraryStatus::InProgress, (int) $this->entry()->status);
    }

    /**
     * An import's reads leave the library status alone.
     *
     * @return void
     */
    #[Test]
    public function an_import_leaves_the_status_alone(): void
    {
        UserLibrary::withoutSyncingToSearch(fn () => UserLibrary::create([
            'user_id' => $this->user->id,
            'trackable_type' => Manga::class,
            'trackable_id' => $this->catalogManga->id,
            'status' => UserLibraryStatus::Dropped,
        ]));

        $this->service->markVolumesRead($this->user, $this->volumes->pluck('id'), ViewingSource::Import(), now(), false);

        $this->assertSame(UserLibraryStatus::Dropped, (int) $this->entry()->status);
        $this->assertSame(12, $this->entry()->chapters_read);
    }

    /**
     * A page keeps the chapter being read, and the last page finishes it.
     *
     * @return void
     */
    #[Test]
    public function pages_keep_a_chapter_being_read_until_the_last_one(): void
    {
        $this->service->setChapterPage($this->user, $this->chapters[1], 5, ViewingSource::Manual());

        $read = UserReadChapter::sole();
        $this->assertNull($read->completed_at);
        $this->assertSame(5, $read->position);
        $this->assertSame(25, $read->progress);
        $this->assertTrue($read->state->is(ReadState::Reading));
        $this->assertNull($this->entry()->chapters_read);
        $this->assertSame(UserLibraryStatus::InProgress, (int) $this->entry()->status);

        $this->service->setChapterPage($this->user, $this->chapters[1], 12, ViewingSource::Manual());
        $this->assertSame(12, UserReadChapter::sole()->position);

        $this->service->setChapterPage($this->user, $this->chapters[1], 20, ViewingSource::Manual());

        $read = UserReadChapter::sole();
        $this->assertNotNull($read->completed_at);
        $this->assertSame(100, $read->progress);
        $this->assertSame(1, $this->entry()->chapters_read);
    }

    /**
     * Page 0 clears the read that's going on.
     *
     * @return void
     */
    #[Test]
    public function page_zero_clears_the_read_going_on(): void
    {
        $this->service->setChapterPage($this->user, $this->chapters[1], 5, ViewingSource::Manual());

        $this->service->setChapterPage($this->user, $this->chapters[1], 0, ViewingSource::Manual());

        $this->assertSame(0, UserReadChapter::count());
    }

    /**
     * Reading a volume's last page reads the volume and its chapters.
     *
     * @return void
     */
    #[Test]
    public function the_last_page_of_a_volume_reads_it(): void
    {
        $this->service->setVolumePage($this->user, $this->volumes[1], 90, ViewingSource::Manual());
        $this->assertSame(50, UserReadVolume::sole()->progress);

        $this->service->setVolumePage($this->user, $this->volumes[1], 180, ViewingSource::Manual());

        $this->assertNotNull(UserReadVolume::sole()->completed_at);
        $this->assertSame([1, 2, 3, 4], $this->readChapterNumbers());
    }

    /**
     * A manga with only volumes in the catalog completes when every volume is read.
     *
     * @return void
     */
    #[Test]
    public function a_manga_with_only_volumes_completes_by_volume(): void
    {
        Chapter::query()->delete();

        $this->service->markVolumesRead($this->user, $this->volumes->pluck('id'), ViewingSource::Manual());

        $this->assertSame(UserLibraryStatus::Completed, (int) $this->entry()->status);
        $this->assertSame(3, $this->entry()->volumes_read);
        $this->assertNull($this->entry()->chapters_read);
    }

    /**
     * Deleted chapters don't count.
     *
     * @return void
     */
    #[Test]
    public function deleted_chapters_do_not_count(): void
    {
        $this->service->markChaptersRead($this->user, $this->chapterIDs(1, 2), ViewingSource::Manual());
        $this->chapters[2]->delete();

        $this->service->refreshSummary($this->user, $this->catalogManga);

        $this->assertSame(1, $this->entry()->chapters_read);
    }

    /**
     * The chapters through one are the ones up to it in reading order.
     *
     * @return void
     */
    #[Test]
    public function the_chapters_through_one_come_in_reading_order(): void
    {
        $this->assertEquals($this->chapterIDs(1, 2, 3, 4, 5)->all(), $this->service->chapterIDsThrough($this->chapters[5])->all());
    }

    /**
     * Each write bumps the reader's state version once, so the apps sync.
     *
     * @return void
     */
    #[Test]
    public function each_write_bumps_the_state_version_once(): void
    {
        $version = (int) $this->user->fresh()->state_version;

        $this->service->markVolumesRead($this->user, [$this->volumes[1]->id], ViewingSource::Manual());

        $this->assertSame($version + 1, (int) $this->user->fresh()->state_version);
    }

    /**
     * Removing a chapter's only read unreads its volume.
     *
     * @return void
     */
    #[Test]
    public function removing_the_only_read_of_a_chapter_unreads_its_volume(): void
    {
        $this->service->markVolumesRead($this->user, [$this->volumes[1]->id], ViewingSource::Manual());

        $this->service->removeReading($this->user, UserReadChapter::where('chapter_id', '=', $this->chapters[1]->id)->sole());

        $this->assertSame(0, UserReadVolume::count());
        $this->assertSame(3, $this->entry()->chapters_read);
    }

    /**
     * Changing a read's date moves the last read time with it.
     *
     * @return void
     */
    #[Test]
    public function changing_a_reads_date_moves_the_last_read_time(): void
    {
        $this->service->markChaptersRead($this->user, $this->chapterIDs(1), ViewingSource::Manual());

        $this->service->updateReading($this->user, UserReadChapter::sole(), ViewingDatePrecision::Day(), now()->subYear());

        $this->assertTrue($this->entry()->last_read_at->lt(now()->subMonths(11)));
        $this->assertTrue(UserReadChapter::sole()->date_precision->is(ViewingDatePrecision::Day));
    }

    /**
     * A volume read that's going on doesn't count the volume as read.
     *
     * @return void
     */
    #[Test]
    public function volume_pages_do_not_read_the_volume(): void
    {
        $this->service->setVolumePage($this->user, $this->volumes[2], 10, ViewingSource::Manual());

        $this->assertNull($this->entry()->volumes_read);
        $this->assertSame(10, UserReadVolume::sole()->position);
    }
}
