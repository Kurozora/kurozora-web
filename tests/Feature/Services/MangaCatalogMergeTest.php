<?php

namespace Tests\Feature\Services;

use App\Enums\TitleType;
use App\Enums\UserLibraryStatus;
use App\Enums\ViewingSource;
use App\Livewire\Edit\EntryDeletion;
use App\Livewire\Edit\EntryMerging;
use App\Enums\UserRole;
use App\Models\Chapter;
use App\Models\Manga;
use App\Models\TitleMerge;
use App\Models\User;
use App\Models\UserLibrary;
use App\Models\UserReadChapter;
use App\Models\Volume;
use App\Services\ContributionService;
use App\Services\MangaReadingService;
use App\Services\TitleMergeService;
use App\Support\EntryPresentation;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\ProvidesTestManga;

class MangaCatalogMergeTest extends TestCase
{
    use DatabaseMigrations, ProvidesTestManga;

    /**
     * The owner, whose merges and deletes apply at once.
     *
     * @var User
     */
    protected User $owner;

    /**
     * Prepare the manga and the owner.
     *
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->manga->update(['media_type_id' => TitleType::MangaManga, 'tv_rating_id' => 2, 'is_nsfw' => false]);
        $this->owner = User::factory()->create([
            'role_flags' => UserRole::Admin | UserRole::SuperAdmin,
            'two_factor_secret' => encrypt('secret'),
            'two_factor_confirmed_at' => now(),
        ]);
    }

    /**
     * Merging a volume moves its chapters to the volume that stays, and undoing puts them back.
     *
     * @return void
     */
    #[Test]
    public function merging_a_volume_moves_its_chapters(): void
    {
        $keeper = Volume::factory()->for($this->manga)->create(['number' => 1])->fresh();
        $duplicate = Volume::factory()->for($this->manga)->create(['number' => 2])->fresh();
        $chapter = Chapter::factory()->for($this->manga)->for($duplicate)->create(['number' => 1]);
        $service = app(TitleMergeService::class);

        $plan = $service->plan($duplicate, $keeper);
        $this->assertSame([], $plan['blockers']);
        $this->assertContains('1 chapter moves to the volume that stays.', TitleMergeService::planLines($plan, 'volume'));

        $merge = $service->scheduleMerge($duplicate, $keeper, $this->owner, 'Same volume.');

        $this->assertTrue($duplicate->fresh()->trashed());
        $this->assertSame($keeper->id, $chapter->fresh()->volume_id);

        $service->undoMerge(TitleMerge::findOrFail($merge->id), $this->owner, 'Not the same.');

        $this->assertFalse($duplicate->fresh()->trashed());
        $this->assertSame($duplicate->id, $chapter->fresh()->volume_id);
    }

    /**
     * Only volumes and chapters of the same manga can be merged.
     *
     * @return void
     */
    #[Test]
    public function only_entries_of_the_same_manga_merge(): void
    {
        $otherManga = Manga::factory()->create(['tv_rating_id' => 2]);
        $service = app(TitleMergeService::class);

        $plan = $service->plan(Volume::factory()->for($this->manga)->create()->fresh(), Volume::factory()->for($otherManga)->create()->fresh());
        $this->assertSame([__('Only volumes of the same manga can be merged.')], $plan['blockers']);

        $plan = $service->plan(Chapter::factory()->for($this->manga)->create()->fresh(), Chapter::factory()->for($otherManga)->create()->fresh());
        $this->assertSame([__('Only chapters of the same manga can be merged.')], $plan['blockers']);
    }

