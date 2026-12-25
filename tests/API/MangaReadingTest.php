<?php

namespace Tests\API;

use App\Enums\UserLibraryStatus;
use App\Models\UserLibrary;
use App\Models\UserReadChapter;
use App\Models\UserReadVolume;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\ProvidesTestMangaCatalog;
use Tests\Traits\ProvidesTestUser;

class MangaReadingTest extends TestCase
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
    }

    /**
     * The apps can mark chapters read and get the library summary back.
     *
     * @return void
     */
    #[Test]
    public function apps_can_mark_chapters_read(): void
    {
        $response = $this->auth()->postJson(route('api.me.chapters.read'), [
            'model_ids' => [$this->chapters[1]->public_id, $this->chapters[3]->public_id],
            'is_read' => true,
        ]);

        $response->assertSuccessfulAPIResponse();
        $response->assertJsonPath('data.attributes.isRead', true);
        $response->assertJsonCount(2, 'data.relationships.chapters.data');
        $response->assertJsonPath('data.relationships.libraries.0.chaptersRead', 2);
        $response->assertJsonPath('data.relationships.libraries.0.status', UserLibraryStatus::InProgress);
        $this->assertSame(2, UserReadChapter::count());
    }

    /**
     * Marking through a chapter marks the ones before it too.
     *
     * @return void
     */
    #[Test]
    public function apps_can_mark_through_a_chapter(): void
    {
        $this->auth()->postJson(route('api.me.chapters.read'), [
            'model_id' => $this->chapters[6]->public_id,
            'is_read' => true,
            'through' => true,
        ])->assertSuccessfulAPIResponse();

        $this->assertSame(6, UserReadChapter::count());
        $this->assertSame(1, UserReadVolume::count());
    }

    /**
     * The apps can mark volumes read and unread.
     *
     * @return void
     */
    #[Test]
    public function apps_can_mark_volumes_read_and_unread(): void
    {
        $response = $this->auth()->postJson(route('api.me.volumes.read'), [
            'model_ids' => $this->volumes[1]->public_id . ',' . $this->volumes[2]->public_id,
            'is_read' => true,
        ]);
        $response->assertSuccessfulAPIResponse();
        $response->assertJsonPath('data.relationships.libraries.0.volumesRead', 2);

        $this->assertSame(8, UserReadChapter::count());

        $this->auth()->postJson(route('api.me.volumes.read'), [
            'model_id' => $this->volumes[1]->public_id,
            'is_read' => false,
        ])->assertSuccessfulAPIResponse();

        $this->assertSame(4, UserReadChapter::count());
        $this->assertSame([$this->volumes[2]->id], UserReadVolume::pluck('volume_id')->all());
    }

    /**
     * The apps can keep the page the reader is on.
     *
     * @return void
     */
    #[Test]
    public function apps_can_set_the_page(): void
    {
        $response = $this->auth()->postJson(route('api.chapters.page', $this->chapters[2]), ['page' => 8]);
        $response->assertSuccessfulAPIResponse();
        $response->assertJsonPath('data.attributes.isRead', false);
        $response->assertJsonPath('data.attributes.readPage', 8);

        $response = $this->auth()->postJson(route('api.chapters.page', $this->chapters[2]), ['page' => 20]);
        $response->assertSuccessfulAPIResponse();
        $response->assertJsonPath('data.attributes.isRead', true);
        $response->assertJsonPath('data.attributes.readPage', null);

        $response = $this->auth()->postJson(route('api.volumes.page', $this->volumes[3]), ['page' => 30]);
        $response->assertSuccessfulAPIResponse();
        $response->assertJsonPath('data.attributes.readPage', 30);
    }

    /**
     * The apps can record reading a chapter again.
     *
     * @return void
     */
    #[Test]
    public function apps_can_record_a_reread(): void
    {
        $response = $this->auth()->postJson(route('api.chapters.readings', $this->chapters[1]), ['times' => 2]);
        $response->assertSuccessfulAPIResponse();
        $response->assertJsonPath('data.attributes.readCount', 2);
    }

    /**
     * The catalog says what the reader read and where they are.
     *
     * @return void
     */
    #[Test]
    public function the_catalog_says_what_was_read(): void
    {
        $this->auth()->postJson(route('api.me.chapters.read'), ['model_id' => $this->chapters[1]->public_id, 'is_read' => true]);
        $this->auth()->postJson(route('api.chapters.page', $this->chapters[2]), ['page' => 4]);

        $response = $this->auth()->getJson(route('api.volumes.chapters', $this->volumes[1]));
        $response->assertSuccessfulAPIResponse();
        $response->assertJsonPath('data.0.attributes.isRead', true);
        $response->assertJsonPath('data.1.attributes.isRead', false);
        $response->assertJsonPath('data.1.attributes.readPage', 4);
    }

    /**
     * Pages are checked.
     *
     * @return void
     */
    #[Test]
    public function invalid_pages_are_refused(): void
    {
        $this->auth()->postJson(route('api.chapters.page', $this->chapters[1]), ['page' => -1])
            ->assertUnsuccessfulAPIResponse();

        $this->assertSame(0, UserReadChapter::count());
    }

    /**
     * Guests can't mark anything.
     *
     * @return void
     */
    #[Test]
    public function guests_cannot_mark_chapters(): void
    {
        $this->postJson(route('api.me.chapters.read'), ['model_id' => $this->chapters[1]->public_id, 'is_read' => true])
            ->assertUnauthorized();

        $this->assertSame(0, UserLibrary::count());
    }
}
