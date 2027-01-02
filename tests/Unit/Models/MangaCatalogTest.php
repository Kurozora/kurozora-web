<?php

namespace Tests\Unit\Models;

use App\Enums\ChapterKind;
use App\Enums\VolumeKind;
use App\Models\Chapter;
use App\Models\Manga;
use App\Models\MangaEdition;
use App\Models\Volume;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\ProvidesTestManga;

class MangaCatalogTest extends TestCase
{
    use DatabaseMigrations, ProvidesTestManga;

    /**
     * New volumes and chapters line up after the last ones.
     *
     * @return void
     */
    #[Test]
    public function new_entries_line_up_after_the_last_ones(): void
    {
        $first = Volume::factory()->for($this->manga)->create(['number' => 1]);
        $second = Volume::factory()->for($this->manga)->create(['number' => 2]);
        $chapter = Chapter::factory()->for($this->manga)->create(['number' => 1]);

        $this->assertSame(1, $first->number_total);
        $this->assertSame(2, $second->number_total);
        $this->assertSame(1, $chapter->number_total);
        $this->assertSame([$first->id, $second->id], $this->manga->volumes()->pluck('id')->all());
    }

    /**
     * An entry created at a taken position moves the later ones on.
     *
     * @return void
     */
    #[Test]
    public function a_taken_position_moves_the_later_entries_on(): void
    {
        $first = Chapter::factory()->for($this->manga)->create(['number' => 1]);
        $last = Chapter::factory()->for($this->manga)->create(['number' => 3]);
        $between = Chapter::factory()->for($this->manga)->create(['number' => 2, 'number_total' => 2]);

        $this->assertSame([$first->id, $between->id, $last->id], $this->manga->chapters()->pluck('id')->all());
        $this->assertSame(3, $last->fresh()->number_total);
    }

    /**
     * Volumes join the longest edition and its volume count follows.
     *
     * @return void
     */
    #[Test]
    public function volumes_join_the_longest_edition(): void
    {
        $first = Volume::factory()->for($this->manga)->create(['number' => 1]);
        $second = Volume::factory()->for($this->manga)->create(['number' => 2]);
        $shortEdition = MangaEdition::create(['manga_id' => $this->manga->id]);
        $other = Volume::factory()->create(['manga_id' => $this->manga->id, 'manga_edition_id' => $shortEdition->id, 'number' => 1]);

        $this->assertSame($first->manga_edition_id, $second->manga_edition_id);
        $this->assertSame(2, (int) $first->edition()->sole()->volume_count);
        $this->assertSame(1, $other->number_total);
        $this->assertSame([$first->id, $second->id], $this->manga->volumes()->pluck('id')->all());
        $this->assertSame([$first->id, $second->id], Manga::withoutGlobalScopes()->with('volumes')->find($this->manga->id)->volumes->pluck('id')->all());
        $this->assertSame([$first->id, $second->id], Volume::ofLongestEdition($this->manga->id)->orderBy('number_total')->pluck('id')->all());

        $second->delete();

        $this->assertSame(1, (int) $first->edition()->sole()->volume_count);
    }

    /**
     * Names read the number, or the kind when there's none.
     *
     * @return void
     */
    #[Test]
    public function names_read_the_number_or_the_kind(): void
    {
        $volume = new Volume(['number' => 3, 'kind' => VolumeKind::Regular]);
        $special = new Volume(['label' => 'SP', 'kind' => VolumeKind::Special]);
        $chapter = new Chapter(['number' => 7, 'kind' => ChapterKind::Regular]);
        $extra = new Chapter(['kind' => ChapterKind::Extra]);

        $this->assertSame('Volume 3', $volume->name);
        $this->assertSame('Special Volume SP', $special->name);
        $this->assertSame('Chapter 7', $chapter->name);
        $this->assertSame('Extra', $extra->name);
        $this->assertSame('Extra', $extra->display_title);
    }

    /**
     * A deleted volume's chapters have no volume until it's restored.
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
     * Deleting the manga deletes its catalog, and restoring brings it back.
     *
     * @return void
     */
    #[Test]
    public function deleting_the_manga_cascades_and_restores(): void
    {
        $volume = Volume::factory()->for($this->manga)->create();
        $chapter = Chapter::factory()->for($this->manga)->create(['volume_id' => $volume->id]);

        $this->manga->delete();

        $this->assertTrue(MangaEdition::withoutGlobalScopes()->find($volume->manga_edition_id)->trashed());
        $this->assertTrue(Volume::withoutGlobalScopes()->find($volume->id)->trashed());
        $this->assertTrue(Chapter::withoutGlobalScopes()->find($chapter->id)->trashed());

        $this->manga->restore();

        $this->assertFalse(MangaEdition::withoutGlobalScopes()->find($volume->manga_edition_id)->trashed());
        $this->assertFalse(Volume::withoutGlobalScopes()->find($volume->id)->trashed());
        $this->assertSame($volume->id, Chapter::withoutGlobalScopes()->find($chapter->id)->volume_id);
    }
}