    /**
     * Deleting a volume leaves its chapters loose, and restoring it brings them back into it.
     *
     * @return void
     */
    #[Test]
    public function deleting_and_restoring_a_volume(): void
    {
        $volume = Volume::factory()->for($this->manga)->create(['number' => 1])->fresh();
        $chapter = Chapter::factory()->for($this->manga)->for($volume)->create(['number' => 1]);
        $service = app(ContributionService::class);

        $this->assertTrue(EntryPresentation::isRemovable($volume));
        $this->assertSame('volume', EntryPresentation::kind($volume));

        $service->scheduleDelete($volume, $this->owner, 'Wrong volume.');

        $this->assertTrue($volume->fresh()->trashed());
        $this->assertSame([$chapter->id], Chapter::withoutGlobalScopes()->withoutLiveVolume()->pluck('id')->all());

        $service->restoreEntity(Volume::withoutGlobalScopes()->find($volume->id), $this->owner, 'It was right.');

        $this->assertFalse($volume->fresh()->trashed());
        $this->assertSame([], Chapter::withoutGlobalScopes()->withoutLiveVolume()->pluck('id')->all());
    }

    /**
     * A merged manga's catalog moves to the one that stays when that one has none.
     *
     * @return void
     */
    #[Test]
    public function a_merged_mangas_catalog_moves_to_a_manga_without_one(): void
    {
        $keeper = Manga::factory()->create(['tv_rating_id' => 2])->fresh();
        $volume = Volume::factory()->for($this->manga)->create(['number' => 1]);
        $chapter = Chapter::factory()->for($this->manga)->for($volume)->create(['number' => 1]);
        $service = app(TitleMergeService::class);

        $plan = $service->plan($this->manga->fresh(), $keeper);
        $this->assertSame(['volumes' => 1, 'chapters' => 1], array_intersect_key($plan['counts'], ['volumes' => 0, 'chapters' => 0]));

        $service->scheduleMerge($this->manga->fresh(), $keeper, $this->owner, 'Same manga.');

        $this->assertSame($keeper->id, $volume->fresh()->manga_id);
        $this->assertSame($keeper->id, $chapter->fresh()->manga_id);
        $this->assertFalse($volume->fresh()->trashed());
        $this->assertFalse($chapter->fresh()->trashed());
    }

    /**
     * A manga that stays keeps its own catalog, and the duplicate's goes with the duplicate.
     *
     * @return void
     */
    #[Test]
    public function a_manga_that_stays_keeps_its_own_catalog(): void
    {
        $keeper = Manga::factory()->create(['tv_rating_id' => 2])->fresh();
        $keeperChapter = Chapter::factory()->for($keeper)->create(['number' => 1]);
        $duplicateChapter = Chapter::factory()->for($this->manga)->create(['number' => 1]);
        $service = app(TitleMergeService::class);

        $plan = $service->plan($this->manga->fresh(), $keeper);
        $this->assertSame(1, $plan['counts']['deletedChapters']);

        $service->scheduleMerge($this->manga->fresh(), $keeper, $this->owner, 'Same manga.');

        $this->assertSame($keeper->id, $keeperChapter->fresh()->manga_id);
        $this->assertTrue($duplicateChapter->fresh()->trashed());
    }

    /**
     * Picking the volume that stays searches the manga's other volumes.
     *
     * @return void
     */
    #[Test]
    public function the_picker_searches_the_mangas_volumes(): void
    {
        $volume = Volume::factory()->for($this->manga)->create(['number' => 1, 'title' => 'Romance Dawn'])->fresh();
        $sibling = Volume::factory()->for($this->manga)->create(['number' => 2, 'title' => 'Buggy the Clown']);
        Volume::factory()->for(Manga::factory()->create(['tv_rating_id' => 2]))->create(['number' => 2]);

        $this->assertSame([$sibling->id], array_keys(EntryPresentation::entryMatches($volume, '2', 10)));
        $this->assertSame([$sibling->id], array_keys(EntryPresentation::entryMatches($volume, 'buggy', 10)));
    }

