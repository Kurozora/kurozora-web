<?php

namespace Tests\Unit\Models;

use App\Enums\TitleType;
use App\Enums\UserLibraryProgressUnit;
use App\Enums\UserLibraryStatus;
use App\Models\Anime;
use App\Models\Manga;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\ProvidesTestManga;
use Tests\Traits\ProvidesTestUser;

class UserLibraryProgressUnitTest extends TestCase
{
    use DatabaseMigrations, ProvidesTestUser, ProvidesTestManga;

    /**
     * Manga are tracked by chapter by default.
     *
     * @return void
     */
    #[Test]
    public function manga_are_tracked_by_chapter_by_default(): void
    {
        $this->manga->update(['media_type_id' => TitleType::MangaManga]);

        $this->assertTrue($this->manga->defaultProgressUnit()->is(UserLibraryProgressUnit::Chapter));
    }

    /**
     * Novels are tracked by volume by default.
     *
     * @return void
     */
    #[Test]
    public function novels_are_tracked_by_volume_by_default(): void
    {
        foreach ([TitleType::MangaLightNovel, TitleType::MangaNovel] as $titleType) {
            $this->manga->update(['media_type_id' => $titleType]);

            $this->assertTrue($this->manga->defaultProgressUnit()->is(UserLibraryProgressUnit::Volume));
        }
    }

    /**
     * The entry follows the manga's default unit.
     *
     * @return void
     */
    #[Test]
    public function the_entry_follows_the_default_unit(): void
    {
        $this->manga->update(['media_type_id' => TitleType::MangaLightNovel]);
        $this->user->track($this->manga, UserLibraryStatus::InProgress());

        $library = $this->user->library()->where('trackable_type', Manga::class)->first();
        $this->assertTrue($library->effectiveProgressUnit()->is(UserLibraryProgressUnit::Volume));
    }

    /**
     * Anime entries have no progress unit.
     *
     * @return void
     */
    #[Test]
    public function anime_entries_have_no_progress_unit(): void
    {
        $anime = Anime::factory()->create();
        $this->user->track($anime, UserLibraryStatus::InProgress());

        $library = $this->user->library()->where('trackable_type', Anime::class)->first();
        $this->assertNull($library->effectiveProgressUnit());
    }

    /**
     * The progress label uses the entry's unit and the manga's counts.
     *
     * @return void
     */
    #[Test]
    public function the_progress_label_uses_the_unit_and_counts(): void
    {
        $this->manga->update(['media_type_id' => TitleType::MangaManga, 'chapter_count' => 100, 'volume_count' => 0]);
        $this->user->track($this->manga, UserLibraryStatus::InProgress());
        $userLibrary = $this->user->library()->sole();

        $this->assertNull($userLibrary->progressLabel());

        $userLibrary->update(['chapters_read' => 12, 'volumes_read' => 2]);
        $this->assertSame('Ch 12 / 100', $userLibrary->refresh()->progressLabel());

        $this->manga->update(['media_type_id' => TitleType::MangaLightNovel, 'volume_count' => 5]);
        $this->assertSame('Vol 2 / 5', $userLibrary->refresh()->progressLabel());

        $userLibrary->update(['volumes_read' => null]);
        $this->assertSame('Ch 12 / 100', $userLibrary->refresh()->progressLabel());
    }
}
