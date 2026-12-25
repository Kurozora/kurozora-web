<?php

namespace Tests\Unit\Models;

use App\Enums\ChapterKind;
use App\Enums\VolumeKind;
use App\Models\Chapter;
use App\Models\Volume;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\ProvidesTestManga;

class MangaCatalogTest extends TestCase
{
    use DatabaseMigrations, ProvidesTestManga;

    /**
     * Pin the manga's rating so the rating scope shows its volumes.
     *
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->manga->update(['tv_rating_id' => 2, 'is_nsfw' => false]);
    }

    /**
     * New volumes and chapters line up after the manga's last ones.
     *
     * @return void
     */
    #[Test]
    public function new_entries_line_up_after_the_last_ones(): void
    {
        $first = Volume::factory()->for($this->manga)->create(['number' => 1]);
        $second = Volume::factory()->for($this->manga)->create(['number' => 2]);
        $chapter = Chapter::factory()->for($this->manga)->create(['number' => 1]);

        $this->assertSame(10, $first->sort_index);
        $this->assertSame(20, $second->sort_index);
        $this->assertSame(10, $chapter->sort_index);
        $this->assertSame([$first->id, $second->id], $this->manga->volumes()->pluck('id')->all());
    }

    /**
     * Volumes and chapters take the manga's rating.
     *
     * @return void
     */
    #[Test]
    public function entries_take_the_mangas_rating(): void
    {
        $volume = Volume::factory()->for($this->manga)->create();
        $chapter = Chapter::factory()->for($this->manga)->create();

        $this->assertSame(2, (int) $volume->tv_rating_id);
        $this->assertFalse($volume->is_nsfw);
        $this->assertSame(2, (int) $chapter->tv_rating_id);
    }

    /**
     * Labels read the number, or the kind when there's none.
     *
     * @return void
     */
    #[Test]
    public function labels_read_the_number_or_the_kind(): void
    {
        $volume = new Volume(['number' => 3, 'kind' => VolumeKind::Regular]);
        $special = new Volume(['display_number' => 'SP', 'kind' => VolumeKind::Special]);
        $chapter = new Chapter(['number' => '10.50', 'kind' => ChapterKind::Regular]);
        $whole = new Chapter(['number' => '7.00', 'kind' => ChapterKind::Regular]);
        $extra = new Chapter(['kind' => ChapterKind::Extra]);

        $this->assertSame('Volume 3', $volume->label);
        $this->assertSame('Special Volume SP', $special->label);
        $this->assertSame('Chapter 10.5', $chapter->label);
        $this->assertSame('Chapter 7', $whole->label);
        $this->assertSame('Extra', $extra->label);
        $this->assertSame('Extra', $extra->display_title);
    }

    /**
     * Deleting a volume keeps its chapters, as chapters not yet in a volume, and restoring it brings them back.
     *
     * @return void
     */
    #[Test]
    public function deleting_a_volume_keeps_its_chapters(): void
    {
        $volume = Volume::factory()->for($this->manga)->create();
        $chapter = Chapter::factory()->for($this->manga)->create(['volume_id' => $volume->id]);
        $looseChapters = fn () => Chapter::withoutGlobalScopes()->withoutLiveVolume()->pluck('id')->all();

        $this->assertSame([], $looseChapters());

        $volume->delete();

        $this->assertFalse($chapter->refresh()->trashed());
        $this->assertSame([$chapter->id], $looseChapters());

        $volume->restore();

        $this->assertSame([], $looseChapters());
        $this->assertSame($volume->id, $chapter->refresh()->volume_id);
    }

    /**
     * Deleting the manga deletes its volumes and chapters, and restoring brings them back.
     *
     * @return void
     */
    #[Test]
    public function deleting_the_manga_cascades_and_restores(): void
    {
        $volume = Volume::factory()->for($this->manga)->create();
        $chapter = Chapter::factory()->for($this->manga)->create(['volume_id' => $volume->id]);

        $this->manga->delete();

        $this->assertTrue(Volume::withoutGlobalScopes()->withTrashed()->find($volume->id)->trashed());
        $this->assertTrue(Chapter::withoutGlobalScopes()->withTrashed()->find($chapter->id)->trashed());

        $this->manga->restore();

        $this->assertFalse(Volume::withoutGlobalScopes()->find($volume->id)->trashed());
        $this->assertSame($volume->id, Chapter::withoutGlobalScopes()->find($chapter->id)->volume_id);
    }
}
