<?php

namespace Tests\Feature\Livewire;

use App\Enums\UserLibraryStatus;
use App\Livewire\UserActions;
use App\Models\UserLibrary;
use App\Models\UserReadChapter;
use App\Models\UserReadVolume;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\ProvidesTestMangaCatalog;
use Tests\Traits\ProvidesTestUser;

class MangaReadingActionsTest extends TestCase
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
     * Marking a chapter on the website reads only that chapter.
     *
     * @return void
     */
    #[Test]
    public function marking_a_chapter_reads_only_that_chapter(): void
    {
        Livewire::test(UserActions::class)
            ->dispatch('manga-chapter-read', id: $this->chapters[6]->id, read: true)
            ->assertDispatched('manga-reading-updated', id: $this->catalogManga->id, label: 'Ch 1 / 12', status: UserLibraryStatus::InProgress)
            ->assertDispatched('library-updated')
            ->assertDispatched('present-notice', kind: 'library-added');

        $this->assertSame([$this->chapters[6]->id], UserReadChapter::pluck('chapter_id')->all());
    }

    /**
     * Unmarking a chapter on the website leaves the chapters after it read.
     *
     * @return void
     */
    #[Test]
    public function unmarking_a_chapter_leaves_the_rest(): void
    {
        Livewire::test(UserActions::class)
            ->dispatch('manga-chapters-read-through', id: $this->chapters[8]->id, read: true)
            ->dispatch('manga-chapter-read', id: $this->chapters[3]->id, read: false)
            ->assertDispatched('manga-reading-updated', id: $this->catalogManga->id, label: 'Ch 7 / 12');

        $this->assertFalse(UserReadChapter::where('chapter_id', '=', $this->chapters[3]->id)->exists());
        $this->assertTrue(UserReadChapter::where('chapter_id', '=', $this->chapters[8]->id)->exists());
        $this->assertSame([$this->volumes[2]->id], UserReadVolume::pluck('volume_id')->all());
    }

    /**
     * Marking through a chapter reads every chapter up to it, and unmarking through it unreads them.
     *
     * @return void
     */
    #[Test]
    public function marking_through_a_chapter_reads_the_ones_before(): void
    {
        $component = Livewire::test(UserActions::class)
            ->dispatch('manga-chapters-read-through', id: $this->chapters[5]->id, read: true);

        $this->assertSame(5, UserReadChapter::count());
        $this->assertSame(1, UserReadVolume::count());

        $component->dispatch('manga-chapters-read-through', id: $this->chapters[5]->id, read: false);

        $this->assertSame(0, UserReadChapter::count());
        $this->assertSame(0, UserReadVolume::count());
    }

    /**
     * A volume toggles between read and unread, its chapters with it.
     *
     * @return void
     */
    #[Test]
    public function a_volume_toggles_with_its_chapters(): void
    {
        $component = Livewire::test(UserActions::class)
            ->dispatch('manga-volume-read', id: $this->volumes[2]->id)
            ->assertDispatched('manga-reading-updated', id: $this->catalogManga->id, label: 'Ch 4 / 12');

        $this->assertSame(4, UserReadChapter::count());

        $component->dispatch('manga-volume-read', id: $this->volumes[2]->id);

        $this->assertSame(0, UserReadChapter::count());
        $this->assertSame(0, UserReadVolume::count());
    }

    /**
     * The page the reader is on is kept, and can't go past the last one.
     *
     * @return void
     */
    #[Test]
    public function the_page_is_kept_and_the_last_one_finishes_the_chapter(): void
    {
        $component = Livewire::test(UserActions::class)
            ->dispatch('manga-chapter-page', id: $this->chapters[1]->id, page: 7);

        $this->assertSame(7, UserReadChapter::sole()->position);
        $this->assertNull(UserReadChapter::sole()->completed_at);

        $component->dispatch('manga-chapter-page', id: $this->chapters[1]->id, page: 99);

        $this->assertNotNull(UserReadChapter::sole()->completed_at);
    }

    /**
     * Reading a chapter again adds a read.
     *
     * @return void
     */
    #[Test]
    public function reading_a_chapter_again_adds_a_read(): void
    {
        Livewire::test(UserActions::class)
            ->dispatch('manga-chapter-read', id: $this->chapters[1]->id, read: true)
            ->dispatch('manga-chapter-read-again', id: $this->chapters[1]->id);

        $this->assertSame(2, UserReadChapter::completed()->count());
        $this->assertSame(1, UserLibrary::sole()->chapters_read);
    }

    /**
     * Guests can't mark anything.
     *
     * @return void
     */
    #[Test]
    public function guests_cannot_mark_chapters(): void
    {
        auth()->logout();

        Livewire::test(UserActions::class)
            ->dispatch('manga-chapter-read', id: $this->chapters[1]->id, read: true)
            ->assertNotDispatched('manga-reading-updated');

        $this->assertSame(0, UserReadChapter::count());
    }
}
