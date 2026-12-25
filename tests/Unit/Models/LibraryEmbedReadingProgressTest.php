<?php

namespace Tests\Unit\Models;

use App\Enums\TitleType;
use App\Enums\UserLibraryKind;
use App\Enums\UserLibraryStatus;
use App\Http\Resources\LibraryEmbedListResource;
use App\Models\LibraryEmbed;
use App\Models\UserLibrary;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\ProvidesTestManga;
use Tests\Traits\ProvidesTestUser;

class LibraryEmbedReadingProgressTest extends TestCase
{
    use DatabaseMigrations, ProvidesTestUser, ProvidesTestManga;

    /**
     * Put a manga the user is reading in their library.
     *
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->manga->update(['media_type_id' => TitleType::MangaManga, 'chapter_count' => 100, 'volume_count' => 10, 'tv_rating_id' => 2]);
        $this->user->track($this->manga, UserLibraryStatus::InProgress());
        UserLibrary::query()->update(['chapters_read' => 42, 'volumes_read' => 5]);
    }

    /**
     * Manga embeds show how far the user read.
     *
     * @return void
     */
    #[Test]
    public function manga_embeds_show_how_far_the_user_read(): void
    {
        $libraryEmbed = $this->embed(true);
        $title = $libraryEmbed->titles()->sole();

        $this->assertStringContainsString('Ch 42 / 100', $libraryEmbed->information($title, null));

        $progress = (new LibraryEmbedListResource($libraryEmbed))->resolve()['titles'][0]['progress'];
        $this->assertSame(42, $progress['chaptersRead']);
        $this->assertSame(5, $progress['volumesRead']);
        $this->assertSame(100, $progress['totalChapters']);
    }

    /**
     * Manga embeds hide progress unless asked to show it.
     *
     * @return void
     */
    #[Test]
    public function manga_embeds_hide_progress_unless_asked(): void
    {
        $libraryEmbed = $this->embed(false);
        $title = $libraryEmbed->titles()->sole();

        $this->assertStringNotContainsString('Ch 42', $libraryEmbed->information($title, null));
        $this->assertArrayNotHasKey('progress', (new LibraryEmbedListResource($libraryEmbed))->resolve()['titles'][0]);
    }

    /**
     * A manga embed of the test user.
     *
     * @param bool $showsProgress
     *
     * @return LibraryEmbed
     */
    protected function embed(bool $showsProgress): LibraryEmbed
    {
        $libraryEmbed = new LibraryEmbed;
        $libraryEmbed->forceFill([
            'user_id' => $this->user->id,
            'kind' => UserLibraryKind::Manga,
            'status' => UserLibraryStatus::InProgress,
            'shows_progress' => $showsProgress,
        ])->save();

        return $libraryEmbed->refresh();
    }
}