    /**
     * The delete and merge dialogs word volumes and chapters.
     *
     * @return void
     */
    #[Test]
    public function the_dialogs_word_volumes_and_chapters(): void
    {
        $this->actingAs($this->owner);
        $volume = Volume::factory()->for($this->manga)->create(['number' => 1])->fresh();
        $sibling = Volume::factory()->for($this->manga)->create(['number' => 2]);
        $chapter = Chapter::factory()->for($this->manga)->create(['number' => 1])->fresh();

        Livewire::test(EntryDeletion::class, ['entry' => $volume])
            ->call('startDelete')
            ->assertSee(__('Search for the volume it duplicates'));
        Livewire::test(EntryMerging::class, ['entry' => $volume])
            ->call('startMerge')
            ->assertSee(__('Volume That Stays'))
            ->call('pickKeeper', $sibling->id)
            ->assertSee(__('No chapters move.'));
        Livewire::test(EntryDeletion::class, ['entry' => $chapter])
            ->call('startDelete')
            ->assertSee(__('Search for the chapter it duplicates'));
        Livewire::test(EntryMerging::class, ['entry' => $chapter])
            ->call('startMerge')
            ->assertSee(__('Chapter That Stays'));
    }

    /**
     * Merging two manga moves the duplicate's reads with its chapters, recounts them, and undoing puts them back.
     *
     * @return void
     */
    #[Test]
    public function merging_two_manga_moves_the_reads_and_reverses(): void
    {
        $keeper = Manga::factory()->create(['tv_rating_id' => 2]);
        $reader = User::factory()->create();
        $chapters = collect([1, 2])->map(fn (int $number) => Chapter::factory()->for($this->manga)->create(['number' => $number]));

        $reader->track($keeper, UserLibraryStatus::InProgress());
        app(MangaReadingService::class)->markChaptersRead($reader, $chapters->pluck('id'), ViewingSource::Manual());
        $service = app(TitleMergeService::class);
        $merge = $service->scheduleMerge($this->manga->fresh(), $keeper, $this->owner, 'Same manga.');

        // Either entry may be the one kept, so look at whichever tracks the keeper now.
        $this->assertSame(2, UserLibrary::where('user_id', $reader->id)->where('trackable_id', $keeper->id)->sole()->chapters_read);
        $this->assertSame(2, UserReadChapter::where('user_id', $reader->id)->count());
        $this->assertSame([$keeper->id], Chapter::whereIn('id', $chapters->pluck('id'))->pluck('manga_id')->unique()->values()->all());

        $service->undoMerge($merge->fresh(), $this->owner, 'Undo.');

        $this->assertSame([$this->manga->id], Chapter::whereIn('id', $chapters->pluck('id'))->pluck('manga_id')->unique()->values()->all());
        $this->assertSame(2, UserLibrary::where('user_id', $reader->id)->where('trackable_id', $this->manga->id)->sole()->chapters_read);
        $this->assertSame(2, UserReadChapter::where('user_id', $reader->id)->count());
    }

    /**
     * Merging into a manga with its own catalog moves the reads to the chapters with the same numbers.
     *
     * @return void
     */
    #[Test]
    public function merging_into_a_catalog_moves_reads_by_number(): void
    {
        $keeper = Manga::factory()->create(['tv_rating_id' => 2]);
        $reader = User::factory()->create();
        $duplicateChapter = Chapter::factory()->for($this->manga)->create(['number' => 7]);
        $keeperChapter = Chapter::factory()->for($keeper)->create(['number' => 7]);

        app(MangaReadingService::class)->markChaptersRead($reader, [$duplicateChapter->id], ViewingSource::Manual());

        app(TitleMergeService::class)->scheduleMerge($this->manga->fresh(), $keeper, $this->owner, 'Same manga.');

        $this->assertSame([$keeperChapter->id], UserReadChapter::pluck('chapter_id')->all());
        $this->assertSame(1, UserLibrary::where('user_id', $reader->id)->where('trackable_id', $keeper->id)->sole()->chapters_read);
    }

    /**
     * Plan lines omit zero volume or chapter counts.
     *
     * @return void
     */
    #[Test]
    public function plan_lines_omit_zero_catalog_counts(): void
    {
        $lines = TitleMergeService::planLines(['counts' => ['volumes' => 0, 'chapters' => 5]], 'manga');

        $this->assertContains('5 chapters move, since the title that stays has none.', $lines);
        $this->assertNotContains('0 volumes and 5 chapters move, since the title that stays has none.', $lines);
    }
}
