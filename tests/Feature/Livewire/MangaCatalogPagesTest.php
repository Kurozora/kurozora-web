<?php

namespace Tests\Feature\Livewire;

use App\Enums\ChapterKind;
use App\Enums\Status;
use App\Enums\TitleType;
use App\Enums\ViewingSource;
use App\Livewire\Manga\Chapters;
use App\Livewire\Manga\Volumes;
use App\Livewire\UserActions;
use App\Models\Chapter;
use App\Models\UserReadChapter;
use App\Models\Volume;
use App\Services\MangaReadingService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\ProvidesTestManga;
use Tests\Traits\ProvidesTestUser;

class MangaCatalogPagesTest extends TestCase
{
    use DatabaseMigrations, ProvidesTestUser, ProvidesTestManga;

    /**
     * The manga's two volumes.
     *
     * @var Volume[]
     */
    protected array $volumes = [];

    /**
     * The manga's chapters by number.
     *
     * @var Chapter[]
     */
    protected array $chapters = [];

    /**
     * Give the manga volumes of chapters 1–2 and 3–4, and an unvolumed chapter 5.
     *
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->manga->update(['media_type_id' => TitleType::MangaManga, 'status_id' => Status::MangaCurrentlyPublishing, 'chapter_count' => 0, 'volume_count' => 0, 'tv_rating_id' => 2, 'is_nsfw' => false]);

        foreach ([1, 2] as $number) {
            $this->volumes[$number] = Volume::factory()->for($this->manga)->create(['number' => $number, 'title' => 'Volume Title ' . $number]);
        }

        foreach ([1 => 1, 2 => 1, 3 => 2, 4 => 2, 5 => null] as $number => $volume) {
            $this->chapters[$number] = Chapter::factory()->for($this->manga)->create(['number' => $number, 'title' => 'Chapter Title ' . $number, 'volume_id' => $volume ? $this->volumes[$volume]->id : null]);
        }
    }

    /**
     * The shelf lists the volumes, what's read, and what comes next.
     *
     * @return void
     */
    #[Test]
    public function the_shelf_shows_volumes_and_the_next_chapter(): void
    {
        $this->actingAs($this->user);
        app(MangaReadingService::class)->markChaptersRead($this->user, [$this->chapters[1]->id, $this->chapters[2]->id], ViewingSource::Manual());

        Livewire::test(Volumes::class, ['manga' => $this->manga])
            ->assertSee('Volume Title 1')
            ->assertSee('Volume Title 2')
            ->assertSee('Up Next')
            ->assertSee('Chapter Title 3')
            ->assertSee('1 chapter')
            ->assertSee('Mark as Read');
    }

    /**
     * A manga without a catalog shows no shelf.
     *
     * @return void
     */
    #[Test]
    public function a_manga_without_a_catalog_shows_no_shelf(): void
    {
        Chapter::query()->withoutGlobalScopes()->delete();
        Volume::query()->withoutGlobalScopes()->delete();

        Livewire::test(Volumes::class, ['manga' => $this->manga])
            ->assertDontSee('Volumes')
            ->assertDontSee('Up Next');
    }

    /**
     * Marking a chapter read reads only it, and the lists follow.
     *
     * @return void
     */
    #[Test]
    public function marking_a_chapter_read_reads_only_it(): void
    {
        $this->actingAs($this->user);

        Livewire::test(UserActions::class)
            ->dispatch('manga-chapter-read', id: $this->chapters[4]->id, read: true)
            ->assertDispatched('manga-reading-updated', id: $this->manga->id, label: 'Ch 1');

        Livewire::test(Chapters::class, ['manga' => $this->manga, 'volume' => $this->volumes[2]])
            ->assertSee('Chapter Title 3')
            ->assertDontSee('Chapter Title 1')
            ->assertSee('Mark as Unread');
    }

    /**
     * A volume toggles between read and unread with its chapters.
     *
     * @return void
     */
    #[Test]
    public function a_volume_toggles_between_read_and_unread(): void
    {
        $this->actingAs($this->user);

        Livewire::test(UserActions::class)
            ->dispatch('manga-volume-read', id: $this->volumes[2]->id)
            ->assertDispatched('manga-reading-updated', id: $this->manga->id, label: 'Ch 2')
            ->dispatch('manga-volume-read', id: $this->volumes[2]->id)
            ->assertDispatched('manga-reading-updated', id: $this->manga->id, label: null);

        $this->assertSame(0, UserReadChapter::count());
    }

    /**
     * The shelf shows how much of a volume was read.
     *
     * @return void
     */
    #[Test]
    public function the_shelf_shows_partly_read_volumes(): void
    {
        $this->actingAs($this->user);
        app(MangaReadingService::class)->markChaptersRead($this->user, [$this->chapters[3]->id], ViewingSource::Manual());

        Livewire::test(Volumes::class, ['manga' => $this->manga])
            ->assertSee('1 / 2 read');
    }

    /**
     * Marking what's already read changes nothing, and extras can be read on their own.
     *
     * @return void
     */
    #[Test]
    public function marking_what_is_read_changes_nothing(): void
    {
        $this->actingAs($this->user);
        $extra = Chapter::factory()->for($this->manga)->create(['number' => null, 'kind' => ChapterKind::Extra]);
        app(MangaReadingService::class)->markChaptersRead($this->user, [$this->chapters[2]->id], ViewingSource::Manual());

        Livewire::test(UserActions::class)
            ->dispatch('manga-chapter-read', id: $this->chapters[2]->id, read: true)
            ->dispatch('manga-chapter-read', id: $extra->id, read: true);

        $this->assertSame(1, UserReadChapter::where('chapter_id', '=', $this->chapters[2]->id)->count());
        $this->assertSame(1, UserReadChapter::where('chapter_id', '=', $extra->id)->count());
    }

    /**
     * The volume page shows the volume's synopsis, and the chapter list each chapter's.
     *
     * @return void
     */
    #[Test]
    public function synopses_show_on_the_volume_page(): void
    {
        $this->volumes[1]->update(['synopsis' => 'The first volume of the voyage.']);
        $this->chapters[2]->update(['synopsis' => 'Shanks loses an arm.']);

        $this->get(route('volumes.details', $this->volumes[1]), ['Accept' => 'text/html'])
            ->assertOk()
            ->assertSee('The first volume of the voyage.')
            ->assertSee('Shanks loses an arm.');
    }

    /**
     * The pages answer.
     *
     * @return void
     */
    #[Test]
    public function the_pages_answer(): void
    {
        $headers = ['Accept' => 'text/html'];

        $this->get(route('volumes.details', $this->volumes[1]), $headers)
            ->assertOk()
            ->assertSee('Volume Title 1')
            ->assertSee('Chapter Title 2');
        $this->get(route('manga.volumes', $this->manga), $headers)->assertOk();
        $this->get(route('manga.chapters', $this->manga), $headers)
            ->assertOk()
            ->assertSee('Not Yet in a Volume');
    }
}
