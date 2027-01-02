<?php

namespace Tests\Unit\Console;

use App\Console\Commands\Generators\GenerateRecaps;
use App\Enums\UserLibraryStatus;
use App\Enums\ViewingDatePrecision;
use App\Enums\ViewingSource;
use App\Models\Manga;
use App\Services\MangaReadingService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use PHPUnit\Framework\Attributes\Test;
use ReflectionClass;
use Tests\TestCase;
use Tests\Traits\ProvidesTestManga;
use Tests\Traits\ProvidesTestMangaCatalog;
use Tests\Traits\ProvidesTestUser;

class RecapReadChaptersTest extends TestCase
{
    use DatabaseMigrations, ProvidesTestUser, ProvidesTestManga, ProvidesTestMangaCatalog;

    /**
     * Recaps count the chapters read in the period, rereads too, but not imported ones.
     *
     * @return void
     */
    #[Test]
    public function recaps_count_the_chapters_read_in_the_period(): void
    {
        $this->createMangaCatalog();
        $service = app(MangaReadingService::class);
        $service->markChaptersRead($this->user, $this->chapterIDs(1, 2, 3), ViewingSource::Import(), now(), false);
        $service->markChaptersRead($this->user, $this->chapterIDs(4, 5, 6, 7), ViewingSource::Manual());
        $service->addChapterReadings($this->user, $this->chapters[7], ViewingSource::Manual(), ViewingDatePrecision::Exact());
        $service->markChaptersRead($this->user, $this->chapterIDs(8), ViewingSource::Manual(), now()->subYears(2));

        $readChapters = $this->callGenerator('loadReadChapters', [[$this->user->id]]);

        $this->assertSame(5.0, $readChapters[$this->user->id][$this->catalogManga->id]);
    }

    /**
     * Unfinished manga count the chapters read and their share of the time.
     *
     * @return void
     */
    #[Test]
    public function unfinished_manga_count_the_chapters_read(): void
    {
        $entry = ['type' => Manga::class, 'id' => $this->manga->id, 'status' => UserLibraryStatus::InProgress];
        $titles = ['measures' => [Manga::class => [$this->manga->id => ['duration' => 60, 'page_count' => 10, 'chapter_count' => 100]]]];

        $recaps = $this->callGenerator('generateUserRecaps', [[$entry], $titles, [], [], [], [], [$this->manga->id => 25.0]]);
        $this->assertSame(25, $recaps[Manga::class]['total_parts_count']);
        $this->assertSame(150, $recaps[Manga::class]['total_parts_duration']);

        $recaps = $this->callGenerator('generateUserRecaps', [[$entry], $titles, [], [], [], [], []]);
        $this->assertSame(100, $recaps[Manga::class]['total_parts_count']);
        $this->assertSame(0, $recaps[Manga::class]['total_parts_duration']);
    }

    /**
     * Chapters read and unread again don't count.
     *
     * @return void
     */
    #[Test]
    public function chapters_unread_again_do_not_count(): void
    {
        $this->createMangaCatalog();
        $service = app(MangaReadingService::class);
        $service->markChaptersRead($this->user, $this->chapterIDs(1, 2), ViewingSource::Manual());
        $service->markChaptersUnread($this->user, $this->chapterIDs(1, 2));

        $readChapters = $this->callGenerator('loadReadChapters', [[$this->user->id]]);

        $this->assertArrayNotHasKey($this->catalogManga->id, $readChapters[$this->user->id] ?? []);
    }

    /**
     * Call a method of the recap generator for this year.
     *
     * @param string $method
     * @param array  $arguments
     *
     * @return mixed
     */
    protected function callGenerator(string $method, array $arguments): mixed
    {
        $command = app(GenerateRecaps::class);
        $reflection = new ReflectionClass($command);

        foreach (['startedAt' => now()->startOfYear()->toDateTimeString(), 'endedAt' => now()->endOfYear()->toDateTimeString()] as $property => $value) {
            $reflection->getProperty($property)->setValue($command, $value);
        }

        return $reflection->getMethod($method)->invokeArgs($command, $arguments);
    }
}
